<?php
require_once __DIR__ . '/../config/db.php';

echo "=== suppliers ===" . PHP_EOL;
$r = $conn->query('SELECT id, supplier_name, status FROM suppliers LIMIT 10');
while ($row = $r->fetch_assoc()) { echo json_encode($row) . PHP_EOL; }

echo PHP_EOL . "=== payments table check ===" . PHP_EOL;
$r = $conn->query("SHOW TABLES LIKE 'payments'");
echo 'payments table exists: ' . ($r->num_rows > 0 ? 'YES' : 'NO') . PHP_EOL;

echo PHP_EOL . "=== inventory_transactions table check ===" . PHP_EOL;
$r = $conn->query("SHOW TABLES LIKE 'inventory_transactions'");
echo 'inventory_transactions table exists: ' . ($r->num_rows > 0 ? 'YES' : 'NO') . PHP_EOL;

echo PHP_EOL . "=== invoice_items table check ===" . PHP_EOL;
$r = $conn->query("SHOW TABLES LIKE 'invoice_items'");
echo 'invoice_items table exists: ' . ($r->num_rows > 0 ? 'YES' : 'NO') . PHP_EOL;

echo PHP_EOL . "=== purchase_order_items table check ===" . PHP_EOL;
$r = $conn->query("SHOW TABLES LIKE 'purchase_order_items'");
echo 'purchase_order_items table exists: ' . ($r->num_rows > 0 ? 'YES' : 'NO') . PHP_EOL;

echo PHP_EOL . "=== customer data ===" . PHP_EOL;
$r = $conn->query('SELECT id, customer_name, email, status FROM customers LIMIT 5');
while ($row = $r->fetch_assoc()) { echo json_encode($row) . PHP_EOL; }

echo PHP_EOL . "=== crm_leads ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM crm_leads');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== employee_leaves ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM employee_leaves');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== purchase_orders ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM purchase_orders');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== invoices ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM invoices');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== bookings ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM bookings');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== shopping_cart ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM shopping_cart');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== auto_supplies ===" . PHP_EOL;
$r = $conn->query('SELECT id, part_name, status, quantity, unit_price FROM auto_supplies LIMIT 10');
while ($row = $r->fetch_assoc()) { echo json_encode($row) . PHP_EOL; }

echo PHP_EOL . "=== crm_interactions ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM crm_interactions');
echo json_encode($r->fetch_assoc()) . PHP_EOL;

echo PHP_EOL . "=== employees ===" . PHP_EOL;
$r = $conn->query('SELECT id, user_id, first_name, last_name, job_title, role, status FROM employees LIMIT 10');
while ($row = $r->fetch_assoc()) { echo json_encode($row) . PHP_EOL; }

echo PHP_EOL . "=== orders count ===" . PHP_EOL;
$r = $conn->query('SELECT COUNT(*) as cnt FROM orders');
echo json_encode($r->fetch_assoc()) . PHP_EOL;
