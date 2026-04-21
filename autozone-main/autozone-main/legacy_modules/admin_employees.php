<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_manager_or_above('hr.view');
header('Location: ' . base_url('admin/hr/employees'));
exit();

$res = $stmt->get_result();

include __DIR__ . '/../includes/header.php';
?>
<div class="container">
    <h2>Employees</h2>
    <a href="admin_dashboard.php">← Back to Dashboard</a>
    <h3>Add Employee</h3>
    <form method="post" action="modules/admin_employee_actions.php">
        <input type="hidden" name="action" value="create">
        <div><label>First name</label><input name="first_name" required></div>
        <div><label>Last name</label><input name="last_name" required></div>
        <div><label>Email</label><input name="email" type="email" required></div>
        <div><label>Job title</label><input name="job_title"></div>
        <div><label>Role</label>
            <select name="role">
                <option value="staff">Staff</option>
                <option value="technician">Technician</option>
                <option value="manager">Manager</option>
            </select>
        </div>
        <div><label>Password</label><input name="password" type="password" required></div>
        <button
            type="submit"
            data-permission="hr.manage"
            data-permission-mode="replace"
            data-permission-message="You can view employees, but you need Manage access to create employee accounts."
        >Create</button>
    </form>

    <h3>Existing Employees</h3>
    <table>
        <thead><tr><th>Name</th><th>Email</th><th>Job</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
            <?php while($row = $res->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars($row['job_title']); ?></td>
                    <td><?php echo htmlspecialchars($row['role']); ?></td>
                    <td><?php echo htmlspecialchars($row['status']); ?></td>
                    <td>
                        <form method="post" action="modules/admin_employee_actions.php" style="display:inline">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="employee_id" value="<?php echo $row['id']; ?>">
                            <button
                                type="submit"
                                onclick="return confirm('Delete employee?')"
                                data-permission="hr.manage"
                                data-permission-mode="replace"
                                data-permission-message="You can view employees, but you need Manage access to delete employee accounts."
                            >Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

