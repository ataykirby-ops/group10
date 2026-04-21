<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('accounting.view');
$id = intval($_GET['id'] ?? 0);
header('Location: ' . base_url('admin/accounting/invoices/view') . ($id > 0 ? '?id=' . $id : ''));
exit();


$stmt = execute_query('SELECT i.*, c.customer_name FROM invoices i LEFT JOIN customers c ON i.customer_id = c.id WHERE i.id = ?', [$id], 'i');
$inv = $stmt->get_result()->fetch_assoc();
if (!$inv) {
    header('Location: invoices.php');
    exit();
}

$items_stmt = execute_query('SELECT ii.*, a.part_name FROM invoice_items ii LEFT JOIN auto_supplies a ON ii.supply_id = a.id WHERE ii.invoice_id = ?', [$id], 'i');
$items = $items_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Invoice: <?php echo htmlspecialchars($inv['invoice_number']); ?></h2>
    <p>Customer: <?php echo htmlspecialchars($inv['customer_name'] ?? 'Walk-in'); ?></p>
    <p>Status: <?php echo htmlspecialchars($inv['status']); ?></p>
    <table>
        <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Subtotal</th></tr></thead>
        <tbody>
            <?php while($it = $items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($it['description'] ?: $it['part_name']); ?></td>
                    <td><?php echo htmlspecialchars($it['quantity']); ?></td>
                    <td><?php echo htmlspecialchars(number_format($it['unit_price'],2)); ?></td>
                    <td><?php echo htmlspecialchars(number_format($it['subtotal'],2)); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <p>Total: <?php echo htmlspecialchars(number_format($inv['total_amount'],2)); ?></p>
    <a href="invoices.php">← Back</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

