<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/audit.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot_password.php');
    exit();
}

$email = sanitize_input($_POST['email'] ?? '');
if (!validate_email($email)) {
    header('Location: ../forgot_password.php?error=Invalid email');
    exit();
}

// find user
$stmt = execute_query('SELECT id FROM users WHERE email = ? LIMIT 1', [$email], 's');
$res = $stmt->get_result();
if (!$res || $res->num_rows === 0) {
    // don't reveal existence
    header('Location: ../forgot_password.php?sent=1');
    exit();
}
$user = $res->fetch_assoc();
$user_id = $user['id'];

// ensure tokens table exists
execute_query('CREATE TABLE IF NOT EXISTS password_reset_tokens (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_user (user_id), INDEX idx_token (token_hash))');

// generate token
$token = bin2hex(random_bytes(16));
$token_hash = hash('sha256', $token);
$expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

// delete old tokens for user
execute_query('DELETE FROM password_reset_tokens WHERE user_id = ?', [$user_id], 'i');

execute_query('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)', [$user_id, $token_hash, $expires], 'iss');

$reset_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']) . '/../reset_password.php?token=' . $token;

// try sending via PHPMailer/SMTP helper if available
require_once __DIR__ . '/../../includes/smtp.php';
$subject = 'Password reset for Cavite Auto Supplies';
$html = "<p>Use the link below to reset your password (expires in 1 hour):</p><p><a href=\"" . htmlspecialchars($reset_link) . "\">Reset password</a></p>";
$sent = false;
try {
    $sent = send_mail_via_smtp($email, $subject, $html, strip_tags($html));
} catch (Exception $e) {
    $sent = false;
}

log_audit($user_id, 'request_password_reset', 'users', $user_id, null, ['sent' => $sent]);

if ($sent) {
    header('Location: ../forgot_password.php?sent=1');
    exit();
} else {
    // provide link on-screen for testing/dev
    header('Location: ../forgot_password.php?sent=1&link=' . urlencode($reset_link));
    exit();
}


