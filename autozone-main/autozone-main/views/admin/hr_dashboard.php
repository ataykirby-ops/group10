<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-user-tie" style="color:#1a3a5c;"></i> HR Dashboard</h1>
        </div>

        <?php $hrCounts = $hr_snapshot['counts'] ?? []; ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); gap:14px; margin-bottom:20px;">
            <div class="card" style="padding:16px; border-left:4px solid #d97706;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Queued Work</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($hrCounts['queued'] ?? 0); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #2563eb;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Active Assignments</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($hrCounts['active'] ?? 0); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #16a34a;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Completed Work</div>
                <div style="font-size:24px; font-weight:700;"><?php echo (int) ($hrCounts['completed'] ?? 0); ?></div>
            </div>
        </div>

        <div class="action-grid">
            <a href="<?php echo base_url('admin/hr/employees'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-users"></i></span>
                <span class="quick-action-text">Employee Directory</span>
            </a>
            <a href="<?php echo base_url('admin/hr/leaves'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-calendar-times"></i></span>
                <span class="quick-action-text">Leave Requests</span>
            </a>
            <a href="<?php echo base_url('admin/hr/attendance'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-user-clock"></i></span>
                <span class="quick-action-text">Attendance and Geofence</span>
            </a>
            <a href="<?php echo base_url('admin/hr/payroll'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-wallet"></i></span>
                <span class="quick-action-text">Payroll Periods</span>
            </a>
        </div>

        <div class="card" style="margin-top:20px; padding:18px;">
            <h3 style="margin-top:0; margin-bottom:12px;">Recent Work Assignments</h3>
            <?php $items = $hr_snapshot['recent_items'] ?? []; ?>
            <?php if (!empty($items)): ?>
                <div style="overflow-x:auto;">
                    <table style="width:100%; border-collapse:collapse;">
                        <thead>
                            <tr>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Title</th>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Type</th>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Assigned To</th>
                                <th style="text-align:left; padding:10px; border-bottom:1px solid #e2e8f0;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $row): ?>
                                <tr>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars((string) ($row['title'] ?? 'Work item')); ?></td>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars((string) ($row['work_type'] ?? '-')); ?></td>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars(trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))) ?: 'Unassigned'); ?></td>
                                    <td style="padding:10px; border-bottom:1px solid #f1f5f9;"><?php echo htmlspecialchars((string) ($row['status'] ?? '-')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color:#64748b; margin:0;">No integrated assignments yet. Orders and bookings will appear here as they enter workflow.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
