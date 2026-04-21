<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/rbac.php';

if (!function_exists('rbac_permission_warning_message')) {
    fwrite(STDERR, "rbac_permission_warning_message() is missing.\n");
    exit(1);
}

if (!function_exists('rbac_gate_attrs')) {
    fwrite(STDERR, "rbac_gate_attrs() is missing.\n");
    exit(1);
}

$manage = rbac_permission_warning_message('crm.manage');
$approve = rbac_permission_warning_message('hr.approve');
$view = rbac_permission_warning_message('crm.view');

if (strpos($manage, 'Manage') === false) {
    fwrite(STDERR, "Expected manage warning to mention Manage access.\n");
    exit(1);
}

if (strpos($approve, 'Approve') === false) {
    fwrite(STDERR, "Expected approve warning to mention Approve access.\n");
    exit(1);
}

if (strpos($view, 'view') === false && strpos($view, 'View') === false) {
    fwrite(STDERR, "Expected view warning to mention viewing access.\n");
    exit(1);
}

$attrs = rbac_gate_attrs('crm.manage', 'replace', 'Custom warning');
if (strpos($attrs, 'data-permission="crm.manage"') === false) {
    fwrite(STDERR, "Expected permission key in emitted attributes.\n");
    exit(1);
}
if (strpos($attrs, 'data-permission-mode="replace"') === false) {
    fwrite(STDERR, "Expected replace mode in emitted attributes.\n");
    exit(1);
}
if (strpos($attrs, 'data-permission-message="Custom warning"') === false) {
    fwrite(STDERR, "Expected custom message in emitted attributes.\n");
    exit(1);
}

fwrite(STDOUT, "RBAC warning helper test passed.\n");
