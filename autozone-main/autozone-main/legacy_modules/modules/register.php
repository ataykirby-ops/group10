<?php
require_once __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.php?error=' . urlencode('Invalid request method'));
    exit();
}

$fullname = sanitize_input($_POST['fullname'] ?? '');
$email = sanitize_input($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (empty($fullname) || empty($email) || empty($password) || empty($confirm_password)) {
    header('Location: ../register.php?error=' . urlencode('All fields are required'));
    exit();
}

if (!validate_email($email)) {
    header('Location: ../register.php?error=' . urlencode('Invalid email format'));
    exit();
}

if (strlen($password) < 8) {
    header('Location: ../register.php?error=' . urlencode('Password must be at least 8 characters long'));
    exit();
}

if ($password !== $confirm_password) {
    header('Location: ../register.php?error=' . urlencode('Passwords do not match'));
    exit();
}

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    header('Location: ../register.php?error=' . urlencode('Email already registered'));
    exit();
}
$stmt->close();

$hashed_password = password_hash($password, PASSWORD_DEFAULT);
try {
    $tenantId = resolve_legacy_tenant_id();
} catch (Throwable $e) {
    header('Location: ../register.php?error=' . urlencode('Registration is unavailable until a tenant is configured'));
    exit();
}

$stmt = $conn->prepare("INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, 'staff', 'active')");
$stmt->bind_param("isss", $tenantId, $email, $hashed_password, $fullname);

if ($stmt->execute()) {
    $stmt->close();
    
    header('Location: ../index.php?success=' . urlencode('Registration successful! Please sign in.'));
    exit();
} else {
    $stmt->close();
    header('Location: ../register.php?error=' . urlencode('Registration failed: ' . $conn->error));
    exit();
}
?>

