<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-file-invoice" style="color:#1a3a5c;"></i> Procurement Dashboard</h1>
        </div>
        <div class="action-grid">
            <a href="<?php echo base_url('admin/procurement/orders'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-file-invoice"></i></span>
                <span class="quick-action-text">Purchase Orders</span>
            </a>
            <a href="<?php echo base_url('modules/suppliers/suppliers.php'); ?>" class="quick-action-card">
                <span class="quick-action-icon"><i class="fas fa-industry"></i></span>
                <span class="quick-action-text">Suppliers</span>
            </a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
