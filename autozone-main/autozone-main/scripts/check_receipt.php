<?php
require_once __DIR__ . '/../config/db.php';
$id = (int) ($argv[1] ?? 2);
$res = $conn->query('SELECT id, receipt_url FROM payment_transactions WHERE id=' . $id);
if (!$res) { echo "Query failed: " . $conn->error . "\n"; exit(1); }
$row = $res->fetch_assoc();
echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
