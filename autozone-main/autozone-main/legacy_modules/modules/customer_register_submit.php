<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/db.php';

// Get form data
$full_name = isset($_POST['full_name']) ? sanitize_input($_POST['full_name']) : '';
$email = isset($_POST['email']) ? sanitize_input($_POST['email']) : '';
$phone = isset($_POST['phone']) ? sanitize_input($_POST['phone']) : '';
$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$address = isset($_POST['address']) ? sanitize_input($_POST['address']) : '';
$city = isset($_POST['city']) ? sanitize_input($_POST['city']) : '';
$province = isset($_POST['province']) ? sanitize_input($_POST['province']) : 'Cavite';
$vehicle_info = isset($_POST['vehicle_info']) ? sanitize_input($_POST['vehicle_info']) : '';

// Validation
$errors = [];

// Required fields only: name, email, password
if (empty($full_name)) {
    $errors[] = 'Full name is required';
}

if (empty($email)) {
    $errors[] = 'Email is required';
} elseif (!validate_email($email)) {
    $errors[] = 'Invalid email format';
}

if (empty($password)) {
    $errors[] = 'Password is required';
}

// Minimum password length from config
if (strlen($password) < MIN_PASSWORD_LENGTH) {
    $errors[] = 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters long';
}

if ($password !== $confirm_password) {
    $errors[] = 'Passwords do not match';
}

// If there are validation errors, redirect back
if (!empty($errors)) {
    $error_message = implode(', ', $errors);
    header('Location: ../customer_register_simple.php?error=' . urlencode($error_message));
    exit();
}

// Check if email already exists
$stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $stmt->close();
    header('Location: ../customer_register_simple.php?error=' . urlencode('Email already registered as customer'));
    exit();
}
$stmt->close();

// Hash password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Insert new customer with required fields only
// Optional fields (phone, address, city, vehicle_info) default to empty and can be filled in profile later
$stmt = $conn->prepare("
    INSERT INTO customers (customer_name, email, password, phone, address, city, province, vehicle_info, customer_type, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'retail', 'active')
");

if (!$stmt) {
    header('Location: ../customer_register_simple.php?error=' . urlencode('Database error: ' . $conn->error));
    exit();
}

$stmt->bind_param("ssssssss", $full_name, $email, $hashed_password, $phone, $address, $city, $province, $vehicle_info);

if ($stmt->execute()) {
    $customer_id = $stmt->insert_id;
    $stmt->close();

    // Log audit for registration
    try {
        $audit_stmt = $conn->prepare("
            INSERT INTO audit_logs (user_id, action, table_name, record_id, new_values, ip_address, user_agent)
            VALUES (?, 'register', 'customers', ?, ?, ?, ?)
        ");
        
        $log_user_id = 0;
        $log_data = json_encode(['email' => $email, 'phone' => $phone, 'city' => $city]);
        $ip = $_SERVER['REMOTE_ADDR'];
        $agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
        
        $audit_stmt->bind_param("iisss", $log_user_id, $customer_id, $log_data, $ip, $agent);
        $audit_stmt->execute();
        $audit_stmt->close();
    } catch (Exception $e) {
        // Silently fail audit logging
    }

    // Send confirmation email (basic implementation)
    $to = $email;
    $subject = "Welcome to Cavite Auto Supplies & Services - Account Created";
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; background-color: #f5f5f5; }
            .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
            .header { color: #1a3a5c; font-size: 24px; margin-bottom: 20px; }
            .info { margin: 15px 0; line-height: 1.6; }
            .footer { margin-top: 30px; border-top: 1px solid #ddd; padding-top: 20px; font-size: 12px; color: #999; }
            .btn { display: inline-block; padding: 10px 20px; background: #1a3a5c; color: white; text-decoration: none; border-radius: 4px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='card'>
                <div class='header'>Welcome, " . htmlspecialchars($full_name) . "!</div>
                <p>Your account has been successfully created.</p>
                
                <div class='info'>
                    <strong>Account Details:</strong><br>
                    Email: " . htmlspecialchars($email) . "<br>
                    Phone: " . htmlspecialchars($phone) . "<br>
                    Vehicle: " . htmlspecialchars($vehicle_info) . "<br>
                </div>

                <p>You can now login using your email and password to access our services.</p>

                <center>
                    <a href='" . APP_URL . "/customer/login' class='btn'>Login to Your Account</a>
                </center>

                <div class='footer'>
                    <p>This is an automated message. Please do not reply to this email.</p>
                    <p>Cavite Auto Supplies & Services - Your trusted automotive partner in Cavite</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8" . "\r\n";
    
    @mail($to, $subject, $message, $headers);

    // Auto-login the new customer for a smoother experience
    session_regenerate_id(true);
    $_SESSION['customer_id'] = $customer_id;
    $_SESSION['customer_name'] = $full_name;
    $_SESSION['customer_email'] = $email;
    $_SESSION['customer_phone'] = $phone;
    $_SESSION['customer_city'] = $city;
    $_SESSION['customer_vehicle_info'] = $vehicle_info;
    $_SESSION['user_type'] = 'customer';
    $_SESSION['login_time'] = time();

    // Optionally set a remember cookie for convenience (30 days)
    if (isset($_POST['remember_me']) && $_POST['remember_me']) {
        setcookie('customer_email', $email, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    }

    // Redirect directly to customer dashboard after registration
    header('Location: ../customer_dashboard.php');
    exit();
} else {
    $stmt->close();
    header('Location: ../customer_register_simple.php?error=' . urlencode('Registration failed. Please try again later.'));
    exit();
}
?>



