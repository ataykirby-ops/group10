<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>Invoice: <?php echo htmlspecialchars($inv['invoice_number']); ?></h1>
            <a href="<?php echo base_url('admin/accounting/invoices'); ?>" class="btn btn-secondary">← Back to Invoices</a>
        </div>

        <div class="card">
            <p><strong>Customer:</strong> <?php echo htmlspecialchars($inv['customer_name'] ?? 'Walk-in'); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($inv['status']); ?></p>
            <table class="data-table">
                <thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php while ($it = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($it['description'] ?: ($it['part_name'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars($it['quantity']); ?></td>
                            <td>₱<?php echo number_format($it['unit_price'], 2); ?></td>
                            <td>₱<?php echo number_format($it['subtotal'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <p><strong>Total: ₱<?php echo number_format($inv['total_amount'], 2); ?></strong></p>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
