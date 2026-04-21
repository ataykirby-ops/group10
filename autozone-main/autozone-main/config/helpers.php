<?php
/**
 * config/helpers.php — Shared helper functions used by legacy modules.
 *
 * All functions are guarded with function_exists() to prevent
 * redeclaration errors when included alongside other helper files.
 */

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/db.php';

// ─── Authentication & Authorization ─────────────────────────────────

if (!function_exists('require_login')) {
    function require_login()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ../../index.php');
            exit();
        }
    }
}

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('validate_csrf_token')) {
    function validate_csrf_token()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                die(json_encode(['status' => 'error', 'message' => 'Invalid CSRF token. Refresh and try again.']));
            }
        }
    }
}

if (!function_exists('check_role')) {
    function check_role($required_role)
    {
        require_login();
        $userRole = $_SESSION['user_role'] ?? ($_SESSION['role'] ?? null);
        $userRole = $userRole !== null ? strtolower((string) $userRole) : null;
        $requiredRole = strtolower((string) $required_role);

        if ($userRole === null || ($userRole !== $requiredRole && !in_array($userRole, ['admin', 'owner'], true))) {
            http_response_code(403);
            die(json_encode(['status' => 'error', 'message' => 'Unauthorized access']));
        }

        if (!in_array($userRole, ['admin', 'owner'], true) && !legacy_user_has_assigned_rbac_roles((int) ($_SESSION['user_id'] ?? 0))) {
            http_response_code(403);
            die(json_encode(['status' => 'error', 'message' => 'No permissions are assigned to your account.']));
        }
    }
}

if (!function_exists('check_roles')) {
    function check_roles($required_roles)
    {
        require_login();
        $userRole = $_SESSION['user_role'] ?? ($_SESSION['role'] ?? null);
        $userRole = $userRole !== null ? strtolower((string) $userRole) : null;
        $normalizedRequiredRoles = array_map(static function ($role) {
            return strtolower((string) $role);
        }, $required_roles);

        if ($userRole === null || (!in_array($userRole, $normalizedRequiredRoles, true) && !in_array($userRole, ['admin', 'owner'], true))) {
            http_response_code(403);
            die(json_encode(['status' => 'error', 'message' => 'Unauthorized access']));
        }

        if (!in_array($userRole, ['admin', 'owner'], true) && !legacy_user_has_assigned_rbac_roles((int) ($_SESSION['user_id'] ?? 0))) {
            http_response_code(403);
            die(json_encode(['status' => 'error', 'message' => 'No permissions are assigned to your account.']));
        }
    }
}

if (!function_exists('legacy_user_has_assigned_rbac_roles')) {
    function legacy_user_has_assigned_rbac_roles($userId)
    {
        $userId = (int) $userId;
        if ($userId <= 0 || !class_exists('\\App\\Services\\RbacService')) {
            return false;
        }

        try {
            $rbac = new \App\Services\RbacService();
            $access = $rbac->getStaffAccessByUserId($userId);
            if (!$access) {
                return false;
            }

            if (!empty($access['is_owner'])) {
                return true;
            }

            $staffId = isset($access['staff_id']) && $access['staff_id'] !== null ? (int) $access['staff_id'] : 0;
            if ($staffId <= 0) {
                return false;
            }

            return $rbac->userHasAssignedRoles($staffId);
        } catch (Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('get_required_permission_for_path')) {
    function get_required_permission_for_path($path)
    {
        $map = require __DIR__ . '/rbac_access_mappings.php';
        $path = (string) $path;

        foreach ($map as $entry) {
            $prefix = $entry[0];
            $permission = $entry[1];
            if (strpos($path, $prefix) === 0) {
                return $permission;
            }
        }

        return null;
    }
}

// ─── Audit Logging ──────────────────────────────────────────────────

if (!function_exists('log_audit')) {
    function log_audit($action, $table_name, $record_id, $old_values = null, $new_values = null)
    {
        global $conn;

        if (!isset($_SESSION['user_id']))
            return false;

        $user_id = $_SESSION['user_id'];
        $ip_address = $_SERVER['REMOTE_ADDR'];
        $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
        $old_json = $old_values ? json_encode($old_values) : null;
        $new_json = $new_values ? json_encode($new_values) : null;

        $check_user = $conn->prepare("SELECT id FROM users WHERE id = ?");
        $check_user->bind_param("i", $user_id);
        $check_user->execute();
        if ($check_user->get_result()->num_rows === 0) {
            $check_user->close();
            return false;
        }
        $check_user->close();

        try {
            $stmt = $conn->prepare("
                INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ississss", $user_id, $action, $table_name, $record_id, $old_json, $new_json, $ip_address, $user_agent);
            $result = $stmt->execute();
            $stmt->close();
            return $result;
        } catch (Exception $e) {
            return false;
        }
    }
}

if (!function_exists('log_inventory_transaction')) {
    function log_inventory_transaction($supply_id, $transaction_type, $quantity_change, $reason, $old_quantity, $new_quantity, $reference_id = null)
    {
        global $conn;

        if (!isset($_SESSION['user_id']))
            return false;

        $user_id = $_SESSION['user_id'];

        $check_user = $conn->prepare("SELECT id FROM users WHERE id = ?");
        $check_user->bind_param("i", $user_id);
        $check_user->execute();
        if ($check_user->get_result()->num_rows === 0) {
            $check_user->close();
            return false;
        }
        $check_user->close();

        $stmt = $conn->prepare("
            INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, old_quantity, new_quantity, reference_id, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("isisiiii", $supply_id, $transaction_type, $quantity_change, $reason, $old_quantity, $new_quantity, $reference_id, $user_id);
        $result = $stmt->execute();
        $stmt->close();

        return $result;
    }
}

if (!function_exists('check_and_create_inventory_alert')) {
    function check_and_create_inventory_alert($supply_id)
    {
        global $conn;

        $stmt = $conn->prepare("SELECT quantity, min_stock FROM auto_supplies WHERE id = ?");
        $stmt->bind_param("i", $supply_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $supply = $result->fetch_assoc();

            if ($supply['quantity'] <= $supply['min_stock']) {
                $alert_stmt = $conn->prepare("SELECT id FROM inventory_alerts WHERE supply_id = ? AND status = 'active'");
                $alert_stmt->bind_param("i", $supply_id);
                $alert_stmt->execute();
                $alert_result = $alert_stmt->get_result();

                if ($alert_result->num_rows === 0) {
                    $insert_stmt = $conn->prepare("
                        INSERT INTO inventory_alerts (supply_id, alert_type, current_quantity, threshold_quantity, status) 
                        VALUES (?, 'LOW_STOCK', ?, ?, 'active')
                    ");
                    $insert_stmt->bind_param("iii", $supply_id, $supply['quantity'], $supply['min_stock']);
                    $insert_stmt->execute();
                    $insert_stmt->close();
                }
                $alert_stmt->close();
                return true;
            }
        }
        $stmt->close();
        return false;
    }
}

// ─── Permissions ────────────────────────────────────────────────────

if (!function_exists('get_user_permissions')) {
    function get_user_permissions($user_role)
    {
        $permissions = [
            'admin' => [
                'view_dashboard' => true, 'manage_users' => true,
                'manage_supplies' => true, 'manage_services' => true,
                'manage_shops' => true, 'manage_suppliers' => true,
                'view_reports' => true, 'view_audit_logs' => true,
                'manage_orders' => true, 'manage_customers' => true
            ],
            'manager' => [
                'view_dashboard' => true, 'manage_supplies' => true,
                'manage_services' => true, 'manage_shops' => true,
                'manage_suppliers' => true, 'view_reports' => true,
                'manage_orders' => true, 'manage_customers' => true
            ],
            'staff' => [
                'view_dashboard' => true, 'view_supplies' => true,
                'view_services' => true, 'view_shops' => true,
                'create_orders' => true, 'view_customers' => true
            ]
        ];
        return $permissions[$user_role] ?? [];
    }
}

if (!function_exists('has_permission')) {
    function has_permission($permission)
    {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }

        $permission = strtolower(trim((string) $permission));
        if ($permission === '') {
            return false;
        }

        $legacyPermissionMap = [
            'view_dashboard' => 'dashboard.view',
            'manage_users' => 'settings.manage',
            'manage_supplies' => 'inventory.manage',
            'view_supplies' => 'inventory.view',
            'manage_services' => 'services.manage',
            'view_services' => 'services.view',
            'manage_shops' => 'shops.manage',
            'view_shops' => 'shops.view',
            'manage_suppliers' => 'suppliers.manage',
            'view_reports' => 'reports.view',
            'view_audit_logs' => 'settings.view',
            'manage_orders' => 'orders.manage',
            'create_orders' => 'orders.manage',
            'manage_customers' => 'customers.manage',
            'view_customers' => 'customers.view',
        ];

        $permissionKey = $legacyPermissionMap[$permission] ?? (strpos($permission, '.') !== false ? $permission : '');
        if ($permissionKey === '') {
            return false;
        }

        if (function_exists('has_permission_key')) {
            return has_permission_key($permissionKey);
        }

        if (!class_exists('\\App\\Services\\RbacService')) {
            return false;
        }

        try {
            $rbac = new \App\Services\RbacService();
            return $rbac->userHasPermissionByUserId((int) $_SESSION['user_id'], $permissionKey);
        } catch (Throwable $e) {
            return false;
        }
    }
}

// ─── Data Retrieval ─────────────────────────────────────────────────

if (!function_exists('get_low_stock_items')) {
    function get_low_stock_items()
    {
        global $conn;
        $stmt = $conn->prepare("
            SELECT id, part_name, quantity, min_stock 
            FROM auto_supplies 
            WHERE quantity <= min_stock AND status = 'active'
            ORDER BY quantity ASC
        ");
        $stmt->execute();
        $result = $stmt->get_result();
        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();
        return $items;
    }
}

if (!function_exists('get_inventory_value')) {
    function get_inventory_value()
    {
        global $conn;
        $stmt = $conn->prepare("SELECT SUM(quantity * unit_price) as total FROM auto_supplies WHERE status = 'active'");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row['total'] ?? 0;
    }
}

if (!function_exists('get_dashboard_stats')) {
    function get_dashboard_stats()
    {
        global $conn;
        $stats = [];

        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM auto_supplies WHERE status = 'active'");
        $stmt->execute();
        $stats['supplies_count'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM auto_services WHERE status = 'available'");
        $stmt->execute();
        $stats['services_count'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM auto_supplies WHERE quantity <= min_stock AND status = 'active'");
        $stmt->execute();
        $stats['low_stock_count'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
        $stmt->execute();
        $stats['pending_orders'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM shops WHERE status = 'active' AND province = 'Cavite'");
        $stmt->execute();
        $stats['active_shops'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        $stats['inventory_value'] = get_inventory_value();

        return $stats;
    }
}

// ─── Utility ────────────────────────────────────────────────────────

if (!function_exists('generate_order_number')) {
    function generate_order_number()
    {
        return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    }
}

if (!function_exists('get_pagination_limit')) {
    function get_pagination_limit($page, $per_page = 10)
    {
        $page = max(1, intval($page));
        $offset = ($page - 1) * $per_page;
        return [$offset, $per_page];
    }
}

if (!function_exists('api_response')) {
    function api_response($status, $message, $data = null, $http_code = 200)
    {
        http_response_code($http_code);
        header('Content-Type: application/json; charset=UTF-8');
        $response = ['status' => $status, 'message' => $message];
        if ($data !== null) {
            $response['data'] = $data;
        }
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit();
    }
}