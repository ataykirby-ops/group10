<?php
/**
 * End-to-end module test — verifies every route/controller/view loads without fatal errors.
 * Simulates admin and customer sessions, then requires each controller action.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../includes/admin_auth.php';

// Suppress HTML output during testing
ob_start();

$passed = 0;
$failed = 0;
$results = [];

function test_module($name, $callable) {
    global $passed, $failed, $results;
    ob_start();
    try {
        $callable();
        $output = ob_get_clean();
        $passed++;
        $results[] = ['name' => $name, 'status' => 'PASS', 'detail' => ''];
    } catch (\Throwable $e) {
        $output = ob_get_clean();
        $failed++;
        $results[] = ['name' => $name, 'status' => 'FAIL', 'detail' => $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine()];
    }
}

// Simulate admin session
$_SESSION = [];
$admin_r = $conn->query("SELECT id, role, full_name, email FROM users WHERE role = 'admin' LIMIT 1");
$admin = $admin_r->fetch_assoc();
$_SESSION['user_id'] = (int)$admin['id'];
$_SESSION['role'] = $admin['role'];
$_SESSION['user_role'] = $admin['role'];
$_SESSION['full_name'] = $admin['full_name'];
$_SESSION['email'] = $admin['email'];
$_SESSION['ip_address'] = '127.0.0.1';
$_SESSION['last_activity'] = time();
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'TestRunner/1.0';
$_SERVER['REQUEST_URI'] = '/jc/test';
$_SERVER['PHP_SELF'] = '/jc/index.php';
$_SERVER['SCRIPT_NAME'] = '/jc/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';

// =============================
// ADMIN MODULE TESTS
// =============================

// --- Dashboard ---
test_module('Admin Dashboard (DashboardController::index)', function() {
    $ctrl = new \App\Controllers\DashboardController();
    $ctrl->index();
});

// --- CRM ---
test_module('CRM Dashboard (CrmController::index)', function() {
    $ctrl = new \App\Controllers\CrmController();
    $ctrl->index();
});

test_module('CRM Leads (CrmController::leads)', function() {
    $ctrl = new \App\Controllers\CrmController();
    $ctrl->leads();
});

test_module('CRM Interactions (CrmController::interactions)', function() {
    $ctrl = new \App\Controllers\CrmController();
    $ctrl->interactions();
});

// --- HR ---
test_module('HR Dashboard (HrController::index)', function() {
    $ctrl = new \App\Controllers\HrController();
    $ctrl->index();
});

test_module('HR Employees (HrController::employees)', function() {
    $ctrl = new \App\Controllers\HrController();
    $ctrl->employees();
});

test_module('HR Leaves (HrController::leaves)', function() {
    $ctrl = new \App\Controllers\HrController();
    $ctrl->leaves();
});

// --- Procurement ---
test_module('Procurement Dashboard (ProcurementController::index)', function() {
    $ctrl = new \App\Controllers\ProcurementController();
    $ctrl->index();
});

test_module('Procurement Orders (ProcurementController::orders)', function() {
    $ctrl = new \App\Controllers\ProcurementController();
    $ctrl->orders();
});

// --- Accounting ---
test_module('Accounting Dashboard (AccountingController::index)', function() {
    $ctrl = new \App\Controllers\AccountingController();
    $ctrl->index();
});

test_module('Accounting Invoices (AccountingController::invoices)', function() {
    $ctrl = new \App\Controllers\AccountingController();
    $ctrl->invoices();
});

// --- Bookings (Admin) ---
test_module('Admin Bookings (AdminBookingController::index)', function() {
    $ctrl = new \App\Controllers\AdminBookingController();
    $ctrl->index();
});

// --- RBAC ---
test_module('RBAC Settings (RbacController::settingsRoles)', function() {
    $ctrl = new \App\Controllers\RbacController();
    $ctrl->settingsRoles();
});

// =============================
// API TESTS — skipped (API controllers call exit() after jsonResponse)
// They were validated in Phase 1 test_business_logic.php.
// =============================

// =============================
// LEGACY MODULE TESTS (require files directly)
// =============================

// Simulate customer session
$_SESSION['customer_id'] = 1;
$cust_r = $conn->query("SELECT * FROM customers WHERE id = 1");
$_SESSION['customer_name'] = $cust_r->fetch_assoc()['customer_name'] ?? 'Test';

test_module('Customer Book Service Page', function() {
    global $conn;
    $_SERVER['PHP_SELF'] = '/jc/customer_book_service.php';
    require __DIR__ . '/../legacy_modules/customer_book_service.php';
});

test_module('Customer Bookings Page', function() {
    global $conn;
    $_SERVER['PHP_SELF'] = '/jc/customer_bookings.php';
    require __DIR__ . '/../legacy_modules/customer_bookings.php';
});

test_module('Customer Shop Products Page', function() {
    global $conn;
    $_SERVER['PHP_SELF'] = '/jc/customer_shop_products.php';
    require __DIR__ . '/../legacy_modules/customer_shop_products.php';
});

test_module('Customer Shops Search Page', function() {
    global $conn;
    $_SERVER['PHP_SELF'] = '/jc/customer_shops_search.php';
    require __DIR__ . '/../legacy_modules/customer_shops_search.php';
});

test_module('Customer Checkout Page', function() {
    global $conn;
    $_SERVER['PHP_SELF'] = '/jc/customer_checkout.php';
    require __DIR__ . '/../legacy_modules/customer_checkout.php';
});

// =============================
// SERVICE TESTS
// =============================

test_module('BookingService::listServiceTypes', function() {
    $svc = new \App\Services\BookingService();
    $types = $svc->listServiceTypes();
    if (!is_array($types) || count($types) === 0) {
        throw new \RuntimeException('listServiceTypes returned empty');
    }
});

test_module('CheckoutService instantiation', function() {
    $svc = new \App\Services\CheckoutService();
    if (!$svc) throw new \RuntimeException('Failed to instantiate');
});

test_module('OperationsIntegrationService::getCrmSnapshot', function() {
    $svc = new \App\Services\OperationsIntegrationService();
    $snap = $svc->getCrmSnapshot(30);
    if (!is_array($snap)) throw new \RuntimeException('getCrmSnapshot did not return array');
});

test_module('OperationsIntegrationService::getHrWorkloadSnapshot', function() {
    $svc = new \App\Services\OperationsIntegrationService();
    $snap = $svc->getHrWorkloadSnapshot();
    if (!is_array($snap)) throw new \RuntimeException('getHrWorkloadSnapshot did not return array');
});

test_module('OperationsIntegrationService::getAccountingSnapshot', function() {
    $svc = new \App\Services\OperationsIntegrationService();
    $snap = $svc->getAccountingSnapshot(30);
    if (!is_array($snap)) throw new \RuntimeException('getAccountingSnapshot did not return array');
});

// Clean up output
ob_end_clean();

// =============================
// RESULTS
// =============================
echo "============================================" . PHP_EOL;
echo "  MODULE TEST RESULTS" . PHP_EOL;
echo "============================================" . PHP_EOL;
echo PHP_EOL;

foreach ($results as $r) {
    $icon = $r['status'] === 'PASS' ? '[PASS]' : '[FAIL]';
    echo "  $icon {$r['name']}" . PHP_EOL;
    if ($r['detail']) {
        echo "        -> {$r['detail']}" . PHP_EOL;
    }
}

echo PHP_EOL;
echo "============================================" . PHP_EOL;
echo "  TOTAL: " . ($passed + $failed) . "  |  PASS: $passed  |  FAIL: $failed" . PHP_EOL;
echo "============================================" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
