<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>Purchase Order: <?php echo htmlspecialchars($po['order_number']); ?></h1>
            <a href="<?php echo base_url('admin/procurement/orders'); ?>" class="btn btn-secondary">← Back to Orders</a>
        </div>

        <div class="card">
            <p><strong>Supplier:</strong> <?php echo htmlspecialchars($po['supplier_name']); ?></p>
            <p><strong>Status:</strong> <?php echo htmlspecialchars($po['status']); ?></p>
            <table class="data-table">
                <thead><tr><th>Part</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
                <tbody>
                    <?php while ($it = $items->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($it['part_name']); ?></td>
                            <td><?php echo htmlspecialchars($it['quantity']); ?></td>
                            <td>₱<?php echo number_format($it['unit_price'], 2); ?></td>
                            <td>₱<?php echo number_format($it['subtotal'], 2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <p><strong>Total: ₱<?php echo number_format($po['total_amount'], 2); ?></strong></p>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
