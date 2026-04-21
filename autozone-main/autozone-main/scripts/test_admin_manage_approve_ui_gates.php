<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$checks = [
    ['views/admin/bookings.php', ['services.manage', 'data-permission-mode="replace"']],
    ['views/admin/crm_leads.php', ['crm.manage', 'data-permission-mode="replace"']],
    ['views/admin/crm_interactions.php', ['crm.manage', 'data-permission-mode="replace"']],
    ['views/admin/hr_employees.php', ['hr.manage', 'data-permission-mode="replace"']],
    ['views/admin/hr_leaves.php', ['hr.approve', 'data-permission-mode="replace"']],
    ['views/admin/procurement_orders.php', ['procurement.manage', 'procurement.approve', 'data-permission-mode="replace"']],
    ['views/admin/accounting_invoices.php', ['accounting.manage', 'data-permission-mode="replace"']],
    ['views/admin/reviews_moderation.php', ['reviews.approve', 'data-permission-mode="replace"']],
    ['views/admin/settings_roles.php', ['settings.manage', 'data-permission-mode="replace"']],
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
    fwrite(STDERR, "Admin UI gate coverage failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Admin UI manage/approve gate coverage passed.\n");
