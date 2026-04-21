<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    [
        'path' => $root . '/app/Controllers/RbacController.php',
        'needles' => ['settings.view'],
        'label' => 'Settings page route enforces settings.view',
    ],
    [
        'path' => $root . '/includes/sidebar.php',
        'needles' => ['settings.view', 'services.view'],
        'label' => 'Sidebar gates settings/bookings with canonical view keys',
    ],
    [
        'path' => $root . '/config/rbac_access_mappings.php',
        'needles' => ['/admin/bookings', 'services.view'],
        'label' => 'Route to permission mapping remains canonical',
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
}

if ($failures) {
    fwrite(STDERR, "View alignment checks failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "View access alignment checks passed.\n");
