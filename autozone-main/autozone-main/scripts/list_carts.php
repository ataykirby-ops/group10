<?php
require_once __DIR__ . '/../config/db.php';
$res = $conn->query('SELECT customer_id, COUNT(*) as cnt FROM shopping_cart GROUP BY customer_id');
if (!$res) { echo "Query failed: " . $conn->error . "\n"; exit(1); }
$rows = [];
while ($r = $res->fetch_assoc()) { $rows[] = $r; }
echo json_encode($rows, JSON_PRETTY_PRINT) . "\n";
