<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('hr.view');
header('Location: ' . base_url('admin/hr/leaves'));
exit();

$res = $stmt->get_result();
include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Leave Requests</h2>
    <a href="hr_dashboard.php">← HR Dashboard</a>
    <table>
        <thead><tr><th>Employee</th><th>Type</th><th>Range</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['leave_type']); ?></td>
                    <td><?php echo htmlspecialchars($row['start_date'] . ' to ' . $row['end_date']); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td>
                        <form method="post" action="modules/hr_actions.php" style="display:inline">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <button
                                type="submit"
                                data-permission="hr.approve"
                                data-permission-mode="replace"
                                data-permission-message="You can view leave requests, but you need Approve access to decide this request."
                            >Approve</button>
                        </form>
                        <form method="post" action="modules/hr_actions.php" style="display:inline">
                            <input type="hidden" name="action" value="decline">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <button
                                type="submit"
                                data-permission="hr.approve"
                                data-permission-mode="replace"
                                data-permission-message="You can view leave requests, but you need Approve access to decide this request."
                            >Decline</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>

