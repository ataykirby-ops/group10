<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_book_service.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

$shops_query = "SELECT id, shop_name, location, city, phone, avg_service_price FROM shops WHERE status = 'active' ORDER BY shop_name";
$shops = $conn->query($shops_query)->fetch_all(MYSQLI_ASSOC);

$services_query = "SELECT id, service_type, category, price, estimated_duration FROM auto_services WHERE status IN ('active', 'available') ORDER BY COALESCE(category, service_type), service_type";
$services = $conn->query($services_query)->fetch_all(MYSQLI_ASSOC);

$service_categories = [];
foreach ($services as $service) {
    $category = trim((string) ($service['category'] ?? $service['service_type'] ?? ''));
    if ($category === '') {
        continue;
    }
    $service_categories[$category] = true;
}
$service_categories = array_keys($service_categories);

$page_title = 'Book Service - Cavite Auto Supplies';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/customer_sidebar.php';
?>

<div class="main-content">
    <?php require_once __DIR__ . '/../includes/topbar.php'; ?>
    <div class="page-content">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            background: #f5f7fa;
            color: #333;
        }

        header {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
            padding: 20px 0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 20px;
            font-weight: 700;
        }

        .header-actions a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            padding: 8px 15px;
            border-radius: 5px;
            transition: 0.3s;
        }

        .header-actions a:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .booking-card {
            background: white;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .booking-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .booking-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
            color: #333;
        }

        .booking-header p {
            color: #666;
            font-size: 15px;
        }

        .booking-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            gap: 10px;
        }

        .step {
            flex: 1;
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            background: #f0f0f0;
            font-size: 12px;
            font-weight: 600;
            color: #666;
        }

        .step.active {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            padding-bottom: 10px;
            border-bottom: 2px solid #e0e0e0;
        }

        .form-section-title i {
            margin-right: 10px;
            color: #1a3a5c;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 14px;
        }

        input, select, textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Roboto', sans-serif;
            transition: all 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #1a3a5c;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 80px;
        }

        .price-preview {
            background: #f0f6ff;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #1a3a5c;
            margin: 20px 0;
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .price-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #1a3a5c;
            border-top: 2px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
        }

        .info-box {
            background: #fffbeb;
            border: 1px solid #fbbf24;
            padding: 15px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 13px;
            color: #92400e;
        }

        .info-box i {
            color: #fbbf24;
            margin-right: 8px;
        }

        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
            flex: 1;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .loading {
            display: none;
            text-align: center;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #1a3a5c;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
            display: inline-block;
            margin-right: 10px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert {
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: none;
        }

        .alert.show {
            display: block;
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border: 1px solid #cfc;
        }

        .optional {
            font-size: 12px;
            color: #999;
            font-weight: 400;
        }

        .toast {
            position: fixed;
            right: 20px;
            bottom: 20px;
            background: #1f2937;
            color: #fff;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.2);
            opacity: 0;
            transform: translateY(12px);
            transition: opacity 0.2s ease, transform 0.2s ease;
            z-index: 9999;
            pointer-events: none;
        }

        .toast.show {
            opacity: 1;
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .booking-steps {
                flex-wrap: wrap;
            }

            .step {
                font-size: 11px;
                padding: 10px;
            }
        }
    </style>

    <div class="container">
        <div class="booking-card">
            <div class="booking-header">
                <h1><i class="fas fa-calendar-check" style="color:#1a3a5c;"></i> Book a Service</h1>
                <p>Select a shop and service, choose your preferred date and time</p>
            </div>

            <div class="booking-steps">
                <div class="step active"><i class="fas fa-store"></i> Shop</div>
                <div class="step"><i class="fas fa-wrench"></i> Service</div>
                <div class="step"><i class="fas fa-calendar"></i> Date & Time</div>
                <div class="step"><i class="fas fa-check"></i> Confirm</div>
            </div>

            <div id="alertMessage" class="alert"></div>

            <form id="bookingForm" method="POST" action="modules/customer_book_service_submit.php">
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-store"></i> Choose a Shop
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="shop_id">Auto Shop *</label>
                            <select id="shop_id" name="shop_id" required>
                                <option value="">Select a shop...</option>
                                <?php foreach ($shops as $shop): ?>
                                    <option value="<?php echo $shop['id']; ?>">
                                        <?php echo htmlspecialchars($shop['shop_name']); ?> - <?php echo htmlspecialchars($shop['location']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-wrench"></i> Choose a Service
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="service_type">Service Category *</label>
                            <select id="service_type" name="service_type" required onchange="filterServicesByCategory()">
                                <option value="">Select category...</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="service_id">Service *</label>
                            <select id="service_id" name="service_id" required onchange="onServiceSelected()">
                                <option value="">Select a service...</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section" id="serviceLocationSection" style="display:none;">
                    <div class="form-section-title">
                        <i class="fas fa-map-marker-alt"></i> Service Location
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="service_location">Where do you want the service?</label>
                            <select id="service_location" name="service_location" onchange="toggleHomeAddress()">
                                <option value="in_shop">At the Shop</option>
                                <option value="home_service">Home Service</option>
                            </select>
                        </div>
                        <div class="form-group" id="homeAddressGroup" style="display:none;">
                            <label for="home_address">Home Address *</label>
                            <textarea id="home_address" name="home_address" placeholder="Enter your full address for home service..." rows="2"></textarea>
                        </div>
                    </div>
                    <div id="homeServiceFeeInfo" class="info-box" style="display:none;">
                        <i class="fas fa-info-circle"></i>
                        <strong>Home Service Fee:</strong> <span id="homeServiceFeeAmount">--</span> will be added to the service cost.
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-calendar"></i> Choose Date & Time
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="booking_date">Date *</label>
                            <input type="date" id="booking_date" name="booking_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
                        </div>
                        <div class="form-group">
                            <label for="booking_time">Time *</label>
                            <select id="booking_time" name="booking_time" required>
                                <option value="">Select time...</option>
                                <option value="08:00">08:00 AM</option>
                                <option value="09:00">09:00 AM</option>
                                <option value="10:00">10:00 AM</option>
                                <option value="11:00">11:00 AM</option>
                                <option value="13:00">01:00 PM</option>
                                <option value="14:00">02:00 PM</option>
                                <option value="15:00">03:00 PM</option>
                                <option value="16:00">04:00 PM</option>
                                <option value="17:00">05:00 PM</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-note-sticky"></i> Additional Information <span class="optional">(Optional)</span>
                    </div>
                    <div class="form-group">
                        <label for="notes">Notes or Special Requests</label>
                        <textarea id="notes" name="notes" placeholder="Any specific concerns or requests about your service..."></textarea>
                    </div>
                </div>

                <div class="price-preview">
                    <div class="price-row">
                        <span>Service Price:</span>
                        <span id="servicePrice">₱0.00</span>
                    </div>
                    <div class="price-row">
                        <span>Estimated Duration:</span>
                        <span id="serviceDuration">-- minutes</span>
                    </div>
                    <div class="price-row total">
                        <span>Estimated Cost:</span>
                        <span id="estimatedCost">₱0.00</span>
                    </div>
                </div>

                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <strong>Booking Confirmation:</strong> Online payment is required to secure your booking. After submission, you will be redirected to PayMongo checkout.
                </div>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">
                        <span class="loading" id="loading">
                            <span class="spinner"></span> Processing...
                        </span>
                        <span id="buttonText">
                            <i class="fas fa-credit-card"></i> Proceed To Payment
                        </span>
                    </button>
                    <a href="customer_dashboard.php" class="btn btn-secondary" style="text-decoration: none; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    <div id="pageToast" class="toast" role="status" aria-live="polite"></div>

    <script>
        const allServices = <?php echo json_encode(array_map(static function ($service) {
            return [
                'id' => (int) ($service['id'] ?? 0),
                'service_type' => (string) ($service['service_type'] ?? ''),
                'category' => (string) ($service['category'] ?? ($service['service_type'] ?? '')),
                'price' => (float) ($service['price'] ?? 0),
                'estimated_duration' => (int) ($service['estimated_duration'] ?? 60),
                'supports_home_service' => 0,
                'home_service_fee' => 0,
            ];
        }, $services), JSON_UNESCAPED_UNICODE); ?>;

        const bookingApi = {
            shopServices: 'api/booking/shop_services',
            services: 'api/booking/services',
            create: 'api/booking/create'
        };
        const csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;

        let currentShopServices = [];
        let selectedServiceData = null;

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text || '';
            return div.innerHTML;
        }

        function showToast(message, isError = false) {
            const el = document.getElementById('pageToast');
            el.textContent = message;
            el.style.background = isError ? '#7f1d1d' : '#1f2937';
            el.classList.add('show');
            setTimeout(() => el.classList.remove('show'), 2200);
        }

        function setSubmitState(isLoading) {
            const form = document.getElementById('bookingForm');
            const submitButton = form.querySelector('button[type="submit"]');
            document.getElementById('loading').style.display = isLoading ? 'inline' : 'none';
            document.getElementById('buttonText').style.display = isLoading ? 'none' : 'inline';
            submitButton.disabled = isLoading;
            submitButton.style.opacity = isLoading ? '0.7' : '1';
            submitButton.style.cursor = isLoading ? 'not-allowed' : 'pointer';
        }

        function updatePrice() {
            let price = 0;
            let duration = 0;
            let homeServiceFee = 0;

            if (selectedServiceData) {
                price = parseFloat(selectedServiceData.price) || 0;
                duration = parseInt(selectedServiceData.estimated_duration || selectedServiceData.duration_minutes) || 60;
            }

            const locationSelect = document.getElementById('service_location');
            if (locationSelect && locationSelect.value === 'home_service' && selectedServiceData) {
                homeServiceFee = parseFloat(selectedServiceData.home_service_fee) || 0;
            }

            const total = price + homeServiceFee;
            document.getElementById('servicePrice').textContent = '\u20B1' + price.toFixed(2);
            document.getElementById('serviceDuration').textContent = (duration ? duration + ' minutes' : '-- minutes');
            document.getElementById('estimatedCost').textContent = '\u20B1' + total.toFixed(2);
        }

        async function onShopChanged() {
            const shopId = document.getElementById('shop_id').value;
            const categorySelect = document.getElementById('service_type');
            const serviceSelect = document.getElementById('service_id');
            const locationSection = document.getElementById('serviceLocationSection');

            categorySelect.innerHTML = '<option value="">Select category...</option>';
            serviceSelect.innerHTML = '<option value="">Select a service...</option>';
            locationSection.style.display = 'none';
            selectedServiceData = null;
            currentShopServices = [];
            updatePrice();

            if (!shopId) return;

            try {
                const res = await fetch(bookingApi.shopServices + '?shop_id=' + encodeURIComponent(shopId));
                if (!res.ok) { currentShopServices = allServices; return; }
                const data = await res.json();

                if (data.ok && Array.isArray(data.items) && data.items.length > 0) {
                    currentShopServices = data.items;
                } else {
                    currentShopServices = allServices;
                }
            } catch (e) {
                currentShopServices = allServices;
            }

            const categories = [...new Set(currentShopServices.map(s => (s.category || s.service_type || '').trim()).filter(Boolean))].sort();
            categories.forEach(cat => {
                const opt = document.createElement('option');
                opt.value = cat;
                opt.textContent = cat;
                categorySelect.appendChild(opt);
            });
        }

        function filterServicesByCategory() {
            const category = document.getElementById('service_type').value;
            const serviceSelect = document.getElementById('service_id');
            serviceSelect.innerHTML = '<option value="">Select a service...</option>';
            selectedServiceData = null;
            document.getElementById('serviceLocationSection').style.display = 'none';
            updatePrice();

            if (!category) return;

            const matched = currentShopServices.filter(s => (s.category || s.service_type || '') === category);
            if (matched.length === 0) {
                showToast('No services found for this category.', true);
                return;
            }

            matched.forEach(service => {
                const opt = document.createElement('option');
                opt.value = service.id;
                opt.textContent = service.service_type + ' - \u20B1' + (parseFloat(service.price) || 0).toFixed(2);
                opt.dataset.price = service.price || 0;
                opt.dataset.duration = service.estimated_duration || service.duration_minutes || 60;
                opt.dataset.homeService = service.supports_home_service || 0;
                opt.dataset.homeFee = service.home_service_fee || 0;
                serviceSelect.appendChild(opt);
            });
        }

        function onServiceSelected() {
            const serviceSelect = document.getElementById('service_id');
            const opt = serviceSelect.options[serviceSelect.selectedIndex];
            const locationSection = document.getElementById('serviceLocationSection');
            const locationSelect = document.getElementById('service_location');

            if (!opt || !opt.value) {
                selectedServiceData = null;
                locationSection.style.display = 'none';
                updatePrice();
                return;
            }

            selectedServiceData = {
                id: opt.value,
                price: opt.dataset.price,
                estimated_duration: opt.dataset.duration,
                supports_home_service: parseInt(opt.dataset.homeService) || 0,
                home_service_fee: parseFloat(opt.dataset.homeFee) || 0,
            };

            if (selectedServiceData.supports_home_service) {
                locationSection.style.display = '';
                locationSelect.value = 'in_shop';
            } else {
                locationSection.style.display = 'none';
                locationSelect.value = 'in_shop';
            }

            toggleHomeAddress();
            updatePrice();
        }

        function toggleHomeAddress() {
            const loc = document.getElementById('service_location').value;
            const addrGroup = document.getElementById('homeAddressGroup');
            const feeInfo = document.getElementById('homeServiceFeeInfo');
            const addrInput = document.getElementById('home_address');

            if (loc === 'home_service') {
                addrGroup.style.display = '';
                addrInput.required = true;
                if (selectedServiceData && selectedServiceData.home_service_fee > 0) {
                    document.getElementById('homeServiceFeeAmount').textContent = '\u20B1' + selectedServiceData.home_service_fee.toFixed(2);
                    feeInfo.style.display = '';
                } else {
                    feeInfo.style.display = 'none';
                }
            } else {
                addrGroup.style.display = 'none';
                addrInput.required = false;
                feeInfo.style.display = 'none';
            }
            updatePrice();
        }

        document.getElementById('shop_id').addEventListener('change', onShopChanged);

        document.getElementById('bookingForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const alertDiv = document.getElementById('alertMessage');
            const shop = document.getElementById('shop_id').value;
            const service = document.getElementById('service_id').value;
            const date = document.getElementById('booking_date').value;
            const time = document.getElementById('booking_time').value;
            const notes = document.getElementById('notes').value;
            const serviceLocation = document.getElementById('service_location').value;
            const homeAddress = document.getElementById('home_address').value;

            if (!shop || !service || !date || !time) {
                alertDiv.className = 'alert alert-error show';
                alertDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Please fill in all required fields';
                return;
            }

            if (serviceLocation === 'home_service' && !homeAddress.trim()) {
                alertDiv.className = 'alert alert-error show';
                alertDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Please provide your home address for home service';
                return;
            }

            setSubmitState(true);
            alertDiv.className = 'alert';
            alertDiv.innerHTML = '';

            try {
                const response = await fetch(bookingApi.create, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({
                        shop_id: Number(shop),
                        service_id: Number(service),
                        booking_date: date,
                        booking_time: time,
                        notes: notes,
                        payment_method: 'paymongo',
                        service_location: serviceLocation,
                        home_address: serviceLocation === 'home_service' ? homeAddress : ''
                    })
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    throw new Error(errData.message || 'Booking request failed.');
                }
                const data = await response.json();
                if (!data.ok) {
                    throw new Error(data.message || 'Booking request failed.');
                }

                const bookingStatus = (data.booking && data.booking.status) || 'created';
                if (bookingStatus === 'duplicate') {
                    showToast('Duplicate booking prevented. Existing request kept.', true);
                    alertDiv.className = 'alert alert-error show';
                    alertDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> Duplicate booking prevented for this schedule.';
                } else if (data.booking && data.booking.payment_checkout_url) {
                    showToast('Redirecting to secure payment...');
                    window.location.href = data.booking.payment_checkout_url;
                } else {
                    const paymentError = (data.booking && data.booking.payment_error) ? String(data.booking.payment_error) : 'Unable to initialize booking payment checkout.';
                    throw new Error(paymentError);
                }
            } catch (error) {
                alertDiv.className = 'alert alert-error show';
                alertDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + escapeHtml(error.message || 'Unable to create booking right now.');
                showToast('Unable to create booking right now.', true);
            } finally {
                setSubmitState(false);
            }
        });

        const urlParams = new URLSearchParams(window.location.search);
        const error = urlParams.get('error');
        const success = urlParams.get('success');

        if (error) {
            document.getElementById('alertMessage').className = 'alert alert-error show';
            document.getElementById('alertMessage').innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + escapeHtml(decodeURIComponent(error));
        }

        if (success) {
            document.getElementById('alertMessage').className = 'alert alert-success show';
            document.getElementById('alertMessage').innerHTML = '<i class="fas fa-check-circle"></i> ' + escapeHtml(decodeURIComponent(success));
        }
    </script>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



