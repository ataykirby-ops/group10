<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../admin_login.php');
    exit();
}

$token = $_POST['token'] ?? '';
$password = $_POST['password'] ?? '';
$confirm = $_POST['password_confirm'] ?? '';

if (empty($token) || empty($password) || $password !== $confirm || strlen($password) < 8) {
    header('Location: ../reset_password.php?token=' . urlencode($token) . '&error=invalid');
    exit();
}

$token_hash = hash('sha256', $token);
// ensure table exists
execute_query('CREATE TABLE IF NOT EXISTS password_reset_tokens (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_user (user_id), INDEX idx_token (token_hash))');

$stmt = execute_query('SELECT id, user_id, expires_at FROM password_reset_tokens WHERE token_hash = ? LIMIT 1', [$token_hash], 's');
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    header('Location: ../reset_password.php?token=' . urlencode($token) . '&error=invalid');
    exit();
}
$row = $res->fetch_assoc();
if (strtotime($row['expires_at']) < time()) {
    // expired
    execute_query('DELETE FROM password_reset_tokens WHERE id = ?', [$row['id']], 'i');
    header('Location: ../reset_password.php?token=' . urlencode($token) . '&error=expired');
    exit();
}

$user_id = $row['user_id'];
$hash = password_hash($password, PASSWORD_BCRYPT);
execute_query('UPDATE users SET password = ? WHERE id = ?', [$hash, $user_id], 'si');
execute_query('DELETE FROM password_reset_tokens WHERE id = ?', [$row['id']], 'i');

log_audit($user_id, 'reset_password', 'users', $user_id, null, ['method'=>'token']);

header('Location: ../admin_login.php?reset=1');
exit();


