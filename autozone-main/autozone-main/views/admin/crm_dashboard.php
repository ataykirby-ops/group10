<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-handshake" style="color:#1a3a5c;"></i> CRM Dashboard</h1>
        </div>

        <?php $crmTotals = $crm_snapshot['totals'] ?? []; ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:14px; margin-bottom:20px;">
            <div class="card" style="padding:16px; border-left:4px solid #1d4ed8;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Total Leads</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($crmTotals['leads'] ?? 0); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #0f766e;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Interactions (30d)</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($crmTotals['interactions_window'] ?? 0); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #7c3aed;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Orders (30d)</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($crmTotals['orders_window'] ?? 0); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #d97706;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Bookings (30d)</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($crmTotals['bookings_window'] ?? 0); ?></div>
            </div>
        </div>

        <div class="action-grid">
            <a href="<?php echo base_url('admin/crm/leads'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-funnel-dollar"></i></span>
                <span class="quick-action-text">Leads</span>
            </a>
            <a href="<?php echo base_url('admin/crm/interactions'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-comments"></i></span>
                <span class="quick-action-text">Interactions</span>
            </a>
        </div>

        <div class="card" style="margin-top:20px; padding:18px;">
            <h3 style="margin-top:0; margin-bottom:12px;">Most Active Customers (30 Days)</h3>
            <?php $frequent = $crm_snapshot['frequent_customers'] ?? []; ?>
            <?php if (!empty($frequent)): ?>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse;">
                        <thead>
                            <tr>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Customer</th>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Orders</th>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Bookings</th>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Last Activity</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($frequent as $row): ?>
                                <tr>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars((string) ($row['customer_name'] ?? 'Customer')); ?></td>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo (int) ($row['order_count'] ?? 0); ?></td>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo (int) ($row['booking_count'] ?? 0); ?></td>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars((string) ($row['latest_activity'] ?? '-')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color:#64748b; margin:0;">No CRM-linked customer activity yet.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
