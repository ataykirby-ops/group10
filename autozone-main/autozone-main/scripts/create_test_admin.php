<?php
require_once __DIR__ . '/../config/db.php';

// Usage: php -f scripts/create_test_admin.php [email] [password] [full_name] [role]
$email = $argv[1] ?? 'test_admin@example.local';
$password_plain = $argv[2] ?? 'TestAdmin@123';
$full_name = $argv[3] ?? 'Test Admin (CI)';
$role = $argv[4] ?? 'admin';

// normalize
$email = trim(strtolower($email));

// safety: do not overwrite existing non-test accounts
$stmt = execute_query('SELECT id, email FROM users WHERE email = ? LIMIT 1', [$email], 's');
$res = $stmt->get_result();
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    echo "Test admin already exists with id={$row['id']} and email={$row['email']}\n";
    exit(0);
}

$hash = password_hash($password_plain, PASSWORD_BCRYPT);
$tenantId = resolve_legacy_tenant_id();
$stmt = execute_query(
    'INSERT INTO users (tenant_id, email, password, full_name, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
    [$tenantId, $email, $hash, $full_name, $role, 'active'],
    'isssss'
);
if ($stmt) {
    $id = $stmt->insert_id;
    echo "Created test admin: id={$id}, email={$email}, password={$password_plain}\n";
    exit(0);
} else {
    echo "Failed to create test admin. Error: " . ($conn->error ?? 'unknown') . "\n";
    exit(1);
}

?>
