<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    [
        'path' => $root . '/assets/js/rbac-client.js',
        'needles' => [
            'notifyRoleMutation',
            'refreshNow',
            'storage',
            'rbac-sync',
            'state_stream',
            'consumeMutationPayload',
            'session_rbac_state',
        ],
        'label' => 'RBAC client exposes real-time mutation sync hooks',
    ],
    [
        'path' => $root . '/views/admin/settings_roles.php',
        'needles' => [
            'notifyRoleMutation',
            'role-revoked',
            'role-assigned',
            'applyMutationRbacState',
            'data-permission="settings.manage" data-permission-mode="replace"',
        ],
        'label' => 'Settings UI triggers immediate RBAC re-evaluation after role mutations',
    ],
    [
        'path' => $root . '/app/Controllers/Api/RbacController.php',
        'needles' => [
            'public function stateStream()',
            'public function stateRevision()',
            'session_rbac_state',
            'buildStatePayload',
        ],
        'label' => 'RBAC API exposes real-time state stream and mutation state snapshots',
    ],
    [
        'path' => $root . '/routes/web.php',
        'needles' => [
            '/api/rbac/state_stream',
            '/api/rbac/state_revision',
        ],
        'label' => 'RBAC routes expose stream and revision endpoints',
    ],
    [
        'path' => $root . '/assets/js/rbac-client.js',
        'needles' => [
            "role === 'admin' || role === 'owner'",
        ],
        'forbidden' => [
            "role === 'admin' || role === 'owner' || role === 'manager'",
        ],
        'label' => 'Client-side privileged bypass excludes manager',
    ],
    [
        'path' => $root . '/includes/sidebar.php',
        'needles' => [
            "in_array(\$sessionRole, ['admin', 'owner'], true)",
        ],
        'forbidden' => [
            "in_array(\$sessionRole, ['admin', 'owner', 'manager'], true)",
        ],
        'label' => 'Sidebar privileged bypass excludes manager',
    ],
    [
        'path' => $root . '/app/Services/RbacService.php',
        'needles' => [
            'if (!$this->userHasAssignedRoles($staffId)) {',
        ],
        'forbidden' => [
            "'manager' => ['dashboard.view']",
            "'staff' => ['dashboard.view']",
            'getLegacyFallbackPermissionsForSystemRole',
        ],
        'label' => 'RBAC service enforces strict no-role no-permission behavior',
    ],
];

$failures = [];

foreach ($checks as $check) {
    $contents = @file_get_contents($check['path']);
    if ($contents === false) {
        $failures[] = $check['label'] . ' (missing file)';
        continue;
    }

    foreach ($check['needles'] as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $check['label'] . ' missing `' . $needle . '`';
        }
    }

    foreach ($check['forbidden'] ?? [] as $forbidden) {
        if (strpos($contents, $forbidden) !== false) {
            $failures[] = $check['label'] . ' still contains forbidden `' . $forbidden . '`';
        }
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Role revocation real-time sync test failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Role revocation real-time sync test passed.\n");
