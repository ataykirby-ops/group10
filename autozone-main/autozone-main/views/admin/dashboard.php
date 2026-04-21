<?php
// Extracted variables from Controller:
// $pending_orders, $active_jobs, $low_stock, $total_revenue, $page_title
// $pending_bookings, $total_customers, $today_revenue
// $recentOrders, $recentBookings, $dssSuggestions
// $pending_review_reports, $low_rated_products, $top_rated_products

include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

  
    <div class="page-content">
        <div class="page-header">
            <h1>Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>! Here's what's happening
                today.</p>
        </div>

        <div class="dashboard-grid">
            <div class="stat-card <?php echo $pending_orders > 0 ? 'warning' : 'primary'; ?>">
                <div class="stat-header">
                    <span class="stat-title">Pending Orders</span>
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($pending_orders); ?></div>
                <div class="stat-desc">Customer orders to process</div>
            </div>

            <div class="stat-card <?php echo ($pending_bookings ?? 0) > 0 ? 'warning' : 'primary'; ?>">
                <div class="stat-header">
                    <span class="stat-title">Pending Bookings</span>
                    <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($pending_bookings ?? 0); ?></div>
                <div class="stat-desc">Service bookings to review</div>
            </div>

            <div class="stat-card <?php echo ($pending_review_reports ?? 0) > 0 ? 'danger' : 'success'; ?>">
                <div class="stat-header">
                    <span class="stat-title">Reported Reviews</span>
                    <div class="stat-icon"><i class="fas fa-flag"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($pending_review_reports ?? 0); ?></div>
                <div class="stat-desc">Pending moderation actions</div>
            </div>

            <div class="stat-card primary">
                <div class="stat-header">
                    <span class="stat-title">Today's Jobs</span>
                    <div class="stat-icon"><i class="fas fa-tools"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($active_jobs); ?></div>
                <div class="stat-desc">Scheduled services today</div>
            </div>

            <div class="stat-card <?php echo $low_stock > 0 ? 'danger' : 'success'; ?>">
                <div class="stat-header">
                    <span class="stat-title">Low Stock Alerts</span>
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($low_stock); ?></div>
                <div class="stat-desc">Items below minimum level</div>
            </div>

            <div class="stat-card success">
                <div class="stat-header">
                    <span class="stat-title">Total Revenue</span>
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="stat-value">₱<?php echo number_format($total_revenue, 0); ?></div>
                <div class="stat-desc">Combined Sales & Services</div>
            </div>

            <div class="stat-card primary">
                <div class="stat-header">
                    <span class="stat-title">Total Customers</span>
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                </div>
                <div class="stat-value"><?php echo number_format($total_customers ?? 0); ?></div>
                <div class="stat-desc">Active registered customers</div>
            </div>
        </div>

        <?php if (!empty($dssSuggestions)): ?>
        <div class="card" style="margin-top: 30px;">
            <h2 class="section-title" style="margin-top: 0;"><i class="fas fa-brain"></i> Smart Suggestions (DSS)</h2>
            <ul style="list-style: none; padding: 0;">
                <?php foreach ($dssSuggestions as $suggestion): ?>
                    <?php
                        $icon = 'fas fa-info-circle';
                        $color = '#17a2b8';
                        if ($suggestion['severity'] === 'critical') { $icon = 'fas fa-exclamation-circle'; $color = '#dc3545'; }
                        elseif ($suggestion['severity'] === 'warning') { $icon = 'fas fa-exclamation-triangle'; $color = '#ffc107'; }
                    ?>
                    <li style="padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center;">
                        <i class="<?php echo $icon; ?>" style="margin-right: 10px; color: <?php echo $color; ?>;"></i>
                        <span><?php echo htmlspecialchars($suggestion['message']); ?></span>
                        <?php if (!empty($suggestion['action_url'])): ?>
                            <a href="<?php echo base_url($suggestion['action_url']); ?>" style="margin-left: auto; text-decoration: none; color: #1a3a5c; font-weight: 600;">
                                View →
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <div class="card" style="margin-top: 30px;">
            <h2 class="section-title" style="margin-top: 0;"><i class="fas fa-star"></i> Product Rating Intelligence</h2>

            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px;">
                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h3 style="margin:0; font-size:15px;">Low Rated Products</h3>
                        <a href="<?php echo base_url('admin/reviews/moderation'); ?>" style="font-size:12px; color:#1a3a5c; text-decoration:none; font-weight:600;">Moderation Queue →</a>
                    </div>
                    <?php $lowRatedProducts = $low_rated_products ?? []; ?>
                    <?php if (!empty($lowRatedProducts)): ?>
                        <table style="width:100%; border-collapse: collapse; font-size:0.9em;">
                            <thead>
                                <tr style="text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:8px;">Product</th>
                                    <th style="padding:8px;">Rating</th>
                                    <th style="padding:8px;">Reviews</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lowRatedProducts as $product): ?>
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:8px;"><?php echo htmlspecialchars((string) ($product['part_name'] ?? 'Unknown product')); ?></td>
                                        <td style="padding:8px;"><?php echo number_format((float) ($product['avg_rating'] ?? 0), 1); ?>/5</td>
                                        <td style="padding:8px;"><?php echo number_format((int) ($product['total_reviews'] ?? 0)); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="color:#64748b; margin:0; font-size:13px;">No low-rated product warnings right now.</p>
                    <?php endif; ?>
                </div>

                <div>
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <h3 style="margin:0; font-size:15px;">Top Rated Products</h3>
                        <a href="<?php echo base_url('modules/dss/dss.php'); ?>" style="font-size:12px; color:#1a3a5c; text-decoration:none; font-weight:600;">DSS Insights →</a>
                    </div>
                    <?php $topRatedProducts = $top_rated_products ?? []; ?>
                    <?php if (!empty($topRatedProducts)): ?>
                        <table style="width:100%; border-collapse: collapse; font-size:0.9em;">
                            <thead>
                                <tr style="text-align:left; border-bottom:1px solid #e2e8f0;">
                                    <th style="padding:8px;">Product</th>
                                    <th style="padding:8px;">Rating</th>
                                    <th style="padding:8px;">Band</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($topRatedProducts as $product): ?>
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:8px;"><?php echo htmlspecialchars((string) ($product['part_name'] ?? 'Unknown product')); ?></td>
                                        <td style="padding:8px;"><?php echo number_format((float) ($product['avg_rating'] ?? 0), 1); ?>/5</td>
                                        <td style="padding:8px;"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', (string) ($product['dss_band'] ?? 'neutral')))); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php else: ?>
                        <p style="color:#64748b; margin:0; font-size:13px;">Product rating scores will appear after customer reviews are collected.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <h2 class="section-title"><i class="fas fa-bolt" style="color:#1a3a5c;"></i> Quick Actions</h2>
        <div class="action-grid">
            <a href="modules/orders/orders.php?action=list" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-clipboard-list"></i></span>
                <span class="quick-action-text">Manage Orders</span>
            </a>
            <a href="modules/supplies/supplies.php" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-boxes"></i></span>
                <span class="quick-action-text">Manage Inventory</span>
            </a>
            <a href="modules/service_history/service_history.php?action=list" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-wrench"></i></span>
                <span class="quick-action-text">Service History</span>
            </a>
            <a href="modules/customers/customers.php" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-users"></i></span>
                <span class="quick-action-text">Customer DB</span>
            </a>
            <a href="modules/dss/dss.php" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-brain"></i></span>
                <span class="quick-action-text">DSS Insights</span>
            </a>
            <a href="<?php echo base_url('admin/reviews/moderation'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-flag"></i></span>
                <span class="quick-action-text">Review Moderation</span>
            </a>
        </div>

        <!-- Recent Orders & Bookings Side by Side -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 30px;">
            <div class="card">
                <h2 class="section-title" style="margin-top: 0;"><i class="fas fa-shopping-cart"></i> Recent Orders</h2>
                <?php if (!empty($recentOrders)): ?>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.9em;">
                    <thead>
                        <tr style="border-bottom: 2px solid #eee; text-align: left;">
                            <th style="padding: 8px;">Order #</th>
                            <th style="padding: 8px;">Customer</th>
                            <th style="padding: 8px;">Amount</th>
                            <th style="padding: 8px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $ro): ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 8px;"><?php echo htmlspecialchars($ro['order_number'] ?? ('#' . $ro['id'])); ?></td>
                            <td style="padding: 8px;"><?php echo htmlspecialchars($ro['customer_name'] ?? 'N/A'); ?></td>
                            <td style="padding: 8px;">₱<?php echo number_format((float)($ro['total_amount'] ?? 0), 2); ?></td>
                            <td style="padding: 8px;">
                                <?php
                                    $st = strtolower($ro['status'] ?? 'pending');
                                    $badge = 'background: #6c757d; color: white;';
                                    if ($st === 'pending') $badge = 'background: #ffc107; color: #333;';
                                    elseif ($st === 'confirmed' || $st === 'processing') $badge = 'background: #17a2b8; color: white;';
                                    elseif ($st === 'completed') $badge = 'background: #28a745; color: white;';
                                    elseif ($st === 'cancelled') $badge = 'background: #dc3545; color: white;';
                                ?>
                                <span style="padding: 3px 8px; border-radius: 12px; font-size: 0.8em; <?php echo $badge; ?>"><?php echo ucfirst($st); ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color: #999;">No recent orders.</p>
                <?php endif; ?>
                <div style="text-align: right; margin-top: 10px;">
                    <a href="<?php echo base_url('modules/orders/orders.php'); ?>" style="color: #1a3a5c; font-weight: 600; text-decoration: none;">View All Orders →</a>
                </div>
            </div>

            <div class="card">
                <h2 class="section-title" style="margin-top: 0;"><i class="fas fa-calendar-alt"></i> Recent Bookings</h2>
                <?php if (!empty($recentBookings)): ?>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.9em;">
                    <thead>
                        <tr style="border-bottom: 2px solid #eee; text-align: left;">
                            <th style="padding: 8px;">Date</th>
                            <th style="padding: 8px;">Customer</th>
                            <th style="padding: 8px;">Service</th>
                            <th style="padding: 8px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBookings as $rb): ?>
                        <tr style="border-bottom: 1px solid #f0f0f0;">
                            <td style="padding: 8px;"><?php echo htmlspecialchars($rb['booking_date'] ?? ''); ?></td>
                            <td style="padding: 8px;"><?php echo htmlspecialchars($rb['customer_name'] ?? 'N/A'); ?></td>
                            <td style="padding: 8px;"><?php echo htmlspecialchars($rb['service_type'] ?? 'N/A'); ?></td>
                            <td style="padding: 8px;">
                                <?php
                                    $bst = strtolower($rb['status'] ?? 'pending');
                                    $bbadge = 'background: #6c757d; color: white;';
                                    if ($bst === 'pending') $bbadge = 'background: #ffc107; color: #333;';
                                    elseif ($bst === 'approved' || $bst === 'scheduled') $bbadge = 'background: #17a2b8; color: white;';
                                    elseif ($bst === 'in_progress') $bbadge = 'background: #007bff; color: white;';
                                    elseif ($bst === 'completed') $bbadge = 'background: #28a745; color: white;';
                                    elseif ($bst === 'cancelled') $bbadge = 'background: #dc3545; color: white;';
                                ?>
                                <span style="padding: 3px 8px; border-radius: 12px; font-size: 0.8em; <?php echo $bbadge; ?>"><?php echo ucfirst(str_replace('_', ' ', $bst)); ?></span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <p style="color: #999;">No recent bookings.</p>
                <?php endif; ?>
                <div style="text-align: right; margin-top: 10px;">
                    <a href="<?php echo base_url('modules/service_history/service_history.php'); ?>" style="color: #1a3a5c; font-weight: 600; text-decoration: none;">View All →</a>
                </div>
            </div>
        </div>

        <?php if ($low_stock > 0 || $pending_orders > 0 || ($pending_bookings ?? 0) > 0): ?>
            <div class="card" style="margin-top: 30px;">
                <h2 class="section-title" style="margin-top: 0; color: #dc3545;"><i class="fas fa-bell"></i> Action Required
                </h2>
                <ul style="list-style: none; padding: 0;">
                    <?php if ($low_stock > 0): ?>
                        <li
                            style="padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center; color: #dc3545;">
                            <i class="fas fa-exclamation-circle" style="margin-right: 10px;"></i>
                            <strong><?php echo $low_stock; ?> items</strong> are low on stock.
                            <a href="modules/supplies/supplies.php"
                                style="margin-left: auto; text-decoration: none; color: #1a3a5c; font-weight: 600;">Restock Now
                                →</a>
                        </li>
                    <?php endif; ?>

                    <?php if ($pending_orders > 0): ?>
                        <li
                            style="padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center; color: #ffc107;">
                            <i class="fas fa-clock" style="margin-right: 10px;"></i>
                            <strong><?php echo $pending_orders; ?> new orders</strong> are pending approval.
                            <a href="modules/orders/orders.php"
                                style="margin-left: auto; text-decoration: none; color: #1a3a5c; font-weight: 600;">Review
                                Orders →</a>
                        </li>
                    <?php endif; ?>

                    <?php if (($pending_bookings ?? 0) > 0): ?>
                        <li
                            style="padding: 10px; border-bottom: 1px solid #eee; display: flex; align-items: center; color: #17a2b8;">
                            <i class="fas fa-calendar-exclamation" style="margin-right: 10px;"></i>
                            <strong><?php echo $pending_bookings; ?> bookings</strong> need approval.
                            <a href="modules/service_history/service_history.php"
                                style="margin-left: auto; text-decoration: none; color: #1a3a5c; font-weight: 600;">Review
                                Bookings →</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>