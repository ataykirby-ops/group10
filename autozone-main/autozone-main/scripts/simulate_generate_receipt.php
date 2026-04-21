<?php
// Simulate receipt generation for the latest order by inserting a paid payment_transaction
// and invoking PaymentService::generateReceiptForTransaction via reflection.

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../app/Core/helpers.php';

use App\Services\PaymentService;

// Find any order to attach the transaction to
$res = $conn->query('SELECT id FROM orders ORDER BY id DESC LIMIT 1');
$order = $res ? $res->fetch_assoc() : null;
if (!$order) {
    echo "No orders found. Create an order first.\n";
    exit(1);
}
$orderId = (int) $order['id'];

// Insert a payment transaction
$providerRef = 'sim-' . bin2hex(random_bytes(4));
$amount = 100.00;
$stmt = $conn->prepare("INSERT INTO payment_transactions (order_id, provider, provider_reference, amount, currency, status, created_at, paid_at) VALUES (?, 'paymongo', ?, ?, 'PHP', 'paid', NOW(), NOW())");
if (!$stmt) {
    echo "Prepare failed: " . $conn->error . "\n";
    exit(1);
}
$stmt->bind_param('isd', $orderId, $providerRef, $amount);
if (!$stmt->execute()) {
    echo "Insert failed: " . $stmt->error . "\n";
    exit(1);
}
$txId = $stmt->insert_id;
$stmt->close();

echo "Inserted payment_transactions id={$txId} for order={$orderId}\n";

try {
    $svc = new PaymentService();
    $ref = new ReflectionClass($svc);
    $m = $ref->getMethod('generateReceiptForTransaction');
    $m->setAccessible(true);
    $url = $m->invoke($svc, (int) $txId);
    if ($url) {
        echo "Receipt generated: " . $url . "\n";
    } else {
        echo "Receipt generation returned empty URL\n";
    }
} catch (Throwable $e) {
    echo "Error invoking receipt generator: " . $e->getMessage() . "\n";
    exit(1);
}

exit(0);
