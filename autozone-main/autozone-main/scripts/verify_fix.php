<?php
include '../config/db.php';

$orders_check = $conn->query("SHOW COLUMNS FROM orders LIKE 'shop_id'");
$services_check = $conn->query("SHOW COLUMNS FROM service_history LIKE 'customer_id'");

$orders_fixed = $orders_check->num_rows > 0;
$services_fixed = $services_check->num_rows > 0;

echo "Orders Fixed: " . ($orders_fixed ? "YES" : "NO") . "\n";
echo "Services Fixed: " . ($services_fixed ? "YES" : "NO") . "\n";
?>