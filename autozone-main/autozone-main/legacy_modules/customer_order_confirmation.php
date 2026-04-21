<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_order_confirmation.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];

$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

if ($order_id == 0) {
    header('Location: customer_dashboard.php');
    exit();
}

$stmt = $conn->prepare("\n    SELECT o.*, c.customer_name, c.email, c.phone FROM orders o\n    JOIN customers c ON o.customer_id = c.id\n    WHERE o.id = ? AND o.customer_id = ?\n");
$stmt->bind_param("ii", $order_id, $customer_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    header('Location: customer_dashboard.php');
    exit();
}

$item_product_column = 'product_id';
$column_check = $conn->query("SHOW COLUMNS FROM order_items LIKE 'supply_id'");
if ($column_check && $column_check->num_rows > 0) {
    $item_product_column = 'supply_id';
}

$items_stmt = $conn->prepare("\n    SELECT oi.*, s.part_name FROM order_items oi\n    JOIN auto_supplies s ON oi." . $item_product_column . " = s.id\n    WHERE oi.order_id = ?\n");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$order_items = $items_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$items_stmt->close();

$order_status_value = strtolower((string) ($order['status'] ?? $order['delivery_status'] ?? 'pending'));
$order_is_completed = in_array($order_status_value, ['completed', 'delivered', 'ready_for_pickup'], true);
$payment_status_value = strtolower((string) ($order['payment_status'] ?? 'pending'));
$requires_online_payment = (int) ($order['requires_online_payment'] ?? 1) === 1;
$payment_url = trim((string) ($order['payment_url'] ?? ''));
$payment_success_hint = strtolower(trim((string) ($_GET['payment'] ?? ''))) === 'success';
$payment_pending_states = ['pending', 'awaiting_source', 'processing', 'failed', 'expired', 'cancelled'];
$awaiting_payment = $requires_online_payment && in_array($payment_status_value, $payment_pending_states, true) && !$order_is_completed;

// Fetch latest receipt URL from payment_transactions if available
$receipt_url = '';
$pt_table_check = $conn->query("SHOW TABLES LIKE 'payment_transactions'");
if ($pt_table_check && $pt_table_check->num_rows > 0) {
    $col_check = $conn->query("SHOW COLUMNS FROM payment_transactions LIKE 'receipt_url'");
    if ($col_check && $col_check->num_rows > 0) {
        $rstmt = $conn->prepare('SELECT receipt_url FROM payment_transactions WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        if ($rstmt) {
            $rstmt->bind_param('i', $order_id);
            $rstmt->execute();
            $rres = $rstmt->get_result()->fetch_assoc();
            $rstmt->close();
            if ($rres && !empty($rres['receipt_url'])) {
                $receipt_url = trim((string) $rres['receipt_url']);
            }
        }
    }
}

$reviews_table_exists = false;
$reviews_has_order_item = false;
$reviews_has_deleted_at = false;
$reviews_has_review_scope = false;

$table_check = $conn->query("SHOW TABLES LIKE 'reviews'");
if ($table_check && $table_check->num_rows > 0) {
    $reviews_table_exists = true;
}
if ($table_check) {
    $table_check->close();
}

if ($reviews_table_exists) {
    $column_result = $conn->query("SHOW COLUMNS FROM reviews");
    if ($column_result) {
        while ($column = $column_result->fetch_assoc()) {
            $field = (string) ($column['Field'] ?? '');
            if ($field === 'order_item_id') {
                $reviews_has_order_item = true;
            }
            if ($field === 'deleted_at') {
                $reviews_has_deleted_at = true;
            }
            if ($field === 'review_scope') {
                $reviews_has_review_scope = true;
            }
        }
        $column_result->close();
    }
}

$can_offer_review_actions = $reviews_table_exists && $reviews_has_order_item;
$reviewed_order_item_ids = [];

if ($can_offer_review_actions) {
    foreach ($order_items as $item) {
        $order_item_id = (int) ($item['id'] ?? 0);
        if ($order_item_id <= 0) {
            continue;
        }

        $where = 'customer_id = ? AND order_item_id = ?';
        if ($reviews_has_deleted_at) {
            $where .= ' AND deleted_at IS NULL';
        }
        if ($reviews_has_review_scope) {
            $where .= " AND review_scope = 'product'";
        }

        $review_stmt = $conn->prepare('SELECT id FROM reviews WHERE ' . $where . ' LIMIT 1');
        $review_stmt->bind_param('ii', $customer_id, $order_item_id);
        $review_stmt->execute();
        $existing_review = $review_stmt->get_result()->fetch_assoc();
        $review_stmt->close();

        if ($existing_review) {
            $reviewed_order_item_ids[$order_item_id] = true;
        }
    }
}

$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['unit_price'] * $item['quantity'];
}

$tax = $subtotal * 0.12;
$shipping = 200;
$total = $subtotal + $tax + $shipping;
$customerPhone = trim((string) ($order['phone'] ?? ''));
$displayPhone = $customerPhone !== '' ? $customerPhone : 'Not provided';

$page_title = 'Order Confirmation - Cavite Auto Supplies';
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
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .success-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-bottom: 30px;
        }

        .success-card.warning {
            border: 1px solid #facc15;
            background: #fffbeb;
        }

        .success-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 40px;
            animation: scaleIn 0.5s ease-out;
        }

        .success-card.warning .success-icon {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        @keyframes scaleIn {
            from {
                transform: scale(0);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }

        .success-message {
            font-size: 24px;
            font-weight: 700;
            color: #10b981;
            margin-bottom: 10px;
        }

        .success-card.warning .success-message {
            color: #b45309;
        }

        .success-text {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .order-references {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 10px;
        }

        .reference-box {
            text-align: left;
        }

        .reference-label {
            font-size: 12px;
            color: #999;
            font-weight: 600;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        .reference-value {
            font-size: 16px;
            font-weight: 700;
            color: #333;
            word-break: break-all;
        }

        .order-details {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
        }

        .order-details-title {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .order-items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .order-items-table th {
            background: #f9f9f9;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 12px;
            color: #666;
            border-bottom: 1px solid #e0e0e0;
        }

        .order-items-table td {
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
            font-size: 13px;
        }

        .order-items-table td:last-child {
            text-align: right;
        }

        .totals-section {
            border-top: 2px solid #e0e0e0;
            padding-top: 15px;
        }

        .total-row {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .total-row .label {
            flex: 1;
            text-align: left;
            margin-right: 20px;
        }

        .total-row .value {
            width: 100px;
            text-align: right;
        }

        .total-row.grand {
            font-size: 16px;
            font-weight: 700;
            color: #1a3a5c;
            border-top: 1px solid #e0e0e0;
            padding-top: 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-box {
            background: #f9f9f9;
            padding: 15px;
            border-radius: 8px;
        }

        .info-label {
            font-size: 12px;
            font-weight: 600;
            color: #999;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .info-value {
            font-size: 13px;
            color: #333;
            line-height: 1.5;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: #fef3c7;
            color: #b45309;
        }

        .status-confirmed {
            background: #d1fae5;
            color: #047857;
        }

        .status-for_confirmation,
        .status-ready_for_pickup {
            background: #d1fae5;
            color: #047857;
        }

        .status-completed {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-paid {
            background: #d1fae5;
            color: #047857;
        }

        .status-refunded {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-awaiting_payment {
            background: #ffedd5;
            color: #9a3412;
        }

        .status-processing {
            background: #ede9fe;
            color: #5b21b6;
        }

        .status-cancelled,
        .status-failed,
        .status-expired {
            background: #fee2e2;
            color: #b91c1c;
        }

        .review-status-note {
            font-size: 12px;
            color: #64748b;
            margin-top: 4px;
        }

        .review-pill {
            display: inline-block;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 700;
        }

        .review-pill.success {
            background: #dcfce7;
            color: #166534;
        }

        .review-pill.info {
            background: #dbeafe;
            color: #1e40af;
        }

        .review-pill.wait {
            background: #f1f5f9;
            color: #475569;
        }

        .review-now-btn {
            border: none;
            border-radius: 6px;
            padding: 8px 10px;
            background: #0f766e;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .review-modal {
            position: fixed;
            inset: 0;
            background: rgba(2, 6, 23, 0.55);
            z-index: 9998;
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .review-modal.show {
            display: flex;
        }

        .review-modal-card {
            width: 100%;
            max-width: 560px;
            background: #fff;
            border-radius: 12px;
            padding: 18px;
            position: relative;
            box-shadow: 0 20px 44px rgba(2, 6, 23, 0.28);
        }

        .review-modal-close {
            position: absolute;
            top: 8px;
            right: 10px;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 24px;
            cursor: pointer;
            line-height: 1;
        }

        .review-form-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
            margin-top: 10px;
        }

        .review-form-grid label {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
        }

        .review-form-grid select,
        .review-form-grid textarea {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px;
            font-size: 13px;
        }

        .review-submit-btn {
            border: none;
            border-radius: 8px;
            padding: 10px 12px;
            background: #1d4ed8;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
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

        .next-steps {
            background: #e8f5e9;
            border-left: 4px solid #10b981;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .next-steps-title {
            font-weight: 600;
            color: #1b5e20;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .next-steps-list {
            list-style: none;
            font-size: 13px;
            color: #2e7d32;
        }

        .next-steps-list li {
            margin-bottom: 6px;
            padding-left: 20px;
            position: relative;
        }

        .next-steps-list li:before {
            content: '✓';
            position: absolute;
            left: 0;
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .order-references {
                grid-template-columns: 1fr;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>

    <div class="container">
        <div class="success-card<?php echo $awaiting_payment ? ' warning' : ''; ?>">
            <div class="success-icon">
                <i class="fas <?php echo $awaiting_payment ? 'fa-hourglass-half' : 'fa-check'; ?>"></i>
            </div>
            <div class="success-message">
                <?php echo $awaiting_payment ? 'Complete Payment To Confirm Order' : 'Order Placed Successfully!'; ?>
            </div>
            <div class="success-text">
                <?php if ($awaiting_payment): ?>
                    Your order is saved, but it will only proceed after successful online payment.
                <?php elseif ($payment_success_hint): ?>
                    Payment was received successfully. Your order is now queued for confirmation.
                <?php else: ?>
                    Thank you for your purchase. We've received your order and will prepare it for delivery.
                <?php endif; ?>
            </div>
        </div>

        <div class="order-references">
            <div class="reference-box">
                <div class="reference-label">Order Number</div>
                <div class="reference-value">#<?php echo $order['id']; ?></div>
            </div>
            <div class="reference-box">
                <div class="reference-label">Order Date</div>
                <div class="reference-value"><?php echo date('F j, Y', strtotime($order['order_date'])); ?></div>
            </div>
        </div>

        <div class="next-steps">
            <div class="next-steps-title">
                <i class="fas fa-tasks"></i> What's Next?
            </div>
            <ul class="next-steps-list">
                <?php if ($awaiting_payment): ?>
                    <li>Click Pay Now below to complete your secure online payment</li>
                    <li>Your order status will update automatically once payment is verified</li>
                    <li>If payment fails, you can retry using the same checkout link</li>
                    <li>Estimated delivery starts after payment confirmation</li>
                <?php else: ?>
                    <li>We'll confirm your order and process it shortly</li>
                    <li>Your items will be packed and ready to ship in 24-48 hours</li>
                    <li>You'll receive a tracking number via email</li>
                    <li>Estimated delivery: 2-3 business days</li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="order-details">
            <div class="order-details-title">
                <i class="fas fa-box"></i> Order Items
            </div>

            <table class="order-items-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th style="text-align: center;">Quantity</th>
                        <th style="text-align: right;">Unit Price</th>
                        <th style="text-align: right;">Subtotal</th>
                        <th style="text-align: center;">Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order_items as $item): ?>
                        <?php
                            $orderItemId = (int) ($item['id'] ?? 0);
                            $supplyId = (int) ($item[$item_product_column] ?? 0);
                            $alreadyReviewed = isset($reviewed_order_item_ids[$orderItemId]);
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['part_name']); ?></td>
                            <td style="text-align: center;"><?php echo $item['quantity']; ?></td>
                            <td style="text-align: right;">₱<?php echo number_format($item['unit_price'], 2); ?></td>
                            <td style="text-align: right;">₱<?php echo number_format($item['unit_price'] * $item['quantity'], 2); ?></td>
                            <td style="text-align: center;">
                                <?php if (!$can_offer_review_actions): ?>
                                    <span class="review-pill wait">Unavailable</span>
                                <?php elseif ($alreadyReviewed): ?>
                                    <span class="review-pill success">Reviewed</span>
                                <?php elseif (!$order_is_completed): ?>
                                    <span class="review-pill wait">Not yet eligible</span>
                                <?php else: ?>
                                    <button
                                        type="button"
                                        class="review-now-btn js-open-order-review"
                                        data-product-name="<?php echo htmlspecialchars($item['part_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-supply-id="<?php echo $supplyId; ?>"
                                        data-order-id="<?php echo (int) $order_id; ?>"
                                        data-order-item-id="<?php echo $orderItemId; ?>">
                                        Rate this item
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (!$order_is_completed): ?>
                <div class="review-status-note">You can rate each item after the order status becomes completed.</div>
            <?php elseif (!$can_offer_review_actions): ?>
                <div class="review-status-note">Review submission is not available yet. Please run the latest database migrations.</div>
            <?php endif; ?>

            <div class="totals-section">
                <div class="total-row">
                    <span class="label">Subtotal</span>
                    <span class="value">₱<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="total-row">
                    <span class="label">Tax (12%)</span>
                    <span class="value">₱<?php echo number_format($tax, 2); ?></span>
                </div>
                <div class="total-row">
                    <span class="label">Shipping</span>
                    <span class="value">₱<?php echo number_format($shipping, 2); ?></span>
                </div>
                <div class="total-row grand">
                    <span class="label">Total Amount</span>
                    <span class="value">₱<?php echo number_format($total, 2); ?></span>
                </div>
            </div>
        </div>

        <div class="info-grid">
            <div class="order-details">
                <div class="order-details-title">
                    <i class="fas fa-user"></i> Customer Information
                </div>
                <div class="info-box">
                    <div class="info-label">Name</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['customer_name']); ?></div>
                </div>
                <div class="info-box">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['email']); ?></div>
                </div>
                <div class="info-box">
                    <div class="info-label">Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($displayPhone); ?></div>
                </div>
            </div>

            <div class="order-details">
                <div class="order-details-title">
                    <i class="fas fa-map-pin"></i> Delivery Information
                </div>
                <div class="info-box">
                    <div class="info-label">Delivery Address</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['delivery_address']); ?></div>
                </div>
                <div class="info-box">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value">
                        <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                    </div>
                </div>
                <div class="info-box">
                    <div class="info-label">Order Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo htmlspecialchars($order_status_value, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo ucwords(str_replace('_', ' ', $order_status_value)); ?>
                        </span>
                    </div>
                </div>
                <div class="info-box">
                    <div class="info-label">Payment Status</div>
                    <div class="info-value">
                        <span class="status-badge status-<?php echo htmlspecialchars($payment_status_value, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo ucwords(str_replace('_', ' ', $payment_status_value)); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="action-buttons">
            <?php if ($awaiting_payment && $payment_url !== ''): ?>
                <a href="<?php echo htmlspecialchars($payment_url); ?>" class="btn btn-primary">
                    <i class="fas fa-credit-card"></i> Pay Now
                </a>
            <?php endif; ?>
            <?php if (!empty($receipt_url)): ?>
                <a href="<?php echo htmlspecialchars($receipt_url); ?>" class="btn btn-secondary" target="_blank" rel="noopener">
                    <i class="fas fa-download"></i> Download Receipt
                </a>
            <?php endif; ?>
            <a href="customer_messages.php?order_id=<?php echo (int) $order_id; ?>&shop_id=<?php echo (int) ($order['shop_id'] ?? 0); ?>" class="btn btn-secondary">
                <i class="fas fa-comments"></i> Message Shop
            </a>
            <a href="customer_dashboard.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Back to Dashboard
            </a>
            <a href="customer_shop_products.php" class="btn btn-secondary">
                <i class="fas fa-shopping-bag"></i> Continue Shopping
            </a>
        </div>
    </div>
    </div>
</div>

<div id="orderReviewModal" class="review-modal" aria-hidden="true">
    <div class="review-modal-card">
        <button type="button" class="review-modal-close" id="closeOrderReviewModal">&times;</button>
        <h3 style="margin:0 0 10px 0; font-size:18px; color:#0f172a;">Rate This Item</h3>
        <p id="orderReviewProduct" style="margin:0 0 10px 0; font-size:13px; color:#475569;"></p>

        <form id="orderReviewForm" class="review-form-grid">
            <input type="hidden" name="supply_id" value="0">
            <input type="hidden" name="order_id" value="0">
            <input type="hidden" name="order_item_id" value="0">

            <label>
                Rating
                <select name="rating" required>
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Neutral</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Very Poor</option>
                </select>
            </label>

            <label>
                Review (optional)
                <textarea name="review_text" rows="4" maxlength="1000" placeholder="Share your experience with this item."></textarea>
            </label>

            <button type="submit" class="review-submit-btn" id="orderReviewSubmitBtn">Submit Review</button>
        </form>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('orderReviewModal');
        const closeBtn = document.getElementById('closeOrderReviewModal');
        const productLabel = document.getElementById('orderReviewProduct');
        const form = document.getElementById('orderReviewForm');
        const submitBtn = document.getElementById('orderReviewSubmitBtn');
        const createReviewEndpoint = 'api/reviews/create.php';

        if (!modal || !closeBtn || !productLabel || !form || !submitBtn) {
            return;
        }

        function openModal(data) {
            form.reset();
            form.querySelector('input[name="supply_id"]').value = String(Number(data.supplyId || 0));
            form.querySelector('input[name="order_id"]').value = String(Number(data.orderId || 0));
            form.querySelector('input[name="order_item_id"]').value = String(Number(data.orderItemId || 0));
            productLabel.textContent = (data.productName || 'Product') + ' · Order #' + Number(data.orderId || 0);
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
        }

        function closeModal() {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
        }

        async function submitReview(event) {
            event.preventDefault();

            const payload = {
                scope: 'product',
                supply_id: Number(form.querySelector('input[name="supply_id"]').value || 0),
                order_id: Number(form.querySelector('input[name="order_id"]').value || 0),
                order_item_id: Number(form.querySelector('input[name="order_item_id"]').value || 0),
                rating: Number(form.querySelector('select[name="rating"]').value || 5),
                review_text: form.querySelector('textarea[name="review_text"]').value.trim()
            };

            submitBtn.disabled = true;
            const originalText = submitBtn.textContent;
            submitBtn.textContent = 'Submitting...';

            try {
                const response = await fetch(createReviewEndpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || 'Unable to submit review.');
                }

                closeModal();
                window.location.reload();
            } catch (error) {
                alert(error.message || 'Unable to submit review.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        }

        document.querySelectorAll('.js-open-order-review').forEach((button) => {
            button.addEventListener('click', function () {
                openModal({
                    productName: this.getAttribute('data-product-name') || 'Product',
                    supplyId: this.getAttribute('data-supply-id') || 0,
                    orderId: this.getAttribute('data-order-id') || 0,
                    orderItemId: this.getAttribute('data-order-item-id') || 0
                });
            });
        });

        closeBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });
        form.addEventListener('submit', submitReview);
    })();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



