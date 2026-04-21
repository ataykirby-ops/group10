<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../config/app.php';

use App\Core\Database;
use App\Services\RbacService;

/**
 * Regression guard:
 * - Admin/owner users must never resolve to no-permissions landing.
 * - Users with wildcard/dashboard.view access must resolve to dashboard.php.
 */

$root = dirname(__DIR__);
$servicePath = $root . '/app/Services/RbacService.php';
$failures = [];

$serviceContents = @file_get_contents($servicePath);
if ($serviceContents === false) {
    $failures[] = 'Unable to read app/Services/RbacService.php';
} else {
    $needles = [
        "\$defaultRoute = 'dashboard.php';",
        "\$noPermissionsRoute = 'no-permissions';",
        "if (isset(\$permissions['*']) || isset(\$permissions['dashboard.view'])) {",
        'return $defaultRoute;',
        'return $noPermissionsRoute;',
    ];

    foreach ($needles as $needle) {
        if (strpos($serviceContents, $needle) === false) {
            $failures[] = 'RbacService landing route logic missing expected snippet: ' . $needle;
        }
    }
}

if (!function_exists('test_users_has_column')) {
    function test_users_has_column(\PDO $db, string $column): bool
    {
        $stmt = $db->prepare(
            'SELECT COUNT(*) AS c
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = :table_name
               AND COLUMN_NAME = :column_name'
        );
        $stmt->execute([
            ':table_name' => 'users',
            ':column_name' => $column,
        ]);
        $row = $stmt->fetch();

        return (int) ($row['c'] ?? 0) > 0;
    }
}

try {
    $db = Database::getConnection();
    $rbac = new RbacService();

    $hasStatusColumn = test_users_has_column($db, 'status');
    $sql = $hasStatusColumn
        ? "SELECT id, email, role, status FROM users WHERE LOWER(COALESCE(role, '')) IN ('admin', 'owner') AND LOWER(COALESCE(status, 'active')) = 'active' ORDER BY id ASC"
        : "SELECT id, email, role, NULL AS status FROM users WHERE LOWER(COALESCE(role, '')) IN ('admin', 'owner') ORDER BY id ASC";

    $users = $db->query($sql)->fetchAll();

    if ($users === []) {
        fwrite(STDOUT, "SKIP: No admin/owner users found to validate landing exemptions.\n");
        exit($failures === [] ? 0 : 1);
    }

    foreach ($users as $user) {
        $userId = (int) ($user['id'] ?? 0);
        if ($userId <= 0) {
            $failures[] = 'Encountered invalid admin/owner user record with missing ID.';
            continue;
        }

        $role = strtolower(trim((string) ($user['role'] ?? '')));
        $email = (string) ($user['email'] ?? ('user#' . $userId));
        $permissions = $rbac->getEffectivePermissionsForUserId($userId);
        $landingRoute = $rbac->resolveLandingRouteForUserId($userId);

        if (in_array($landingRoute, ['no-permissions', 'no_permissions.php'], true)) {
            $failures[] = "Admin/owner user {$email} ({$role}) incorrectly resolved to {$landingRoute}.";
        }

        $hasDashboardAccess = in_array('*', $permissions, true) || in_array('dashboard.view', $permissions, true);
        if ($hasDashboardAccess && $landingRoute !== 'dashboard.php') {
            $failures[] = "User {$email} ({$role}) has wildcard/dashboard access but resolved to {$landingRoute}.";
        }
    }
} catch (Throwable $e) {
    $failures[] = 'Runtime validation failed: ' . $e->getMessage();
}

if ($failures !== []) {
    fwrite(STDERR, "Owner/admin landing exemption regression test failed:\n");
    foreach ($failures as $failure) {
        fwrite(STDERR, ' - ' . $failure . "\n");
    }
    exit(1);
}

fwrite(STDOUT, "Owner/admin landing exemption regression test passed.\n");
