<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('accounting.view');
header('Location: ' . base_url('admin/accounting/invoices'));
exit();

$res = $stmt->get_result();
include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Invoices</h2>
    <a href="accounting_dashboard.php">← Accounting Dashboard</a>
    <h3>Create Invoice</h3>
    <form method="post" action="modules/accounting_actions.php">
        <input type="hidden" name="action" value="create_invoice">
        <div><label>Customer</label>
            <select name="customer_id">
                <option value="">-- Walk-in / None --</option>
                <?php
                $cstmt = execute_query('SELECT id, customer_name FROM customers WHERE status = ? ORDER BY customer_name ASC', ['active'], 's');
                $cres = $cstmt->get_result();
                while($c = $cres->fetch_assoc()) {
                    echo '<option value="'.$c['id'].'">'.htmlspecialchars($c['customer_name']).'</option>';
                }
                ?>
            </select>
        </div>
        <div>
            <label>Items (JSON format: [{"supply_id":1,"description":"Part","quantity":2,"unit_price":100},...])</label>
            <textarea name="items_json" required rows="4"></textarea>
        </div>
        <div>
            <label>Due date</label>
            <input type="date" name="due_date">
        </div>
        <button
            type="submit"
            data-permission="accounting.manage"
            data-permission-mode="replace"
            data-permission-message="You can view invoices, but you need Manage access to create invoices."
        >Create Invoice</button>
    </form>

    <h3>Existing Invoices</h3>
    <table>
        <thead><tr><th>#</th><th>Customer</th><th>Total</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['invoice_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['customer_name'] ?? 'Walk-in'); ?></td>
                    <td><?php echo htmlspecialchars(number_format($row['total_amount'],2)); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td>
                        <a href="accounting_view.php?id=<?php echo $row['id']; ?>">View</a>
                        <?php if($row['status'] !== 'paid'): ?>
                            <form method="post" action="modules/accounting_actions.php" style="display:inline">
                                <input type="hidden" name="action" value="mark_paid">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <button
                                    type="submit"
                                    data-permission="accounting.manage"
                                    data-permission-mode="replace"
                                    data-permission-message="You can view invoices, but you need Manage access to mark invoices as paid."
                                >Mark Paid</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

