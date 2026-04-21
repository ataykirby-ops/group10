<?php
namespace App\Controllers;

use App\Services\RbacService;

class AccessController {
    public function noPermissions() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . base_url('index.php'));
            exit();
        }

        $rbac = new RbacService();
        $permissions = $rbac->getEffectivePermissionsForUserId((int) $_SESSION['user_id']);
        if ($permissions !== []) {
            $target = $rbac->resolveLandingRouteForUserId((int) $_SESSION['user_id']);
            if ($target !== 'no-permissions' && $target !== 'no_permissions.php') {
                header('Location: ' . base_url($target));
                exit();
            }
        }

        $page_title = 'Access Restricted';
        require __DIR__ . '/../../views/auth/no_permissions.php';
    }
}
