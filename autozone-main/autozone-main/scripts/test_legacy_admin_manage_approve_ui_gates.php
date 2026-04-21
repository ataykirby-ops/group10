<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    ['legacy_modules/admin_employees.php', ['hr.manage', 'data-permission-mode="replace"']],
    ['legacy_modules/crm_leads.php', ['crm.manage', 'data-permission-mode="replace"']],
    ['legacy_modules/hr_leaves.php', ['hr.approve', 'data-permission-mode="replace"']],
    ['legacy_modules/inventory_requests.php', ['inventory.approve', 'data-permission-mode="replace"']],
    ['legacy_modules/invoices.php', ['accounting.manage', 'data-permission-mode="replace"']],
    ['legacy_modules/procurement_orders.php', ['procurement.manage', 'procurement.approve', 'data-permission-mode="replace"']],
];

$failures = [];
foreach ($checks as [$path, $needles]) {
    $full = $root . '/' . $path;
    $contents = @file_get_contents($full);
    if ($contents === false) {
        $failures[] = $path . ' missing';
        continue;
    }
    foreach ($needles as $needle) {
        if (strpos($contents, $needle) === false) {
            $failures[] = $path . ' missing `' . $needle . '`';
        }
    }
}

if ($failures) {
    fwrite(STDERR, "Legacy admin UI gate coverage failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Legacy admin UI manage/approve gate coverage passed.\n");
