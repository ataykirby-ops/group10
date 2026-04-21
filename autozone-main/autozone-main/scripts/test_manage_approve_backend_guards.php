<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    [
        'path' => $root . '/app/Controllers/CrmController.php',
        'needles' => ['crm.manage'],
        'label' => 'CRM mutations require crm.manage',
    ],
    [
        'path' => $root . '/app/Controllers/Api/BookingController.php',
        'needles' => ['services.manage'],
        'label' => 'Booking status updates require services.manage',
    ],
    [
        'path' => $root . '/app/Controllers/Api/OrderController.php',
        'needles' => ['orders.manage'],
        'label' => 'Order status updates require orders.manage',
    ],
    [
        'path' => $root . '/legacy_modules/modules/hr_actions.php',
        'needles' => ['hr.approve'],
        'label' => 'HR leave decisions require hr.approve',
    ],
    [
        'path' => $root . '/legacy_modules/modules/procurement_actions.php',
        'needles' => ['procurement.manage', 'procurement.approve'],
        'label' => 'Procurement mutations require manage/approve split',
    ],
    [
        'path' => $root . '/legacy_modules/modules/inventory_actions.php',
        'needles' => ['inventory.approve'],
        'label' => 'Inventory request decisions require inventory.approve',
    ],
    [
        'path' => $root . '/legacy_modules/modules/accounting_actions.php',
        'needles' => ['accounting.manage'],
        'label' => 'Accounting mutations require accounting.manage',
    ],
    [
        'path' => $root . '/legacy_modules/modules/admin_employee_actions.php',
        'needles' => ['hr.manage'],
        'label' => 'Employee create/delete require hr.manage',
    ],
    [
        'path' => $root . '/app/Controllers/Api/RbacController.php',
        'needles' => ['settings.manage'],
        'label' => 'RBAC mutation APIs require settings.manage',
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

if ($failures !== []) {
    fwrite(STDERR, "Backend guard coverage failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Backend manage/approve guard coverage passed.\n");
