<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/Core/helpers.php';

use App\Services\RbacService;

if (!function_exists('authorize_roles')) {
    function authorize_roles(array $roles)
    {
        $role = $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null);
        $role = $role !== null ? strtolower((string) $role) : null;

        if (!isset($_SESSION['user_id']) || $role === null) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit();
        }

        $normalizedRoles = array_map(static function ($item) {
            return strtolower((string) $item);
        }, $roles);

        if (!in_array($role, $normalizedRoles, true)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Forbidden: insufficient role']);
            exit();
        }
    }
}

if (!function_exists('has_role')) {
    function has_role($role)
    {
        $currentRole = $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null);
        if ($currentRole === null) {
            return false;
        }

        return strtolower((string) $currentRole) === strtolower((string) $role);
    }
}

if (!function_exists('rbac_service')) {
    function rbac_service(): ?RbacService
    {
        try {
            return new RbacService();
        } catch (\Throwable $e) {
            return null;
        }
    }
}

if (!function_exists('rbac_access_context')) {
    function rbac_access_context()
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $rbac = rbac_service();
        if ($rbac === null) {
            return null;
        }

        return $rbac->getStaffAccessByUserId((int) $_SESSION['user_id']);
    }
}

if (!function_exists('has_permission_key')) {
    function has_permission_key($permissionKey)
    {
        $permissionKey = trim((string) $permissionKey);
        if ($permissionKey === '') {
            return true;
        }

        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $rbac = rbac_service();
        if ($rbac === null) {
            return false;
        }

        return $rbac->userHasPermissionByUserId((int) $_SESSION['user_id'], $permissionKey);
    }
}

if (!function_exists('has_any_permission_key')) {
    function has_any_permission_key(array $permissionKeys): bool
    {
        foreach ($permissionKeys as $permissionKey) {
            if (has_permission_key((string) $permissionKey)) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('has_all_permission_keys')) {
    function has_all_permission_keys(array $permissionKeys): bool
    {
        foreach ($permissionKeys as $permissionKey) {
            if (!has_permission_key((string) $permissionKey)) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('require_permission_key')) {
    function require_permission_key($permissionKey)
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit();
        }

        if (!has_permission_key($permissionKey)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Forbidden: insufficient permission']);
            exit();
        }
    }
}

if (!function_exists('require_page_permission_key')) {
    function require_page_permission_key($permissionKey)
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . base_url('index.php'));
            exit();
        }

        if (has_permission_key($permissionKey)) {
            return;
        }

        $redirect = 'no-permissions';
        $rbac = rbac_service();
        if ($rbac !== null) {
            try {
                $redirect = $rbac->resolveLandingRouteForUserId((int) $_SESSION['user_id']);
            } catch (\Throwable $e) {
                $redirect = 'no-permissions';
            }
        }

        $currentPath = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
        $targetPath = trim((string) parse_url(base_url($redirect), PHP_URL_PATH));
        if ($redirect === '' || $currentPath === $targetPath) {
            $redirect = 'no-permissions';
        }

        header('Location: ' . base_url($redirect . (strpos($redirect, '?') === false ? '?' : '&') . 'error=' . urlencode('You do not have access to that section.')));
        exit();
    }
}

if (!function_exists('require_any_permission_key')) {
    function require_any_permission_key(array $permissionKeys)
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit();
        }

        if (!has_any_permission_key($permissionKeys)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Forbidden: insufficient permission']);
            exit();
        }
    }
}

if (!function_exists('require_all_permission_keys')) {
    function require_all_permission_keys(array $permissionKeys)
    {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
            exit();
        }

        if (!has_all_permission_keys($permissionKeys)) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Forbidden: insufficient permission']);
            exit();
        }
    }
}

if (!function_exists('rbac_permission_warning_message')) {
    function rbac_permission_warning_message(string $permissionKey): string
    {
        $permissionKey = trim(strtolower($permissionKey));
        if ($permissionKey === '') {
            return 'You do not have permission for this action.';
        }

        $dot = strrpos($permissionKey, '.');
        $action = $dot === false ? '' : trim((string) substr($permissionKey, $dot + 1));

        if ($action === 'approve') {
            return 'You can view this section, but you need Approve access to complete this action.';
        }

        if ($action === 'manage') {
            return 'You can view this section, but you need Manage access to complete this action.';
        }

        return 'You do not have access to view this section.';
    }
}

if (!function_exists('rbac_gate_attrs')) {
    function rbac_gate_attrs(string $permissionKey, string $mode = 'replace', ?string $message = null): string
    {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '') {
            return '';
        }

        $mode = trim(strtolower($mode));
        if ($mode === '') {
            $mode = 'replace';
        }

        $resolvedMessage = $message;
        if ($resolvedMessage === null || trim($resolvedMessage) === '') {
            $resolvedMessage = rbac_permission_warning_message($permissionKey);
        }

        return ' data-permission="' . htmlspecialchars($permissionKey, ENT_QUOTES, 'UTF-8') .
            '" data-permission-mode="' . htmlspecialchars($mode, ENT_QUOTES, 'UTF-8') .
            '" data-permission-message="' . htmlspecialchars((string) $resolvedMessage, ENT_QUOTES, 'UTF-8') . '"';
    }
}
