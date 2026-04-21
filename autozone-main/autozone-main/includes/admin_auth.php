<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/rbac.php';

function require_admin(?string $permissionKey = null)
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . base_url('admin/login'));
        exit();
    }

    $role = $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null);
    $role = $role !== null ? strtolower((string) $role) : null;

    if ($permissionKey !== null && $permissionKey !== '') {
        if (in_array($role, ['admin', 'owner'], true) || has_permission_key($permissionKey)) {
            return;
        }

        require_page_permission_key($permissionKey);
        return;
    }

    if ($role === null || !in_array($role, ['admin', 'owner'], true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Forbidden: insufficient permissions.']);
        exit();
    }
}

function require_manager_or_above(?string $permissionKey = null)
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . base_url('admin/login'));
        exit();
    }

    $role = $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null);
    $role = $role !== null ? strtolower((string) $role) : null;

    if ($permissionKey !== null && $permissionKey !== '') {
        if (in_array($role, ['admin', 'owner'], true) || has_permission_key($permissionKey)) {
            return;
        }

        require_page_permission_key($permissionKey);
        return;
    }

    if ($role === null || !in_array($role, ['admin', 'owner', 'manager'], true)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Forbidden: this section is restricted to managers and above.']);
        exit();
    }
}

function is_admin_logged_in()
{
    $role = $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null);
    $role = $role !== null ? strtolower((string) $role) : null;

    return isset($_SESSION['user_id']) && $role !== null && in_array($role, ['admin', 'owner', 'manager', 'staff'], true);
}

function require_admin_api_permission(string $permissionKey): void
{
    require_permission_key($permissionKey);
}
