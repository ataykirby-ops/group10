<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$projectRoot = dirname(__DIR__, 2);
require_once $projectRoot . '/config/db.php';
require_once $projectRoot . '/config/helpers.php';
require_once $projectRoot . '/app/Core/Autoloader.php';

use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\OperationsIntegrationService;

if (!isset($_SESSION['customer_id'])) {
    header('Location: ../index.php?type=customer&next=' . urlencode('/customer_book_service.php'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../customer_book_service.php?error=' . urlencode('Invalid request method.'));
    exit();
}

$customerId = (int) $_SESSION['customer_id'];
$payload = [
    'shop_id' => (int) ($_POST['shop_id'] ?? 0),
    'service_id' => (int) ($_POST['service_id'] ?? 0),
    'booking_date' => trim((string) ($_POST['booking_date'] ?? '')),
    'booking_time' => trim((string) ($_POST['booking_time'] ?? '')),
    'notes' => trim((string) ($_POST['notes'] ?? '')),
    'service_location' => trim((string) ($_POST['service_location'] ?? 'in_shop')),
    'home_address' => trim((string) ($_POST['home_address'] ?? '')),
    'payment_method' => trim((string) ($_POST['payment_method'] ?? 'paymongo')),
];

try {
    $bookingService = new BookingService();
    $booking = $bookingService->createBooking($customerId, $payload);

    if (($booking['status'] ?? '') === 'created') {
        try {
            $notificationService = new NotificationService();
            $notificationService->notifyBookingCreated($booking);
        } catch (\Throwable $ignored) {
            // Notifications are non-blocking.
        }

        try {
            $integrationService = new OperationsIntegrationService();
            $integrationService->onBookingCreated($booking);
        } catch (\Throwable $ignored) {
            // Integration sync is non-blocking.
        }

        if (!empty($booking['requires_payment']) && !empty($booking['payment_checkout_url'])) {
            header('Location: ' . (string) $booking['payment_checkout_url']);
            exit();
        }

        if (!empty($booking['requires_payment']) && empty($booking['payment_checkout_url'])) {
            $error = trim((string) ($booking['payment_error'] ?? 'Unable to initialize booking payment checkout.'));
            header('Location: ../customer_book_service.php?error=' . urlencode($error));
            exit();
        }

        header('Location: ../customer_bookings.php?success=' . urlencode('Booking submitted successfully.'));
        exit();
    }

    header('Location: ../customer_bookings.php?success=' . urlencode('Duplicate booking prevented for this schedule.'));
    exit();
} catch (\InvalidArgumentException $e) {
    header('Location: ../customer_book_service.php?error=' . urlencode($e->getMessage()));
    exit();
} catch (\RuntimeException $e) {
    header('Location: ../customer_book_service.php?error=' . urlencode($e->getMessage()));
    exit();
} catch (\Throwable $e) {
    header('Location: ../customer_book_service.php?error=' . urlencode('Unable to create booking right now.'));
    exit();
}


