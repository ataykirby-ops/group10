<?php
// Extracted variables from Controller:
// $customer, $stats, $orders, $bookings, $notifications, $recommendations, $timeline

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/customer_sidebar.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <h1>Customer Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars(explode(' ', $customer['customer_name'] ?? 'Customer')[0]); ?>!</p>
        </div>

        <div class="dashboard-grid">
            <a href="#recent-orders" style="text-decoration:none; color:inherit; display:block;">
                <div class="stat-card primary">
                <div class="stat-header">
                    <span class="stat-title">Total Orders</span>
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['total_orders'] ?? 0; ?></div>
                <div class="stat-desc">All orders placed</div>
                </div>
            </a>

            <div class="stat-card success">
                <div class="stat-header">
                    <span class="stat-title">Total Spent</span>
                    <div class="stat-icon"><i class="fas fa-money-bill-wave"></i></div>
                </div>
                <div class="stat-value">PHP <?php echo number_format($stats['total_spent'] ?? 0, 2); ?></div>
                <div class="stat-desc">Total amount spent</div>
            </div>

            <div class="stat-card info">
                <div class="stat-header">
                    <span class="stat-title">Active Bookings</span>
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['active_bookings'] ?? 0; ?></div>
                <div class="stat-desc">Upcoming and in-progress</div>
            </div>

            <div class="stat-card warning">
                <div class="stat-header">
                    <span class="stat-title">Services Done</span>
                    <div class="stat-icon"><i class="fas fa-wrench"></i></div>
                </div>
                <div class="stat-value"><?php echo $stats['completed_services'] ?? 0; ?></div>
                <div class="stat-desc">Completed services</div>
            </div>
        </div>

        <h2 id="recent-orders" class="section-title"><i class="fas fa-receipt" style="color:#1a3a5c;"></i> Recent Orders</h2>
        <div class="card-section">
            <?php if (!empty($orders)): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo htmlspecialchars((string) ($order['id'] ?? '')); ?></td>
                                <td><?php echo date('M d, Y', strtotime((string) ($order['order_date'] ?? 'now'))); ?></td>
                                <td><?php echo (int) ($order['item_count'] ?? 0); ?> items</td>
                                <td>PHP <?php echo number_format((float) ($order['total_amount'] ?? 0), 2); ?></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower((string) ($order['status'] ?? 'pending')); ?>">
                                        <?php echo ucfirst((string) ($order['status'] ?? 'pending')); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <p><i class="fas fa-inbox"></i> No orders yet</p>
                </div>
            <?php endif; ?>
        </div>

        <h2 class="section-title"><i class="fas fa-star" style="color:#d97706;"></i> Recommended for You</h2>
        <div class="grid-recommendations">
            <?php if (!empty($recommendations['products'])): ?>
                <?php foreach ($recommendations['products'] as $item): ?>
                    <div class="product-card-small">
                        <div class="product-icon"><i class="fas fa-box"></i></div>
                        <h4><?php echo htmlspecialchars(substr((string) ($item['part_name'] ?? 'Product'), 0, 30)); ?></h4>
                        <p class="product-price">PHP <?php echo number_format((float) ($item['unit_price'] ?? 0), 2); ?></p>
                        <a href="<?php echo base_url('customer_shop_products.php?id=' . urlencode((string) ($item['id'] ?? ''))); ?>" class="btn-secondary">View</a>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>Browse products to get personalized recommendations</p>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($notifications)): ?>
            <h2 class="section-title"><i class="fas fa-bell" style="color:#1a3a5c;"></i> Notifications</h2>
            <div class="card-section">
                <?php foreach (array_slice($notifications, 0, 5) as $notif): ?>
                    <?php
                    $notifType = $notif['event_type'] ?? 'info';
                    $notifIcons = [
                        'order' => '<i class="fas fa-shopping-cart"></i>',
                        'booking' => '<i class="fas fa-calendar-alt"></i>',
                        'promo' => '<i class="fas fa-gift"></i>',
                        'system' => '<i class="fas fa-cog"></i>',
                    ];
                    ?>
                    <div class="notification-item <?php echo empty($notif['is_read']) ? 'unread' : ''; ?>">
                        <div class="notif-icon"><?php echo $notifIcons[$notifType] ?? '<i class="fas fa-info-circle"></i>'; ?></div>
                        <div class="notif-body">
                            <p class="notif-message"><?php echo htmlspecialchars((string) ($notif['message'] ?? '')); ?></p>
                            <span class="notif-time"><?php echo date('M d, g:i A', strtotime((string) ($notif['created_at'] ?? 'now'))); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <h2 class="section-title"><i class="fas fa-calendar-check" style="color:#1a3a5c;"></i> My Bookings</h2>
        <div class="card-section">
            <?php if (!empty($bookings)): ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Shop</th>
                            <th>Date</th>
                            <th>Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string) ($booking['service_type'] ?? 'Service')); ?></td>
                                <td><?php echo htmlspecialchars((string) ($booking['shop_name'] ?? 'Not assigned')); ?></td>
                                <td><?php echo date('M d, Y', strtotime((string) ($booking['booking_date'] ?? $booking['created_at'] ?? 'now'))); ?></td>
                                <td>PHP <?php echo number_format((float) ($booking['price'] ?? 0), 2); ?></td>
                                <td>
                                    <span class="status-badge <?php echo strtolower((string) ($booking['status'] ?? 'pending')); ?>">
                                        <?php echo ucfirst((string) ($booking['status'] ?? 'pending')); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="actions-row">
                    <a href="<?php echo base_url('customer_bookings.php'); ?>" class="btn-secondary">View All Bookings</a>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <p><i class="fas fa-calendar-alt"></i> No bookings yet. <a href="<?php echo base_url('customer_book_service.php'); ?>">Book a service</a></p>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($timeline)): ?>
            <h2 class="section-title"><i class="fas fa-stream" style="color:#1a3a5c;"></i> Activity Timeline</h2>
            <div class="card-section">
                <div class="timeline">
                    <?php foreach (array_slice($timeline, 0, 8) as $event): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <strong><?php echo htmlspecialchars((string) ($event['activity_type'] ?? '')); ?></strong>
                                <p><?php echo htmlspecialchars((string) ($event['description'] ?? '')); ?></p>
                                <span class="timeline-time"><?php echo date('M d, g:i A', strtotime((string) ($event['created_at'] ?? 'now'))); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <h2 class="section-title"><i class="fas fa-store" style="color:#1a3a5c;"></i> Find Trusted Auto Shops</h2>
        <div class="card-section shop-cta">
            <p>Search and filter trusted automotive shops in Cavite by location, rating, and service type.</p>
            <a href="<?php echo base_url('customer_shops_search.php'); ?>" class="btn-secondary">Explore Shops</a>
        </div>

        <h2 class="section-title"><i class="fas fa-user" style="color:#1a3a5c;"></i> Personal Information</h2>
        <div class="card-section profile-card">
            <div class="profile-grid">
                <div class="profile-row">
                    <span class="profile-label">Full Name</span>
                    <span class="profile-value"><?php echo htmlspecialchars((string) ($customer['customer_name'] ?? '')); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Email</span>
                    <span class="profile-value"><?php echo htmlspecialchars((string) ($customer['email'] ?? '')); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Phone</span>
                    <span class="profile-value"><?php echo htmlspecialchars((string) ($customer['phone'] ?? 'Not set')); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Address</span>
                    <span class="profile-value"><?php echo htmlspecialchars((string) ($customer['address'] ?? 'Not set')); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">City</span>
                    <span class="profile-value"><?php echo htmlspecialchars((string) ($customer['city'] ?? 'Not set')); ?></span>
                </div>
                <div class="profile-row">
                    <span class="profile-label">Vehicle</span>
                    <span class="profile-value"><?php echo htmlspecialchars((string) ($customer['vehicle_info'] ?? 'Not set')); ?></span>
                </div>
            </div>
            <div class="profile-actions">
                <a href="<?php echo base_url('customer_edit_profile.php'); ?>" class="btn-secondary">Edit Profile</a>
            </div>
        </div>
    </div>
</div>

<style>
    .dashboard-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        padding: 20px;
        border-radius: 8px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: all 0.3s;
    }

    .stat-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.15);
    }

    .stat-card.primary {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .stat-card.success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }

    .stat-card.info {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        color: white;
    }

    .stat-card.warning {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
    }

    .stat-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
    }

    .stat-title {
        font-weight: 600;
        font-size: 14px;
    }

    .stat-icon {
        font-size: 24px;
        opacity: 0.9;
    }

    .stat-value {
        font-size: 28px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .stat-desc {
        font-size: 12px;
        opacity: 0.9;
    }

    .section-title {
        font-size: 18px;
        font-weight: 600;
        margin: 30px 0 15px;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .card-section {
        background: white;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        margin-bottom: 30px;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        background: #f3f4f6;
        padding: 12px;
        text-align: left;
        font-weight: 600;
        color: #374151;
        border-bottom: 2px solid #e5e7eb;
        font-size: 13px;
    }

    .data-table td {
        padding: 12px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 13px;
    }

    .data-table tr:hover {
        background: #f9fafb;
    }

    .status-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }

    .status-badge.pending {
        background: #fef08a;
        color: #b45309;
    }

    .status-badge.completed,
    .status-badge.confirmed {
        background: #d1fae5;
        color: #065f46;
    }

    .status-badge.cancelled {
        background: #fee2e2;
        color: #991b1b;
    }

    .status-badge.approved {
        background: #dbeafe;
        color: #1e40af;
    }

    .status-badge.scheduled {
        background: #e0e7ff;
        color: #4338ca;
    }

    .status-badge.in_progress,
    .status-badge.processing {
        background: #fef3c7;
        color: #92400e;
    }

    .grid-recommendations {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 15px;
        margin-bottom: 30px;
    }

    .product-card-small {
        background: white;
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 15px;
        text-align: center;
        transition: all 0.3s;
    }

    .product-card-small:hover {
        border-color: #667eea;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        transform: translateY(-4px);
    }

    .product-icon {
        font-size: 32px;
        margin-bottom: 10px;
    }

    .product-card-small h4 {
        font-size: 13px;
        color: #333;
        margin-bottom: 8px;
        font-weight: 600;
    }

    .product-price {
        font-size: 16px;
        color: #667eea;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .btn-secondary {
        display: inline-block;
        padding: 6px 12px;
        background: #667eea;
        color: white;
        text-decoration: none;
        border-radius: 4px;
        font-size: 12px;
        transition: all 0.3s;
    }

    .btn-secondary:hover {
        background: #764ba2;
    }

    .empty-state {
        text-align: center;
        padding: 40px 20px;
        color: #9ca3af;
    }

    .notification-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 12px 0;
        border-bottom: 1px solid #f3f4f6;
    }

    .notification-item:last-child {
        border-bottom: none;
    }

    .notification-item.unread {
        background: #eff6ff;
        margin: 0 -20px;
        padding: 12px 20px;
    }

    .notif-icon {
        font-size: 20px;
        flex-shrink: 0;
    }

    .notif-message {
        margin: 0 0 4px;
        font-size: 14px;
        color: #333;
    }

    .notif-time {
        font-size: 12px;
        color: #9ca3af;
    }

    .timeline {
        position: relative;
        padding-left: 24px;
    }

    .timeline::before {
        content: '';
        position: absolute;
        left: 8px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e5e7eb;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 20px;
    }

    .timeline-dot {
        position: absolute;
        left: -20px;
        top: 4px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #667eea;
        border: 2px solid #fff;
        box-shadow: 0 0 0 2px #667eea;
    }

    .timeline-content {
        padding-left: 8px;
    }

    .timeline-content strong {
        font-size: 13px;
        color: #374151;
        text-transform: capitalize;
    }

    .timeline-content p {
        font-size: 13px;
        color: #6b7280;
        margin: 4px 0;
    }

    .timeline-time {
        font-size: 11px;
        color: #9ca3af;
    }

    .shop-cta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
    }

    .shop-cta p {
        margin: 0;
        color: #4b5563;
        flex: 1 1 320px;
    }

    .profile-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px 20px;
    }

    .profile-row {
        display: flex;
        flex-direction: column;
        gap: 4px;
        padding: 12px 0;
        border-bottom: 1px solid #f3f4f6;
    }

    .profile-label {
        font-size: 12px;
        font-weight: 700;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .profile-value {
        font-size: 14px;
        color: #111827;
    }

    .profile-actions {
        margin-top: 16px;
        text-align: right;
    }

    .actions-row {
        text-align: right;
        margin-top: 10px;
    }
</style>

</body>
</html>
