<?php
// config/db.php handles session_start()
require_once __DIR__ . '/../../config/db.php';

// CSRF Token generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        header('Location: ../index.php?error=' . urlencode('Invalid request (CSRF). Please try again.'));
        exit();
    }

    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validate email format
    if (!validate_email($email)) {
        header('Location: ../index.php?error=' . urlencode('Invalid email format.'));
        exit();
    } elseif (empty($password)) {
        header('Location: ../index.php?error=' . urlencode('Password is required.'));
        exit();
    }

    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, email, password, full_name, role, status FROM users WHERE email = ? AND status = 'active'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Login successful
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Update last login
            $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $update_stmt->bind_param("i", $user['id']);
            $update_stmt->execute();
            
            // Log the login action
            $log_stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, ip_address, user_agent) VALUES (?, 'LOGIN', ?, ?)");
            $user_id = $user['id'];
            $ip_address = $_SERVER['REMOTE_ADDR'];
            $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
            $log_stmt->bind_param("iss", $user_id, $ip_address, $user_agent);
            $log_stmt->execute();
            
            header('Location: ../dashboard.php');
            exit();
        }
    }
    
    $stmt->close();
    
    // If we reach here, login failed
    header('Location: ../index.php?error=' . urlencode('Invalid email or password.'));
    exit();
} else {
    // If accessed directly without POST
    header('Location: ../index.php');
    exit();
}
?>

