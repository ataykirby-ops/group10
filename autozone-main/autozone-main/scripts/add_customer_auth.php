<?php

include '../config/db.php';

echo "<h2>Customer Authentication Setup</h2>";

function addColumnIfNotExists($conn, $table, $column, $definition)
{
    try {
        $check = $conn->query("SHOW COLUMNS FROM $table LIKE '$column'");
        if ($check->num_rows == 0) {
            $sql = "ALTER TABLE $table ADD COLUMN $column $definition";
            if ($conn->query($sql)) {
                echo "<p style='color: green'>✅ Added column <strong>$column</strong> to table <strong>$table</strong>.</p>";
                return true;
            } else {
                echo "<p style='color: red'>❌ Error adding column $column: " . $conn->error . "</p>";
                return false;
            }
        } else {
            echo "<p style='color: gray'>ℹ️ Column <strong>$column</strong> already exists in <strong>$table</strong>.</p>";
            return true;
        }
    } catch (Exception $e) {
        echo "<p style='color: red'>❌ Exception: " . $e->getMessage() . "</p>";
        return false;
    }
}

addColumnIfNotExists($conn, 'customers', 'password', "VARCHAR(255) AFTER email");

addColumnIfNotExists($conn, 'customers', 'vehicle_info', "TEXT AFTER address");

echo "<hr><p><strong>Customer authentication setup completed!</strong></p>";
echo "<p>You can now use the customer registration system.</p>";
echo "<a href='../customer_register.php'>Go to Customer Registration</a> | ";
echo "<a href='../customer_login.php'>Go to Customer Login</a>";
?>
