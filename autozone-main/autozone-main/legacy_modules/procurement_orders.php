<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('procurement.view');
header('Location: ' . base_url('admin/procurement/orders'));
exit();

$res = $stmt->get_result();
include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Purchase Orders</h2>
    <a href="procurement_dashboard.php">← Procurement Dashboard</a>
    <h3>Create Purchase Order</h3>
    <form method="post" action="modules/procurement_actions.php">
        <input type="hidden" name="action" value="create">
        <div><label>Supplier</label>
            <select name="supplier_id" required>
                <?php
                $sstmt = execute_query('SELECT id, supplier_name FROM suppliers WHERE status = ? ORDER BY supplier_name ASC', ['active'], 's');
                $sres = $sstmt->get_result();
                while($s = $sres->fetch_assoc()) {
                    echo '<option value="'.$s['id'].'">'.htmlspecialchars($s['supplier_name']).'</option>';
                }
                ?>
            </select>
        </div>
        <div>
            <label>Items (JSON format: [{"supply_id":1,"quantity":2,"unit_price":100},...])</label>
            <textarea name="items_json" required rows="4"></textarea>
        </div>
        <?php if (function_exists('has_permission_key') && has_permission_key('procurement.manage')): ?>
            <button type="submit">Create PO</button>
        <?php else: ?>
            <button type="button" disabled class="rbac-disabled-control" title="<?php echo htmlspecialchars(rbac_permission_warning_message('procurement.manage')); ?>">Create PO</button>
            <span class="rbac-disabled-helper"><?php echo htmlspecialchars(rbac_permission_warning_message('procurement.manage')); ?></span>
        <?php endif; ?>
    </form>

    <h3>Existing Orders</h3>
    <table>
        <thead><tr><th>Order #</th><th>Supplier</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['order_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['supplier_name']); ?></td>
                    <td><?php echo htmlspecialchars(number_format($row['total_amount'],2)); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td>
                        <a href="procurement_view.php?id=<?php echo $row['id']; ?>">View</a>
                        <?php if(in_array($row['status'], ['draft','pending'])): ?>
                            <form method="post" action="modules/procurement_actions.php" style="display:inline">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <?php if (function_exists('has_permission_key') && has_permission_key('procurement.approve')): ?>
                                    <button type="submit">Approve</button>
                                <?php else: ?>
                                    <button type="button" disabled class="rbac-disabled-control" title="<?php echo htmlspecialchars(rbac_permission_warning_message('procurement.approve')); ?>">Approve</button>
                                    <span class="rbac-disabled-helper"><?php echo htmlspecialchars(rbac_permission_warning_message('procurement.approve')); ?></span>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                        <?php if($row['status'] === 'approved'): ?>
                            <form method="post" action="modules/procurement_actions.php" style="display:inline">
                                <input type="hidden" name="action" value="receive">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <?php if (function_exists('has_permission_key') && has_permission_key('procurement.manage')): ?>
                                    <button type="submit">Mark Received</button>
                                <?php else: ?>
                                    <button type="button" disabled class="rbac-disabled-control" title="<?php echo htmlspecialchars(rbac_permission_warning_message('procurement.manage')); ?>">Mark Received</button>
                                    <span class="rbac-disabled-helper"><?php echo htmlspecialchars(rbac_permission_warning_message('procurement.manage')); ?></span>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

