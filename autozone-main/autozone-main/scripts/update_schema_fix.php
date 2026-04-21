<?php
include '../config/db.php';

echo "<h1>Database Schema Fixer</h1>";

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


addColumnIfNotExists($conn, 'orders', 'shop_id', 'INT AFTER customer_id');


try {
    $conn->query("ALTER TABLE orders ADD CONSTRAINT fk_orders_shop FOREIGN KEY (shop_id) REFERENCES shops(id)");
    echo "<p style='color: green'>✅ Added Foreign Key <strong>fk_orders_shop</strong>.</p>";
} catch (Exception $e) {
    echo "<p style='color: gray'>ℹ️ Foreign Key for orders.shop_id might already exist or failed: " . $e->getMessage() . "</p>";
}

 
addColumnIfNotExists($conn, 'service_history', 'customer_id', 'INT AFTER shop_id');

try {
    $conn->query("ALTER TABLE service_history ADD CONSTRAINT fk_service_customer FOREIGN KEY (customer_id) REFERENCES customers(id)");
    echo "<p style='color: green'>✅ Added Foreign Key <strong>fk_service_customer</strong>.</p>";
} catch (Exception $e) {
    echo "<p style='color: gray'>ℹ️ Foreign Key for service_history.customer_id might already exist or failed: " . $e->getMessage() . "</p>";
}

echo "<hr><p><strong>Schema update attempt completed. Please try accessing the modules again.</strong></p>";
echo "<a href='../index.php'>Go to Home</a>";
?>