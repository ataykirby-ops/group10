<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-coins" style="color:#1a3a5c;"></i> Accounting Dashboard</h1>
        </div>

        <?php $totals = $accounting_snapshot['totals'] ?? []; ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:14px; margin-bottom:20px;">
            <div class="card" style="padding:16px; border-left:4px solid #2563eb;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Order Revenue (30d)</div>
                <div style="font-size:24px; font-weight:700;">₱<?php echo number_format((float) ($totals['order_revenue'] ?? 0), 2); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #0f766e;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Service Revenue (30d)</div>
                <div style="font-size:24px; font-weight:700;">₱<?php echo number_format((float) ($totals['service_revenue'] ?? 0), 2); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #dc2626;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Supply Expense (30d)</div>
                <div style="font-size:24px; font-weight:700;">₱<?php echo number_format((float) ($totals['supply_expense'] ?? 0), 2); ?></div>
            </div>
            <div class="card" style="padding:16px; border-left:4px solid #16a34a;">
                <div style="font-size:12px; color:#64748b; text-transform:uppercase;">Net (30d)</div>
                <div style="font-size:24px; font-weight:700;">₱<?php echo number_format((float) ($totals['net'] ?? 0), 2); ?></div>
            </div>
        </div>

        <div class="action-grid">
            <a href="<?php echo base_url('admin/accounting/invoices'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-file-invoice-dollar"></i></span>
                <span class="quick-action-text">Invoices</span>
            </a>
            <a href="<?php echo base_url('modules/reports/reports.php'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-chart-bar"></i></span>
                <span class="quick-action-text">Reports</span>
            </a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
