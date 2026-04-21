<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['customer_id'])) {
    $next = '/' . ltrim((string) basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'customer_bookings.php')), '/');
    $query = trim((string) ($_SERVER['QUERY_STRING'] ?? ''));
    if ($query !== '') {
        $next .= '?' . $query;
    }

    header('Location: index.php?type=customer&next=' . urlencode($next));
    exit();
}

$customer_id = $_SESSION['customer_id'];


$stmt = $conn->prepare("SELECT customer_name FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();


$bookings_stmt = $conn->prepare("
    SELECT b.*, s.shop_name, s.phone, s.email, s.location,
           svc.service_type, svc.price
    FROM bookings b
    JOIN shops s ON b.shop_id = s.id
    JOIN auto_services svc ON b.service_id = svc.id
    WHERE b.customer_id = ?
    ORDER BY b.booking_date DESC, b.booking_time DESC
");
$bookings_stmt->bind_param("i", $customer_id);
$bookings_stmt->execute();
$bookings = $bookings_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$bookings_stmt->close();

$orders_stmt = $conn->prepare("\n    SELECT o.id, o.order_number, o.order_date, o.delivery_date, o.total_amount, o.shop_id,\n           COALESCE(o.status, o.delivery_status, 'pending') AS order_status,\n           COALESCE(o.payment_status, 'pending') AS payment_status,\n           o.payment_url,\n           COALESCE(o.requires_online_payment, 1) AS requires_online_payment,\n           s.shop_name\n    FROM orders o\n    LEFT JOIN shops s ON s.id = o.shop_id\n    WHERE o.customer_id = ?\n    ORDER BY o.order_date DESC, o.id DESC\n");
$orders_stmt->bind_param("i", $customer_id);
$orders_stmt->execute();
$orders = $orders_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$orders_stmt->close();

$page_title = 'My Bookings - Cavite Auto Supplies';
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .page-header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 15px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: white;
            color: #1a3a5c;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        main {
            padding: 40px 20px;
        }

        .bookings-grid {
            display: grid;
            gap: 20px;
        }

        .booking-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: all 0.3s;
        }

        .booking-card:hover {
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .booking-card-header {
            padding: 20px;
            background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%);
            color: white;
        }

        .booking-id {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .booking-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .booking-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-confirmed {
            background: #d1fae5;
            color: #065f46;
        }

        .status-approved,
        .status-scheduled,
        .status-in_progress,
        .status-processing,
        .status-ready_for_pickup {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-for_confirmation,
        .status-awaiting_source {
            background: #ffedd5;
            color: #9a3412;
        }

        .section-title {
            color: #334155;
            font-size: 24px;
            margin-bottom: 14px;
        }

        .section-description {
            color: #64748b;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .status-cancelled,
        .status-no_show {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-completed {
            background: #c7d2fe;
            color: #3730a3;
        }

        .status-paid {
            background: #dcfce7;
            color: #166534;
        }

        .status-refunded {
            background: #e0e7ff;
            color: #3730a3;
        }

        .notif-strip {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e3a8a;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 16px;
            font-size: 13px;
            display: none;
        }

        .booking-card-body {
            padding: 20px;
        }

        .booking-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .info-item {
            border-left: 4px solid #1a3a5c;
            padding-left: 15px;
        }

        .info-label {
            font-size: 12px;
            color: #999;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 15px;
            font-weight: 600;
            color: #333;
        }

        .booking-actions {
            display: flex;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .action-btn {
            flex: 1;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            background: white;
            color: #333;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 13px;
        }

        .action-btn:hover {
            background: #f5f5f5;
            border-color: #1a3a5c;
            color: #1a3a5c;
        }

        .action-btn.primary {
            background: #1a3a5c;
            color: white;
            border-color: #1a3a5c;
        }

        .action-btn.primary:hover {
            background: #0d1f2d;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h2 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #333;
        }

        @media (max-width: 768px) {
            .booking-info {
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
            <div id="customerNotifStrip" class="notif-strip"></div>

            <div style="margin-bottom: 30px;">
                <h1 style="color: #333; font-size: 32px; margin-bottom: 10px;">Your Bookings and Orders</h1>
                <p style="color: #666;">Track every service booking and product order in one place</p>
                <div class="action-buttons">
                    <a href="customer_book_service.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Booking
                    </a>
                    <a href="customer_shop_products.php" class="btn btn-primary">
                        <i class="fas fa-shopping-cart"></i> Shop Products
                    </a>
                    <a href="customer_dashboard.php" class="btn btn-primary">
                        <i class="fas fa-home"></i> Back to Dashboard
                    </a>
                </div>
            </div>

            <h2 class="section-title">Service Bookings</h2>
            <p class="section-description">Lifecycle: Pending -> Approved/Scheduled -> In Progress -> Completed</p>

            <?php if (count($bookings) > 0): ?>
                <div class="bookings-grid">
                    <?php foreach ($bookings as $booking): 
                        $status = strtolower((string) ($booking['status'] ?? 'pending'));
                        $status_class = 'status-' . $status;
                        $status_label = ucwords(str_replace('_', ' ', $status));
                        $bookingRef = !empty($booking['booking_id']) ? (string) $booking['booking_id'] : ('BK-' . (int) $booking['id']);
                    ?>
                        <div class="booking-card">
                            <div class="booking-card-header">
                                <div class="booking-id">
                                    <i class="fas fa-ticket-alt"></i> <?php echo htmlspecialchars($bookingRef); ?>
                                </div>
                                <div class="booking-title">
                                    <?php echo htmlspecialchars($booking['service_type']); ?>
                                </div>
                                <span class="booking-status <?php echo $status_class; ?>">
                                    <?php echo $status_label; ?>
                                </span>
                            </div>

                            <div class="booking-card-body">
                                <div class="booking-info">
                                    <div class="info-item">
                                        <div class="info-label">Shop</div>
                                        <div class="info-value"><?php echo htmlspecialchars($booking['shop_name']); ?></div>
                                        <div style="font-size: 12px; color: #999; margin-top: 4px;">
                                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-calendar-alt"></i> Date & Time</div>
                                        <div class="info-value">
                                            <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #999; margin-top: 4px;">
                                            <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-coins"></i> Estimated Cost</div>
                                        <div class="info-value" style="color: #1a3a5c;">
                                            ₱<?php echo number_format((float) ($booking['estimated_cost'] ?? 0), 2); ?>
                                        </div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label"><i class="fas fa-phone"></i> Shop Contact</div>
                                        <div class="info-value" style="font-size: 14px;">
                                            <?php echo htmlspecialchars($booking['phone']); ?>
                                        </div>
                                    </div>
                                </div>

                                <?php if (!empty($booking['notes'])): ?>
                                    <div style="background: #f0f6ff; padding: 12px; border-radius: 6px; margin-bottom: 15px; border-left: 4px solid #1a3a5c;">
                                        <div style="font-weight: 600; font-size: 12px; color: #333; margin-bottom: 4px;">Notes:</div>
                                        <div style="font-size: 13px; color: #666;">
                                            <?php echo htmlspecialchars($booking['notes']); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <div class="booking-actions">
                                    <?php if (in_array($status, ['pending', 'approved', 'scheduled'], true)): ?>
                                        <button class="action-btn" onclick="cancelBooking(<?php echo (int) $booking['id']; ?>)">
                                            <i class="fas fa-ban"></i> Cancel Booking
                                        </button>
                                    <?php endif; ?>

                                    <a class="action-btn" href="customer_messages.php?booking_id=<?php echo (int) $booking['id']; ?>&shop_id=<?php echo (int) ($booking['shop_id'] ?? 0); ?>">
                                        <i class="fas fa-comments"></i> Message Shop
                                    </a>

                                    <button class="action-btn" onclick="copyToClipboard('<?php echo htmlspecialchars($booking['phone']); ?>')">
                                        <i class="fas fa-copy"></i> Copy Phone
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="fas fa-calendar-plus" style="font-size:48px;color:#94a3b8;"></i></div>
                    <h2>No bookings yet</h2>
                    <p>Start by booking a service at your favorite auto shop</p>
                    <a href="customer_book_service.php" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%); color: white; text-decoration: none; border-radius: 6px; font-weight: 600;">
                        <i class="fas fa-plus"></i> Book Now
                    </a>
                </div>
            <?php endif; ?>

            <div style="margin-top: 36px;"></div>

            <h2 class="section-title">Product Orders</h2>
            <p class="section-description">Lifecycle: Pending -> Confirmed -> Processing -> Ready for Pickup/Delivery -> Completed</p>

            <?php if (count($orders) > 0): ?>
                <div class="bookings-grid">
                    <?php foreach ($orders as $order):
                        $status = strtolower((string) ($order['order_status'] ?? 'pending'));
                        $status_class = 'status-' . $status;
                        $status_label = ucwords(str_replace('_', ' ', $status));
                        $paymentStatus = strtolower((string) ($order['payment_status'] ?? 'pending'));
                        $paymentStatusClass = 'status-' . $paymentStatus;
                        $paymentStatusLabel = ucwords(str_replace('_', ' ', $paymentStatus));
                        $requiresPayment = (int) ($order['requires_online_payment'] ?? 1) === 1;
                        $canPayOrder = $requiresPayment
                            && !in_array($status, ['cancelled', 'completed', 'refunded'], true)
                            && in_array($paymentStatus, ['pending', 'awaiting_source', 'processing', 'failed', 'expired', 'cancelled'], true)
                            && trim((string) ($order['payment_url'] ?? '')) !== '';
                        $canCancelOrder = in_array($status, ['awaiting_payment', 'for_confirmation', 'pending', 'confirmed'], true);
                    ?>
                        <div class="booking-card">
                            <div class="booking-card-header">
                                <div class="booking-id">
                                    <i class="fas fa-box"></i> <?php echo htmlspecialchars((string) ($order['order_number'] ?? ('ORD-' . (int) $order['id']))); ?>
                                </div>
                                <div class="booking-title">Product Order</div>
                                <span class="booking-status <?php echo htmlspecialchars($status_class); ?>">
                                    <?php echo htmlspecialchars($status_label); ?>
                                </span>
                            </div>

                            <div class="booking-card-body">
                                <div class="booking-info">
                                    <div class="info-item">
                                        <div class="info-label">Shop</div>
                                        <div class="info-value"><?php echo htmlspecialchars((string) ($order['shop_name'] ?? 'Assigned Shop')); ?></div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label">Order Date</div>
                                        <div class="info-value"><?php echo date('M d, Y', strtotime((string) ($order['order_date'] ?? 'now'))); ?></div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label">Expected Delivery</div>
                                        <div class="info-value"><?php echo !empty($order['delivery_date']) ? date('M d, Y', strtotime((string) $order['delivery_date'])) : 'To be scheduled'; ?></div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label">Total Amount</div>
                                        <div class="info-value" style="color: #1a3a5c;">₱<?php echo number_format((float) ($order['total_amount'] ?? 0), 2); ?></div>
                                    </div>

                                    <div class="info-item">
                                        <div class="info-label">Payment Status</div>
                                        <div class="info-value">
                                            <span class="booking-status <?php echo htmlspecialchars($paymentStatusClass); ?>">
                                                <?php echo htmlspecialchars($paymentStatusLabel); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="booking-actions">
                                    <a class="action-btn" href="customer_order_confirmation.php?order_id=<?php echo (int) $order['id']; ?>">
                                        <i class="fas fa-receipt"></i> View Details
                                    </a>

                                    <a class="action-btn" href="customer_messages.php?order_id=<?php echo (int) $order['id']; ?>&shop_id=<?php echo (int) ($order['shop_id'] ?? 0); ?>">
                                        <i class="fas fa-comments"></i> Message Shop
                                    </a>

                                    <?php if ($canPayOrder): ?>
                                        <a class="action-btn primary" href="<?php echo htmlspecialchars((string) $order['payment_url']); ?>">
                                            <i class="fas fa-credit-card"></i> Pay Now
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($canCancelOrder): ?>
                                        <button class="action-btn" onclick="cancelOrder(<?php echo (int) $order['id']; ?>)">
                                            <i class="fas fa-ban"></i> Cancel Order
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state" style="padding-top: 20px;">
                    <div class="empty-state-icon"><i class="fas fa-shopping-cart" style="font-size:48px;color:#94a3b8;"></i></div>
                    <h2>No product orders yet</h2>
                    <p>Browse shop products and checkout to create your first order</p>
                    <a href="customer_shop_products.php" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: linear-gradient(135deg, #1a3a5c 0%, #0d1f2d 100%); color: white; text-decoration: none; border-radius: 6px; font-weight: 600;">
                        <i class="fas fa-store"></i> Start Shopping
                    </a>
                </div>
            <?php endif; ?>
        </div>

    <script>
        const bookingStatusApi = 'api/booking/update_status.php';
        const orderStatusApi = 'api/orders/update_status.php';
        const customerNotifPollApi = 'api/notifications/customer_poll.php';
        const customerNotifMarkReadApi = 'api/notifications/customer_mark_read.php';
        const csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;
        let latestCustomerNotifId = 0;

        async function cancelBooking(bookingId) {
            if (!confirm('Cancel this booking?')) {
                return;
            }

            try {
                const response = await fetch(bookingStatusApi, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({ booking_id: bookingId, status: 'cancelled' })
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    throw new Error(errData.message || 'Unable to cancel booking.');
                }
                const data = await response.json();
                if (!data.ok) {
                    throw new Error(data.message || 'Unable to cancel booking.');
                }

                alert('Booking cancelled.');
                window.location.reload();
            } catch (error) {
                alert(error.message || 'Unable to cancel booking.');
            }
        }

        async function cancelOrder(orderId) {
            const reason = prompt('Please provide your cancellation reason (min 5 characters):', '');
            if (reason === null) {
                return;
            }

            const trimmedReason = reason.trim();
            if (trimmedReason.length < 5) {
                alert('Cancellation reason must be at least 5 characters.');
                return;
            }

            try {
                const response = await fetch(orderStatusApi, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({
                        order_id: Number(orderId),
                        status: 'cancelled',
                        cancel_reason: trimmedReason,
                    }),
                });

                if (!response.ok) {
                    const errData = await response.json().catch(() => ({}));
                    throw new Error(errData.message || 'Unable to cancel order.');
                }

                const data = await response.json();
                if (!data.ok) {
                    throw new Error(data.message || 'Unable to cancel order.');
                }

                alert('Order cancelled successfully.');
                window.location.reload();
            } catch (error) {
                alert(error.message || 'Unable to cancel order.');
            }
        }

        async function pollCustomerNotifications() {
            try {
                const response = await fetch(`${customerNotifPollApi}?after_id=${latestCustomerNotifId}&limit=5`);
                if (!response.ok) { return; }
                const data = await response.json();
                if (!response.ok || !data.ok || !Array.isArray(data.items) || data.items.length === 0) {
                    return;
                }

                const latest = data.items[0];
                latestCustomerNotifId = Math.max(latestCustomerNotifId, Number(latest.id || 0));

                const strip = document.getElementById('customerNotifStrip');
                strip.textContent = latest.title + ': ' + latest.message;
                strip.style.display = 'block';

                fetch(customerNotifMarkReadApi, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify({ notification_id: Number(latest.id || 0) })
                }).catch(() => {});
            } catch (error) {
                // Keep polling non-blocking.
            }
        }

        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                alert('Phone number copied!');
            });
        }

        pollCustomerNotifications();
        setInterval(pollCustomerNotifications, 20000);
    </script>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>



