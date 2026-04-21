<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query('SELECT id, order_id, provider_reference, checkout_url, status, amount, created_at FROM payment_transactions ORDER BY id DESC LIMIT 20');
if (!$res) { echo "Query failed: " . $conn->error . "\n"; exit(1); }
$rows = [];
while ($r = $res->fetch_assoc()) { $rows[] = $r; }
echo json_encode($rows, JSON_PRETTY_PRINT) . "\n";
