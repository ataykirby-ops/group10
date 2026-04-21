<?php
require_once __DIR__ . '/../config/db.php';
global $conn;

foreach (['auto_supplies', 'shops', 'customers', 'employee_leaves'] as $t) {
    echo "\n=== $t ===\n";
    $r = $conn->query("DESCRIBE `$t`");
    while ($c = $r->fetch_assoc()) {
        echo "  {$c['Field']} | {$c['Type']} | {$c['Null']} | {$c['Default']}\n";
    }
}

// Also check what tables reference users(id) as FK
echo "\n=== FK constraints referencing users(id) ===\n";
$r = $conn->query("
    SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, 
           REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
    FROM information_schema.KEY_COLUMN_USAGE 
    WHERE REFERENCED_TABLE_SCHEMA = 'cavite_auto_dss' 
    AND REFERENCED_TABLE_NAME = 'users'
    ORDER BY TABLE_NAME
");
while ($row = $r->fetch_assoc()) {
    echo "  {$row['TABLE_NAME']}.{$row['COLUMN_NAME']} -> {$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']} ({$row['CONSTRAINT_NAME']})\n";
}

echo "\n=== FK constraints on shops(id) ===\n";
$r = $conn->query("
    SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE 
    WHERE REFERENCED_TABLE_SCHEMA = 'cavite_auto_dss' 
    AND REFERENCED_TABLE_NAME = 'shops'
    ORDER BY TABLE_NAME
");
while ($row = $r->fetch_assoc()) {
    echo "  {$row['TABLE_NAME']}.{$row['COLUMN_NAME']} ({$row['CONSTRAINT_NAME']})\n";
}

echo "\n=== ON DELETE behavior for users FKs ===\n";
$r = $conn->query("
    SELECT rc.CONSTRAINT_NAME, rc.TABLE_NAME, rc.DELETE_RULE
    FROM information_schema.REFERENTIAL_CONSTRAINTS rc
    WHERE rc.CONSTRAINT_SCHEMA = 'cavite_auto_dss'
    AND rc.REFERENCED_TABLE_NAME = 'users'
    ORDER BY rc.TABLE_NAME
");
while ($row = $r->fetch_assoc()) {
    echo "  {$row['TABLE_NAME']}.{$row['CONSTRAINT_NAME']} -> ON DELETE {$row['DELETE_RULE']}\n";
}
