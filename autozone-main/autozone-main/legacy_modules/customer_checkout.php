<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_checkout.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];

$stmt = $conn->prepare("SELECT customer_name, email, phone, address, city FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

$cart_stmt = $conn->prepare("
    SELECT sc.*, s.part_name, s.quantity as stock_quantity
    FROM shopping_cart sc
    JOIN auto_supplies s ON sc.product_id = s.id
    WHERE sc.customer_id = ?
");
$cart_stmt->bind_param("i", $customer_id);
$cart_stmt->execute();
$cart_items = $cart_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$cart_stmt->close();

if (empty($cart_items)) {
    header('Location: customer_shop_products.php');
    exit();
}

$subtotal = 0;
foreach ($cart_items as $item) {
    $subtotal += $item['unit_price'] * $item['quantity'];
}

$tax = $subtotal * 0.12;
$shipping = 200; 
$total = $subtotal + $tax + $shipping;

$page_title = 'Checkout - Cavite Auto Supplies';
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
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .progress-bar {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            text-align: center;
        }

        .progress-step {
            flex: 1;
            position: relative;
        }

        .progress-step:not(:last-child)::after {
            content: '';
            position: absolute;
            left: 50%;
            top: 20px;
            width: 100%;
            height: 2px;
            background: #ddd;
        }

        .progress-step.active:not(:last-child)::after {
            background: #1a3a5c;
        }

        .progress-circle {
            width: 40px;
            height: 40px;
            margin: 0 auto 10px;
            border-radius: 50%;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #999;
            position: relative;
            z-index: 1;
        }

        .progress-step.active .progress-circle {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .progress-label {
            font-size: 13px;
            color: #999;
        }

        .progress-step.active .progress-label {
            color: #1a3a5c;
            font-weight: 600;
        }

        .checkout-wrapper {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        .checkout-form {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #333;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 500;
            margin-bottom: 6px;
            color: #555;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-family: inherit;
            font-size: 13px;
            transition: all 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1a3a5c;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .order-summary {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 20px;
        }

        .summary-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .summary-items {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
            max-height: 250px;
            overflow-y: auto;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #666;
        }

        .summary-item-name {
            flex: 1;
        }

        .summary-item-qty {
            margin: 0 8px;
            color: #999;
        }

        .summary-totals {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: #666;
        }

        .summary-row.grand {
            font-size: 14px;
            font-weight: 700;
            color: #1a3a5c;
            border-top: 1px solid #f0f0f0;
            padding-top: 8px;
        }

        .payment-method {
            margin-top: 20px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .payment-option input {
            margin-right: 8px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            flex: 1;
            padding: 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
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
            background: #e8e8e8;
        }

        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 12px;
            border-radius: 4px;
            font-size: 12px;
            color: #1565c0;
            margin-bottom: 15px;
        }

        @media (max-width: 768px) {
            .checkout-wrapper {
                grid-template-columns: 1fr;
            }

            .order-summary {
                position: static;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="container">
        <div class="progress-bar">
            <div class="progress-step active">
                <div class="progress-circle">1</div>
                <div class="progress-label">Delivery</div>
            </div>
            <div class="progress-step">
                <div class="progress-circle">2</div>
                <div class="progress-label">Payment</div>
            </div>
            <div class="progress-step">
                <div class="progress-circle">3</div>
                <div class="progress-label">Confirm</div>
            </div>
        </div>

        <div class="checkout-wrapper">
            <form id="checkout-form" method="POST" action="modules/customer_checkout_submit.php" class="checkout-form">
                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-map-pin"></i> Delivery Information
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i> Estimated delivery: 2-3 business days
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="delivery_name" value="<?php echo htmlspecialchars($customer['customer_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="delivery_phone" value="<?php echo htmlspecialchars($customer['phone']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row full">
                        <div class="form-group">
                            <label for="address">Street Address</label>
                            <input type="text" id="address" name="delivery_address" value="<?php echo htmlspecialchars($customer['address']); ?>" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="delivery_city" value="<?php echo htmlspecialchars($customer['city']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="postal">Postal Code</label>
                            <input type="text" id="postal" name="delivery_postal" placeholder="e.g., 4100">
                        </div>
                    </div>

                    <div class="form-row full">
                        <div class="form-group">
                            <label for="notes">Special Instructions (Optional)</label>
                            <textarea id="notes" name="special_instructions" placeholder="e.g., Leave at gate, call upon arrival, etc."></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-user"></i> Contact Information
                    </div>

                    <div class="form-row full">
                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title">
                        <i class="fas fa-credit-card"></i> Payment Method
                    </div>

                    <div class="payment-method">
                        <div class="payment-option">
                            <input type="radio" id="paymongo" name="payment_method" value="paymongo" checked>
                            <label for="paymongo" style="margin: 0; cursor: pointer;">
                                <strong>PayMongo (GCash / Card)</strong>
                                <div style="font-size: 12px; color: #999; margin-top: 4px;">Required secure online payment before order confirmation</div>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="action-buttons">
                    <button type="button" class="btn btn-secondary" onclick="window.location.href='customer_shop_products.php'">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                    <button id="paymongo-btn" type="button" class="btn btn-primary" title="Open PayMongo checkout in new window">
                        <i class="fas fa-credit-card"></i> Pay with PayMongo
                    </button>
                    <button id="submit-normal" type="submit" class="btn btn-primary" style="display:none;">
                        <i class="fas fa-credit-card"></i> Proceed To Payment
                    </button>
                </div>
            </form>

            <div class="order-summary">
                <div class="summary-title">
                    <i class="fas fa-receipt"></i> Order Summary
                </div>

                <div class="summary-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="summary-item">
                            <span class="summary-item-name">
                                <?php echo htmlspecialchars(substr($item['part_name'], 0, 25)); ?>
                            </span>
                            <span class="summary-item-qty">×<?php echo $item['quantity']; ?></span>
                            <span style="text-align: right; width: 60px;">
                                ₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-totals">
                    <div class="summary-row">
                        <span>Subtotal:</span>
                        <span>₱<?php echo number_format($subtotal, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Tax (12%):</span>
                        <span>₱<?php echo number_format($tax, 2); ?></span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping:</span>
                        <span>₱<?php echo number_format($shipping, 2); ?></span>
                    </div>
                    <div class="summary-row grand">
                        <span>Total:</span>
                        <span>₱<?php echo number_format($total, 2); ?></span>
                    </div>
                </div>

                <div style="margin-top: 15px; padding: 12px; background: #f0f7ff; border-radius: 6px; font-size: 12px; color: #1565c0; text-align: center;">
                    <i class="fas fa-shield-alt"></i> Secure checkout
                </div>
            </div>
        </div>
    </div>
    </div>
</div>

    <script>
        // Expose PayMongo public key to client-side if available
        window.PAYMONGO_PUBLIC_KEY = <?php echo json_encode(defined('PAYMONGO_PUBLIC_KEY') ? PAYMONGO_PUBLIC_KEY : ''); ?>;

        (function(){
            const payBtn = document.getElementById('paymongo-btn');
            const form = document.getElementById('checkout-form');
            if (!payBtn || !form) return;

            payBtn.addEventListener('click', async function(){
                // Use AJAX to create the order and get the provider checkout URL,
                // then open that URL in a new window. This avoids blank about:blank.
                payBtn.disabled = true;
                const formData = new FormData(form);

                try {
                    const resp = await fetch('modules/customer_checkout_api.php', {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin'
                    });
                    const data = await resp.json();
                    if (!data || !data.ok) {
                        alert('Checkout error: ' + (data?.message || 'Unknown error'));
                        payBtn.disabled = false;
                        return;
                    }

                    const order = data.order || {};
                    if (order.requires_payment && order.payment_checkout_url) {
                        const url = order.payment_checkout_url;
                        const win = window.open(url, '_blank');
                        if (win) win.focus();
                        else alert('Popup blocked. Please allow popups for this site.');
                        return;
                    }

                    if (order.requires_payment && !order.payment_checkout_url) {
                        alert('Unable to initialize online payment: ' + (order.payment_error || 'no checkout URL'));
                        payBtn.disabled = false;
                        return;
                    }

                    // Fallback: redirect current window to confirmation
                    window.location.href = 'customer_order_confirmation.php?order_id=' + encodeURIComponent(order.id) + '&success=true';
                } catch (e) {
                    console.error(e);
                    alert('Failed to initialize checkout. Check console for details.');
                    payBtn.disabled = false;
                }
            });
        })();
    </script>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>



