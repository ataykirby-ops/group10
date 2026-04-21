<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('crm.view');
header('Location: ' . base_url('admin/crm/leads'));
exit();


$stmt = execute_query('SELECT * FROM crm_leads ORDER BY created_at DESC');
$res = $stmt->get_result();
include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Leads</h2>
    <a href="crm_dashboard.php">← CRM Dashboard</a>
    <h3>Add Lead</h3>
    <form method="post" action="modules/crm_actions.php">
        <input type="hidden" name="action" value="create">
        <div><label>Name</label><input name="name" required></div>
        <div><label>Email</label><input name="email" type="email"></div>
        <div><label>Phone</label><input name="phone"></div>
        <div><label>Source</label><input name="source"></div>
        <button
            type="submit"
            data-permission="crm.manage"
            data-permission-mode="replace"
            data-permission-message="You can view CRM leads, but you need Manage access to create leads."
        >Create</button>
    </form>

    <h3>Existing Leads</h3>
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars($row['phone']); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td>
                        <form method="post" action="modules/crm_actions.php" style="display:inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <button
                                type="submit"
                                onclick="return confirm('Delete lead?')"
                                data-permission="crm.manage"
                                data-permission-mode="replace"
                                data-permission-message="You can view CRM leads, but you need Manage access to delete leads."
                            >Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

