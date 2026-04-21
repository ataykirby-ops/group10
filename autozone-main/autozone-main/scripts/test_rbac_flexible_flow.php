<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    [
        'path' => $root . '/database/migrations/20260412000000_add_job_title_role_bundles_and_staff_role_sources.sql',
        'needles' => [
            'CREATE TABLE IF NOT EXISTS rbac_job_title_roles',
            'assignment_source',
            'job_title_id',
            'COLLATE=utf8mb4_general_ci',
            'jt.title COLLATE utf8mb4_general_ci = e.job_title COLLATE utf8mb4_general_ci',
        ],
        'label' => 'Flexible RBAC migration adds job-title bundles and staff role provenance',
    ],
    [
        'path' => $root . '/database/database.sql',
        'needles' => [
            'CREATE TABLE `rbac_job_title_roles`',
            'CREATE TABLE `rbac_user_permission_overrides`',
            '`assignment_source`',
            '`job_title_id`',
        ],
        'label' => 'Canonical schema includes job-title bundles and staff role provenance',
    ],
    [
        'path' => $root . '/app/Services/RbacService.php',
        'needles' => [
            'function getJobTitleWithRoles',
            'function syncJobTitleRolesToStaff',
            'function assignStaffRoles',
            'function getStaffEffectiveRoles',
            'function getStaffPermissionOverrides',
            'function saveStaffPermissionOverrides',
        ],
        'label' => 'RBAC service exposes flexible job-title and effective-role helpers',
    ],
    [
        'path' => $root . '/app/Controllers/Api/RbacController.php',
        'needles' => [
            'role_ids',
            'manual_role_ids',
            'apply_to_existing_staff',
            'updateJobTitle',
            'syncJobTitle',
            'staffPermissionOverrides',
            'updateStaffPermissionOverrides',
        ],
        'label' => 'RBAC API accepts multi-role job-title and sync payloads',
    ],
    [
        'path' => $root . '/database/migrations/20260413000000_add_staff_permission_overrides.sql',
        'needles' => [
            'CREATE TABLE IF NOT EXISTS rbac_user_permission_overrides',
            '`effect`',
            "'allow'",
            "'deny'",
            'COLLATE=utf8mb4_general_ci',
        ],
        'label' => 'Direct staff permission override migration exists',
    ],
    [
        'path' => $root . '/views/admin/settings_roles.php',
        'needles' => [
            'name="role_ids[]"',
            'name="manual_role_ids[]"',
            'Apply to Existing Staff',
            'title-derived',
            'manual role',
            'api/rbac/staff_permission_overrides',
            'api/rbac/update_staff_permission_overrides',
            'name="allow_permission_keys[]"',
            'name="deny_permission_keys[]"',
            'Access Rules',
            'staffAccessModal',
        ],
        'label' => 'RBAC workspace UI exposes multi-role titles, role provenance, and staff-specific overrides',
    ],
    [
        'path' => $root . '/includes/admin_auth.php',
        'needles' => [
            'require_permission_key',
        ],
        'label' => 'Legacy admin auth delegates to permission-based RBAC helpers',
    ],
    [
        'path' => $root . '/includes/rbac.php',
        'needles' => [
            'function rbac_permission_warning_message',
            'function rbac_gate_attrs',
        ],
        'label' => 'RBAC shared warning helpers remain available',
    ],
    [
        'path' => $root . '/assets/js/rbac-client.js',
        'needles' => [
            'applyReplacePermissionState',
            "mode === 'replace'",
        ],
        'label' => 'Client RBAC gate retains replace-mode behavior',
    ],
    [
        'path' => $root . '/views/admin/settings_roles.php',
        'needles' => [
            'data-permission-mode="replace"',
            'settings.manage',
        ],
        'label' => 'Settings UI keeps replace-mode mutation gates',
    ],
];

$failures = [];

foreach ($checks as $check) {
    $contents = @file_get_contents($check['path']);
    if ($contents === false) {
        $failures[] = $check['label'] . ' [' . $check['path'] . '] (missing file)';
        continue;
    }

    foreach ($check['needles'] as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $check['label'] . ' [' . basename($check['path']) . '] missing `' . $needle . '`';
        }
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Flexible RBAC regression test failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Flexible RBAC regression test passed.\n");
