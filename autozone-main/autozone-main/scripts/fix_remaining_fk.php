<?php
require_once __DIR__ . '/../config/db.php';
global $conn;

echo "=== audit_logs ===\n";
$r = $conn->query("DESCRIBE audit_logs");
while ($c = $r->fetch_assoc()) echo "  {$c['Field']} | {$c['Type']} | Null={$c['Null']} | Default={$c['Default']}\n";

echo "\n=== purchase_orders ===\n";
$r = $conn->query("DESCRIBE purchase_orders");
while ($c = $r->fetch_assoc()) echo "  {$c['Field']} | {$c['Type']} | Null={$c['Null']} | Default={$c['Default']}\n";

// Now fix: make audit_logs.user_id nullable, then add FK SET NULL
echo "\n=== Fixing audit_logs.user_id ===\n";
try {
    $conn->query("ALTER TABLE audit_logs MODIFY COLUMN user_id INT NULL");
    echo "  Made user_id nullable\n";
    // Drop broken FK if it was already dropped
    try {
        $conn->query("ALTER TABLE audit_logs DROP FOREIGN KEY audit_logs_ibfk_1");
    } catch (Exception $e) {
        echo "  FK already dropped\n";
    }
    $conn->query("ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_ibfk_1 FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL");
    echo "  [OK] audit_logs FK set to SET NULL\n";
} catch (Exception $e) {
    echo "  [FAIL] {$e->getMessage()}\n";
}

echo "\n=== Fixing purchase_orders.supplier_id ===\n";
try {
    $conn->query("ALTER TABLE purchase_orders MODIFY COLUMN supplier_id INT NULL");
    echo "  Made supplier_id nullable\n";
    try {
        $conn->query("ALTER TABLE purchase_orders DROP FOREIGN KEY purchase_orders_ibfk_1");
    } catch (Exception $e) {
        echo "  FK already dropped\n";
    }
    $conn->query("ALTER TABLE purchase_orders ADD CONSTRAINT purchase_orders_ibfk_1 FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL");
    echo "  [OK] purchase_orders FK set to SET NULL\n";
} catch (Exception $e) {
    echo "  [FAIL] {$e->getMessage()}\n";
}

echo "\nDone.\n";
