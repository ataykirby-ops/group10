<?php
require_once __DIR__ . '/../config/db.php';
$r = $conn->query('DESCRIBE shopping_cart');
while($row = $r->fetch_assoc()) {
    echo $row['Field'] . ' -> ' . $row['Type'] . PHP_EOL;
}
echo PHP_EOL . "=== auto_supplies shop_id? ===" . PHP_EOL;
$r = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = 'cavite_auto_dss' AND TABLE_NAME = 'auto_supplies' AND COLUMN_NAME = 'shop_id'");
echo "auto_supplies has shop_id: " . ($r->num_rows > 0 ? 'YES' : 'NO') . PHP_EOL;
