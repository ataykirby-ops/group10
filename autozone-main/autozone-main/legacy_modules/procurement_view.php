<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('procurement.view');
$id = intval($_GET['id'] ?? 0);
header('Location: ' . base_url('admin/procurement/orders/view') . ($id > 0 ? '?id=' . $id : ''));
exit();


$stmt = execute_query('SELECT p.*, s.supplier_name FROM purchase_orders p JOIN suppliers s ON p.supplier_id = s.id WHERE p.id = ?', [$id], 'i');
$po = $stmt->get_result()->fetch_assoc();
if (!$po) {
    header('Location: procurement_orders.php');
    exit();
}

$items_stmt = execute_query('SELECT i.*, a.part_name FROM purchase_order_items i JOIN auto_supplies a ON i.supply_id = a.id WHERE i.purchase_order_id = ?', [$id], 'i');
$items = $items_stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Purchase Order: <?php echo htmlspecialchars($po['order_number']); ?></h2>
    <p>Supplier: <?php echo htmlspecialchars($po['supplier_name']); ?></p>
    <p>Status: <?php echo htmlspecialchars($po['status']); ?></p>
    <table>
        <thead><tr><th>Part</th><th>Qty</th><th>Unit Price</th><th>Subtotal</th></tr></thead>
        <tbody>
            <?php while($it = $items->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($it['part_name']); ?></td>
                    <td><?php echo htmlspecialchars($it['quantity']); ?></td>
                    <td><?php echo htmlspecialchars(number_format($it['unit_price'],2)); ?></td>
                    <td><?php echo htmlspecialchars(number_format($it['subtotal'],2)); ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <p>Total: <?php echo htmlspecialchars(number_format($po['total_amount'],2)); ?></p>
    <a href="procurement_orders.php">← Back</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

