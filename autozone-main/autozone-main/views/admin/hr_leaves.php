<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>HR - Leave Requests</h1>
            <a href="<?php echo base_url('admin/hr'); ?>" class="btn btn-secondary">← HR Dashboard</a>
        </div>

        <div class="card">
            <table class="data-table">
                <thead><tr><th>Employee</th><th>Type</th><th>From</th><th>To</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($row = $leaves->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['leave_type']); ?></td>
                            <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td>
                                <form method="post" action="<?php echo base_url('modules/hr_actions.php'); ?>" style="display:inline">
                                    <input type="hidden" name="action" value="approve">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-success btn-sm"
                                        data-permission="hr.approve"
                                        data-permission-mode="replace"
                                        data-permission-message="You can view leave requests, but you need Approve access to decide this request."
                                    >Approve</button>
                                </form>
                                <form method="post" action="<?php echo base_url('modules/hr_actions.php'); ?>" style="display:inline">
                                    <input type="hidden" name="action" value="decline">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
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
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
