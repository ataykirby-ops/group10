<?php
/**
 * config/db.php — Legacy compatibility shim.
 *
 * Provides a global $conn (mysqli) connection for legacy modules that
 * haven't been migrated to the MVC layer yet.  New code should use
 * App\Core\Database::getConnection() (PDO) instead.
 */

// Load centralized configuration
require_once __DIR__ . '/app.php';

// ─── Session (safe to call multiple times) ──────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || ($_SERVER['SERVER_PORT'] ?? '') == 443;
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => $isSecure,
        'httponly'  => true,
        'samesite'  => 'Lax'
    ]);
    session_start();
}

// ─── mysqli connection (legacy only) ────────────────────────────────
if (!isset($conn)) {
    $dbPort = defined('DB_PORT') ? (int) DB_PORT : 3306;
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, $dbPort);
    if ($conn->connect_error) {
        die(json_encode(['status' => 'error', 'message' => 'Database connection failed.']));
    }
    $conn->set_charset(DB_CHARSET);
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}

// Ensure legacy code using global $conn works even when this file is included
// inside method/function scope (e.g., router dispatch includes).
$GLOBALS['conn'] = $conn;

// ─── Legacy helper functions ────────────────────────────────────────

if (!function_exists('sanitize_input')) {
    function sanitize_input($data)
    {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        return $data;
    }
}

if (!function_exists('validate_email')) {
    function validate_email($email)
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('check_password_strength')) {
    function check_password_strength($password)
    {
        $strength = 0;
        if (strlen($password) >= MIN_PASSWORD_LENGTH) $strength++;
        if (preg_match('/[a-z]/', $password))          $strength++;
        if (preg_match('/[A-Z]/', $password))          $strength++;
        if (preg_match('/[0-9]/', $password))           $strength++;
        if (preg_match('/[^a-zA-Z0-9]/', $password))   $strength++;
        return $strength >= 3;
    }
}

if (!function_exists('execute_query')) {
    function execute_query($query, $params = [], $types = '')
    {
        global $conn;
        $stmt = $conn->prepare($query);
        if (!$stmt) {
            return ['status' => 'error', 'message' => 'Query preparation failed'];
        }
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }
}

// ─── Session-fixation protection ────────────────────────────────────
if (!function_exists('get_legacy_user_tenant_id')) {
    function get_legacy_user_tenant_id($userId)
    {
        global $conn;

        $userId = (int) $userId;
        if ($userId <= 0) {
            return null;
        }

        $stmt = $conn->prepare('SELECT tenant_id FROM users WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row || empty($row['tenant_id'])) {
            return null;
        }

        return (int) $row['tenant_id'];
    }
}

if (!function_exists('ensure_legacy_default_tenant_id')) {
    function ensure_legacy_default_tenant_id()
    {
        global $conn;

        static $cachedTenantId = null;
        if ($cachedTenantId !== null) {
            return $cachedTenantId;
        }

        $tenantSlug = 'default';
        $tenantName = 'Default Organization';

        $stmt = $conn->prepare('SELECT id FROM tenants WHERE slug = ? LIMIT 1');
        $stmt->bind_param('s', $tenantSlug);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if ($row && !empty($row['id'])) {
            $cachedTenantId = (int) $row['id'];
            return $cachedTenantId;
        }

        $insertStmt = $conn->prepare('INSERT INTO tenants (slug, name) VALUES (?, ?)');
        try {
            $insertStmt->bind_param('ss', $tenantSlug, $tenantName);
            $insertStmt->execute();
            $cachedTenantId = (int) $insertStmt->insert_id;
            $insertStmt->close();
            return $cachedTenantId;
        } catch (\Throwable $e) {
            $insertStmt->close();
        }

        $fallbackStmt = $conn->prepare('SELECT id FROM tenants ORDER BY is_active DESC, id ASC LIMIT 1');
        $fallbackStmt->execute();
        $fallbackResult = $fallbackStmt->get_result();
        $fallbackRow = $fallbackResult ? $fallbackResult->fetch_assoc() : null;
        $fallbackStmt->close();

        if ($fallbackRow && !empty($fallbackRow['id'])) {
            $cachedTenantId = (int) $fallbackRow['id'];
            return $cachedTenantId;
        }

        throw new RuntimeException('No tenant is configured for legacy registration flows.');
    }
}

if (!function_exists('resolve_legacy_tenant_id')) {
    function resolve_legacy_tenant_id($userId = null)
    {
        $userTenantId = get_legacy_user_tenant_id($userId);
        if ($userTenantId !== null && $userTenantId > 0) {
            return $userTenantId;
        }

        if ($userId === null && isset($_SESSION['user_id'])) {
            $sessionTenantId = get_legacy_user_tenant_id($_SESSION['user_id']);
            if ($sessionTenantId !== null && $sessionTenantId > 0) {
                return $sessionTenantId;
            }
        }

        return ensure_legacy_default_tenant_id();
    }
}

if (isset($_SESSION['user_id'])) {
    if (!isset($_SESSION['ip_address'])) {
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
    } elseif ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        session_destroy();
        header('Location: index.php');
        exit();
    }
}
