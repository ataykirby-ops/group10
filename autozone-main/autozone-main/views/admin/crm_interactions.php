<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>CRM - Interactions</h1>
            <a href="<?php echo base_url('admin/crm'); ?>" class="btn btn-secondary">← CRM Dashboard</a>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <h2 class="section-title">Log Interaction</h2>
            <form method="post" action="<?php echo base_url('admin/crm/interactions/create'); ?>">
                <div>
                    <label>Lead</label>
                    <select name="lead_id" required class="form-control">
                        <option value="">-- Select Lead --</option>
                        <?php foreach ($leads_list as $l): ?>
                            <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Type</label>
                    <select name="interaction_type" class="form-control">
                        <option value="call">Call</option>
                        <option value="email">Email</option>
                        <option value="meeting">Meeting</option>
                        <option value="note">Note</option>
                    </select>
                </div>
                <div>
                    <label>Notes</label>
                    <textarea name="notes" rows="3" class="form-control"></textarea>
                </div>
                <button
                    type="submit"
                    class="btn btn-primary"
                    style="margin-top:10px;"
                    data-permission="crm.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view CRM interactions, but you need Manage access to log interactions."
                >Log Interaction</button>
            </form>
        </div>

        <div class="card">
            <h2 class="section-title">Interaction History</h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Lead</th>
                        <th>Type</th>
                        <th>Notes</th>
                        <th>By</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $interactions->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['lead_name']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($row['interaction_type'] ?? '')); ?></td>
                            <td><?php echo htmlspecialchars($row['notes'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['user_name'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($row['interaction_date']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
