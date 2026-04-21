<?php
/**
 * Migration: Fix all FK constraints that block DELETE operations.
 * Changes RESTRICT → SET NULL for reference columns that should not prevent deletion.
 * Run once: php scripts/fix_fk_constraints.php
 */
require_once __DIR__ . '/../config/db.php';
global $conn;

echo "=== Fixing FK Constraints ===\n\n";

$alterations = [
    // ── users(id) references: change RESTRICT → SET NULL ──
    ['audit_logs', 'audit_logs_ibfk_1', 'user_id', 'users', 'id'],
    ['auto_supplies', 'auto_supplies_ibfk_2', 'created_by', 'users', 'id'],
    ['crm_interactions', 'crm_interactions_ibfk_2', 'user_id', 'users', 'id'],
    ['crm_leads', 'crm_leads_ibfk_1', 'assigned_to', 'users', 'id'],
    ['inventory_transactions', 'inventory_transactions_ibfk_2', 'created_by', 'users', 'id'],
    ['invoices', 'invoices_ibfk_2', 'created_by', 'users', 'id'],
    ['journal_entries', 'journal_entries_ibfk_1', 'created_by', 'users', 'id'],
    ['orders', 'orders_ibfk_3', 'created_by', 'users', 'id'],
    ['payments', 'payments_ibfk_2', 'paid_by', 'users', 'id'],
    ['purchase_orders', 'purchase_orders_ibfk_2', 'created_by', 'users', 'id'],
    ['purchase_orders', 'purchase_orders_ibfk_3', 'approved_by', 'users', 'id'],
    ['service_history', 'service_history_ibfk_3', 'created_by', 'users', 'id'],
    ['supply_requests', 'supply_requests_ibfk_2', 'requested_by', 'users', 'id'],
    ['supply_requests', 'supply_requests_ibfk_3', 'reviewed_by', 'users', 'id'],

    // ── customers(id) references: change RESTRICT → SET NULL ──
    ['invoices', 'invoices_ibfk_1', 'customer_id', 'customers', 'id'],
    ['orders', 'orders_ibfk_1', 'customer_id', 'customers', 'id'],
    ['service_history', 'service_history_ibfk_2', 'customer_id', 'customers', 'id'],

    // ── suppliers(id) references: change RESTRICT → SET NULL ──
    ['auto_supplies', 'auto_supplies_ibfk_1', 'supplier_id', 'suppliers', 'id'],
    ['purchase_orders', 'purchase_orders_ibfk_1', 'supplier_id', 'suppliers', 'id'],

    // ── shops(id) references: change RESTRICT → SET NULL ──
    ['customers', 'customers_ibfk_1', 'shop_id', 'shops', 'id'],
    ['orders', 'orders_ibfk_2', 'shop_id', 'shops', 'id'],
    ['bookings', 'bookings_ibfk_2', 'shop_id', 'bookings', 'id'],  // keep as is if not blocking
];

// For bookings.shop_id, we should keep RESTRICT since a booking needs a shop
// Remove it from the list
$alterations = array_filter($alterations, function($a) {
    return !($a[0] === 'bookings' && $a[2] === 'shop_id');
});

$success = 0;
$skipped = 0;
$errors = 0;

foreach ($alterations as [$table, $constraint, $column, $refTable, $refCol]) {
    // Check if constraint exists
    $check = $conn->query("
        SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
        WHERE CONSTRAINT_SCHEMA = 'cavite_auto_dss' 
        AND TABLE_NAME = '$table' 
        AND CONSTRAINT_NAME = '$constraint'
        AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    ");
    
    if ($check->num_rows === 0) {
        echo "  [SKIP] $table.$constraint does not exist\n";
        $skipped++;
        continue;
    }

    try {
        // Drop old FK and add new one with SET NULL
        $conn->query("ALTER TABLE `$table` DROP FOREIGN KEY `$constraint`");
        $conn->query("ALTER TABLE `$table` ADD CONSTRAINT `$constraint` FOREIGN KEY (`$column`) REFERENCES `$refTable` (`$refCol`) ON DELETE SET NULL");
        echo "  [OK]   $table.$column → $refTable.$refCol changed to ON DELETE SET NULL\n";
        $success++;
    } catch (Exception $e) {
        echo "  [FAIL] $table.$constraint: {$e->getMessage()}\n";
        $errors++;
    }
}

echo "\nDone: $success changed, $skipped skipped, $errors errors\n";

// Verify
echo "\n=== Verification ===\n";
$r = $conn->query("
    SELECT rc.TABLE_NAME, rc.CONSTRAINT_NAME, rc.DELETE_RULE
    FROM information_schema.REFERENTIAL_CONSTRAINTS rc
    WHERE rc.CONSTRAINT_SCHEMA = 'cavite_auto_dss'
    AND rc.REFERENCED_TABLE_NAME IN ('users', 'customers', 'suppliers', 'shops')
    ORDER BY rc.REFERENCED_TABLE_NAME, rc.TABLE_NAME
");
while ($row = $r->fetch_assoc()) {
    $icon = $row['DELETE_RULE'] === 'RESTRICT' ? '⚠' : '✓';
    echo "  $icon {$row['TABLE_NAME']}.{$row['CONSTRAINT_NAME']} → ON DELETE {$row['DELETE_RULE']}\n";
}
