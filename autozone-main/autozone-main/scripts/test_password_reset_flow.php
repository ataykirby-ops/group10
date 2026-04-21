<?php
// Automated test (CLI) for password reset flow: create test user, generate token, perform reset, verify.
require_once __DIR__ . '/../config/db.php';

$testEmail = $argv[1] ?? 'test-reset@example.com';
$newPassword = $argv[2] ?? 'NewPass123!';

// ensure users table
$stmt = execute_query('SELECT id FROM users WHERE email = ? LIMIT 1', [$testEmail], 's');
$res = $stmt->get_result();
if ($res && $res->num_rows === 0) {
    $tenantId = resolve_legacy_tenant_id();
    $hash = password_hash('InitialPass123!', PASSWORD_BCRYPT);
    execute_query(
        'INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$tenantId, $testEmail, $hash, 'Password Reset Test User', 'staff', 'active'],
        'isssss'
    );
    echo "Created test user: $testEmail\n";
}

// fetch user id
$stmt = execute_query('SELECT id FROM users WHERE email = ? LIMIT 1', [$testEmail], 's');
$user = $stmt->get_result()->fetch_assoc();
$user_id = $user['id'];

// ensure tokens table exists
execute_query('CREATE TABLE IF NOT EXISTS password_reset_tokens (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_user (user_id), INDEX idx_token (token_hash))');

// delete old tokens
execute_query('DELETE FROM password_reset_tokens WHERE user_id = ?', [$user_id], 'i');

// generate token
$token = bin2hex(random_bytes(16));
$token_hash = hash('sha256', $token);
$expires = date('Y-m-d H:i:s', time() + 3600);
execute_query('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)', [$user_id, $token_hash, $expires], 'iss');

$reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/reset_password.php?token=' . $token;

echo "Reset link (for dev): $reset_link\n";

// Simulate reset: verify token exists and not expired
$stmt = execute_query('SELECT id, user_id, expires_at FROM password_reset_tokens WHERE token_hash = ? LIMIT 1', [$token_hash], 's');
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    echo "Token not found\n";
    exit(1);
}
$row = $res->fetch_assoc();
if (strtotime($row['expires_at']) < time()) {
    echo "Token expired\n";
    exit(1);
}

// update password
$hash = password_hash($newPassword, PASSWORD_BCRYPT);
execute_query('UPDATE users SET password = ? WHERE id = ?', [$hash, $user_id], 'si');
execute_query('DELETE FROM password_reset_tokens WHERE id = ?', [$row['id']], 'i');

// verify
$stmt = execute_query('SELECT password FROM users WHERE id = ? LIMIT 1', [$user_id], 'i');
$pw = $stmt->get_result()->fetch_assoc()['password'];
if (password_verify($newPassword, $pw)) {
    echo "Password reset flow succeeded for $testEmail\n";
    exit(0);
} else {
    echo "Password verification failed\n";
    exit(2);
}

?>
