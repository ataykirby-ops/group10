<?php
require_once __DIR__ . '/../config/db.php';

$tables = ['tenants', 'rbac_modules', 'rbac_permissions', 'rbac_roles', 'rbac_role_permissions', 'rbac_user_roles', 'rbac_audit_log'];
foreach ($tables as $table) {
    $safe = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '" . $safe . "'");
    echo $table . ':' . ($result && $result->num_rows > 0 ? 'ok' : 'missing') . PHP_EOL;
}
