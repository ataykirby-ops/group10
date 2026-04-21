<?php
include '../config/db.php';

echo "<h1>Industrial Schema Verification</h1>";

function tableExists($conn, $table)
{
    return $conn->query("SHOW TABLES LIKE '$table'")->num_rows > 0;
}

if (!tableExists($conn, 'audit_logs')) {
    $sql = "CREATE TABLE audit_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        action VARCHAR(50) NOT NULL,
        table_name VARCHAR(50) NOT NULL,
        record_id INT NULL,
        old_values TEXT NULL,
        new_values TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    if ($conn->query($sql)) {
        echo "<p style='color:green'>✅ Created table <strong>audit_logs</strong></p>";
    } else {
        echo "<p style='color:red'>❌ Failed to create table audit_logs: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color:gray'>ℹ️ Table <strong>audit_logs</strong> exists.</p>";
}

if (!tableExists($conn, 'inventory_transactions')) {
    $sql = "CREATE TABLE inventory_transactions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supply_id INT NOT NULL,
        transaction_type VARCHAR(20) NOT NULL,'
        quantity_change INT NOT NULL,
        reason VARCHAR(255) NULL,
        old_quantity INT NOT NULL,
        new_quantity INT NOT NULL,
        reference_id INT NULL, 
        created_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (supply_id),
        INDEX (transaction_type)
    )";
    if ($conn->query($sql)) {
        echo "<p style='color:green'>✅ Created table <strong>inventory_transactions</strong></p>";
    } else {
        echo "<p style='color:red'>❌ Failed to create table inventory_transactions: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color:gray'>ℹ️ Table <strong>inventory_transactions</strong> exists.</p>";
}

if (!tableExists($conn, 'inventory_alerts')) {
    $sql = "CREATE TABLE inventory_alerts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        supply_id INT NOT NULL,
        alert_type VARCHAR(50) NOT NULL,
        current_quantity INT NOT NULL,
        threshold_quantity INT NOT NULL,
        status VARCHAR(20) DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        resolved_at DATETIME NULL
    )";
    if ($conn->query($sql)) {
        echo "<p style='color:green'>✅ Created table <strong>inventory_alerts</strong></p>";
    } else {
        echo "<p style='color:red'>❌ Failed to create table inventory_alerts: " . $conn->error . "</p>";
    }
} else {
    echo "<p style='color:gray'>ℹ️ Table <strong>inventory_alerts</strong> exists.</p>";
}

echo "<hr><h3>Verification Complete.</h3>";
?>