<?php

declare(strict_types=1);

$checks = [
    [
        'path' => __DIR__ . '/../legacy_modules/modules/register.php',
        'needle' => 'INSERT INTO users (tenant_id, email, password, full_name, role, status)',
        'label' => 'Public registration inserts tenant_id into users',
    ],
    [
        'path' => __DIR__ . '/../legacy_modules/modules/admin_register_submit.php',
        'needle' => 'INSERT INTO users (tenant_id, email, password, full_name, role, status)',
        'label' => 'Admin bootstrap registration inserts tenant_id into users',
    ],
    [
        'path' => __DIR__ . '/../legacy_modules/modules/admin_employee_actions.php',
        'needle' => 'INSERT INTO users (tenant_id, email, password, full_name, role, status)',
        'label' => 'Admin employee creation inserts tenant_id into users',
    ],
    [
        'path' => __DIR__ . '/../legacy_modules/modules/admin_employee_actions.php',
        'needle' => 'INSERT INTO employees (user_id, tenant_id, first_name, last_name, job_title, role, status)',
        'label' => 'Admin employee creation inserts tenant_id into employees',
    ],
    [
        'path' => __DIR__ . '/../scripts/create_test_admin.php',
        'needle' => 'INSERT INTO users (tenant_id, email, password, full_name, role, status, created_at)',
        'label' => 'Test admin bootstrap script inserts tenant_id into users',
    ],
    [
        'path' => __DIR__ . '/../scripts/create_sample_invoice.php',
        'needle' => 'INSERT INTO users (tenant_id, email, password, full_name, role, status)',
        'label' => 'Sample invoice script inserts tenant_id into users',
    ],
    [
        'path' => __DIR__ . '/../scripts/test_password_reset_flow.php',
        'needle' => 'INSERT INTO users (tenant_id, email, password, full_name, role, status)',
        'label' => 'Password reset regression script inserts tenant_id into users',
    ],
    [
        'path' => __DIR__ . '/../config/db.php',
        'needle' => 'function resolve_legacy_tenant_id',
        'label' => 'Legacy DB helper exposes tenant resolution',
    ],
];

$failures = [];

foreach ($checks as $check) {
    $contents = @file_get_contents($check['path']);
    if ($contents === false) {
        $failures[] = 'Could not read ' . $check['path'];
        continue;
    }

    if (strpos($contents, $check['needle']) === false) {
        $failures[] = $check['label'] . ' [' . $check['path'] . ']';
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Legacy tenant regression test failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Legacy tenant regression test passed.\n");
