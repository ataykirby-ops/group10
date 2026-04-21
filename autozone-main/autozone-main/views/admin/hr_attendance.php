<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <h1><i class="fas fa-user-clock" style="color:#0f766e;"></i> HR - Attendance</h1>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?php echo base_url('admin/hr'); ?>" class="btn btn-secondary">HR Dashboard</a>
                <a href="<?php echo base_url('admin/hr/payroll'); ?>" class="btn btn-primary">Open Payroll</a>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error" style="display:block; margin-bottom:14px;"><?php echo htmlspecialchars((string) $error); ?></div>
        <?php endif; ?>

        <div class="card" style="padding:16px; margin-bottom:16px;">
            <h2 class="section-title" style="margin-top:0;">Geofence and Grace Settings</h2>
            <p style="color:#64748b; margin-top:0;">Changes apply to web check-in and check-out validation.</p>

            <form id="attendanceSettingsForm" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px;">
                <div>
                    <label>Center Latitude</label>
                    <input class="form-control" name="center_lat" value="<?php echo htmlspecialchars((string) ($settings['center_lat'] ?? '')); ?>" placeholder="14.325">
                </div>
                <div>
                    <label>Center Longitude</label>
                    <input class="form-control" name="center_lng" value="<?php echo htmlspecialchars((string) ($settings['center_lng'] ?? '')); ?>" placeholder="120.936">
                </div>
                <div>
                    <label>Radius (meters)</label>
                    <input class="form-control" name="radius_m" type="number" step="0.01" value="<?php echo htmlspecialchars((string) ($settings['radius_m'] ?? 300)); ?>">
                </div>
                <div>
                    <label>Grace Minutes</label>
                    <input class="form-control" name="grace_minutes" type="number" value="<?php echo htmlspecialchars((string) ($settings['grace_minutes'] ?? 15)); ?>">
                </div>
                <div>
                    <label>Check-In Start</label>
                    <input class="form-control" name="check_in_start" type="time" value="<?php echo htmlspecialchars(substr((string) ($settings['check_in_start'] ?? '07:00:00'), 0, 5)); ?>">
                </div>
                <div>
                    <label>Check-In End</label>
                    <input class="form-control" name="check_in_end" type="time" value="<?php echo htmlspecialchars(substr((string) ($settings['check_in_end'] ?? '10:00:00'), 0, 5)); ?>">
                </div>
                <div>
                    <label>Check-Out Start</label>
                    <input class="form-control" name="check_out_start" type="time" value="<?php echo htmlspecialchars(substr((string) ($settings['check_out_start'] ?? '16:00:00'), 0, 5)); ?>">
                </div>
                <div>
                    <label>Check-Out End</label>
                    <input class="form-control" name="check_out_end" type="time" value="<?php echo htmlspecialchars(substr((string) ($settings['check_out_end'] ?? '22:00:00'), 0, 5)); ?>">
                </div>
                <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                    <input type="checkbox" name="require_photo" <?php echo ((int) ($settings['require_photo'] ?? 1) === 1) ? 'checked' : ''; ?>>
                    Require Photo
                </label>
                <label style="display:flex; align-items:center; gap:8px; font-weight:600;">
                    <input type="checkbox" name="require_location" <?php echo ((int) ($settings['require_location'] ?? 1) === 1) ? 'checked' : ''; ?>>
                    Require Location
                </label>
                <div style="grid-column:1 / -1;">
                    <button class="btn btn-primary" type="submit" data-permission="hr.manage" data-permission-mode="replace" data-permission-message="You can view attendance, but only managers can update settings.">Save Attendance Settings</button>
                </div>
            </form>
            <div id="attendanceSettingsNotice" style="margin-top:10px; font-size:13px; color:#0f766e;"></div>
        </div>

        <div class="card" style="padding:16px;">
            <h2 class="section-title" style="margin-top:0;">Recent Attendance Records</h2>
            <?php if (!empty($records)): ?>
                <div style="overflow-x:auto;">
                    <table class="data-table" style="min-width:980px;">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Employee</th>
                                <th>Check In</th>
                                <th>Check Out</th>
                                <th>Check In Status</th>
                                <th>Check Out Status</th>
                                <th>Distance In</th>
                                <th>Distance Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((string) ($row['work_date'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars(trim((string) (($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')))); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['check_in'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['check_out'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['check_in_status'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['check_out_status'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['check_in_distance_m'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['check_out_distance_m'] ?? '-')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="margin:0; color:#64748b;">No attendance records found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    (function() {
        const form = document.getElementById('attendanceSettingsForm');
        const notice = document.getElementById('attendanceSettingsNotice');
        const csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;

        if (!form) return;

        form.addEventListener('submit', async function(event) {
            event.preventDefault();

            const payload = {
                center_lat: form.center_lat.value.trim() || null,
                center_lng: form.center_lng.value.trim() || null,
                radius_m: Number(form.radius_m.value || 300),
                grace_minutes: Number(form.grace_minutes.value || 15),
                check_in_start: form.check_in_start.value || '07:00',
                check_in_end: form.check_in_end.value || '10:00',
                check_out_start: form.check_out_start.value || '16:00',
                check_out_end: form.check_out_end.value || '22:00',
                require_photo: form.require_photo.checked,
                require_location: form.require_location.checked,
            };

            notice.style.color = '#64748b';
            notice.textContent = 'Saving settings...';

            try {
                const response = await fetch('<?php echo base_url('api/attendance/settings.php'); ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify(payload),
                });

                const result = await response.json().catch(() => ({}));
                if (!response.ok || !result.ok) {
                    throw new Error(result.message || 'Unable to save attendance settings.');
                }

                notice.style.color = '#0f766e';
                notice.textContent = 'Attendance settings updated successfully.';
            } catch (error) {
                notice.style.color = '#b91c1c';
                notice.textContent = error.message || 'Unable to save attendance settings.';
            }
        });
    })();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
