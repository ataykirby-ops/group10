<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/db.php';
require_once $projectRoot . '/app/Core/Autoloader.php';

use App\Services\CheckoutService;
use App\Services\NotificationService;
use App\Services\OperationsIntegrationService;

if (!isset($_SESSION['customer_id'])) {
    header('Location: ../index.php?type=customer&next=' . urlencode('/customer_checkout.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../customer_checkout.php?error=' . urlencode('Invalid request method.'));
    exit();
}

$customerId = (int) $_SESSION['customer_id'];
$deliveryName = trim((string) ($_POST['delivery_name'] ?? ''));
$deliveryPhone = trim((string) ($_POST['delivery_phone'] ?? ''));
$deliveryAddressLine = trim((string) ($_POST['delivery_address'] ?? ''));
$deliveryCity = trim((string) ($_POST['delivery_city'] ?? ''));

$payload = [
    'shop_id' => (int) ($_POST['shop_id'] ?? 0),
    'payment_method' => trim((string) ($_POST['payment_method'] ?? 'paymongo')),
    'delivery_date' => trim((string) ($_POST['delivery_date'] ?? '')),
    'delivery_address' => trim(implode(', ', array_filter([$deliveryAddressLine, $deliveryCity], static function ($value) {
        return trim((string) $value) !== '';
    }))),
    'notes' => trim((string) ($_POST['special_instructions'] ?? '')),
    'shipping_fee' => 200,
];

try {
    $profileUpdate = $conn->prepare('UPDATE customers SET customer_name = ?, phone = ?, address = ?, city = ? WHERE id = ?');
    $profileUpdate->bind_param('ssssi', $deliveryName, $deliveryPhone, $deliveryAddressLine, $deliveryCity, $customerId);
    $profileUpdate->execute();
    $profileUpdate->close();

    $checkoutService = new CheckoutService();
    $order = $checkoutService->createOrderFromCart($customerId, $payload);

    try {
        $notificationService = new NotificationService();
        $notificationService->notifyOrderCreated($order);
    } catch (\Throwable $ignored) {
        // Notifications are non-blocking.
    }

    try {
        $integrationService = new OperationsIntegrationService();
        $integrationService->onOrderCreated($order);
    } catch (\Throwable $ignored) {
        // Integration sync is non-blocking.
    }

    if (!empty($order['requires_payment']) && !empty($order['payment_checkout_url'])) {
        header('Location: ' . (string) $order['payment_checkout_url']);
        exit();
    }

    if (!empty($order['requires_payment']) && empty($order['payment_checkout_url'])) {
        $error = trim((string) ($order['payment_error'] ?? 'Unable to initialize online payment for this order.'));
        header('Location: ../customer_checkout.php?error=' . urlencode($error));
        exit();
    }

    header('Location: ../customer_order_confirmation.php?order_id=' . urlencode((string) $order['id']) . '&success=true');
    exit();
} catch (\InvalidArgumentException $e) {
    header('Location: ../customer_checkout.php?error=' . urlencode($e->getMessage()));
    exit();
} catch (\RuntimeException $e) {
    header('Location: ../customer_checkout.php?error=' . urlencode($e->getMessage()));
    exit();
} catch (\Throwable $e) {
    header('Location: ../customer_checkout.php?error=' . urlencode('Unable to process checkout right now.'));
    exit();
}
