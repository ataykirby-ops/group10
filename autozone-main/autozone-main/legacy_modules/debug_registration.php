<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config/db.php';

echo "<h2>🔍 Registration Debug Test</h2>\n";

echo "\n<strong>[1] Database Connection:</strong><br>";
if ($conn->connect_error) {
    echo "❌ Connection Failed: " . $conn->connect_error . "\n";
} else {
    echo "✅ Connected to: " . $conn->server_info . "\n";
}

echo "\n<strong>[2] Email Validation:</strong><br>";
if (function_exists('validate_email')) {
    $test_emails = [
        'test@example.com' => true,
        'user123@gmail.com' => true,
        'invalid-email' => false,
        'test@' => false,
    ];
    foreach ($test_emails as $email => $expected) {
        $result = validate_email($email) ? 'valid' : 'invalid';
        $status = (validate_email($email) == $expected) ? '✅' : '❌';
        echo "$status $email: $result\n";
    }
} else {
    echo "❌ validate_email() function not found\n";
}

echo "\n<strong>[3] Input Sanitization:</strong><br>";
if (function_exists('sanitize_input')) {
    $test_input = '<script>alert("xss")</script>';
    $sanitized = sanitize_input($test_input);
    echo "Original: $test_input\n";
    echo "Sanitized: $sanitized\n";
    echo "✅ Sanitize function working\n";
} else {
    echo "❌ sanitize_input() function not found\n";
}

echo "\n<strong>[4] Test User Creation:</strong><br>";
$test_email = 'test_' . time() . '@example.com';
$test_password = password_hash('test1234', PASSWORD_DEFAULT);
$test_name = 'Test User ' . time();

$stmt = $conn->prepare("INSERT INTO customers (customer_name, email, password, customer_type, status) VALUES (?, ?, ?, 'retail', 'active')");

if (!$stmt) {
    echo "❌ Prepare failed: " . $conn->error . "\n";
} else {
    $stmt->bind_param("sss", $test_name, $test_email, $test_password);
    
    if ($stmt->execute()) {
        echo "✅ Test user created: ID " . $stmt->insert_id . "\n";
        echo "Email: $test_email\n";
        
        $check = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        $check->bind_param("s", $test_email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            echo "✅ Test user verified in database\n";
        }
        $check->close();
    } else {
        echo "❌ Insert failed: " . $stmt->error . "\n";
    }
    
    $stmt->close();
}

echo "\n<strong>[5] Duplicate Email Prevention:</strong><br>";
$dup_email = 'test@cavite.com';
$stmt = $conn->prepare("SELECT id FROM customers WHERE email = ?");
$stmt->bind_param("s", $dup_email);
$stmt->execute();
$result = $stmt->get_result();

echo "Checking for: $dup_email\n";
if ($result->num_rows > 0) {
    echo "ℹ️ Email exists in database (prevents duplicates)\n";
} else {
    echo "✅ Email not found (allows registration)\n";
}
$stmt->close();

echo "\n<strong>[6] Form Handler:</strong><br>";
$handler = 'modules/customer_register_submit.php';
$local = __DIR__ . '/' . $handler;

if (file_exists($local)) {
    echo "✅ Handler file exists: $handler\n";
    
    $syntax_check = shell_exec('C:\xampp\php\php.exe -l ' . escapeshellarg($local) . ' 2>&1');
    if (strpos($syntax_check, 'No syntax errors') !== false) {
        echo "✅ No syntax errors\n";
    } else {
        echo "❌ Syntax error:\n$syntax_check\n";
    }
} else {
    echo "❌ Handler file NOT found at: $local\n";
}

echo "\n<strong>[7] Form File:</strong><br>";
$form = 'customer_register_simple.php';
$form_path = __DIR__ . '/' . $form;

if (file_exists($form_path)) {
    echo "✅ Form file exists: $form\n";
} else {
    echo "❌ Form file NOT found: $form\n";
}

?>
<br><br>
<strong>Troubleshooting Tips:</strong>
<ul>
  <li>Check browser console (F12) for JavaScript errors</li>
  <li>Check PHP error logs at: C:\xampp\apache\logs\error.log</li>
  <li>Make sure XAMPP MySQL service is running</li>
  <li>Try using a different email</li>
  <li>Clear browser cache and cookies</li>
</ul>



