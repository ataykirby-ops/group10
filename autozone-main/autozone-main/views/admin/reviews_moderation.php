<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>

<div class="main-content">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;">
            <div>
                <h1><i class="fas fa-flag" style="color:#b91c1c;"></i> Review Moderation</h1>
                <p style="color:#64748b; margin:6px 0 0 0;">Manage reported product reviews and resolve moderation actions.</p>
            </div>
            <div class="card" style="padding:12px 16px; min-width:210px;">
                <div style="font-size:12px; text-transform:uppercase; color:#64748b;">Pending Reports</div>
                <div style="font-size:28px; font-weight:700; color:#0f172a;"><?php echo (int) $pendingCount; ?></div>
            </div>
        </div>

        <?php if ($error !== ''): ?>
            <div class="card" style="border-left:4px solid #dc2626; margin-bottom:16px; color:#7f1d1d;">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php
        $statusLabels = [
            'all' => 'All',
            'open' => 'Open',
            'under_review' => 'Under Review',
            'valid' => 'Valid',
            'invalid' => 'Invalid',
            'dismissed' => 'Dismissed',
        ];
        ?>
        <div class="card" style="margin-bottom:18px; padding:14px; display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
                <?php
                $isActive = $status === $statusKey;
                $badgeCount = $statusKey === 'all'
                    ? array_sum($counts)
                    : (int) ($counts[$statusKey] ?? 0);
                ?>
                <a href="<?php echo base_url('admin/reviews/moderation?status=' . urlencode($statusKey)); ?>"
                   style="padding:8px 12px; border-radius:999px; text-decoration:none; font-size:13px; font-weight:600; border:1px solid <?php echo $isActive ? '#1d4ed8' : '#dbeafe'; ?>; color: <?php echo $isActive ? '#1d4ed8' : '#334155'; ?>; background: <?php echo $isActive ? '#eff6ff' : '#ffffff'; ?>;">
                    <?php echo htmlspecialchars($statusLabel); ?>
                    <span style="margin-left:6px; color:#64748b; font-weight:700;"><?php echo number_format($badgeCount); ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card" style="padding:0; overflow:hidden;">
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f8fafc;">
                            <th style="padding:12px; text-align:left; font-size:12px; color:#64748b;">Report</th>
                            <th style="padding:12px; text-align:left; font-size:12px; color:#64748b;">Product / Review</th>
                            <th style="padding:12px; text-align:left; font-size:12px; color:#64748b;">Reason</th>
                            <th style="padding:12px; text-align:left; font-size:12px; color:#64748b;">Status</th>
                            <th style="padding:12px; text-align:left; font-size:12px; color:#64748b; width:260px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reports)): ?>
                            <tr>
                                <td colspan="5" style="padding:24px; text-align:center; color:#64748b;">No reports found for this filter.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($reports as $report): ?>
                                <?php
                                $reportId = (int) ($report['id'] ?? 0);
                                $statusValue = (string) ($report['status'] ?? 'open');
                                $statusColor = '#64748b';
                                $statusBg = '#f1f5f9';
                                if ($statusValue === 'open') {
                                    $statusColor = '#b45309';
                                    $statusBg = '#fef3c7';
                                } elseif ($statusValue === 'under_review') {
                                    $statusColor = '#1d4ed8';
                                    $statusBg = '#dbeafe';
                                } elseif ($statusValue === 'valid') {
                                    $statusColor = '#991b1b';
                                    $statusBg = '#fee2e2';
                                } elseif ($statusValue === 'invalid' || $statusValue === 'dismissed') {
                                    $statusColor = '#166534';
                                    $statusBg = '#dcfce7';
                                }
                                ?>
                                <tr style="border-top:1px solid #e2e8f0; vertical-align:top;">
                                    <td style="padding:12px; font-size:13px; color:#334155;">
                                        <div><strong>#<?php echo $reportId; ?></strong></div>
                                        <div style="margin-top:6px; color:#64748b;">Review #<?php echo (int) ($report['review_id'] ?? 0); ?></div>
                                        <div style="margin-top:4px; color:#94a3b8; font-size:12px;"><?php echo htmlspecialchars((string) ($report['created_at'] ?? '')); ?></div>
                                    </td>
                                    <td style="padding:12px; font-size:13px; color:#334155;">
                                        <div style="font-weight:600;"><?php echo htmlspecialchars((string) ($report['part_name'] ?? 'Unknown product')); ?></div>
                                        <div style="margin-top:4px; color:#64748b;">Rating: <?php echo (int) ($report['rating'] ?? 0); ?>/5</div>
                                        <div style="margin-top:6px; color:#0f172a;"><?php echo nl2br(htmlspecialchars((string) ($report['review_text'] ?? ''))); ?></div>
                                        <div style="margin-top:6px; color:#64748b; font-size:12px;">By <?php echo htmlspecialchars((string) ($report['review_customer_name'] ?? 'Customer')); ?></div>
                                    </td>
                                    <td style="padding:12px; font-size:13px; color:#334155;">
                                        <div style="font-weight:600;"><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', (string) ($report['reason'] ?? 'other')))); ?></div>
                                        <div style="margin-top:6px; color:#64748b;"><?php echo nl2br(htmlspecialchars((string) ($report['details'] ?? ''))); ?></div>
                                    </td>
                                    <td style="padding:12px;">
                                        <span style="display:inline-block; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:700; color:<?php echo $statusColor; ?>; background:<?php echo $statusBg; ?>;">
                                            <?php echo htmlspecialchars(strtoupper(str_replace('_', ' ', $statusValue))); ?>
                                        </span>
                                        <?php if (!empty($report['resolved_by_name'])): ?>
                                            <div style="margin-top:8px; font-size:12px; color:#64748b;">By <?php echo htmlspecialchars((string) $report['resolved_by_name']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($report['resolution_note'])): ?>
                                            <div style="margin-top:6px; font-size:12px; color:#475569;"><?php echo nl2br(htmlspecialchars((string) $report['resolution_note'])); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding:12px;">
                                        <div style="display:flex; flex-direction:column; gap:8px;">
                                            <select
                                                class="js-review-action"
                                                data-report-id="<?php echo $reportId; ?>"
                                                data-permission="reviews.approve"
                                                data-permission-mode="disable"
                                                data-permission-message="You do not have permission for this action."
                                                style="padding:8px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                                                <option value="under_review">Mark under review</option>
                                                <option value="keep">Keep review (invalid report)</option>
                                                <option value="dismiss">Dismiss report</option>
                                                <option value="remove">Remove review (valid report)</option>
                                            </select>
                                            <textarea
                                                class="js-review-note"
                                                data-report-id="<?php echo $reportId; ?>"
                                                data-permission="reviews.approve"
                                                data-permission-mode="disable"
                                                data-permission-message="You do not have permission for this action."
                                                rows="2"
                                                maxlength="500"
                                                placeholder="Resolution note (optional)"
                                                style="padding:8px; border:1px solid #cbd5e1; border-radius:6px; resize:vertical; font-size:12px;"></textarea>
                                            <button
                                                type="button"
                                                class="quick-action-card js-resolve-review"
                                                data-report-id="<?php echo $reportId; ?>"
                                                data-permission="reviews.approve"
                                                data-permission-mode="replace"
                                                data-permission-message="You can view reported reviews, but you need Approve access to resolve moderation actions."
                                                style="text-align:center; justify-content:center; cursor:pointer; border:none;">
                                                Apply Action
                                            </button>
                                        </div>
                                        <?php if (!$canApprove): ?>
                                            <div style="margin-top:6px; font-size:11px; color:#b45309;">View-only access active.</div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const resolveEndpoint = (window.APP_BASE_URL || '').replace(/\/$/, '') + '/api/reviews/reports/resolve.php';

        async function resolveReport(reportId, action, resolutionNote) {
            const response = await fetch(resolveEndpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    report_id: Number(reportId),
                    action: action,
                    resolution_note: resolutionNote || ''
                })
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Unable to update report status.');
            }

            return data;
        }

        document.querySelectorAll('.js-resolve-review').forEach((button) => {
            button.addEventListener('click', async function () {
                const reportId = Number(this.dataset.reportId || 0);
                const actionEl = document.querySelector('.js-review-action[data-report-id="' + reportId + '"]');
                const noteEl = document.querySelector('.js-review-note[data-report-id="' + reportId + '"]');
                const action = actionEl ? actionEl.value : 'under_review';
                const note = noteEl ? noteEl.value.trim() : '';

                if (!reportId) {
                    return;
                }

                const originalText = this.textContent;
                this.textContent = 'Applying...';
                this.disabled = true;

                try {
                    await resolveReport(reportId, action, note);
                    window.location.reload();
                } catch (error) {
                    alert(error.message || 'Failed to apply action.');
                } finally {
                    this.textContent = originalText;
                    this.disabled = false;
                }
            });
        });
    })();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
