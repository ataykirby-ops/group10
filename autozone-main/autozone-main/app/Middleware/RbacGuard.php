<?php
namespace App\Middleware;

use App\Services\RbacService;

class RbacGuard {
    private static function jsonError(int $code, string $message): void {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => $message]);
        exit();
    }

    public static function requirePermission(string $permissionKey): array {
        if (!isset($_SESSION['user_id'])) {
            self::jsonError(401, 'Unauthorized');
        }

        $rbac = new RbacService();
        $access = $rbac->getStaffAccessByUserId((int) $_SESSION['user_id']);

        if (!$access) {
            self::jsonError(403, 'Forbidden');
        }

        if ($rbac->userHasPermissionByUserId((int) $_SESSION['user_id'], $permissionKey)) {
            return $access;
        }

        self::jsonError(403, 'Forbidden: insufficient permission');
    }

    public static function requireAnyPermission(array $permissionKeys): array {
        if (!isset($_SESSION['user_id'])) {
            self::jsonError(401, 'Unauthorized');
        }

        $rbac = new RbacService();
        $access = $rbac->getStaffAccessByUserId((int) $_SESSION['user_id']);

        if (!$access) {
            self::jsonError(403, 'Forbidden');
        }

        foreach ($permissionKeys as $permissionKey) {
            if ($rbac->userHasPermissionByUserId((int) $_SESSION['user_id'], (string) $permissionKey)) {
                return $access;
            }
        }

        self::jsonError(403, 'Forbidden: insufficient permission');
    }

    public static function requireAllPermissions(array $permissionKeys): array {
        if (!isset($_SESSION['user_id'])) {
            self::jsonError(401, 'Unauthorized');
        }

        $rbac = new RbacService();
        $access = $rbac->getStaffAccessByUserId((int) $_SESSION['user_id']);

        if (!$access) {
            self::jsonError(403, 'Forbidden');
        }

        foreach ($permissionKeys as $permissionKey) {
            if (!$rbac->userHasPermissionByUserId((int) $_SESSION['user_id'], (string) $permissionKey)) {
                self::jsonError(403, 'Forbidden: insufficient permission');
            }
        }

        return $access;
    }
}
