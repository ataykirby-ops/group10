<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>
<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>
    <div class="page-content">
        <div class="page-header" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
            <h1><i class="fas fa-wallet" style="color:#1d4ed8;"></i> HR - Payroll</h1>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <a href="<?php echo base_url('admin/hr'); ?>" class="btn btn-secondary">HR Dashboard</a>
                <a href="<?php echo base_url('admin/hr/attendance'); ?>" class="btn btn-primary">Open Attendance</a>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error" style="display:block; margin-bottom:14px;"><?php echo htmlspecialchars((string) $error); ?></div>
        <?php endif; ?>

        <div class="card" style="padding:16px; margin-bottom:16px;">
            <h2 class="section-title" style="margin-top:0;">Create Payroll Period</h2>
            <form id="createPayrollPeriodForm" style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px;">
                <div>
                    <label>Period Code</label>
                    <input class="form-control" name="period_code" placeholder="APR-2026-W2" required>
                </div>
                <div>
                    <label>Start Date</label>
                    <input class="form-control" name="period_start" type="date" required>
                </div>
                <div>
                    <label>End Date</label>
                    <input class="form-control" name="period_end" type="date" required>
                </div>
                <div>
                    <label>Payroll Date</label>
                    <input class="form-control" name="payroll_date" type="date">
                </div>
                <div style="grid-column:1 / -1;">
                    <label>Notes</label>
                    <textarea class="form-control" name="notes" rows="2" placeholder="Optional notes for this payroll period"></textarea>
                </div>
                <div style="grid-column:1 / -1;">
                    <button class="btn btn-primary" type="submit" data-permission="hr.manage" data-permission-mode="replace" data-permission-message="You can view payroll, but only managers can create payroll periods.">Create Period</button>
                </div>
            </form>
            <div id="payrollNotice" style="margin-top:10px; font-size:13px; color:#1d4ed8;"></div>
        </div>

        <div class="card" style="padding:16px; margin-bottom:16px;">
            <h2 class="section-title" style="margin-top:0;">Payroll Periods</h2>
            <?php if (!empty($periods)): ?>
                <div style="overflow-x:auto;">
                    <table class="data-table" style="min-width:980px;">
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Start</th>
                                <th>End</th>
                                <th>Payroll Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($periods as $period): ?>
                                <?php
                                    $periodId = (int) ($period['id'] ?? 0);
                                    $isSelected = $periodId === (int) ($selectedPeriodId ?? 0);
                                ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo base_url('admin/hr/payroll?period_id=' . $periodId); ?>" style="font-weight:600; color:#1d4ed8; text-decoration:none;">
                                            <?php echo htmlspecialchars((string) ($period['period_code'] ?? ('PERIOD-' . $periodId))); ?>
                                        </a>
                                        <?php if ($isSelected): ?>
                                            <span style="margin-left:6px; font-size:11px; color:#64748b;">(selected)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars((string) ($period['period_start'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($period['period_end'] ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($period['payroll_date'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($period['status'] ?? 'draft')); ?></td>
                                    <td style="display:flex; gap:6px; flex-wrap:wrap;">
                                        <button class="btn btn-secondary btn-sm js-payroll-action" data-action="generate" data-period-id="<?php echo $periodId; ?>">Generate</button>
                                        <button class="btn btn-secondary btn-sm js-payroll-action" data-action="approve_hr" data-period-id="<?php echo $periodId; ?>">Approve HR</button>
                                        <button class="btn btn-secondary btn-sm js-payroll-action" data-action="approve_finance" data-period-id="<?php echo $periodId; ?>">Approve Finance</button>
                                        <button class="btn btn-primary btn-sm js-payroll-action" data-action="release" data-period-id="<?php echo $periodId; ?>">Release</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="margin:0; color:#64748b;">No payroll periods yet. Create one to begin payroll processing.</p>
            <?php endif; ?>
        </div>

        <div class="card" style="padding:16px;">
            <h2 class="section-title" style="margin-top:0;">Payroll Entries <?php echo ((int) ($selectedPeriodId ?? 0) > 0) ? 'for Period #' . (int) $selectedPeriodId : ''; ?></h2>
            <?php if (!empty($entries)): ?>
                <div style="overflow-x:auto;">
                    <table class="data-table" style="min-width:1080px;">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Base Salary</th>
                                <th>Days Present</th>
                                <th>Overtime Hours</th>
                                <th>Overtime Amount</th>
                                <th>Deductions</th>
                                <th>Net Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($entries as $entry): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars(trim((string) (($entry['first_name'] ?? '') . ' ' . ($entry['last_name'] ?? '')))); ?></td>
                                    <td>PHP <?php echo number_format((float) ($entry['base_salary'] ?? 0), 2); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($entry['days_present'] ?? 0)); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($entry['overtime_hours'] ?? 0)); ?></td>
                                    <td>PHP <?php echo number_format((float) ($entry['overtime_amount'] ?? 0), 2); ?></td>
                                    <td>PHP <?php echo number_format((float) ($entry['total_deductions'] ?? 0), 2); ?></td>
                                    <td>PHP <?php echo number_format((float) ($entry['net_amount'] ?? 0), 2); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($entry['status'] ?? 'draft')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="margin:0; color:#64748b;">No payroll entries available for the selected period.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    (function() {
        const csrfToken = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;
        const notice = document.getElementById('payrollNotice');

        function setNotice(message, isError) {
            notice.textContent = message;
            notice.style.color = isError ? '#b91c1c' : '#1d4ed8';
        }

        async function postJson(url, payload) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json().catch(() => ({}));
            if (!response.ok || !result.ok) {
                throw new Error(result.message || 'Request failed.');
            }

            return result;
        }

        const createForm = document.getElementById('createPayrollPeriodForm');
        if (createForm) {
            createForm.addEventListener('submit', async function(event) {
                event.preventDefault();

                const payload = {
                    period_code: createForm.period_code.value.trim(),
                    period_start: createForm.period_start.value,
                    period_end: createForm.period_end.value,
                    payroll_date: createForm.payroll_date.value,
                    notes: createForm.notes.value.trim(),
                };

                setNotice('Creating payroll period...', false);

                try {
                    await postJson('<?php echo base_url('api/payroll/periods/create.php'); ?>', payload);
                    setNotice('Payroll period created successfully.', false);
                    window.location.reload();
                } catch (error) {
                    setNotice(error.message || 'Unable to create payroll period.', true);
                }
            });
        }

        document.querySelectorAll('.js-payroll-action').forEach((button) => {
            button.addEventListener('click', async function() {
                const periodId = Number(button.getAttribute('data-period-id') || 0);
                const action = button.getAttribute('data-action') || '';
                if (!periodId || !action) return;

                const routes = {
                    generate: { url: '<?php echo base_url('api/payroll/periods/generate.php'); ?>', payload: { period_id: periodId } },
                    approve_hr: { url: '<?php echo base_url('api/payroll/periods/approve.php'); ?>', payload: { period_id: periodId, stage: 'hr' } },
                    approve_finance: { url: '<?php echo base_url('api/payroll/periods/approve.php'); ?>', payload: { period_id: periodId, stage: 'finance' } },
                    release: { url: '<?php echo base_url('api/payroll/periods/release.php'); ?>', payload: { period_id: periodId } },
                };

                const route = routes[action];
                if (!route) return;

                setNotice('Processing payroll action...', false);

                try {
                    await postJson(route.url, route.payload);
                    setNotice('Payroll action completed.', false);
                    window.location.reload();
                } catch (error) {
                    setNotice(error.message || 'Unable to process payroll action.', true);
                }
            });
        });
    })();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
