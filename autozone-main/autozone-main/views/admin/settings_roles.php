<?php include __DIR__ . '/../../includes/header.php'; ?>
<?php include __DIR__ . '/../../includes/sidebar.php'; ?>

<?php
$roles = $roles ?? [];
$modules = $modules ?? [];
$staffDirectory = $staffDirectory ?? [];
$jobTitles = $jobTitles ?? [];
$staffCount = $staffCount ?? count($staffDirectory);
$roleCount = $roleCount ?? count($roles);
$moduleCount = $moduleCount ?? count($modules);
$jobTitleCount = $jobTitleCount ?? count($jobTitles);
if (!isset($roleMap)) {
    $roleMap = [];
    foreach ($roles as $role) { $roleMap[$role['id']] = $role; }
}
$staffOverrideActionLabels = [
    'view' => 'View',
    'manage' => 'Manage',
    'approve' => 'Approve',
];
$permissionActionLegend = [
    'Can View' => 'Read',
    'Can Manage' => 'Create, Update, Delete',
    'Can Approve' => 'Approve / Finalize',
];
$resolveProfileImageUrl = static function (string $path): string {
    $normalizedPath = trim($path);
    if ($normalizedPath === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $normalizedPath)) {
        return $normalizedPath;
    }

    return base_url(ltrim($normalizedPath, '/'));
};
$renderStaffOverrideMatrix = static function (array $modules, array $actionLabels, string $scope): void {
    foreach ($modules as $module) {
        $byAction = [];
        foreach ($module['permissions'] as $permission) {
            $byAction[$permission['action']] = $permission;
        }

        $rows = [];
        foreach ($actionLabels as $actionKey => $actionLabel) {
            if (empty($byAction[$actionKey])) {
                continue;
            }

            $permission = $byAction[$actionKey];
            $permissionKey = (string) ($permission['permission_key'] ?? '');
            if ($permissionKey === '') {
                continue;
            }

            $fieldName = preg_replace('/[^a-z0-9]+/i', '_', $scope . '_' . $permissionKey);
            $rows[] = [
                'label' => $actionLabel,
                'permission_key' => $permissionKey,
                'field_name' => strtolower((string) $fieldName),
            ];
        }

        if ($rows === []) {
            continue;
        }
        ?>
        <div class="ac-override-module">
            <div class="ac-override-module-head">
                <div class="ac-override-module-name"><?php echo htmlspecialchars((string) ($module['name'] ?? 'Module')); ?></div>
                <div class="ac-override-module-hint">Inherit uses roles and job title. Allow grants only for this staff member. Deny removes it.</div>
            </div>
            <div class="ac-override-rows">
                <?php foreach ($rows as $row): ?>
                    <div class="ac-override-row is-inherit" data-permission-key="<?php echo htmlspecialchars($row['permission_key']); ?>">
                        <div class="ac-override-meta">
                            <div class="ac-override-action"><?php echo htmlspecialchars($row['label']); ?></div>
                            <div class="ac-override-basis" data-role-basis></div>
                        </div>
                        <div class="ac-override-segmented" role="radiogroup" aria-label="<?php echo htmlspecialchars($row['label'] . ' override'); ?>">
                            <label class="ac-override-choice">
                                <input type="radio" name="<?php echo htmlspecialchars($row['field_name']); ?>" value="inherit" checked>
                                <span>Inherit</span>
                            </label>
                            <label class="ac-override-choice">
                                <input type="radio" name="<?php echo htmlspecialchars($row['field_name']); ?>" value="allow">
                                <span>Allow</span>
                            </label>
                            <label class="ac-override-choice">
                                <input type="radio" name="<?php echo htmlspecialchars($row['field_name']); ?>" value="deny">
                                <span>Deny</span>
                            </label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
};
?>

<style>
    /* ── Layout ── */
    .ac-page .ac-header { margin-bottom: 24px; }
    .ac-page .ac-header h1 { margin: 0 0 2px; font-size: 22px; font-family: 'Oswald', sans-serif; color: #1e293b; letter-spacing: -0.01em; }
    .ac-page .ac-header p { margin: 0; color: #64748b; font-size: 13px; }

    /* ── Stats Row ── */
    .ac-stats { display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
    .ac-stat { flex: 1; min-width: 130px; padding: 14px 16px; border-radius: 10px; background: #fff; border: 1px solid #e5e7eb; }
    .ac-stat-val { font-size: 24px; font-weight: 700; color: #1e293b; line-height: 1.1; }
    .ac-stat-label { font-size: 11px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.04em; margin-top: 2px; }

    /* ── Tabs ── */
    .ac-tabs { display: flex; gap: 0; border-bottom: 2px solid #e5e7eb; margin-bottom: 20px; overflow-x: auto; }
    .ac-tab { padding: 10px 20px; font-size: 13px; font-weight: 600; color: #64748b; cursor: pointer; border: none; background: none; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.15s; font-family: 'Roboto', sans-serif; white-space: nowrap; }
    .ac-tab:hover { color: #1e293b; }
    .ac-tab.active { color: #1e293b; border-bottom-color: #f59e0b; }
    .ac-panel { display: none; }
    .ac-panel.active { display: block; }

    /* ── Cards ── */
    .ac-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 20px; margin-bottom: 16px; }
    .ac-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; flex-wrap: wrap; gap: 10px; }
    .ac-card-header h2 { margin: 0; font-size: 16px; font-weight: 700; color: #1e293b; }

    /* ── Buttons ── */
    .ac-btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; font-size: 12px; font-weight: 600; border: 1px solid #e5e7eb; border-radius: 7px; cursor: pointer; transition: all 0.15s; font-family: 'Roboto', sans-serif; background: #fff; color: #374151; }
    .ac-btn:hover { background: #f9fafb; border-color: #d1d5db; }
    .ac-btn:disabled { opacity: 0.5; cursor: not-allowed; }
    .ac-btn-primary { background: #1e293b; color: #fff; border-color: #1e293b; }
    .ac-btn-primary:hover { background: #0f172a; }
    .ac-btn-danger { background: #fff; color: #dc2626; border-color: #fecaca; }
    .ac-btn-danger:hover { background: #fef2f2; border-color: #dc2626; }
    .ac-btn-success { background: #059669; color: #fff; border-color: #059669; }
    .ac-btn-success:hover { background: #047857; }
    .ac-btn-sm { padding: 5px 10px; font-size: 11px; }
    .ac-btn-icon { width: 30px; height: 30px; padding: 0; justify-content: center; border-radius: 7px; }

    /* ── Forms ── */
    .ac-field { margin-bottom: 14px; }
    .ac-field label { display: block; margin-bottom: 4px; font-size: 12px; font-weight: 600; color: #374151; }
    .ac-field .ac-hint { display: block; margin-top: 2px; font-size: 11px; color: #9ca3af; }
    .ac-input, .ac-select, .ac-textarea { width: 100%; padding: 8px 11px; border: 1px solid #d1d5db; border-radius: 7px; font-size: 13px; color: #1f2937; background: #fff; font-family: inherit; transition: border-color 0.15s; box-sizing: border-box; }
    .ac-input:focus, .ac-select:focus, .ac-textarea:focus { outline: none; border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,0.1); }
    .ac-textarea { min-height: 64px; resize: vertical; }
    .ac-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    .ac-toast { padding: 9px 13px; border-radius: 7px; font-size: 12px; font-weight: 600; margin-top: 10px; display: none; }
    .ac-toast.show { display: block; }
    .ac-toast.success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
    .ac-toast.error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
    .ac-toast.info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }

    /* ── Add Staff (mockup layout) ── */
    .ac-modal-box--staff {
        max-width: 880px;
        background: #d4d4d8;
        border: 8px solid #0f172a;
        border-radius: 0;
        box-shadow: 0 14px 40px rgba(15, 23, 42, 0.35);
        padding: 18px;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .ac-modal-box--staff .ac-modal-title {
        color: #111827;
        text-align: center;
        font-size: 28px;
        line-height: 1.1;
        margin-bottom: 12px;
    }
    .ac-modal-box--staff .ac-modal-subtitle { display: none; }
    .ac-modal-box--staff .ac-field label {
        color: #111827;
        font-size: 12px;
        font-weight: 700;
    }
    .ac-modal-box--staff .ac-field .ac-hint {
        color: #52525b;
    }
    .ac-modal-box--staff .ac-input,
    .ac-modal-box--staff .ac-select,
    .ac-modal-box--staff .ac-textarea {
        border-radius: 0;
        border: 1px solid #9ca3af;
        background: #f8fafc;
        min-height: 34px;
        box-shadow: none;
    }
    .ac-modal-box--staff .ac-input:focus,
    .ac-modal-box--staff .ac-select:focus,
    .ac-modal-box--staff .ac-textarea:focus {
        border-color: #2563eb;
        box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.16);
    }
    .ac-modal-box--staff .ac-select[multiple] {
        min-height: 140px;
        background: #fff;
    }
    .ac-staff-form-shell {
        border: 2px solid #3b82f6;
        background: #e5e7eb;
        padding: 16px;
    }
    .ac-staff-basic-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    .ac-staff-inline-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    .ac-staff-divider {
        border: none;
        border-top: 1px solid #9ca3af;
        margin: 14px 0;
    }
    .ac-upload-row { margin-bottom: 14px; }
    .ac-file-hidden {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        border: 0;
        padding: 0;
    }
    .ac-upload-chip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 180px;
        padding: 7px 14px;
        border: 1px solid #9ca3af;
        border-radius: 0;
        background: #d4d4d8;
        color: #111827;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .ac-upload-filename {
        display: inline-block;
        margin-left: 10px;
        font-size: 11px;
        color: #4b5563;
    }
    .ac-staff-matrix-box {
        margin-top: 2px;
        margin-bottom: 10px;
        padding: 12px;
        border: 1px solid #a1a1aa;
        background: #d4d4d8;
    }
    .ac-modal-box--staff input[type="checkbox"] {
        width: 16px;
        height: 16px;
    }

    /* ── Module CRUD Matrix ── */
    .ac-module-access-wrap { border: 1px solid #9ca3af; border-radius: 0; background: #d4d4d8; overflow: hidden; }
    .ac-module-access-head,
    .ac-module-access-row {
        display: grid;
        grid-template-columns: minmax(180px, 2fr) minmax(110px, 1fr) repeat(4, minmax(70px, 1fr));
        gap: 8px;
        align-items: center;
        padding: 10px 12px;
    }
    .ac-module-access-head {
        background: #cfcfd2;
        border-bottom: 1px solid #9ca3af;
        font-size: 11px;
        font-weight: 700;
        color: #111827;
    }
    .ac-module-access-row { border-bottom: 1px solid #a1a1aa; }
    .ac-module-access-row:last-child { border-bottom: none; }
    .ac-module-name-cell { font-size: 12px; color: #111827; line-height: 1.3; }
    .ac-module-name-text { font-weight: 600; }
    .ac-module-label {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 600;
        color: #1f2937;
    }
    .ac-module-label input { margin: 0; }
    .ac-module-toggle-cell {
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .ac-module-toggle-cell input { margin: 0; }
    .ac-module-access-row.is-disabled { opacity: 0.55; }
    .ac-profile-upload-preview {
        margin-top: 8px;
        width: 64px;
        height: 64px;
        border-radius: 10px;
        border: 1px solid #dbe3ea;
        overflow: hidden;
        display: none;
        background: #f8fafc;
    }
    .ac-profile-upload-preview img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .ac-assign-role-caption {
        margin: 12px 0 6px;
        text-align: center;
        font-size: 28px;
        font-weight: 700;
        color: #111827;
        letter-spacing: -0.01em;
    }

    /* ── Staff Cards ── */
    .ac-staff-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 12px; }
    .ac-staff-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; transition: box-shadow 0.15s; position: relative; }
    .ac-staff-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .ac-staff-top { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; }
    .ac-avatar { width: 36px; height: 36px; border-radius: 8px; background: #1e293b; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; flex-shrink: 0; }
    .ac-avatar img { width: 100%; height: 100%; border-radius: 8px; object-fit: cover; display: block; }
    .ac-staff-info { flex: 1; min-width: 0; }
    .ac-staff-name { font-size: 14px; font-weight: 700; color: #1e293b; line-height: 1.3; }
    .ac-staff-email { font-size: 11px; color: #64748b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ac-staff-meta { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 10px; }
    .ac-pill { display: inline-flex; align-items: center; gap: 3px; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 600; }
    .ac-pill-blue { background: #eff6ff; color: #1d4ed8; }
    .ac-pill-green { background: #ecfdf5; color: #047857; }
    .ac-pill-amber { background: #fffbeb; color: #92400e; }
    .ac-pill-gray { background: #f3f4f6; color: #4b5563; }
    .ac-pill-red { background: #fef2f2; color: #dc2626; }
    .ac-pill-purple { background: #f5f3ff; color: #7c3aed; }
    .ac-staff-roles { display: flex; gap: 5px; flex-wrap: wrap; min-height: 22px; }
    .ac-role-badge { display: inline-flex; align-items: center; gap: 3px; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 600; background: #f3f4f6; color: #374151; border: 1px solid #e5e7eb; }
    .ac-role-badge--derived { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .ac-role-badge--manual { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
    .ac-role-badge .remove-role-x { cursor: pointer; opacity: 0.4; font-size: 12px; line-height: 1; margin-left: 2px; }
    .ac-role-badge .remove-role-x:hover { opacity: 1; color: #dc2626; }
    .ac-role-source-label { width: 100%; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; margin-top: 6px; }
    .ac-role-checklist { display: flex; flex-wrap: wrap; gap: 8px; }
    .ac-modal-box--staff .ac-role-checklist {
        border: 1px solid #a1a1aa;
        background: #d4d4d8;
        min-height: 96px;
        padding: 8px;
    }
    .ac-check-chip { display: inline-flex; align-items: center; gap: 6px; padding: 7px 10px; border: 1px solid #dbe3ea; border-radius: 999px; background: #fff; font-size: 12px; color: #334155; }
    .ac-modal-box--staff .ac-check-chip {
        border-radius: 0;
        border-color: #9ca3af;
        background: #fff;
        color: #111827;
    }
    .ac-check-chip input { margin: 0; }
    .ac-inline-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
    .ac-staff-footer { display: flex; align-items: center; justify-content: space-between; gap: 6px; padding-top: 10px; border-top: 1px solid #f3f4f6; }
    .ac-staff-empty { grid-column: 1 / -1; text-align: center; padding: 32px 16px; color: #9ca3af; font-size: 13px; }

    /* ── Role Cards ── */
    .ac-role-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
    .ac-role-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 16px; cursor: pointer; transition: all 0.15s; position: relative; }
    .ac-role-card:hover { border-color: #d1d5db; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .ac-role-card.selected { border-color: #f59e0b; box-shadow: 0 0 0 3px rgba(245,158,11,0.12); }
    .ac-role-name { font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 3px; }
    .ac-role-desc { font-size: 12px; color: #64748b; margin-bottom: 8px; line-height: 1.4; }
    .ac-role-meta { display: flex; gap: 6px; flex-wrap: wrap; }

    /* ── Permission Matrix ── */
    .ac-perm-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
    .ac-perm-role-name { font-size: 15px; font-weight: 700; color: #1e293b; }
    .ac-perm-module { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 14px; margin-bottom: 8px; }
    .ac-perm-module-head { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
    .ac-perm-module-icon { width: 28px; height: 28px; border-radius: 6px; background: #f3f4f6; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 12px; flex-shrink: 0; }
    .ac-perm-module-name { font-size: 13px; font-weight: 700; color: #1e293b; }
    .ac-perm-actions { display: flex; gap: 6px; flex-wrap: wrap; }
    .ac-perm-legend-top {
        display: flex;
        gap: 8px 10px;
        flex-wrap: wrap;
        margin: 0 0 12px;
        padding: 10px 12px;
        border: 1px solid #f4d7a5;
        border-radius: 10px;
        background: #fff9ef;
    }
    .ac-perm-legend-top-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        font-size: 11px;
        line-height: 1.35;
        color: #4b5563;
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 999px;
        padding: 4px 10px;
    }
    .ac-perm-legend-top-item strong { color: #334155; font-weight: 700; }
    .ac-perm-legend-top-item:nth-child(1) strong { color: #1d4ed8; }
    .ac-perm-legend-top-item:nth-child(2) strong { color: #0f766e; }
    .ac-perm-legend-top-item:nth-child(3) strong { color: #7c3aed; }
    .ac-toggle-wrap { position: relative; }
    .ac-toggle-wrap input { position: absolute; opacity: 0; width: 0; height: 0; }
    .ac-toggle-label { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; cursor: pointer; border: 1px solid #e5e7eb; background: #fff; color: #6b7280; transition: all 0.15s; user-select: none; }
    .ac-toggle-wrap input:checked + .ac-toggle-label { background: #1e293b; color: #fff; border-color: #1e293b; }
    .ac-toggle-wrap input:focus-visible + .ac-toggle-label { box-shadow: 0 0 0 3px rgba(245,158,11,0.3); }
    .ac-perm-placeholder { text-align: center; padding: 40px 16px; color: #9ca3af; font-size: 13px; }
    .ac-perm-placeholder i { display: block; font-size: 28px; margin-bottom: 10px; opacity: 0.5; }

    /* ── Staff Override Matrix ── */
    .ac-override-block { border: 1px solid #e5e7eb; border-radius: 10px; background: #f8fafc; padding: 12px; }
    .ac-override-summary { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
    .ac-override-module { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px; margin-bottom: 10px; }
    .ac-override-module:last-child { margin-bottom: 0; }
    .ac-override-module-head { margin-bottom: 10px; }
    .ac-override-module-name { font-size: 13px; font-weight: 700; color: #1e293b; }
    .ac-override-module-hint { margin-top: 2px; font-size: 11px; color: #64748b; }
    .ac-override-rows { display: flex; flex-direction: column; gap: 8px; }
    .ac-override-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px; background: #fff; }
    .ac-override-row.is-allow { border-color: #86efac; background: #f0fdf4; }
    .ac-override-row.is-deny { border-color: #fecaca; background: #fef2f2; }
    .ac-override-meta { min-width: 0; }
    .ac-override-action { font-size: 12px; font-weight: 700; color: #1f2937; }
    .ac-override-basis { margin-top: 2px; font-size: 10px; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.04em; }
    .ac-override-basis.is-granted { color: #047857; }
    .ac-override-basis.is-denied { color: #b45309; }
    .ac-override-segmented { display: inline-flex; gap: 6px; flex-wrap: wrap; justify-content: flex-end; }
    .ac-override-choice { position: relative; }
    .ac-override-choice input { position: absolute; opacity: 0; pointer-events: none; }
    .ac-override-choice span { display: inline-flex; align-items: center; justify-content: center; min-width: 66px; padding: 6px 10px; border-radius: 999px; border: 1px solid #d1d5db; background: #fff; color: #475569; font-size: 11px; font-weight: 700; cursor: pointer; transition: all 0.15s; }
    .ac-override-choice input:checked + span { border-color: #1e293b; background: #1e293b; color: #fff; }
    .ac-override-choice input[value="allow"]:checked + span { border-color: #059669; background: #059669; }
    .ac-override-choice input[value="deny"]:checked + span { border-color: #dc2626; background: #dc2626; }
    .ac-override-choice input:focus-visible + span { box-shadow: 0 0 0 3px rgba(245,158,11,0.24); }
    .ac-hidden-inputs { display: none; }

    /* ── Job Titles ── */
    .ac-jt-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 10px; }
    .ac-jt-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; }
    .ac-jt-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.04); }
    .ac-jt-name { font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 2px; }
    .ac-jt-desc { font-size: 11px; color: #64748b; line-height: 1.3; }
    .ac-jt-role { margin-top: 6px; }

    /* ── Activity Timeline ── */
    .ac-timeline { padding: 0; }
    .ac-timeline-item { display: flex; gap: 12px; padding: 12px 0; border-bottom: 1px solid #f3f4f6; }
    .ac-timeline-item:last-child { border-bottom: none; }
    .ac-timeline-dot { width: 8px; height: 8px; border-radius: 999px; margin-top: 5px; flex-shrink: 0; }
    .ac-timeline-dot.created { background: #10b981; }
    .ac-timeline-dot.updated { background: #3b82f6; }
    .ac-timeline-dot.assigned { background: #f59e0b; }
    .ac-timeline-dot.removed { background: #ef4444; }
    .ac-timeline-dot.default { background: #9ca3af; }
    .ac-timeline-body { flex: 1; min-width: 0; }
    .ac-timeline-action { font-size: 12px; font-weight: 700; color: #1e293b; }
    .ac-timeline-detail { font-size: 11px; color: #6b7280; margin-top: 1px; line-height: 1.4; }
    .ac-timeline-time { font-size: 10px; color: #9ca3af; margin-top: 2px; }
    .ac-timeline-empty { text-align: center; padding: 32px 16px; color: #9ca3af; }
    .ac-pager { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding-top: 12px; border-top: 1px solid #f3f4f6; margin-top: 4px; }
    .ac-pager-info { font-size: 11px; color: #6b7280; font-weight: 600; }

    /* ── Modal ── */
    .ac-modal { position: fixed; inset: 0; background: rgba(15,23,42,0.45); display: none; align-items: center; justify-content: center; z-index: 1100; padding: 16px; overflow-y: auto; }
    .ac-modal.open { display: flex; }
    .ac-modal-box { width: 100%; max-width: 480px; background: #fff; border-radius: 12px; padding: 22px; box-shadow: 0 16px 48px rgba(0,0,0,0.16); animation: acModalIn 0.18s ease; }
    .ac-modal-box--wide { max-width: 880px; }
    .ac-modal-box--scroll { max-height: calc(100dvh - 32px); overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
    @keyframes acModalIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
    .ac-modal-title { font-size: 16px; font-weight: 700; color: #1e293b; margin: 0 0 3px; }
    .ac-modal-subtitle { font-size: 12px; color: #64748b; margin: 0 0 16px; }
    .ac-modal-actions { display: flex; gap: 8px; justify-content: flex-end; padding-top: 14px; flex-wrap: wrap; }
    .ac-modal-box--staff .ac-modal-actions .ac-btn {
        min-width: 120px;
        justify-content: center;
        border-radius: 0;
        border-color: #71717a;
        background: #f4f4f5;
        color: #111827;
    }
    .ac-modal-box--staff .ac-modal-actions .ac-btn-primary {
        background: #020617;
        border-color: #020617;
        color: #fff;
    }
    .ac-modal-box--staff .ac-modal-actions {
        border-top: 1px solid #9ca3af;
        margin-top: 12px;
        padding-top: 12px;
    }

    /* ── Responsive ── */
    @media (max-width: 980px) {
        .ac-page .topbar { height: auto; padding: 12px 14px; flex-wrap: wrap; gap: 12px; }
        .ac-page .topbar-left,
        .ac-page .topbar-right { width: 100%; }
        .ac-page .topbar-right { justify-content: space-between; gap: 12px; }
        .ac-page .search-bar { width: 100%; }
        .ac-page .user-info { display: none; }
        .ac-page .logout-btn-nav { padding: 8px 12px; }
        .ac-page .notif-panel { right: 0; top: 48px; }
    }

    @media (max-width: 760px) {
        .ac-page.main-content { padding: 12px; }
        .ac-page .page-content { padding-top: 12px; }
        .ac-page .ac-header { margin-bottom: 18px; }
        .ac-page .ac-header h1 { font-size: 20px; }
        .ac-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .ac-stat { min-width: 0; }
        .ac-tab { padding: 10px 14px; }
        .ac-card { padding: 16px; }
        .ac-staff-card { padding: 14px; }
        .ac-staff-footer { flex-wrap: wrap; justify-content: flex-start; }
        .ac-inline-actions > .ac-btn,
        .ac-staff-footer > .ac-btn { flex: 1 1 140px; justify-content: center; }
        .ac-staff-basic-grid,
        .ac-staff-inline-row {
            grid-template-columns: 1fr;
        }
        .ac-form-row { grid-template-columns: 1fr; }
        .ac-staff-grid { grid-template-columns: 1fr; }
        .ac-role-grid { grid-template-columns: 1fr; }
        .ac-jt-grid { grid-template-columns: 1fr; }
        .ac-perm-legend-top { flex-direction: column; gap: 6px; }
        .ac-modal { align-items: flex-start; padding: 12px; }
        .ac-modal-box { padding: 16px; }
        .ac-modal-box--scroll { max-height: calc(100dvh - 24px); }
        .ac-modal-actions { position: sticky; bottom: -16px; margin: 16px -16px -16px; padding: 12px 16px calc(12px + env(safe-area-inset-bottom)); background: rgba(255,255,255,0.96); border-top: 1px solid #e5e7eb; justify-content: stretch; }
        .ac-modal-actions .ac-btn { flex: 1 1 160px; justify-content: center; }
        .ac-modal-box--staff .ac-modal-actions {
            margin: 12px 0 0;
            padding: 12px 0 0;
            position: static;
            background: transparent;
            border-top: 1px solid #9ca3af;
        }
        .ac-override-block { padding: 10px; }
        .ac-override-module { padding: 10px; }
        .ac-override-module-head { display: flex; flex-direction: column; gap: 4px; }
        .ac-override-row { flex-direction: column; align-items: stretch; gap: 8px; padding: 10px; }
        .ac-override-segmented { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; width: 100%; justify-content: flex-start; }
        .ac-override-choice { min-width: 0; }
        .ac-override-choice span { width: 100%; min-width: 0; padding: 8px 10px; }
        .ac-override-basis { line-height: 1.4; }
        .ac-module-access-head,
        .ac-module-access-row {
            grid-template-columns: minmax(130px, 2fr) repeat(5, minmax(56px, 1fr));
            gap: 6px;
            padding: 8px;
        }
        .ac-assign-role-caption {
            font-size: 22px;
        }
    }

    @media (max-width: 520px) {
        .ac-page .topbar-right { flex-wrap: wrap; }
        .ac-page .user-profile { flex: 1 1 auto; min-width: 0; }
        .ac-page .logout-btn-nav { width: 100%; justify-content: center; }
        .ac-stats { grid-template-columns: 1fr; }
    }
</style>

<div class="main-content ac-page">
    <?php include __DIR__ . '/../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="ac-header">
            <h1>Access Control</h1>
            <p>Manage staff accounts, roles, and permissions for your organization.</p>
        </div>

        <div class="ac-stats">
            <div class="ac-stat">
                <div class="ac-stat-val"><?php echo number_format($staffCount); ?></div>
                <div class="ac-stat-label">Staff</div>
            </div>
            <div class="ac-stat">
                <div class="ac-stat-val"><?php echo number_format($roleCount); ?></div>
                <div class="ac-stat-label">Roles</div>
            </div>
            <div class="ac-stat">
                <div class="ac-stat-val"><?php echo number_format($jobTitleCount); ?></div>
                <div class="ac-stat-label">Job Titles</div>
            </div>
            <div class="ac-stat">
                <div class="ac-stat-val"><?php echo number_format($moduleCount); ?></div>
                <div class="ac-stat-label">Modules</div>
            </div>
        </div>

        <div class="ac-tabs" role="tablist">
            <button class="ac-tab active" data-tab="staff" role="tab" aria-selected="true">
                <i class="fas fa-users"></i>&ensp;Staff
            </button>
            <button class="ac-tab" data-tab="roles" role="tab" aria-selected="false">
                <i class="fas fa-shield-alt"></i>&ensp;Roles
            </button>
            <button class="ac-tab" data-tab="permissions" role="tab" aria-selected="false">
                <i class="fas fa-lock"></i>&ensp;Permissions
            </button>
            <button class="ac-tab" data-tab="jobtitles" role="tab" aria-selected="false">
                <i class="fas fa-id-badge"></i>&ensp;Job Titles
            </button>
            <button class="ac-tab" data-tab="activity" role="tab" aria-selected="false">
                <i class="fas fa-history"></i>&ensp;Activity
            </button>
        </div>

        <!-- ═══════════════════ STAFF TAB ═══════════════════ -->
        <div id="panel-staff" class="ac-panel active">
            <div class="ac-card-header">
                <h2>Staff Directory</h2>
                <button
                    class="ac-btn ac-btn-primary"
                    id="openAddStaffBtn"
                    type="button"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to add staff accounts."
                ><i class="fas fa-plus"></i> Add Staff</button>
            </div>
            <div class="ac-staff-grid" id="staffGrid">
                <?php if (empty($staffDirectory)): ?>
                    <div class="ac-staff-empty">No staff accounts yet. Click <strong>Add Staff</strong> to create one.</div>
                <?php else: ?>
                    <?php foreach ($staffDirectory as $staff): ?>
                        <?php
                        $initials = strtoupper(mb_substr($staff['first_name'], 0, 1) . mb_substr($staff['last_name'], 0, 1));
                        $profileImageUrl = $resolveProfileImageUrl((string) ($staff['profile_image_path'] ?? ''));
                        $titleRoleNames = $staff['title_role_names'] ?? [];
                        $manualRoleNames = $staff['manual_role_names'] ?? [];
                        $roleNames = $staff['assigned_role_names'] ?? array_filter(array_map('trim', explode(',', $staff['assigned_roles'])));
                        ?>
                        <div class="ac-staff-card" data-staff-id="<?php echo (int) $staff['staff_id']; ?>">
                            <div class="ac-staff-top">
                                <div class="ac-avatar">
                                    <?php if ($profileImageUrl !== ''): ?>
                                        <img src="<?php echo htmlspecialchars($profileImageUrl); ?>" alt="<?php echo htmlspecialchars($staff['full_name']); ?>">
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($initials); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="ac-staff-info">
                                    <div class="ac-staff-name"><?php echo htmlspecialchars($staff['full_name']); ?></div>
                                    <div class="ac-staff-email"><?php echo htmlspecialchars($staff['email']); ?></div>
                                </div>
                            </div>
                            <div class="ac-staff-meta">
                                <span class="ac-pill ac-pill-blue"><i class="fas fa-user-shield" style="font-size:9px;"></i> <?php echo htmlspecialchars(ucfirst($staff['system_role'])); ?></span>
                                <?php if ($staff['job_title'] !== ''): ?>
                                    <span class="ac-pill ac-pill-purple"><i class="fas fa-id-badge" style="font-size:9px;"></i> <?php echo htmlspecialchars($staff['job_title']); ?></span>
                                <?php endif; ?>
                                <span class="ac-pill <?php echo $staff['status'] === 'active' ? 'ac-pill-green' : 'ac-pill-red'; ?>"><?php echo htmlspecialchars(ucfirst($staff['status'])); ?></span>
                            </div>
                            <div class="ac-staff-roles" data-staff-id="<?php echo (int) $staff['staff_id']; ?>">
                                <?php if (empty($roleNames) || (count($roleNames) === 1 && $roleNames[0] === '')): ?>
                                    <span class="ac-pill ac-pill-gray" style="font-style:italic;">No role assigned</span>
                                <?php else: ?>
                                    <?php if (!empty($titleRoleNames)): ?>
                                        <div class="ac-role-source-label">Title-derived</div>
                                        <?php foreach ($titleRoleNames as $rn): ?>
                                            <span class="ac-role-badge ac-role-badge--derived"><?php echo htmlspecialchars($rn); ?><span class="remove-role-x" title="Remove role" data-staff-id="<?php echo (int) $staff['staff_id']; ?>" data-role-name="<?php echo htmlspecialchars($rn); ?>" data-permission="settings.manage" data-permission-mode="replace" data-permission-message="You can view access control, but you need Manage access to remove roles.">&times;</span></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    <?php if (!empty($manualRoleNames)): ?>
                                        <div class="ac-role-source-label">Manual role</div>
                                        <?php foreach ($manualRoleNames as $rn): ?>
                                            <span class="ac-role-badge ac-role-badge--manual"><?php echo htmlspecialchars($rn); ?><span class="remove-role-x" title="Remove role" data-staff-id="<?php echo (int) $staff['staff_id']; ?>" data-role-name="<?php echo htmlspecialchars($rn); ?>" data-permission="settings.manage" data-permission-mode="replace" data-permission-message="You can view access control, but you need Manage access to remove roles.">&times;</span></span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="ac-staff-footer">
                                <button
                                    class="ac-btn ac-btn-sm assign-role-btn"
                                    type="button"
                                    data-staff-id="<?php echo (int) $staff['staff_id']; ?>"
                                    data-staff-name="<?php echo htmlspecialchars($staff['full_name']); ?>"
                                    data-permission="settings.manage"
                                    data-permission-mode="replace"
                                    data-permission-message="You can view access control, but you need Manage access to assign roles."
                                ><i class="fas fa-plus"></i> Assign Role</button>
                                <button
                                    class="ac-btn ac-btn-sm edit-staff-access-btn"
                                    type="button"
                                    data-staff-id="<?php echo (int) $staff['staff_id']; ?>"
                                    data-staff-name="<?php echo htmlspecialchars($staff['full_name']); ?>"
                                    data-staff-email="<?php echo htmlspecialchars($staff['email']); ?>"
                                    data-staff-system-role="<?php echo htmlspecialchars($staff['system_role']); ?>"
                                    data-staff-job-title="<?php echo htmlspecialchars($staff['job_title']); ?>"
                                    data-permission="settings.manage"
                                    data-permission-mode="replace"
                                    data-permission-message="You can view access control, but you need Manage access to edit staff access rules."
                                ><i class="fas fa-sliders-h"></i> Access Rules</button>
                                <button
                                    class="ac-btn ac-btn-sm ac-btn-danger delete-staff-btn"
                                    type="button"
                                    data-staff-id="<?php echo (int) $staff['staff_id']; ?>"
                                    data-staff-name="<?php echo htmlspecialchars($staff['full_name']); ?>"
                                    data-permission="settings.manage"
                                    data-permission-mode="replace"
                                    data-permission-message="You can view access control, but you need Manage access to delete staff accounts."
                                ><i class="fas fa-trash"></i></button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══════════════════ ROLES TAB ═══════════════════ -->
        <div id="panel-roles" class="ac-panel">
            <div class="ac-card-header">
                <h2>Roles</h2>
                <button
                    class="ac-btn ac-btn-primary"
                    id="openCreateRoleBtn"
                    type="button"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to create roles."
                ><i class="fas fa-plus"></i> Create Role</button>
            </div>
            <div class="ac-role-grid" id="roleGrid">
                <?php foreach ($roles as $role): ?>
                    <div class="ac-role-card" data-role-id="<?php echo htmlspecialchars($role['id']); ?>" data-role-name="<?php echo htmlspecialchars($role['name']); ?>">
                        <div class="ac-role-name"><?php echo htmlspecialchars($role['name']); ?></div>
                        <div class="ac-role-desc"><?php echo htmlspecialchars($role['description'] ?? 'No description'); ?></div>
                        <div class="ac-role-meta">
                            <?php if ((int) ($role['is_system'] ?? 0) === 1): ?>
                                <span class="ac-pill ac-pill-amber"><i class="fas fa-lock" style="font-size:10px;"></i> System</span>
                            <?php else: ?>
                                <span class="ac-pill ac-pill-gray">Custom</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="margin-top:16px; font-size:13px; color:#9ca3af;">Click a role card, then go to the <strong>Permissions</strong> tab to edit what it can access.</p>
        </div>

        <!-- ═══════════════════ PERMISSIONS TAB ═══════════════════ -->
        <div id="panel-permissions" class="ac-panel">
            <div id="permPlaceholder" class="ac-perm-placeholder">
                <i class="fas fa-shield-alt"></i>
                Select a role from the <strong>Roles</strong> tab to manage its permissions here.
            </div>
            <div id="permEditor" style="display:none;">
                <div class="ac-perm-header">
                    <div>
                        <div class="ac-perm-role-name" id="permRoleName"></div>
                        <div style="font-size:13px;color:#64748b;margin-top:2px;">Toggle which modules and actions this role can access.</div>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button
                            class="ac-btn ac-btn-success"
                            id="savePermissionsBtn"
                            type="button"
                            data-permission="settings.manage"
                            data-permission-mode="replace"
                            data-permission-message="You can view role permissions, but you need Manage access to save permission changes."
                        ><i class="fas fa-save"></i> Save Changes</button>
                        <button
                            class="ac-btn ac-btn-danger"
                            id="clearAllPermsBtn"
                            type="button"
                            data-permission="settings.manage"
                            data-permission-mode="replace"
                            data-permission-message="You can view role permissions, but you need Manage access to edit permission sets."
                        ><i class="fas fa-times"></i> Clear All</button>
                    </div>
                </div>
                <div id="permToast" class="ac-toast"></div>
                <div class="ac-perm-legend-top" aria-label="Permission legend">
                    <?php foreach ($permissionActionLegend as $legendTitle => $legendMeaning): ?>
                        <span class="ac-perm-legend-top-item">
                            <strong><?php echo htmlspecialchars($legendTitle); ?></strong>
                            <span>(<?php echo htmlspecialchars($legendMeaning); ?>)</span>
                        </span>
                    <?php endforeach; ?>
                </div>
                <div id="permModules">
                    <?php foreach ($modules as $module): ?>
                        <?php
                        $byAction = [];
                        foreach ($module['permissions'] as $perm) {
                            $byAction[$perm['action']] = $perm['permission_key'];
                        }
                        $displayActions = ['view' => 'View', 'manage' => 'Manage', 'approve' => 'Approve'];
                        ?>
                        <div class="ac-perm-module">
                            <div class="ac-perm-module-head">
                                <div class="ac-perm-module-icon"><i class="<?php echo htmlspecialchars($module['icon'] ?: 'fas fa-cube'); ?>"></i></div>
                                <div class="ac-perm-module-name"><?php echo htmlspecialchars($module['name']); ?></div>
                            </div>
                            <div class="ac-perm-actions">
                                <?php foreach ($displayActions as $actionKey => $actionLabel): ?>
                                    <?php if (!empty($byAction[$actionKey])): ?>
                                        <div class="ac-toggle-wrap">
                                            <input type="checkbox" class="perm-checkbox" id="perm_<?php echo htmlspecialchars($byAction[$actionKey]); ?>" value="<?php echo htmlspecialchars($byAction[$actionKey]); ?>">
                                            <label class="ac-toggle-label" for="perm_<?php echo htmlspecialchars($byAction[$actionKey]); ?>"><?php echo $actionLabel; ?></label>
                                        </div>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- ═══════════════════ JOB TITLES TAB ═══════════════════ -->
        <div id="panel-jobtitles" class="ac-panel">
            <div class="ac-card-header">
                <h2>Job Titles</h2>
                <button
                    class="ac-btn ac-btn-primary"
                    id="openAddJobTitleBtn"
                    type="button"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to create job titles."
                ><i class="fas fa-plus"></i> Add Title</button>
            </div>
            <p style="font-size:12px;color:#64748b;margin:0 0 14px;">Job titles can bundle multiple RBAC roles. When you assign a title to staff, the title-derived roles auto-fill but still stay editable before save.</p>
            <div class="ac-jt-grid" id="jtGrid">
                <?php if (empty($jobTitles)): ?>
                    <div class="ac-staff-empty">No job titles defined yet. Click <strong>Add Title</strong> to create one.</div>
                <?php else: ?>
                    <?php foreach ($jobTitles as $jt): ?>
                        <div class="ac-jt-card" data-job-title-id="<?php echo (int) $jt['id']; ?>">
                            <div class="ac-jt-name"><i class="fas fa-id-badge" style="font-size:11px;color:#7c3aed;margin-right:4px;"></i> <?php echo htmlspecialchars($jt['title']); ?></div>
                            <?php if (!empty($jt['description'])): ?>
                                <div class="ac-jt-desc"><?php echo htmlspecialchars($jt['description']); ?></div>
                            <?php endif; ?>
                            <div class="ac-jt-role">
                                <?php if (!empty($jt['role_names'])): ?>
                                    <?php foreach ($jt['role_names'] as $roleName): ?>
                                        <span class="ac-pill ac-pill-amber"><i class="fas fa-shield-alt" style="font-size:9px;"></i> <?php echo htmlspecialchars($roleName); ?></span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <span class="ac-pill ac-pill-gray">No linked roles</span>
                                <?php endif; ?>
                            </div>
                            <div class="ac-inline-actions">
                                <button
                                    class="ac-btn ac-btn-sm edit-job-title-btn"
                                    type="button"
                                    data-job-title-id="<?php echo (int) $jt['id']; ?>"
                                    data-permission="settings.manage"
                                    data-permission-mode="replace"
                                    data-permission-message="You can view job title bundles, but you need Manage access to edit job titles."
                                >Edit</button>
                                <button
                                    class="ac-btn ac-btn-sm sync-job-title-btn"
                                    type="button"
                                    data-job-title-id="<?php echo (int) $jt['id']; ?>"
                                    data-permission="settings.manage"
                                    data-permission-mode="replace"
                                    data-permission-message="You can view job title bundles, but you need Manage access to apply changes to staff."
                                >Apply to Existing Staff</button>
                                <span class="ac-pill ac-pill-blue"><?php echo (int) ($jt['linked_staff_count'] ?? 0); ?> linked staff</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ═══════════════════ ACTIVITY TAB ═══════════════════ -->
        <div id="panel-activity" class="ac-panel">
            <div class="ac-card-header">
                <h2>Recent Activity</h2>
                <button class="ac-btn" id="refreshAuditBtn" type="button"><i class="fas fa-sync-alt"></i> Refresh</button>
            </div>
            <div class="ac-timeline" id="auditTimeline">
                <div class="ac-timeline-empty">Loading activity...</div>
            </div>
            <div class="ac-pager" id="auditPager" style="display:none;">
                <div class="ac-pager-info" id="auditPageInfo">Showing 0 entries</div>
                <div style="display:flex;gap:8px;">
                    <button class="ac-btn ac-btn-sm" id="auditPrevBtn" type="button" disabled><i class="fas fa-chevron-left"></i> Prev</button>
                    <button class="ac-btn ac-btn-sm" id="auditNextBtn" type="button" disabled>Next <i class="fas fa-chevron-right"></i></button>
                </div>
            </div>
        </div>

    </div><!-- .page-content -->
</div><!-- .main-content -->

<!-- ═══════════════════ MODAL: Add Staff ═══════════════════ -->
<div id="addStaffModal" class="ac-modal" aria-hidden="true">
    <div class="ac-modal-box ac-modal-box--wide ac-modal-box--scroll ac-modal-box--staff">
        <div class="ac-modal-title">Add Staff Account</div>
        <div class="ac-modal-subtitle">Create a login, choose a job title bundle, and keep the final access editable in one place.</div>
        <form id="createStaffForm" enctype="multipart/form-data">
            <div class="ac-staff-form-shell">
                <div class="ac-staff-basic-grid">
                    <div class="ac-field">
                        <label for="staffFirstName">First Name</label>
                        <input class="ac-input" id="staffFirstName" name="first_name" required>
                    </div>
                    <div class="ac-field">
                        <label for="staffLastName">Last Name</label>
                        <input class="ac-input" id="staffLastName" name="last_name" required>
                    </div>
                    <div class="ac-field">
                        <label for="staffEmail">Email</label>
                        <input class="ac-input" id="staffEmail" name="email" type="email" autocomplete="username" required>
                    </div>
                    <div class="ac-field">
                        <label for="staffPassword">Password</label>
                        <input class="ac-input" id="staffPassword" name="password" type="password" minlength="8" autocomplete="new-password" required>
                        <span class="ac-hint">Minimum 8 characters</span>
                    </div>
                </div>

                <hr class="ac-staff-divider">

                <div class="ac-staff-inline-row">
                    <div class="ac-field">
                        <label for="staffJobTitle">Job Title</label>
                        <select class="ac-select" id="staffJobTitle" name="job_title_id">
                            <option value="">Select job title...</option>
                            <?php foreach ($jobTitles ?? [] as $jt): ?>
                                <option value="<?php echo (int) $jt['id']; ?>" data-title="<?php echo htmlspecialchars($jt['title']); ?>" data-role-ids="<?php echo htmlspecialchars(json_encode($jt['role_ids'] ?? []), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($jt['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="ac-hint">Selecting a title auto-fills title-derived roles, but you can still change them before saving.</span>
                    </div>
                    <div class="ac-field">
                        <label for="staffSystemRole">System Access</label>
                        <select class="ac-select" id="staffSystemRole" name="system_role">
                            <option value="staff">Staff</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                </div>

                <input type="hidden" id="staffJobTitleLabel" name="job_title" value="">

                <div class="ac-upload-row">
                    <label for="staffProfilePicture" style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;">Profile Picture</label>
                    <input class="ac-input ac-file-hidden" id="staffProfilePicture" name="profile_picture" type="file" accept="image/jpeg,image/png,image/webp">
                    <label class="ac-upload-chip" for="staffProfilePicture">file para sa profile pic nila</label>
                    <span class="ac-upload-filename" id="staffProfileFileName">No file chosen</span>
                    <span class="ac-hint" style="display:block;margin-top:6px;">Accepted formats: JPG, PNG, WEBP. Maximum size: 5MB.</span>
                    <div class="ac-profile-upload-preview" id="staffProfilePreview" aria-hidden="true">
                        <img id="staffProfilePreviewImg" alt="Profile preview">
                    </div>
                </div>

                <div class="ac-staff-matrix-box">
                    <div class="ac-field" style="margin-bottom:8px;">
                        <label>Module Access and CRUD Permissions</label>
                    </div>
                    <div class="ac-module-access-wrap" id="staffModuleAccessMatrix">
                        <div class="ac-module-access-head">
                            <div>Job title / modules</div>
                            <div style="text-align:center;">System Access</div>
                            <div style="text-align:center;">Create</div>
                            <div style="text-align:center;">Read</div>
                            <div style="text-align:center;">Update</div>
                            <div style="text-align:center;">Delete</div>
                        </div>
                        <?php foreach ($modules as $module): ?>
                            <?php
                            $moduleSlug = strtolower((string) ($module['slug'] ?? ''));
                            if ($moduleSlug === '') {
                                continue;
                            }
                            $actionMap = [];
                            foreach (($module['permissions'] ?? []) as $permission) {
                                $actionMap[(string) ($permission['action'] ?? '')] = (string) ($permission['permission_key'] ?? '');
                            }
                            ?>
                            <div
                                class="ac-module-access-row is-disabled"
                                data-module-row
                                data-module-slug="<?php echo htmlspecialchars($moduleSlug); ?>"
                                data-view-key="<?php echo htmlspecialchars($actionMap['view'] ?? ($moduleSlug . '.view')); ?>"
                                data-manage-key="<?php echo htmlspecialchars($actionMap['manage'] ?? ($moduleSlug . '.manage')); ?>"
                                data-approve-key="<?php echo htmlspecialchars($actionMap['approve'] ?? ($moduleSlug . '.approve')); ?>"
                            >
                                <div class="ac-module-name-cell"><span class="ac-module-name-text"><?php echo htmlspecialchars((string) ($module['name'] ?? ucfirst($moduleSlug))); ?></span></div>
                                <label class="ac-module-toggle-cell"><input type="checkbox" class="ac-module-toggle" data-module-enable></label>
                                <label class="ac-module-toggle-cell"><input type="checkbox" data-module-action="create" disabled></label>
                                <label class="ac-module-toggle-cell"><input type="checkbox" data-module-action="read" disabled></label>
                                <label class="ac-module-toggle-cell"><input type="checkbox" data-module-action="update" disabled></label>
                                <label class="ac-module-toggle-cell"><input type="checkbox" data-module-action="delete" disabled></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <span class="ac-hint" style="display:block;margin-top:8px;">Create, Update, and Delete are enforced together as Manage in the current RBAC engine.</span>
                </div>

                <div class="ac-assign-role-caption">Assign role nila</div>

                <div class="ac-staff-inline-row">
                    <div class="ac-field">
                        <label>Title-derived roles</label>
                        <div class="ac-hint" style="margin-bottom:8px;">These come from the selected job title and stay editable.</div>
                        <div class="ac-role-checklist" id="staffTitleRoleChecklist">
                            <span class="ac-pill ac-pill-gray">Choose a job title to preload roles</span>
                        </div>
                    </div>
                    <div class="ac-field">
                        <label for="staffManualRoles">Manual role overrides</label>
                        <select class="ac-select" id="staffManualRoles" name="manual_role_ids[]" multiple size="6">
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role['id']); ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="ac-hint">Add any extra manual role on top of the title-derived bundle.</span>
                        <div style="margin-top:10px;">
                            <label for="staffNotes">Notes <span style="font-weight:400;color:#6b7280;">(optional)</span></label>
                            <input class="ac-input" id="staffNotes" name="notes" placeholder="Assignment notes">
                        </div>
                    </div>
                </div>
            </div>
            <div id="createStaffToast" class="ac-toast"></div>
            <div class="ac-modal-actions">
                <button class="ac-btn" type="button" data-close-modal="addStaffModal">Cancel</button>
                <button
                    class="ac-btn ac-btn-primary"
                    type="submit"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to create staff accounts."
                ><i class="fas fa-plus"></i> Create Staff</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════ MODAL: Create Role ═══════════════════ -->
<div id="createRoleModal" class="ac-modal" aria-hidden="true">
    <div class="ac-modal-box">
        <div class="ac-modal-title">Create Custom Role</div>
        <div class="ac-modal-subtitle">Add a new permission bundle. Optionally copy from an existing role.</div>
        <form id="createRoleForm">
            <div class="ac-form-row">
                <div class="ac-field">
                    <label for="customRoleName">Role Name</label>
                    <input class="ac-input" id="customRoleName" name="name" maxlength="120" required>
                </div>
                <div class="ac-field">
                    <label for="copyFromRoleId">Copy Permissions From</label>
                    <select class="ac-select" id="copyFromRoleId" name="copy_from_role_id">
                        <option value="">Start empty</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?php echo htmlspecialchars($role['id']); ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="ac-field">
                <label for="customRoleDescription">Description</label>
                <textarea class="ac-textarea" id="customRoleDescription" name="description" maxlength="255" placeholder="Describe what this role is for..."></textarea>
            </div>
            <div id="createRoleToast" class="ac-toast"></div>
            <div class="ac-modal-actions">
                <button class="ac-btn" type="button" data-close-modal="createRoleModal">Cancel</button>
                <button
                    class="ac-btn ac-btn-primary"
                    type="submit"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to create roles."
                ><i class="fas fa-plus"></i> Create Role</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════ MODAL: Quick Assign Role ═══════════════════ -->
<div id="assignRoleModal" class="ac-modal" aria-hidden="true">
    <div class="ac-modal-box">
        <div class="ac-modal-title">Assign Role</div>
        <div class="ac-modal-subtitle" id="assignModalSubtitle">Select a role to assign.</div>
        <div class="ac-field">
            <label for="assignRoleId">Role</label>
            <select class="ac-select" id="assignRoleId">
                <option value="">Choose a role...</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?php echo htmlspecialchars($role['id']); ?>" data-role-name="<?php echo htmlspecialchars($role['name']); ?>"><?php echo htmlspecialchars($role['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div id="assignRoleToast" class="ac-toast"></div>
        <div class="ac-modal-actions">
            <button class="ac-btn" type="button" data-close-modal="assignRoleModal">Cancel</button>
            <button
                class="ac-btn ac-btn-primary"
                id="confirmAssignRoleBtn"
                type="button"
                data-permission="settings.manage"
                data-permission-mode="replace"
                data-permission-message="You can view access control, but you need Manage access to assign roles."
            ><i class="fas fa-check"></i> Assign</button>
        </div>
    </div>
</div>

<!-- ═══════════════════ MODAL: Staff Access Rules ═══════════════════ -->
<div id="staffAccessModal" class="ac-modal" aria-hidden="true">
    <div class="ac-modal-box ac-modal-box--wide ac-modal-box--scroll">
        <div class="ac-modal-title" id="staffAccessModalTitle">Access Rules</div>
        <div class="ac-modal-subtitle" id="staffAccessModalSubtitle">Fine-tune one staff member without changing the reusable role and job title templates.</div>
        <form id="staffAccessForm">
            <input type="hidden" id="staffAccessStaffId" name="staff_id" value="">
            <div class="ac-override-block" data-override-scope="staff-access">
                <div class="ac-override-summary" id="staffAccessSummary">
                    <span class="ac-pill ac-pill-gray">Loading access summary...</span>
                </div>
                <div class="ac-hidden-inputs" data-override-hidden="allow">
                    <input type="hidden" name="allow_permission_keys[]" value="">
                </div>
                <div class="ac-hidden-inputs" data-override-hidden="deny">
                    <input type="hidden" name="deny_permission_keys[]" value="">
                </div>
                <?php $renderStaffOverrideMatrix($modules, $staffOverrideActionLabels, 'staff-access'); ?>
            </div>
            <div class="ac-field" style="margin-top:14px;">
                <label for="staffAccessNotes">Notes <span style="font-weight:400;color:#9ca3af;">(optional)</span></label>
                <input class="ac-input" id="staffAccessNotes" name="notes" placeholder="Why this staff member needs a direct exception">
            </div>
            <div id="staffAccessToast" class="ac-toast"></div>
            <div class="ac-modal-actions">
                <button class="ac-btn" type="button" data-close-modal="staffAccessModal">Cancel</button>
                <button
                    class="ac-btn ac-btn-primary"
                    id="saveStaffAccessBtn"
                    type="submit"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to save staff access rules."
                ><i class="fas fa-save"></i> Save Access Rules</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════ MODAL: Delete Staff ═══════════════════ -->
<div id="deleteStaffModal" class="ac-modal" aria-hidden="true">
    <div class="ac-modal-box">
        <div class="ac-modal-title" style="color:#dc2626;">Delete Staff Account</div>
        <div class="ac-modal-subtitle" id="deleteStaffMessage">This action cannot be undone.</div>
        <form id="deleteStaffForm">
            <input id="deleteStaffUsername" type="text" autocomplete="username" value="<?php echo htmlspecialchars((string) ($_SESSION['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" tabindex="-1" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;pointer-events:none;">
            <div class="ac-field">
                <label for="deleteStaffPassword">Enter your password to confirm</label>
                <input class="ac-input" id="deleteStaffPassword" type="password" autocomplete="current-password" placeholder="Admin password">
            </div>
            <div id="deleteStaffToast" class="ac-toast"></div>
            <div class="ac-modal-actions">
                <button class="ac-btn" type="button" data-close-modal="deleteStaffModal">Cancel</button>
                <button
                    class="ac-btn ac-btn-danger"
                    id="confirmDeleteStaffBtn"
                    type="button"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view access control, but you need Manage access to delete staff accounts."
                ><i class="fas fa-trash"></i> Delete</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════ MODAL: Add Job Title ═══════════════════ -->
<div id="addJobTitleModal" class="ac-modal" aria-hidden="true">
    <div class="ac-modal-box">
        <div class="ac-modal-title" id="jobTitleModalTitle">Add Job Title</div>
        <div class="ac-modal-subtitle">Define a reusable position and attach multiple roles that can be pushed to existing staff when needed.</div>
        <form id="createJobTitleForm">
            <input type="hidden" id="jtId" name="job_title_id" value="">
            <div class="ac-field">
                <label for="jtTitle">Title</label>
                <input class="ac-input" id="jtTitle" name="title" required maxlength="120" placeholder="e.g. Service Advisor">
            </div>
            <div class="ac-field">
                <label for="jtDescription">Description <span style="font-weight:400;color:#9ca3af;">(optional)</span></label>
                <input class="ac-input" id="jtDescription" name="description" maxlength="255" placeholder="Brief description of this position">
            </div>
            <div class="ac-field">
                <label>Linked roles</label>
                <div class="ac-role-checklist">
                    <?php foreach ($roles as $role): ?>
                        <label class="ac-check-chip">
                            <input type="checkbox" name="role_ids[]" value="<?php echo htmlspecialchars($role['id']); ?>">
                            <span><?php echo htmlspecialchars($role['name']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <span class="ac-hint">You can attach multiple roles to each title bundle.</span>
            </div>
            <div class="ac-field">
                <label class="ac-check-chip" for="jtApplyToExisting">
                    <input id="jtApplyToExisting" type="checkbox" name="apply_to_existing_staff" value="1">
                    <span>Apply to Existing Staff</span>
                </label>
                <span class="ac-hint">Use this when editing a title and you want current staff with that title to pick up the updated bundle.</span>
            </div>
            <div id="createJobTitleToast" class="ac-toast"></div>
            <div class="ac-modal-actions">
                <button class="ac-btn" type="button" data-close-modal="addJobTitleModal">Cancel</button>
                <button
                    class="ac-btn ac-btn-primary"
                    type="submit"
                    id="saveJobTitleBtn"
                    data-permission="settings.manage"
                    data-permission-mode="replace"
                    data-permission-message="You can view job title bundles, but you need Manage access to save job titles."
                ><i class="fas fa-plus"></i> Save Title</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    /* ── Refs ── */
    const BASE = <?php echo json_encode(rtrim(base_url(), '/') . '/'); ?>;
    const checkboxes = Array.from(document.querySelectorAll('.perm-checkbox'));
    const staffGrid = document.getElementById('staffGrid');
    const roleGrid = document.getElementById('roleGrid');
    const jtGrid = document.getElementById('jtGrid');
    const permEditor = document.getElementById('permEditor');
    const permPlaceholder = document.getElementById('permPlaceholder');
    const permRoleName = document.getElementById('permRoleName');
    const permToast = document.getElementById('permToast');
    const saveBtn = document.getElementById('savePermissionsBtn');
    const clearAllBtn = document.getElementById('clearAllPermsBtn');
    const createStaffForm = document.getElementById('createStaffForm');
    const createRoleForm = document.getElementById('createRoleForm');
    const createJTForm = document.getElementById('createJobTitleForm');
    const assignRoleIdSelect = document.getElementById('assignRoleId');
    const auditTimeline = document.getElementById('auditTimeline');
    const auditPager = document.getElementById('auditPager');
    const auditPageInfo = document.getElementById('auditPageInfo');
    const auditPrevBtn = document.getElementById('auditPrevBtn');
    const auditNextBtn = document.getElementById('auditNextBtn');
    const staffJobTitleSelect = document.getElementById('staffJobTitle');
    const staffJobTitleLabelInput = document.getElementById('staffJobTitleLabel');
    const staffTitleRoleChecklist = document.getElementById('staffTitleRoleChecklist');
    const staffManualRolesSelect = document.getElementById('staffManualRoles');
    const openAddStaffBtn = document.getElementById('openAddStaffBtn');
    const openCreateRoleBtn = document.getElementById('openCreateRoleBtn');
    const openAddJTBtn = document.getElementById('openAddJobTitleBtn');
    const createStaffToast = document.getElementById('createStaffToast');
    const createRoleToast = document.getElementById('createRoleToast');
    const createJobTitleToast = document.getElementById('createJobTitleToast');
    const staffProfilePictureInput = document.getElementById('staffProfilePicture');
    const staffProfileFileName = document.getElementById('staffProfileFileName');
    const staffProfilePreview = document.getElementById('staffProfilePreview');
    const staffProfilePreviewImg = document.getElementById('staffProfilePreviewImg');
    const staffModuleAccessMatrix = document.getElementById('staffModuleAccessMatrix');
    const staffModuleRows = Array.from(document.querySelectorAll('[data-module-row]'));
    const jobTitleModalTitle = document.getElementById('jobTitleModalTitle');
    const saveJobTitleBtn = document.getElementById('saveJobTitleBtn');
    const jtIdInput = document.getElementById('jtId');
    const jtApplyToExisting = document.getElementById('jtApplyToExisting');
    const jtRoleCheckboxes = Array.from(document.querySelectorAll('input[name="role_ids[]"]'));
    const staffAccessForm = document.getElementById('staffAccessForm');
    const staffAccessScope = document.querySelector('[data-override-scope="staff-access"]');
    const staffAccessModalTitle = document.getElementById('staffAccessModalTitle');
    const staffAccessModalSubtitle = document.getElementById('staffAccessModalSubtitle');
    const staffAccessSummary = document.getElementById('staffAccessSummary');
    const staffAccessToast = document.getElementById('staffAccessToast');
    const staffAccessStaffIdInput = document.getElementById('staffAccessStaffId');
    const staffAccessNotesInput = document.getElementById('staffAccessNotes');
    const saveStaffAccessBtn = document.getElementById('saveStaffAccessBtn');

    let activeRoleId = '';
    let activeRoleName = '';
    let lastRequestId = 0;
    let pendingDeleteStaffId = null;
    let pendingAssignStaffId = null;
    let pendingAccessStaffMeta = null;
    let auditLimit = 10;
    let auditOffset = 0;
    let auditTotal = 0;

    /* ── Roles data for lookups ── */
    const rolesData = <?php echo json_encode(array_map(function ($role) {
        return [
            'id' => (string) $role['id'],
            'name' => (string) $role['name'],
        ];
    }, $roles)); ?>;
    const jobTitlesData = <?php echo json_encode(array_map(function ($jobTitle) {
        return [
            'id' => (int) ($jobTitle['id'] ?? 0),
            'title' => (string) ($jobTitle['title'] ?? ''),
            'description' => (string) ($jobTitle['description'] ?? ''),
            'role_ids' => array_values(array_map('strval', $jobTitle['role_ids'] ?? [])),
            'role_names' => array_values(array_map('strval', $jobTitle['role_names'] ?? [])),
            'roles' => array_values(array_map(function ($role) {
                return [
                    'id' => (string) ($role['id'] ?? ''),
                    'name' => (string) ($role['name'] ?? ''),
                ];
            }, $jobTitle['roles'] ?? [])),
            'linked_staff_count' => (int) ($jobTitle['linked_staff_count'] ?? 0),
        ];
    }, $jobTitles ?? [])); ?>;
    function getRoleNameById(id) {
        const r = rolesData.find(function(r) { return r.id === String(id); });
        return r ? r.name : '';
    }
    function getRoleIdByName(name) {
        const n = String(name).trim().toLowerCase();
        const r = rolesData.find(function(r) { return r.name.toLowerCase() === n; });
        return r ? r.id : '';
    }

    /* ── Utilities ── */
    function esc(v) {
        return String(v == null ? '' : v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
    function labelFromKey(key) {
        return String(key||'').split(/[._]/).filter(Boolean).map(function(p) { return p.charAt(0).toUpperCase()+p.slice(1); }).join(' ');
    }
    function toast(el, msg, type) {
        el.textContent = msg;
        el.className = 'ac-toast show ' + (type || 'info');
        clearTimeout(el._tid);
        if (type !== 'error') { el._tid = setTimeout(function() { el.className = 'ac-toast'; }, 4000); }
    }
    var roleRevokeGateAttrs = ' data-permission="settings.manage" data-permission-mode="replace" data-permission-message="You can view access control, but you need Manage access to remove roles."';
    async function syncRbacImmediately(changeType, affectedStaffId) {
        var rbac = window.rbacPermissions || null;
        if (!rbac) {
            return;
        }

        var payload = {
            type: changeType || 'rbac-updated',
            affected_staff_id: Number(affectedStaffId || 0),
            happened_at: Date.now()
        };

        try {
            if (typeof rbac.notifyRoleMutation === 'function') {
                await rbac.notifyRoleMutation(payload);
                return;
            }
            if (typeof rbac.refreshNow === 'function') {
                await rbac.refreshNow();
                return;
            }
            if (rbac.store && typeof rbac.store.refreshNow === 'function') {
                await rbac.store.refreshNow();
                return;
            }
            if (rbac.store && typeof rbac.store.refresh === 'function') {
                await rbac.store.refresh(true);
            }
        } catch (error) {
            // no-op
        }
    }
    function applyMutationRbacState(payload) {
        var rbac = window.rbacPermissions || null;
        if (!rbac || !payload || typeof payload !== 'object') {
            return;
        }

        try {
            if (typeof rbac.consumeMutationPayload === 'function') {
                rbac.consumeMutationPayload(payload);
                return;
            }

            if (payload.session_rbac_state && typeof rbac.applyStateSnapshot === 'function') {
                rbac.applyStateSnapshot(payload.session_rbac_state);
            }
        } catch (error) {
            // no-op
        }
    }
    function uniqueStrings(values) {
        return Array.from(new Set((values || []).map(function(value) {
            return String(value || '').trim();
        }).filter(Boolean)));
    }
    function normalizeRoleNames(values) {
        return uniqueStrings((values || []).map(function(value) {
            if (value && typeof value === 'object') {
                return value.name || '';
            }
            return value;
        }));
    }
    function getSelectedValues(select) {
        if (!select) return [];
        return Array.from(select.options).filter(function(option) {
            return option.selected;
        }).map(function(option) {
            return String(option.value || '');
        }).filter(Boolean);
    }
    function setSelectedValues(select, values) {
        if (!select) return;
        var allowed = new Set(uniqueStrings(values));
        Array.from(select.options).forEach(function(option) {
            option.selected = allowed.has(String(option.value || ''));
        });
    }
    function setCheckedRoleIds(inputs, roleIds) {
        var allowed = new Set(uniqueStrings(roleIds));
        (inputs || []).forEach(function(input) {
            input.checked = allowed.has(String(input.value || ''));
        });
    }
    function getCheckedRoleIds(container) {
        if (!container) return [];
        return uniqueStrings(Array.from(container.querySelectorAll('input[type="checkbox"]:checked')).map(function(input) {
            return String(input.value || '');
        }));
    }
    function getJobTitleById(id) {
        var normalized = String(id || '');
        if (normalized === '') return null;
        return jobTitlesData.find(function(jobTitle) {
            return String(jobTitle.id) === normalized;
        }) || null;
    }
    function getRenderableJobTitleRoles(jobTitle) {
        if (!jobTitle) return [];
        if (Array.isArray(jobTitle.roles) && jobTitle.roles.length > 0) {
            return jobTitle.roles.map(function(role) {
                return {
                    id: String(role.id || ''),
                    name: String(role.name || getRoleNameById(role.id)),
                };
            }).filter(function(role) {
                return role.id !== '' && role.name !== '';
            });
        }
        return uniqueStrings(jobTitle.role_ids || []).map(function(roleId) {
            return {
                id: roleId,
                name: getRoleNameById(roleId),
            };
        }).filter(function(role) {
            return role.name !== '';
        });
    }
    function renderTitleRoleChecklist(jobTitle) {
        if (!staffTitleRoleChecklist) return;
        if (!jobTitle) {
            staffTitleRoleChecklist.innerHTML = '<span class="ac-pill ac-pill-gray">Choose a job title to preload roles</span>';
            return;
        }
        var roles = getRenderableJobTitleRoles(jobTitle);
        if (roles.length === 0) {
            staffTitleRoleChecklist.innerHTML = '<span class="ac-pill ac-pill-gray">This title does not have linked roles yet</span>';
            return;
        }
        staffTitleRoleChecklist.innerHTML = roles.map(function(role) {
            return '<label class="ac-check-chip">' +
                '<input type="checkbox" value="' + esc(role.id) + '" checked>' +
                '<span>' + esc(role.name) + '</span>' +
            '</label>';
        }).join('');
    }
    function syncStaffJobTitleState() {
        var jobTitle = getJobTitleById(staffJobTitleSelect ? staffJobTitleSelect.value : '');
        var titleRoleIds = uniqueStrings(jobTitle ? (jobTitle.role_ids || []) : []);
        if (staffJobTitleLabelInput) {
            staffJobTitleLabelInput.value = jobTitle ? String(jobTitle.title || '') : '';
        }
        renderTitleRoleChecklist(jobTitle);
        if (staffManualRolesSelect && titleRoleIds.length > 0) {
            setSelectedValues(staffManualRolesSelect, getSelectedValues(staffManualRolesSelect).filter(function(roleId) {
                return titleRoleIds.indexOf(roleId) === -1;
            }));
        }
    }
    function setStaffProfilePreview(file) {
        if (!staffProfilePreview || !staffProfilePreviewImg) return;
        if (!file) {
            staffProfilePreview.style.display = 'none';
            staffProfilePreviewImg.removeAttribute('src');
            if (staffProfileFileName) {
                staffProfileFileName.textContent = 'No file chosen';
            }
            return;
        }

        if (staffProfileFileName) {
            staffProfileFileName.textContent = file.name || 'Selected file';
        }
        var objectUrl = URL.createObjectURL(file);
        staffProfilePreviewImg.src = objectUrl;
        staffProfilePreview.style.display = 'block';
        staffProfilePreviewImg.onload = function() {
            URL.revokeObjectURL(objectUrl);
        };
    }
    function getModuleActionInput(row, action) {
        return row ? row.querySelector('input[data-module-action="' + action + '"]') : null;
    }
    function setModuleRowEnabled(row, enabled) {
        if (!row) return;
        row.classList.toggle('is-disabled', !enabled);

        ['create', 'read', 'update', 'delete'].forEach(function(action) {
            var input = getModuleActionInput(row, action);
            if (!input) return;
            input.disabled = !enabled;
            if (!enabled) {
                input.checked = false;
            }
        });

        if (enabled) {
            var readInput = getModuleActionInput(row, 'read');
            var hasCheckedAction = ['create', 'read', 'update', 'delete'].some(function(action) {
                var input = getModuleActionInput(row, action);
                return !!(input && input.checked);
            });
            if (!hasCheckedAction && readInput) {
                readInput.checked = true;
            }
        }
    }
    function syncModuleCrudRow(row, changedAction) {
        if (!row) return;

        var moduleToggle = row.querySelector('[data-module-enable]');
        var readInput = getModuleActionInput(row, 'read');
        var createInput = getModuleActionInput(row, 'create');
        var updateInput = getModuleActionInput(row, 'update');
        var deleteInput = getModuleActionInput(row, 'delete');

        if (!moduleToggle || !readInput || !createInput || !updateInput || !deleteInput) {
            return;
        }

        if (changedAction === 'create' || changedAction === 'update' || changedAction === 'delete') {
            var nextState = (changedAction === 'create' ? createInput : changedAction === 'update' ? updateInput : deleteInput).checked;
            createInput.checked = nextState;
            updateInput.checked = nextState;
            deleteInput.checked = nextState;
            if (nextState) {
                readInput.checked = true;
            }
        }

        if (changedAction === 'read' && !readInput.checked) {
            createInput.checked = false;
            updateInput.checked = false;
            deleteInput.checked = false;
        }

        var hasAnyCrud = createInput.checked || updateInput.checked || deleteInput.checked;
        if (hasAnyCrud && !readInput.checked) {
            readInput.checked = true;
        }

        var hasAnyAccess = readInput.checked || hasAnyCrud;
        moduleToggle.checked = hasAnyAccess;
        setModuleRowEnabled(row, moduleToggle.checked);
    }
    function resetStaffModuleMatrix() {
        staffModuleRows.forEach(function(row) {
            var moduleToggle = row.querySelector('[data-module-enable]');
            if (moduleToggle) {
                moduleToggle.checked = false;
            }
            setModuleRowEnabled(row, false);
        });
    }
    function collectStaffModuleAccessSelections() {
        var moduleAccess = {};
        staffModuleRows.forEach(function(row) {
            var moduleSlug = String(row.dataset.moduleSlug || '').trim();
            if (!moduleSlug) {
                return;
            }

            var moduleToggle = row.querySelector('[data-module-enable]');
            var readInput = getModuleActionInput(row, 'read');
            var createInput = getModuleActionInput(row, 'create');
            var updateInput = getModuleActionInput(row, 'update');
            var deleteInput = getModuleActionInput(row, 'delete');
            var enabled = !!(moduleToggle && moduleToggle.checked);

            moduleAccess[moduleSlug] = {
                slug: moduleSlug,
                enabled: enabled,
                read: enabled && !!(readInput && readInput.checked),
                create: enabled && !!(createInput && createInput.checked),
                update: enabled && !!(updateInput && updateInput.checked),
                delete: enabled && !!(deleteInput && deleteInput.checked),
                approve: false
            };
        });

        return moduleAccess;
    }
    function countEnabledModules(moduleAccess) {
        return Object.keys(moduleAccess || {}).reduce(function(total, slug) {
            return total + ((moduleAccess[slug] && moduleAccess[slug].enabled) ? 1 : 0);
        }, 0);
    }
    function renderRoleBadgeSection(staffId, label, className, roleNames) {
        if (roleNames.length === 0) return '';
        return '<div class="ac-role-source-label">' + esc(label) + '</div>' + roleNames.map(function(roleName) {
            return '<span class="ac-role-badge ' + className + '">' +
                esc(roleName) +
                '<span class="remove-role-x" title="Remove role" data-staff-id="' + staffId + '" data-role-name="' + esc(roleName) + '"' + roleRevokeGateAttrs + '>&times;</span>' +
            '</span>';
        }).join('');
    }
    function updateStaffRolesBadges(staffId, payload) {
        var container = staffGrid ? staffGrid.querySelector('.ac-staff-roles[data-staff-id="' + staffId + '"]') : null;
        if (!container) return;
        var titleRoleNames = [];
        var manualRoleNames = [];
        var assignedRoleNames = [];
        if (Array.isArray(payload)) {
            assignedRoleNames = normalizeRoleNames(payload);
        } else if (payload && typeof payload === 'object') {
            titleRoleNames = normalizeRoleNames(payload.title_role_names || payload.title_roles || []);
            manualRoleNames = normalizeRoleNames(payload.manual_role_names || payload.manual_roles || []);
            if (Array.isArray(payload.assigned_roles)) {
                assignedRoleNames = normalizeRoleNames(payload.assigned_roles);
            } else if (typeof payload.assigned_roles === 'string') {
                assignedRoleNames = uniqueStrings(payload.assigned_roles.split(','));
            } else {
                assignedRoleNames = uniqueStrings([].concat(titleRoleNames, manualRoleNames));
            }
        }
        if (titleRoleNames.length === 0 && manualRoleNames.length === 0 && assignedRoleNames.length === 0) {
            container.innerHTML = '<span class="ac-pill ac-pill-gray" style="font-style:italic;">No role assigned</span>';
            if (window.rbacPermissions && typeof window.rbacPermissions.reapplyGates === 'function') {
                window.rbacPermissions.reapplyGates();
            }
            return;
        }
        if (titleRoleNames.length > 0 || manualRoleNames.length > 0) {
            container.innerHTML =
                renderRoleBadgeSection(staffId, 'Title-derived', 'ac-role-badge--derived', titleRoleNames) +
                renderRoleBadgeSection(staffId, 'Manual role', 'ac-role-badge--manual', manualRoleNames);
            if (window.rbacPermissions && typeof window.rbacPermissions.reapplyGates === 'function') {
                window.rbacPermissions.reapplyGates();
            }
            return;
        }
        assignedRoleNames.sort();
        container.innerHTML = assignedRoleNames.map(function(roleName) {
            return '<span class="ac-role-badge">' +
                esc(roleName) +
                '<span class="remove-role-x" title="Remove role" data-staff-id="' + staffId + '" data-role-name="' + esc(roleName) + '"' + roleRevokeGateAttrs + '>&times;</span>' +
            '</span>';
        }).join('');
        if (window.rbacPermissions && typeof window.rbacPermissions.reapplyGates === 'function') {
            window.rbacPermissions.reapplyGates();
        }
    }
    function resetJobTitleForm() {
        if (!createJTForm) return;
        createJTForm.reset();
        if (jtIdInput) {
            jtIdInput.value = '';
        }
        setCheckedRoleIds(jtRoleCheckboxes, []);
        if (jobTitleModalTitle) {
            jobTitleModalTitle.textContent = 'Add Job Title';
        }
        if (saveJobTitleBtn) {
            saveJobTitleBtn.innerHTML = '<i class="fas fa-plus"></i> Save Title';
        }
        if (jtApplyToExisting) {
            jtApplyToExisting.checked = false;
            jtApplyToExisting.disabled = true;
        }
        if (createJobTitleToast) {
            createJobTitleToast.className = 'ac-toast';
            createJobTitleToast.textContent = '';
        }
    }
    function populateJobTitleForm(jobTitle) {
        resetJobTitleForm();
        if (!jobTitle || !createJTForm) return;
        if (jtIdInput) {
            jtIdInput.value = String(jobTitle.id || '');
        }
        createJTForm.elements.title.value = String(jobTitle.title || '');
        createJTForm.elements.description.value = String(jobTitle.description || '');
        setCheckedRoleIds(jtRoleCheckboxes, jobTitle.role_ids || []);
        if (jobTitleModalTitle) {
            jobTitleModalTitle.textContent = 'Edit Job Title';
        }
        if (saveJobTitleBtn) {
            saveJobTitleBtn.innerHTML = '<i class="fas fa-save"></i> Save Title';
        }
        if (jtApplyToExisting) {
            jtApplyToExisting.disabled = false;
        }
    }
    function getOverrideRows(scopeEl) {
        if (!scopeEl) return [];
        return Array.from(scopeEl.querySelectorAll('.ac-override-row[data-permission-key]'));
    }
    function setOverrideRowState(row, mode, roleBasedSet) {
        if (!row) return;
        var permissionKey = String(row.dataset.permissionKey || '');
        row.classList.remove('is-inherit', 'is-allow', 'is-deny');
        row.classList.add(mode === 'allow' ? 'is-allow' : mode === 'deny' ? 'is-deny' : 'is-inherit');
        var basis = row.querySelector('[data-role-basis]');
        if (!basis) return;
        basis.className = 'ac-override-basis';
        if (roleBasedSet && roleBasedSet.size > 0) {
            if (roleBasedSet.has(permissionKey)) {
                basis.textContent = 'Role grants this';
                basis.classList.add('is-granted');
            } else {
                basis.textContent = 'Role does not grant this';
                basis.classList.add('is-denied');
            }
            return;
        }
        basis.textContent = '';
    }
    function syncOverrideHiddenInputs(scopeEl, overrides) {
        if (!scopeEl) return;
        var allowContainer = scopeEl.querySelector('[data-override-hidden="allow"]');
        var denyContainer = scopeEl.querySelector('[data-override-hidden="deny"]');
        if (allowContainer) {
            allowContainer.innerHTML = uniqueStrings(overrides.allow_permission_keys || []).map(function(permissionKey) {
                return '<input type="hidden" name="allow_permission_keys[]" value="' + esc(permissionKey) + '">';
            }).join('');
        }
        if (denyContainer) {
            denyContainer.innerHTML = uniqueStrings(overrides.deny_permission_keys || []).map(function(permissionKey) {
                return '<input type="hidden" name="deny_permission_keys[]" value="' + esc(permissionKey) + '">';
            }).join('');
        }
    }
    function collectOverrideSelections(scopeEl) {
        var roleBasedSet = new Set(Array.isArray(scopeEl && scopeEl._roleBasedKeys) ? scopeEl._roleBasedKeys : []);
        var overrides = { allow_permission_keys: [], deny_permission_keys: [] };
        getOverrideRows(scopeEl).forEach(function(row) {
            var checked = row.querySelector('input[type="radio"]:checked');
            var mode = checked ? String(checked.value || 'inherit') : 'inherit';
            var permissionKey = String(row.dataset.permissionKey || '');
            if (mode === 'allow') {
                overrides.allow_permission_keys.push(permissionKey);
            } else if (mode === 'deny') {
                overrides.deny_permission_keys.push(permissionKey);
            }
            setOverrideRowState(row, mode, roleBasedSet);
        });
        overrides.allow_permission_keys = uniqueStrings(overrides.allow_permission_keys);
        overrides.deny_permission_keys = uniqueStrings(overrides.deny_permission_keys);
        syncOverrideHiddenInputs(scopeEl, overrides);
        return overrides;
    }
    function applyOverrideSelections(scopeEl, allowKeys, denyKeys, roleBasedKeys) {
        if (!scopeEl) return;
        var allowSet = new Set(uniqueStrings(allowKeys));
        var denySet = new Set(uniqueStrings(denyKeys));
        scopeEl._roleBasedKeys = uniqueStrings(roleBasedKeys || []);
        var roleBasedSet = new Set(scopeEl._roleBasedKeys);
        getOverrideRows(scopeEl).forEach(function(row) {
            var permissionKey = String(row.dataset.permissionKey || '');
            var mode = denySet.has(permissionKey) ? 'deny' : allowSet.has(permissionKey) ? 'allow' : 'inherit';
            var radio = row.querySelector('input[type="radio"][value="' + mode + '"]');
            if (radio) {
                radio.checked = true;
            }
            setOverrideRowState(row, mode, roleBasedSet);
        });
        syncOverrideHiddenInputs(scopeEl, {
            allow_permission_keys: Array.from(allowSet),
            deny_permission_keys: Array.from(denySet),
        });
    }
    function bindOverrideScope(scopeEl) {
        if (!scopeEl || scopeEl.dataset.overrideBound === '1') return;
        scopeEl.dataset.overrideBound = '1';
        scopeEl.addEventListener('change', function(event) {
            if (!event.target.matches('input[type="radio"]')) {
                return;
            }
            collectOverrideSelections(scopeEl);
        });
        applyOverrideSelections(scopeEl, [], [], []);
    }
    function renderStaffAccessSummary(payload) {
        if (!staffAccessSummary) return;
        var roleBasedCount = Array.isArray(payload && payload.role_based_permissions) ? payload.role_based_permissions.length : 0;
        var allowCount = Array.isArray(payload && payload.direct_allow_permission_keys) ? payload.direct_allow_permission_keys.length : 0;
        var denyCount = Array.isArray(payload && payload.direct_deny_permission_keys) ? payload.direct_deny_permission_keys.length : 0;
        var effectiveCount = Array.isArray(payload && payload.effective_permissions) ? payload.effective_permissions.length : 0;
        staffAccessSummary.innerHTML =
            '<span class="ac-pill ac-pill-blue">Role-based: ' + roleBasedCount + '</span>' +
            '<span class="ac-pill ac-pill-green">Direct allow: ' + allowCount + '</span>' +
            '<span class="ac-pill ac-pill-red">Direct deny: ' + denyCount + '</span>' +
            '<span class="ac-pill ac-pill-purple">Effective: ' + effectiveCount + '</span>';
    }

    /* ── Tabs ── */
    document.querySelectorAll('.ac-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
            document.querySelectorAll('.ac-tab').forEach(function(t) { t.classList.remove('active'); t.setAttribute('aria-selected','false'); });
            document.querySelectorAll('.ac-panel').forEach(function(p) { p.classList.remove('active'); });
            tab.classList.add('active');
            tab.setAttribute('aria-selected','true');
            var panel = document.getElementById('panel-' + tab.dataset.tab);
            if (panel) panel.classList.add('active');
        });
    });

    /* ── Modal helpers ── */
    function openModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.add('open'); m.setAttribute('aria-hidden','false'); }
    }
    function closeModal(id) {
        var m = document.getElementById(id);
        if (m) { m.classList.remove('open'); m.setAttribute('aria-hidden','true'); }
    }
    document.querySelectorAll('[data-close-modal]').forEach(function(btn) {
        btn.addEventListener('click', function() { closeModal(btn.dataset.closeModal); });
    });
    document.querySelectorAll('.ac-modal').forEach(function(m) {
        m.addEventListener('click', function(e) { if (e.target === m) closeModal(m.id); });
    });

    /* ── API helper ── */
    async function api(url, opts) {
        var res = await fetch(BASE + url, opts);
        var data;
        try { data = await res.json(); } catch(e) { data = {}; }
        if (!res.ok) throw new Error(data.message || 'Request failed.');
        return data;
    }

    /* ── Job Title → auto-suggest role ── */
    if (staffJobTitleSelect) {
        staffJobTitleSelect.addEventListener('change', syncStaffJobTitleState);
    }
    if (staffManualRolesSelect) {
        staffManualRolesSelect.addEventListener('change', function() {
            var blockedRoleIds = new Set(getCheckedRoleIds(staffTitleRoleChecklist));
            setSelectedValues(staffManualRolesSelect, getSelectedValues(staffManualRolesSelect).filter(function(roleId) {
                return !blockedRoleIds.has(roleId);
            }));
        });
    }
    if (staffProfilePictureInput) {
        staffProfilePictureInput.addEventListener('change', function() {
            var file = (staffProfilePictureInput.files && staffProfilePictureInput.files[0]) ? staffProfilePictureInput.files[0] : null;
            setStaffProfilePreview(file);
        });
    }
    if (staffModuleAccessMatrix) {
        staffModuleAccessMatrix.addEventListener('change', function(event) {
            var target = event.target;
            if (!target || !(target instanceof HTMLInputElement)) {
                return;
            }

            var row = target.closest('[data-module-row]');
            if (!row) {
                return;
            }

            if (target.matches('[data-module-enable]')) {
                setModuleRowEnabled(row, target.checked);
                if (target.checked) {
                    syncModuleCrudRow(row, 'read');
                }
                return;
            }

            if (target.matches('input[data-module-action]')) {
                syncModuleCrudRow(row, String(target.getAttribute('data-module-action') || ''));
            }
        });
    }
    bindOverrideScope(staffAccessScope);

    /* ── Add Staff ── */
    if (openAddStaffBtn && createStaffForm) {
        openAddStaffBtn.addEventListener('click', function() {
            createStaffForm.reset();
            if (createStaffToast) {
                createStaffToast.className = 'ac-toast';
                createStaffToast.textContent = '';
            }
            setSelectedValues(staffManualRolesSelect, []);
            syncStaffJobTitleState();
            resetStaffModuleMatrix();
            setStaffProfilePreview(null);
            if (staffProfilePictureInput) {
                staffProfilePictureInput.value = '';
            }
            openModal('addStaffModal');
        });
    }
    createStaffForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        var fd = new FormData(createStaffForm);
        var titleRoleIds = getCheckedRoleIds(staffTitleRoleChecklist);
        var manualRoleIds = getSelectedValues(staffManualRolesSelect).filter(function(roleId) {
            return titleRoleIds.indexOf(roleId) === -1;
        });
        var moduleAccess = collectStaffModuleAccessSelections();
        if (countEnabledModules(moduleAccess) === 0) {
            toast(createStaffToast, 'Select at least one module before creating staff.', 'error');
            return;
        }

        fd.delete('manual_role_ids[]');
        fd.delete('title_role_ids[]');
        manualRoleIds.forEach(function(roleId) {
            fd.append('manual_role_ids[]', roleId);
        });
        titleRoleIds.forEach(function(roleId) {
            fd.append('title_role_ids[]', roleId);
        });
        fd.set('module_access', JSON.stringify(moduleAccess));

        toast(createStaffToast, 'Creating account...', 'info');
        try {
            var data = await api('api/rbac/create_staff', {
                method: 'POST',
                body: fd
            });
            toast(createStaffToast, 'Created ' + data.staff.full_name + '. Reloading...', 'success');
            setTimeout(function() { location.reload(); }, 600);
        } catch(err) {
            toast(createStaffToast, err.message, 'error');
        }
    });

    /* ── Create Role ── */
    if (openCreateRoleBtn && createRoleForm) {
        openCreateRoleBtn.addEventListener('click', function() {
            createRoleForm.reset();
            if (createRoleToast) {
                createRoleToast.className = 'ac-toast';
                createRoleToast.textContent = '';
            }
            openModal('createRoleModal');
        });
    }
    createRoleForm.addEventListener('submit', async function(e) {
        e.preventDefault();
        var fd = new FormData(createRoleForm);
        toast(createRoleToast, 'Creating role...', 'info');
        try {
            var data = await api('api/rbac/create_role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ name: fd.get('name'), description: fd.get('description'), copy_from_role_id: fd.get('copy_from_role_id') })
            });
            toast(createRoleToast, 'Created role: ' + data.role.name + '. Reloading...', 'success');
            setTimeout(function() { location.reload(); }, 600);
        } catch(err) {
            toast(createRoleToast, err.message, 'error');
        }
    });

    /* ── Assign Role (inline from staff card) ── */
    staffGrid.addEventListener('click', function(e) {
        var accessBtn = e.target.closest('.edit-staff-access-btn');
        if (accessBtn) {
            openStaffAccessEditor({
                staffId: Number(accessBtn.dataset.staffId || 0),
                staffName: String(accessBtn.dataset.staffName || ''),
                staffEmail: String(accessBtn.dataset.staffEmail || ''),
                systemRole: String(accessBtn.dataset.staffSystemRole || ''),
                jobTitle: String(accessBtn.dataset.staffJobTitle || '')
            });
            return;
        }
        var btn = e.target.closest('.assign-role-btn');
        if (btn) {
            pendingAssignStaffId = Number(btn.dataset.staffId);
            document.getElementById('assignModalSubtitle').textContent = 'Assigning role to ' + btn.dataset.staffName;
            assignRoleIdSelect.value = '';
            var t = document.getElementById('assignRoleToast'); t.className = 'ac-toast';
            openModal('assignRoleModal');
            return;
        }
        var del = e.target.closest('.delete-staff-btn');
        if (del) {
            pendingDeleteStaffId = Number(del.dataset.staffId);
            document.getElementById('deleteStaffMessage').textContent = 'You are about to permanently delete ' + del.dataset.staffName + '. This cannot be undone.';
            document.getElementById('deleteStaffPassword').value = '';
            var dt = document.getElementById('deleteStaffToast'); dt.className = 'ac-toast';
            openModal('deleteStaffModal');
            return;
        }
        var rx = e.target.closest('.remove-role-x');
        if (rx) {
            if (window.rbacPermissions && typeof window.rbacPermissions.hasPermission === 'function' && !window.rbacPermissions.hasPermission('settings.manage')) {
                return;
            }
            revokeRoleInline(Number(rx.dataset.staffId), rx.dataset.roleName);
        }
    });

    async function openStaffAccessEditor(staffMeta) {
        if (!staffAccessForm || !staffMeta || !staffMeta.staffId) return;
        pendingAccessStaffMeta = staffMeta;
        staffAccessForm.reset();
        applyOverrideSelections(staffAccessScope, [], [], []);
        if (staffAccessToast) {
            staffAccessToast.className = 'ac-toast';
            staffAccessToast.textContent = '';
        }
        if (staffAccessStaffIdInput) {
            staffAccessStaffIdInput.value = String(staffMeta.staffId);
        }
        if (staffAccessModalTitle) {
            staffAccessModalTitle.textContent = 'Access Rules';
        }
        if (staffAccessModalSubtitle) {
            var subtitleBits = [];
            if (staffMeta.staffName) subtitleBits.push(staffMeta.staffName);
            if (staffMeta.jobTitle) subtitleBits.push(staffMeta.jobTitle);
            if (staffMeta.systemRole) subtitleBits.push('System: ' + staffMeta.systemRole);
            staffAccessModalSubtitle.textContent = subtitleBits.join(' • ') || 'Fine-tune one staff member without changing the reusable templates.';
        }
        if (staffAccessSummary) {
            staffAccessSummary.innerHTML = '<span class="ac-pill ac-pill-gray">Loading access summary...</span>';
        }
        if (saveStaffAccessBtn) {
            saveStaffAccessBtn.disabled = true;
        }
        openModal('staffAccessModal');
        try {
            var data = await api('api/rbac/staff_permission_overrides?staff_id=' + encodeURIComponent(staffMeta.staffId));
            renderStaffAccessSummary(data);
            applyOverrideSelections(
                staffAccessScope,
                data.direct_allow_permission_keys || [],
                data.direct_deny_permission_keys || [],
                data.role_based_permissions || []
            );
        } catch (err) {
            toast(staffAccessToast, err.message, 'error');
        } finally {
            if (saveStaffAccessBtn) {
                saveStaffAccessBtn.disabled = false;
            }
        }
    }
    if (staffAccessForm) {
        staffAccessForm.addEventListener('submit', async function(event) {
            event.preventDefault();
            var staffId = Number(staffAccessStaffIdInput ? staffAccessStaffIdInput.value : 0);
            if (!staffId) return;
            var overrides = collectOverrideSelections(staffAccessScope);
            toast(staffAccessToast, 'Saving access rules...', 'info');
            try {
                var data = await api('api/rbac/update_staff_permission_overrides', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        staff_id: staffId,
                        allow_permission_keys: overrides.allow_permission_keys,
                        deny_permission_keys: overrides.deny_permission_keys,
                        notes: staffAccessNotesInput ? staffAccessNotesInput.value : ''
                    })
                });
                renderStaffAccessSummary(data);
                applyOverrideSelections(
                    staffAccessScope,
                    data.direct_allow_permission_keys || [],
                    data.direct_deny_permission_keys || [],
                    data.role_based_permissions || []
                );
                applyMutationRbacState(data);
                await syncRbacImmediately('permission-overrides-updated', staffId);
                toast(staffAccessToast, 'Access rules saved.', 'success');
            } catch (err) {
                toast(staffAccessToast, err.message, 'error');
            }
        });
    }

    document.getElementById('confirmAssignRoleBtn').addEventListener('click', async function() {
        if (!pendingAssignStaffId || !assignRoleIdSelect.value) return;
        var toastEl = document.getElementById('assignRoleToast');
        toast(toastEl, 'Assigning...', 'info');
        try {
            var data = await api('api/rbac/assign_role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ staff_id: pendingAssignStaffId, role_id: assignRoleIdSelect.value })
            });
            if (data.created_assignment === false) {
                toast(toastEl, 'Role is already assigned.', 'info');
                return;
            }
            toast(toastEl, 'Role assigned!', 'success');
            updateStaffRolesBadges(pendingAssignStaffId, data);
            applyMutationRbacState(data);
            await syncRbacImmediately('role-assigned', pendingAssignStaffId);
            setTimeout(function() { closeModal('assignRoleModal'); }, 400);
        } catch(err) { toast(toastEl, err.message, 'error'); }
    });

    async function revokeRoleInline(staffId, roleName) {
        var roleId = getRoleIdByName(roleName);
        if (!roleId) return;
        try {
            var data = await api('api/rbac/remove_role', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ staff_id: staffId, role_id: roleId })
            });
            updateStaffRolesBadges(staffId, data);
            applyMutationRbacState(data);
            await syncRbacImmediately('role-revoked', staffId);
        } catch(err) { /* silent */ }
    }

    function updateStaffRolesBadges(staffId, payload) {
        var container = staffGrid ? staffGrid.querySelector('.ac-staff-roles[data-staff-id="' + staffId + '"]') : null;
        if (!container) return;
        var titleRoleNames = [];
        var manualRoleNames = [];
        var assignedRoleNames = [];
        if (Array.isArray(payload)) {
            assignedRoleNames = normalizeRoleNames(payload);
        } else if (payload && typeof payload === 'object') {
            titleRoleNames = normalizeRoleNames(payload.title_role_names || payload.title_roles || []);
            manualRoleNames = normalizeRoleNames(payload.manual_role_names || payload.manual_roles || []);
            if (Array.isArray(payload.assigned_roles)) {
                assignedRoleNames = normalizeRoleNames(payload.assigned_roles);
            } else if (typeof payload.assigned_roles === 'string') {
                assignedRoleNames = uniqueStrings(payload.assigned_roles.split(','));
            } else {
                assignedRoleNames = uniqueStrings([].concat(titleRoleNames, manualRoleNames));
            }
        }
        if (titleRoleNames.length === 0 && manualRoleNames.length === 0 && assignedRoleNames.length === 0) {
            container.innerHTML = '<span class="ac-pill ac-pill-gray" style="font-style:italic;">No role assigned</span>';
            if (window.rbacPermissions && typeof window.rbacPermissions.reapplyGates === 'function') {
                window.rbacPermissions.reapplyGates();
            }
            return;
        }
        if (titleRoleNames.length > 0 || manualRoleNames.length > 0) {
            container.innerHTML =
                renderRoleBadgeSection(staffId, 'Title-derived', 'ac-role-badge--derived', titleRoleNames) +
                renderRoleBadgeSection(staffId, 'Manual role', 'ac-role-badge--manual', manualRoleNames);
            if (window.rbacPermissions && typeof window.rbacPermissions.reapplyGates === 'function') {
                window.rbacPermissions.reapplyGates();
            }
            return;
        }
        assignedRoleNames.sort();
        container.innerHTML = assignedRoleNames.map(function(roleName) {
            return '<span class="ac-role-badge">' +
                esc(roleName) +
                '<span class="remove-role-x" title="Remove role" data-staff-id="' + staffId + '" data-role-name="' + esc(roleName) + '"' + roleRevokeGateAttrs + '>&times;</span></span>';
        }).join('');
        if (window.rbacPermissions && typeof window.rbacPermissions.reapplyGates === 'function') {
            window.rbacPermissions.reapplyGates();
        }
    }

    /* ── Delete Staff ── */
    document.getElementById('confirmDeleteStaffBtn').addEventListener('click', async function() {
        if (!pendingDeleteStaffId) return;
        var pw = document.getElementById('deleteStaffPassword').value;
        var toastEl = document.getElementById('deleteStaffToast');
        if (!pw) { toast(toastEl, 'Password is required.', 'error'); return; }
        toast(toastEl, 'Deleting...', 'info');
        try {
            await api('api/rbac/delete_staff', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ staff_id: pendingDeleteStaffId, admin_password: pw })
            });
            var card = staffGrid.querySelector('.ac-staff-card[data-staff-id="' + pendingDeleteStaffId + '"]');
            if (card) card.remove();
            closeModal('deleteStaffModal');
            if (!staffGrid.querySelector('.ac-staff-card')) {
                staffGrid.innerHTML = '<div class="ac-staff-empty">No staff accounts yet. Click <strong>Add Staff</strong> to create one.</div>';
            }
        } catch(err) { toast(toastEl, err.message, 'error'); }
    });

    /* ── Role Selection → Permissions ── */
    roleGrid.addEventListener('click', function(e) {
        var card = e.target.closest('.ac-role-card');
        if (!card) return;
        roleGrid.querySelectorAll('.ac-role-card').forEach(function(c) { c.classList.remove('selected'); });
        card.classList.add('selected');
        activeRoleId = card.dataset.roleId;
        activeRoleName = card.dataset.roleName;
        loadRolePermissions(activeRoleId);
        /* Auto switch to permissions tab */
        document.querySelector('.ac-tab[data-tab="permissions"]').click();
    });

    async function loadRolePermissions(roleId) {
        if (!roleId) {
            permEditor.style.display = 'none';
            permPlaceholder.style.display = '';
            return;
        }
        var reqId = ++lastRequestId;
        permPlaceholder.style.display = 'none';
        permEditor.style.display = '';
        permRoleName.textContent = activeRoleName;
        checkboxes.forEach(function(cb) { cb.checked = false; });
        try {
            var data = await api('api/rbac/role_permissions?role_id=' + encodeURIComponent(roleId));
            if (reqId !== lastRequestId) return;
            var keys = new Set(data.role.permissions || []);
            checkboxes.forEach(function(cb) { cb.checked = keys.has(cb.value); });
        } catch(err) {
            toast(permToast, err.message, 'error');
        }
    }

    saveBtn.addEventListener('click', async function() {
        if (!activeRoleId) return;
        var permissions = checkboxes.filter(function(cb) { return cb.checked; }).map(function(cb) { return cb.value; });
        toast(permToast, 'Saving permissions...', 'info');
        try {
            await api('api/rbac/update_role_permissions', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ role_id: activeRoleId, permissions: permissions })
            });
            await syncRbacImmediately('role-permissions-updated', 0);
            toast(permToast, 'Permissions saved successfully.', 'success');
        } catch(err) { toast(permToast, err.message, 'error'); }
    });

    clearAllBtn.addEventListener('click', function() {
        checkboxes.forEach(function(cb) { cb.checked = false; });
        toast(permToast, 'All permissions cleared. Click Save Changes to apply.', 'info');
    });

    /* ── Activity / Audit Log ── */
    function formatAuditAction(action) {
        var map = {
            'role_permissions.updated': 'Permissions Updated',
            'user_role.assigned': 'Role Assigned',
            'user_role.removed': 'Role Removed',
            'user_role.revoked': 'Role Revoked',
            'role.created': 'Role Created',
            'role.updated': 'Role Updated',
            'role.deleted': 'Role Deleted',
            'staff.created': 'Staff Created',
            'staff.permission_overrides.updated': 'Staff Access Updated',
            'staff.deleted': 'Staff Deleted',
            'job_title.created': 'Job Title Created',
            'job_title.updated': 'Job Title Updated',
            'job_title.synced': 'Job Title Synced'
        };
        return map[action] || labelFromKey(action);
    }
    function getAuditTone(action) {
        var a = String(action||'').toLowerCase();
        if (a.includes('created')) return 'created';
        if (a.includes('updated') || a.includes('synced')) return 'updated';
        if (a.includes('assigned')) return 'assigned';
        if (a.includes('removed')||a.includes('revoked')||a.includes('deleted')) return 'removed';
        return 'default';
    }
    function formatAuditDetail(item) {
        var d = item.details && typeof item.details === 'object' ? item.details : null;
        if (!d) return '';
        if (item.action === 'role_permissions.updated') return 'Updated ' + (d.count||0) + ' permissions';
        if (item.action === 'user_role.assigned' || item.action === 'user_role.removed') {
            var rn = d.role_id ? getRoleNameById(d.role_id) : '';
            return rn ? 'Role: ' + rn : '';
        }
        if (item.action === 'role.created') return d.name ? 'New role: ' + d.name : '';
        if (item.action === 'staff.created') return d.email ? 'Email: ' + d.email : '';
        if (item.action === 'staff.permission_overrides.updated') {
            return 'Allows: ' + ((d.allow_permission_keys && d.allow_permission_keys.length) || 0) + ' | Denies: ' + ((d.deny_permission_keys && d.deny_permission_keys.length) || 0);
        }
        if (item.action === 'staff.deleted') return d.full_name ? d.full_name : '';
        if (item.action === 'job_title.synced') return 'Synced ' + (d.synced_staff_count || 0) + ' staff';
        return Object.keys(d).slice(0,3).map(function(k) {
            var v = d[k]; if (Array.isArray(v)) v = v.length + ' items';
            else if (v && typeof v === 'object') v = JSON.stringify(v);
            return labelFromKey(k) + ': ' + v;
        }).join(' | ');
    }
    function formatTime(v) {
        if (!v) return '';
        var p = new Date(String(v).replace(' ','T'));
        return isNaN(p.getTime()) ? String(v) : p.toLocaleString();
    }

    async function loadAudit() {
        auditTimeline.innerHTML = '<div class="ac-timeline-empty">Loading...</div>';
        try {
            var data = await api('api/rbac/audit_log?limit=' + auditLimit + '&offset=' + auditOffset);
            auditTotal = Number(data.total) || 0;
            if (!Array.isArray(data.items) || data.items.length === 0) {
                auditTimeline.innerHTML = '<div class="ac-timeline-empty">No activity recorded yet.</div>';
                auditPager.style.display = 'none';
                return;
            }
            auditTimeline.innerHTML = data.items.map(function(item) {
                var tone = getAuditTone(item.action);
                var action = formatAuditAction(item.action);
                var detail = formatAuditDetail(item);
                var time = formatTime(item.created_at);
                return '<div class="ac-timeline-item">' +
                    '<div class="ac-timeline-dot ' + tone + '"></div>' +
                    '<div class="ac-timeline-body">' +
                        '<div class="ac-timeline-action">' + esc(action) + '</div>' +
                        (detail ? '<div class="ac-timeline-detail">' + esc(detail) + '</div>' : '') +
                        '<div class="ac-timeline-time">' + esc(time) + '</div>' +
                    '</div></div>';
            }).join('');
            auditPager.style.display = '';
            var start = auditOffset + 1;
            var end = Math.min(auditOffset + data.items.length, auditTotal);
            auditPageInfo.textContent = 'Showing ' + start + '-' + end + ' of ' + auditTotal;
            auditPrevBtn.disabled = auditOffset <= 0;
            auditNextBtn.disabled = auditOffset + data.items.length >= auditTotal;
        } catch(err) {
            auditTimeline.innerHTML = '<div class="ac-timeline-empty">' + esc(err.message) + '</div>';
        }
    }
    document.getElementById('refreshAuditBtn').addEventListener('click', function() { auditOffset = 0; loadAudit(); });
    auditPrevBtn.addEventListener('click', function() { auditOffset = Math.max(0, auditOffset - auditLimit); loadAudit(); });
    auditNextBtn.addEventListener('click', function() { if (auditOffset + auditLimit < auditTotal) { auditOffset += auditLimit; loadAudit(); } });
    loadAudit();

    /* ── Job Title Creation ── */
    if (openAddJTBtn) {
        openAddJTBtn.addEventListener('click', function() {
            resetJobTitleForm();
            openModal('addJobTitleModal');
        });
    }
    if (jtGrid) {
        jtGrid.addEventListener('click', async function(e) {
            var editBtn = e.target.closest('.edit-job-title-btn');
            if (editBtn) {
                populateJobTitleForm(getJobTitleById(editBtn.dataset.jobTitleId));
                openModal('addJobTitleModal');
                return;
            }
            var syncBtn = e.target.closest('.sync-job-title-btn');
            if (!syncBtn) {
                return;
            }
            var jobTitle = getJobTitleById(syncBtn.dataset.jobTitleId);
            if (!jobTitle) {
                return;
            }
            var originalText = syncBtn.innerHTML;
            syncBtn.disabled = true;
            syncBtn.innerHTML = 'Syncing...';
            try {
                var syncResult = await api('api/rbac/sync_job_title', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ job_title_id: jobTitle.id })
                });
                syncBtn.innerHTML = 'Synced ' + ((syncResult.sync && syncResult.sync.synced_staff_count) || 0);
                setTimeout(function() { location.reload(); }, 700);
            } catch(err) {
                syncBtn.disabled = false;
                syncBtn.innerHTML = originalText;
                window.alert(err.message);
            }
        });
    }
    if (createJTForm) {
        createJTForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            var fd = new FormData(createJTForm);
            var jobTitleId = String(fd.get('job_title_id') || '').trim();
            var roleIds = uniqueStrings(jtRoleCheckboxes.filter(function(input) {
                return input.checked;
            }).map(function(input) {
                return String(input.value || '');
            }));
            var isEditing = jobTitleId !== '';
            toast(createJobTitleToast, isEditing ? 'Saving job title...' : 'Creating job title...', 'info');
            try {
                var data = await api(isEditing ? 'api/rbac/update_job_title' : 'api/rbac/create_job_title', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        job_title_id: jobTitleId,
                        title: fd.get('title'),
                        description: fd.get('description'),
                        role_ids: roleIds,
                        apply_to_existing_staff: isEditing && jtApplyToExisting ? jtApplyToExisting.checked : false
                    })
                });
                var message = (isEditing ? 'Saved ' : 'Created ') + data.job_title.title;
                if (data.sync && data.sync.synced_staff_count) {
                    message += ' and synced ' + data.sync.synced_staff_count + ' staff';
                }
                toast(createJobTitleToast, message + '. Reloading...', 'success');
                setTimeout(function() { location.reload(); }, 700);
            } catch(err) {
                toast(createJobTitleToast, err.message, 'error');
            }
        });
    }
    syncStaffJobTitleState();
    resetJobTitleForm();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
