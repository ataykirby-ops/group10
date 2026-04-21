<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include 'config/db.php';

echo "<h2>Registration Form Test</h2>\n";

if ($conn->connect_error) {
    echo "❌ Database connection error: " . $conn->connect_error . "\n";
    exit;
}
echo "✅ Database connected\n";

$result = $conn->query("SHOW COLUMNS FROM customers");
if (!$result) {
    echo "❌ Can't access customers table: " . $conn->error . "\n";
    exit;
}

echo "✅ Customers table accessible\n";
echo "\nTable Columns:\n";
while ($row = $result->fetch_assoc()) {
    echo "  - " . $row['Field'] . " (" . $row['Type'] . ")\n";
}

if (function_exists('sanitize_input')) {
    echo "\n✅ sanitize_input() function exists\n";
} else {
    echo "\n❌ sanitize_input() function NOT found\n";
}

if (function_exists('validate_email')) {
    echo "✅ validate_email() function exists\n";
} else {
    echo "❌ validate_email() function NOT found\n";
}

$handler_file = 'modules/customer_register_submit.php';
if (file_exists($handler_file)) {
    echo "\n✅ Registration handler file exists\n";
    
    $output = shell_exec('C:\xampp\php\php.exe -l ' . escapeshellarg($handler_file) . ' 2>&1');
    if (strpos($output, 'No syntax errors') !== false) {
        echo "✅ No syntax errors in handler\n";
    } else {
        echo "❌ Syntax error in handler:\n" . $output . "\n";
    }
} else {
    echo "\n❌ Registration handler file NOT found\n";
}

echo "\n=== Registration Form is Ready ===\n";
echo "Test by visiting: customer_register_simple.php\n";
?>



