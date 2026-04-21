<?php

include '../config/db.php';

echo "<h2>Adding Missing Customer Columns</h2>";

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

addColumnIfNotExists($conn, 'customers', 'province', "VARCHAR(100) DEFAULT 'Cavite' AFTER city");

addColumnIfNotExists($conn, 'customers', 'last_login', "TIMESTAMP NULL AFTER updated_at");

echo "<hr><p><strong>Migration completed successfully!</strong></p>";
echo "<p><a href='../customer_register.php'>Go to Customer Registration</a></p>";
?>
