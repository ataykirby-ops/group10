<?php
require_once __DIR__ . '/../config/db.php';

$check = $conn->query("SHOW COLUMNS FROM customers LIKE 'password'");
if ($check && $check->num_rows > 0) {
    echo "Column 'password' already exists in customers table.\n";
    exit(0);
}

$sql = "ALTER TABLE customers ADD COLUMN password VARCHAR(255) NULL AFTER email";
if ($conn->query($sql) === TRUE) {
    echo "Added 'password' column to customers table.\n";
} else {
    echo "Error adding column: " . $conn->error . "\n";
}
?>