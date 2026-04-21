<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header">
            <h1>HR - Employees</h1>
            <a href="<?php echo base_url('admin/hr'); ?>" class="btn btn-secondary">← HR Dashboard</a>
        </div>

        <div class="card" style="margin-bottom:24px;">
            <h2 class="section-title">Add Employee</h2>
            <form method="post" action="<?php echo base_url('modules/admin_employee_actions.php'); ?>">
                <input type="hidden" name="action" value="create">
                <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:10px;">
                    <div><label>First name</label><input name="first_name" required class="form-control"></div>
                    <div><label>Last name</label><input name="last_name" required class="form-control"></div>
                    <div><label>Email</label><input name="email" type="email" required class="form-control"></div>
                    <div><label>Job title</label><input name="job_title" class="form-control"></div>
                    <div>
                        <label>Role</label>
                        <select name="role" class="form-control">
                            <option value="staff">Staff</option>
                            <option value="technician">Technician</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                    <div><label>Password</label><input name="password" type="password" required class="form-control"></div>
                    <div><label>Contact Number</label><input name="contact_number" class="form-control"></div>
                    <div><label>Personal Email</label><input name="personal_email" type="email" class="form-control"></div>
                    <div><label>Employment Type</label><input name="employment_type" class="form-control" placeholder="Full-time"></div>
                    <div><label>Base Salary</label><input name="base_salary" type="number" step="0.01" class="form-control"></div>
                    <div><label>Hourly Rate</label><input name="hourly_rate" type="number" step="0.01" class="form-control"></div>
                    <div><label>Shift Start</label><input name="default_shift_start" type="time" class="form-control"></div>
                    <div><label>Shift End</label><input name="default_shift_end" type="time" class="form-control"></div>
                    <div><label>Emergency Contact Name</label><input name="emergency_contact_name" class="form-control"></div>
                    <div><label>Emergency Contact Number</label><input name="emergency_contact_number" class="form-control"></div>
                    <div><label>SSS</label><input name="government_id_sss" class="form-control"></div>
                    <div><label>PhilHealth</label><input name="government_id_philhealth" class="form-control"></div>
                    <div><label>Pag-IBIG</label><input name="government_id_pagibig" class="form-control"></div>
                    <div><label>TIN</label><input name="tax_id_tin" class="form-control"></div>
                    <div><label>Geofence Override (m)</label><input name="attendance_geofence_override_m" type="number" step="0.01" class="form-control"></div>
                    <div style="grid-column:1 / -1;"><label>Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                </div>
                <button
                    type="submit"
                    class="btn btn-primary"
                    style="margin-top:10px;"
                    data-permission="hr.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view employees, but you need Manage access to create employee accounts."
                >Create Employee</button>
            </form>
        </div>

        <div class="card">
            <h2 class="section-title">Existing Employees</h2>
            <table class="data-table">
                <thead><tr><th>Name</th><th>Email</th><th>Contact</th><th>Job Title</th><th>Role</th><th>Base Salary</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while ($row = $employees->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['email']); ?></td>
                            <td><?php echo htmlspecialchars((string) ($row['contact_number'] ?? '-')); ?></td>
                            <td><?php echo htmlspecialchars($row['job_title']); ?></td>
                            <td><?php echo htmlspecialchars($row['role']); ?></td>
                            <td><?php echo htmlspecialchars((string) ($row['base_salary'] ?? '-')); ?></td>
                            <td><?php echo htmlspecialchars($row['status']); ?></td>
                            <td>
                                <form method="post" action="<?php echo base_url('modules/admin_employee_actions.php'); ?>" style="display:inline">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="employee_id" value="<?php echo $row['id']; ?>">
                                    <button
                                        type="submit"
                                        class="btn btn-danger btn-sm"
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
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
