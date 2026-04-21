<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$legacyViewGuards = [
    'legacy_modules/accounting_dashboard.php' => 'accounting.view',
    'legacy_modules/accounting_view.php' => 'accounting.view',
    'legacy_modules/crm_dashboard.php' => 'crm.view',
    'legacy_modules/crm_leads.php' => 'crm.view',
    'legacy_modules/admin_employees.php' => 'hr.view',
    'legacy_modules/hr_dashboard.php' => 'hr.view',
    'legacy_modules/hr_leaves.php' => 'hr.view',
    'legacy_modules/procurement_dashboard.php' => 'procurement.view',
    'legacy_modules/procurement_orders.php' => 'procurement.view',
    'legacy_modules/procurement_view.php' => 'procurement.view',
    'legacy_modules/inventory_dashboard.php' => 'inventory.view',
    'legacy_modules/inventory_requests.php' => 'inventory.view',
    'legacy_modules/invoices.php' => 'accounting.view',
];

$actionModules = [
    'legacy_modules/modules/accounting_actions.php',
    'legacy_modules/modules/inventory_actions.php',
    'legacy_modules/modules/procurement_actions.php',
    'legacy_modules/modules/hr_actions.php',
    'legacy_modules/modules/admin_employee_actions.php',
    'legacy_modules/modules/crm_actions.php',
];

$failures = [];

foreach ($legacyViewGuards as $path => $permissionKey) {
    $full = $root . '/' . $path;
    $contents = @file_get_contents($full);
    if ($contents === false) {
        $failures[] = $path . ' missing';
        continue;
    }

    if (strpos($contents, $permissionKey) === false) {
        $failures[] = $path . ' missing `' . $permissionKey . '`';
    }

    if (strpos($contents, 'require_manager_or_above();') !== false || strpos($contents, 'require_admin();') !== false) {
        $failures[] = $path . ' still contains role-only guard call';
    }
}

foreach ($actionModules as $path) {
    $full = $root . '/' . $path;
    $contents = @file_get_contents($full);
    if ($contents === false) {
        $failures[] = $path . ' missing';
        continue;
    }

    if (strpos($contents, 'require_admin();') !== false) {
        $failures[] = $path . ' still contains `require_admin();`';
    }

    if (strpos($contents, 'authorize_roles(') !== false) {
        $failures[] = $path . ' still contains `authorize_roles(...)`';
    }

    if (strpos($contents, "if (!isset(") === false || strpos($contents, "\$_SESSION['user_id']") === false) {
        $failures[] = $path . ' missing session guard';
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Permission-key fallback cleanup test failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Permission-key fallback cleanup test passed.\n");
