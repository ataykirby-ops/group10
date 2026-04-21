<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Match project root resolution used by other legacy modules
$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/db.php';
require_once $projectRoot . '/app/Core/Autoloader.php';

use App\Services\CheckoutService;

header('Content-Type: application/json; charset=UTF-8');

if (!isset($_SESSION['customer_id'])) {
    echo json_encode(['ok' => false, 'message' => 'Not authenticated', 'redirect' => 'index.php?type=customer']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Invalid request method']);
    exit();
}

$customerId = (int) $_SESSION['customer_id'];

$payload = [
    'shop_id' => (int) ($_POST['shop_id'] ?? 0),
    'payment_method' => trim((string) ($_POST['payment_method'] ?? 'paymongo')),
    'delivery_date' => trim((string) ($_POST['delivery_date'] ?? '')),
    'delivery_address' => trim(implode(', ', array_filter([(string)($_POST['delivery_address'] ?? ''), (string)($_POST['delivery_city'] ?? '')], static fn($v) => trim($v) !== ''))),
    'notes' => trim((string) ($_POST['special_instructions'] ?? '')),
    'shipping_fee' => isset($_POST['shipping_fee']) ? (float) $_POST['shipping_fee'] : 200,
];

try {
    $checkoutService = new CheckoutService();
    $order = $checkoutService->createOrderFromCart($customerId, $payload);
    echo json_encode(['ok' => true, 'order' => $order], JSON_UNESCAPED_UNICODE);
    exit();
} catch (\InvalidArgumentException $e) {
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    exit();
} catch (\Throwable $e) {
    // Return error details for local debugging (safe for local dev).
    $msg = $e->getMessage();
    $trace = method_exists($e, 'getTraceAsString') ? $e->getTraceAsString() : '';
    echo json_encode(['ok' => false, 'message' => 'Unable to process checkout right now.', 'error' => $msg, 'trace' => $trace], JSON_UNESCAPED_UNICODE);
    exit();
}

