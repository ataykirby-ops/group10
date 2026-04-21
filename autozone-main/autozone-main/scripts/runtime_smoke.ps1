$ErrorActionPreference = "Stop"
$base = "http://localhost/jc"

function Invoke-Api {
    param(
        [string]$Method,
        [string]$Uri,
        [Microsoft.PowerShell.Commands.WebRequestSession]$Session,
        [string]$Csrf = "",
        [object]$Body = $null
    )

    $status = 0
    $raw = ""
    $json = $null

    try {
        if ($Method -eq "GET") {
            $resp = Invoke-WebRequest -Uri $Uri -WebSession $Session -Method Get -Headers @{ Accept = "application/json" } -UseBasicParsing -TimeoutSec 30
        } else {
            $headers = @{ Accept = "application/json"; "Content-Type" = "application/json" }
            if (-not [string]::IsNullOrWhiteSpace($Csrf)) {
                $headers["X-CSRF-Token"] = $Csrf
            }
            $payload = if ($null -eq $Body) { "{}" } else { ($Body | ConvertTo-Json -Compress -Depth 10) }
            $resp = Invoke-WebRequest -Uri $Uri -WebSession $Session -Method $Method -Headers $headers -Body $payload -UseBasicParsing -TimeoutSec 30
        }

        $status = [int]$resp.StatusCode
        $raw = $resp.Content
    } catch {
        $response = $_.Exception.Response
        if ($null -eq $response) {
            throw
        }

        $status = [int]$response.StatusCode
        $reader = New-Object System.IO.StreamReader($response.GetResponseStream())
        $raw = $reader.ReadToEnd()
        $reader.Close()
    }

    try { $json = $raw | ConvertFrom-Json } catch { $json = $null }

    return [PSCustomObject]@{
        status = $status
        raw = $raw
        json = $json
    }
}

function Get-LoginCsrf {
    param([string]$Html)

    $token = ""
    if ($Html -match 'name="csrf_token"\s+value="([^"]+)"') {
        $token = $matches[1]
    }
    return $token
}

function Get-AppCsrf {
    param([string]$Html, [string]$Fallback)

    $token = ""
    if ($Html -match 'window\.APP_CSRF_TOKEN\s*=\s*"([^"]+)"') {
        $token = $matches[1]
    }
    if ([string]::IsNullOrWhiteSpace($token)) {
        $token = $Fallback
    }
    return $token
}

$summary = [ordered]@{}

# Customer flow
$customerSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$customerLoginPage = Invoke-WebRequest -Uri "$base/index.php?type=customer" -WebSession $customerSession -UseBasicParsing -TimeoutSec 30
$customerCsrf = Get-LoginCsrf -Html $customerLoginPage.Content
$customerLoginBody = @{ csrf_token = $customerCsrf; form_origin = "unified"; email = "arnel@gmail.com"; password = "E2eCustomer@123" }
$customerLoginResp = Invoke-WebRequest -Uri "$base/customer/login" -WebSession $customerSession -Method Post -Body $customerLoginBody -MaximumRedirection 8 -UseBasicParsing -TimeoutSec 30
$customerCsrf = Get-AppCsrf -Html $customerLoginResp.Content -Fallback $customerCsrf

$customerChecks = @()

$supplySearch = Invoke-Api -Method "GET" -Uri "$base/api/search.php?q=ti&type=supplies" -Session $customerSession
$supplyId = 0
if ($supplySearch.json -and $supplySearch.json.results -and $supplySearch.json.results.supplies -and $supplySearch.json.results.supplies.Count -gt 0) {
    $supplyId = [int]$supplySearch.json.results.supplies[0].id
}

if ($supplyId -le 0) {
    $supplySearchAlt = Invoke-Api -Method "GET" -Uri "$base/api/search.php?q=oil&type=supplies" -Session $customerSession
    if ($supplySearchAlt.json -and $supplySearchAlt.json.results -and $supplySearchAlt.json.results.supplies -and $supplySearchAlt.json.results.supplies.Count -gt 0) {
        $supplyId = [int]$supplySearchAlt.json.results.supplies[0].id
    }
}

if ($supplyId -le 0) {
    # Fallback to a common seeded supply ID for deterministic local smoke runs.
    $supplyId = 1
}

$customerChecks += [PSCustomObject]@{ step = "supply_search"; status = $supplySearch.status; detail = "supply_id=$supplyId" }

if ($supplyId -gt 0) {
    $cartAdd = Invoke-Api -Method "POST" -Uri "$base/api/cart/add.php" -Session $customerSession -Csrf $customerCsrf -Body @{ product_id = $supplyId; quantity = 1; idempotency_key = ("smoke-" + [guid]::NewGuid().ToString("N")) }
    $customerChecks += [PSCustomObject]@{ step = "cart_add"; status = $cartAdd.status; detail = "" }

    $cartList = Invoke-Api -Method "GET" -Uri "$base/api/cart/list.php" -Session $customerSession
    $count = 0
    if ($cartList.json -and $cartList.json.items) { $count = @($cartList.json.items).Count }
    $customerChecks += [PSCustomObject]@{ step = "cart_list"; status = $cartList.status; detail = "items=$count" }

    $checkout = Invoke-Api -Method "POST" -Uri "$base/api/checkout/submit.php" -Session $customerSession -Csrf $customerCsrf -Body @{ payment_method = "paymongo"; delivery_address = "Smoke Test Address"; notes = "runtime smoke" }
    $detail = ""
    if ($checkout.json -and $checkout.json.order -and $checkout.json.order.id) {
        $detail = "order_id=" + [string]$checkout.json.order.id
    } elseif ($checkout.json -and $checkout.json.message) {
        $detail = [string]$checkout.json.message
    } elseif (-not [string]::IsNullOrWhiteSpace($checkout.raw)) {
        $detail = ($checkout.raw -replace "\r?\n", " ").Trim()
        if ($detail.Length -gt 120) {
            $detail = $detail.Substring(0, 120)
        }
    } else {
        $detail = "status=" + [string]$checkout.status
    }

    if ($checkout.status -eq 409 -and $detail -eq "status=409") {
        $detail = "online payment required, checkout URL unavailable (check PayMongo config)"
    }

    $customerChecks += [PSCustomObject]@{ step = "checkout_submit"; status = $checkout.status; detail = $detail }
} else {
    $customerChecks += [PSCustomObject]@{ step = "cart_checkout_skipped"; status = -1; detail = "no supply fixture" }
}

$shops = Invoke-Api -Method "GET" -Uri "$base/api/search_shops.php?search=" -Session $customerSession
$shopId = 0
if ($shops.json -and ($shops.json -is [System.Array]) -and $shops.json.Count -gt 0) {
    $shopId = [int]$shops.json[0].id
}
$customerChecks += [PSCustomObject]@{ step = "shop_search"; status = $shops.status; detail = "shop_id=$shopId" }

$services = Invoke-Api -Method "GET" -Uri "$base/api/booking/services.php" -Session $customerSession
$serviceId = 0
if ($services.json -and $services.json.items -and $services.json.items.Count -gt 0) {
    $serviceId = [int]$services.json.items[0].id
}
$customerChecks += [PSCustomObject]@{ step = "service_list"; status = $services.status; detail = "service_id=$serviceId" }

if ($shopId -gt 0 -and $serviceId -gt 0) {
    $daysOffset = Get-Random -Minimum 2 -Maximum 10
    $hour = Get-Random -Minimum 9 -Maximum 16
    $minute = (Get-Random -Minimum 0 -Maximum 2) * 30
    $bookingDate = (Get-Date).AddDays($daysOffset).ToString("yyyy-MM-dd")
    $bookingTime = (Get-Date -Hour $hour -Minute $minute -Second 0).ToString("HH:mm")

    $bookingPayload = @{ shop_id = $shopId; service_id = $serviceId; booking_date = $bookingDate; booking_time = $bookingTime; payment_method = "paymongo"; notes = "runtime smoke booking" }
    $bookingCreate = Invoke-Api -Method "POST" -Uri "$base/api/booking/create.php" -Session $customerSession -Csrf $customerCsrf -Body $bookingPayload

    if ($bookingCreate.status -eq 409) {
        $retryDate = (Get-Date).AddDays($daysOffset + 1).ToString("yyyy-MM-dd")
        $retryPayload = @{ shop_id = $shopId; service_id = $serviceId; booking_date = $retryDate; booking_time = "15:30"; payment_method = "paymongo"; notes = "runtime smoke booking retry" }
        $bookingCreate = Invoke-Api -Method "POST" -Uri "$base/api/booking/create.php" -Session $customerSession -Csrf $customerCsrf -Body $retryPayload
    }

    $detail = ""
    if ($bookingCreate.json -and $bookingCreate.json.booking -and $bookingCreate.json.booking.id) {
        $detail = "booking_id=" + [string]$bookingCreate.json.booking.id
    } elseif ($bookingCreate.json -and $bookingCreate.json.message) {
        $detail = [string]$bookingCreate.json.message
    } elseif (-not [string]::IsNullOrWhiteSpace($bookingCreate.raw)) {
        $detail = ($bookingCreate.raw -replace "\r?\n", " ").Trim()
        if ($detail.Length -gt 120) {
            $detail = $detail.Substring(0, 120)
        }
    } else {
        $detail = "status=" + [string]$bookingCreate.status
    }

    if ($bookingCreate.status -eq 409 -and $detail -eq "status=409") {
        $detail = "online payment required, checkout URL unavailable (check PayMongo config)"
    }

    $customerChecks += [PSCustomObject]@{ step = "booking_create"; status = $bookingCreate.status; detail = $detail }
} else {
    $customerChecks += [PSCustomObject]@{ step = "booking_create_skipped"; status = -1; detail = "missing shop/service fixture" }
}

$customerMessages = Invoke-Api -Method "GET" -Uri "$base/api/messages/conversations.php" -Session $customerSession
$customerChecks += [PSCustomObject]@{ step = "messages_conversations"; status = $customerMessages.status; detail = "" }

# Staff flow
$staffSession = New-Object Microsoft.PowerShell.Commands.WebRequestSession
$staffLoginPage = Invoke-WebRequest -Uri "$base/index.php?type=admin" -WebSession $staffSession -UseBasicParsing -TimeoutSec 30
$staffCsrf = Get-LoginCsrf -Html $staffLoginPage.Content
$staffLoginBody = @{ csrf_token = $staffCsrf; form_origin = "unified"; email = "test_admin@example.local"; password = "TestAdmin@123" }
$staffLoginResp = Invoke-WebRequest -Uri "$base/admin/login" -WebSession $staffSession -Method Post -Body $staffLoginBody -MaximumRedirection 8 -UseBasicParsing -TimeoutSec 30
$staffCsrf = Get-AppCsrf -Html $staffLoginResp.Content -Fallback $staffCsrf

$staffChecks = @()
$staffChecks += [PSCustomObject]@{ step = "payroll_periods"; status = (Invoke-Api -Method "GET" -Uri "$base/api/payroll/periods.php" -Session $staffSession).status; detail = "" }
$staffChecks += [PSCustomObject]@{ step = "attendance_list"; status = (Invoke-Api -Method "GET" -Uri "$base/api/attendance/list.php" -Session $staffSession).status; detail = "" }
$staffChecks += [PSCustomObject]@{ step = "orders_list"; status = (Invoke-Api -Method "GET" -Uri "$base/api/orders/list.php" -Session $staffSession).status; detail = "" }
$staffChecks += [PSCustomObject]@{ step = "reviews_reports_list"; status = (Invoke-Api -Method "GET" -Uri "$base/api/reviews/reports/list.php" -Session $staffSession).status; detail = "" }
$staffChecks += [PSCustomObject]@{ step = "messages_conversations"; status = (Invoke-Api -Method "GET" -Uri "$base/api/messages/conversations.php" -Session $staffSession).status; detail = "" }
$staffChecks += [PSCustomObject]@{ step = "payment_status_customer_guard"; status = (Invoke-Api -Method "GET" -Uri "$base/api/payments/order/status.php?order_id=1" -Session $staffSession).status; detail = "expect 401" }
$staffChecks += [PSCustomObject]@{ step = "orders_update_invalid"; status = (Invoke-Api -Method "POST" -Uri "$base/api/orders/update_status.php" -Session $staffSession -Csrf $staffCsrf -Body @{ order_id = 0; status = "processing" }).status; detail = "expect 422" }

$summary.customer = [PSCustomObject]@{
    loginFinalUrl = $customerLoginResp.BaseResponse.ResponseUri.AbsoluteUri
    csrfLen = $customerCsrf.Length
    checks = $customerChecks
}

$summary.staff = [PSCustomObject]@{
    loginFinalUrl = $staffLoginResp.BaseResponse.ResponseUri.AbsoluteUri
    csrfLen = $staffCsrf.Length
    checks = $staffChecks
}

$summary | ConvertTo-Json -Depth 8
