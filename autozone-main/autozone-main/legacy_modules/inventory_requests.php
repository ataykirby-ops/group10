<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_admin('inventory.view');
require_once __DIR__ . '/../config/db.php';

$stmt = execute_query('SELECT r.*, a.part_name, u.full_name as requester FROM supply_requests r JOIN auto_supplies a ON r.supply_id = a.id LEFT JOIN users u ON r.requested_by = u.id ORDER BY r.requested_at DESC');
$res = $stmt->get_result();

$page_title = 'Stock Requests';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar.php';
?>
<div class="main-content">
    <?php include __DIR__ . '/../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>Stock Requests</h1>
            <a href="inventory_dashboard.php">← Inventory Dashboard</a>
        </div>

        <div class="card" style="overflow-x: auto;">
            <table class="data-table" style="width: 100%;">
                <thead><tr><th>Part</th><th>Qty</th><th>Requested By</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while($row = $res->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['part_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['quantity']); ?></td>
                            <td><?php echo htmlspecialchars($row['requester']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td>
                                <form method="post" action="modules/inventory_actions.php" style="display:inline">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button
                                        type="submit"
                                        data-permission="inventory.approve"
                                        data-permission-mode="replace"
                                        data-permission-message="You can view stock requests, but you need Approve access to decide this request."
                                    >Approve</button>
                                </form>
                                <form method="post" action="modules/inventory_actions.php" style="display:inline">
                                    <input type="hidden" name="action" value="decline">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button
                                        type="submit"
                                        data-permission="inventory.approve"
                                        data-permission-mode="replace"
                                        data-permission-message="You can view stock requests, but you need Approve access to decide this request."
                                    >Decline</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

