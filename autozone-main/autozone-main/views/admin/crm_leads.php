<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>CRM - Leads</h1>
            <a href="<?php echo base_url('admin/crm'); ?>" class="btn btn-secondary">← CRM Dashboard</a>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <h2 class="section-title">Add Lead</h2>
            <form method="post" action="<?php echo base_url('admin/crm/leads/create'); ?>">
                <div><label>Name</label><input name="name" required class="form-control"></div>
                <div><label>Email</label><input name="email" type="email" class="form-control"></div>
                <div><label>Phone</label><input name="phone" class="form-control"></div>
                <div><label>Source</label><input name="source" class="form-control"></div>
                <button
                    type="submit"
                    class="btn btn-primary"
                    style="margin-top:10px;"
                    data-permission="crm.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view CRM leads, but you need Manage access to create leads."
                >Create Lead</button>
            </form>
        </div>

        <div class="card">
            <h2 class="section-title">Existing Leads</h2>
            <table class="data-table">
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($row = $leads->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars($row['phone']); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td>
                                <form method="post" action="<?php echo base_url('admin/crm/leads/delete'); ?>" style="display:inline">
                                    <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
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
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
