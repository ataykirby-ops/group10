<?php
// scripts/test_sidebar_rbac.php
// Quick smoke test for sidebar RBAC rendering.

require_once __DIR__ . '/../app/Core/helpers.php';

function render_for_context($role, array $allowedPermissions = []) {
    // start a fresh session-like array
    $_SESSION = [];
    $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['REQUEST_URI'] = '/';

    $_SESSION['user_id'] = 999;
    $_SESSION['role'] = $role;

    // Provide a local mock of has_permission_key for predictable results
    if (!function_exists('has_permission_key')) {
        function has_permission_key($permissionKey) {
            global $TEST_ALLOWED_PERMS;
            $permissionKey = (string) $permissionKey;
            if (in_array($permissionKey, $TEST_ALLOWED_PERMS, true)) {
                return true;
            }
            return false;
        }
    }

    // Expose allowed perms globally for the mock function
    $GLOBALS['TEST_ALLOWED_PERMS'] = $allowedPermissions;

    ob_start();
    include __DIR__ . '/../includes/sidebar.php';
    $html = ob_get_clean();
    return $html;
}

$tests = [
    ['role' => 'owner', 'perms' => []],
    ['role' => 'manager', 'perms' => ['inventory.nav','services.nav','orders.nav']],
    ['role' => 'staff', 'perms' => ['inventory.nav']],
    ['role' => 'guest', 'perms' => []],
];

foreach ($tests as $t) {
    $html = render_for_context($t['role'], $t['perms']);
    $safeRole = preg_replace('/[^a-z0-9_\-]/i', '_', $t['role']);
    $file = __DIR__ . '/out_sidebar_' . $safeRole . '.html';
    file_put_contents($file, $html);
    echo "Wrote sidebar for role={$t['role']} to {$file}\n";
}

echo "Done.\n";
