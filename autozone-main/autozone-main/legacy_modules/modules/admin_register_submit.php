<?php
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_register.php');
    exit();
}

$full_name = sanitize_input($_POST['full_name'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = sanitize_input($_POST['role'] ?? 'owner');

if (empty($full_name) || !validate_email($email) || strlen($password) < 8) {
    header('Location: ../admin_register.php?error=invalid');
    exit();
}

// Only allow initial creation when no admin/owner exists
$stmt = execute_query("SELECT COUNT(*) as cnt FROM users WHERE role IN ('admin','owner')");
$res = $stmt->get_result()->fetch_assoc();
if ($res['cnt'] > 0) {
    header('Location: ../admin_login.php');
    exit();
}

$hash = password_hash($password, PASSWORD_BCRYPT);
try {
    $tenantId = resolve_legacy_tenant_id();
} catch (Throwable $e) {
    header('Location: ../admin_register.php?error=' . urlencode('Tenant setup is incomplete'));
    exit();
}

$stmt = execute_query('INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)', [$tenantId, $email, $hash, $full_name, $role, 'active'], 'isssss');
if ($stmt) {
    header('Location: ../admin_login.php?created=1');
    exit();
}

header('Location: ../admin_register.php?error=failed');
exit();


