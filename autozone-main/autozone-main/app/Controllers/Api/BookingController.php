<?php
namespace App\Controllers\Api;

use App\Middleware\RbacGuard;
use App\Services\BookingService;
use App\Services\NotificationService;
use App\Services\OperationsIntegrationService;

class BookingController extends BaseApiController {
    private function customerIdOrFail(): int {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        return (int) $_SESSION['customer_id'];
    }

    public function serviceTypes() {
        $this->customerIdOrFail();

        $search = trim((string) ($_GET['search'] ?? ''));
        $limit = (int) ($_GET['limit'] ?? 25);

        try {
            $service = new BookingService();
            $types = $service->listServiceTypes($search, $limit);

            $this->jsonResponse([
                'ok' => true,
                'items' => $types,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to fetch service types', 500);
        }
    }

    public function services() {
        $this->customerIdOrFail();

        $serviceType = trim((string) ($_GET['category'] ?? ($_GET['service_type'] ?? '')));
        $shopId = (int) ($_GET['shop_id'] ?? 0);
        $limit = (int) ($_GET['limit'] ?? 25);

        try {
            $service = new BookingService();
            $items = $service->listServices($serviceType, $limit, $shopId);

            $this->jsonResponse([
                'ok' => true,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to fetch services', 500);
        }
    }

    public function shopServices() {
        $this->customerIdOrFail();

        $shopId = (int) ($_GET['shop_id'] ?? 0);
        if ($shopId <= 0) {
            $this->jsonError('shop_id is required', 422);
        }

        try {
            $service = new BookingService();
            $items = $service->listShopServices($shopId);

            $this->jsonResponse([
                'ok' => true,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to fetch shop services', 500);
        }
    }

    public function create() {
        $customerId = $this->customerIdOrFail();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        try {
            $bookingService = new BookingService();
            $booking = $bookingService->createBooking($customerId, $payload);

            if (!empty($booking['requires_payment']) && empty($booking['payment_checkout_url'])) {
                $this->jsonError(
                    (string) ($booking['payment_error'] ?? 'Unable to initialize online payment checkout for this booking.'),
                    409
                );
            }

            // Notification failure should not block booking creation.
            try {
                if (($booking['status'] ?? '') === 'created') {
                    $notificationService = new NotificationService();
                    $notificationService->notifyBookingCreated($booking);
                }
            } catch (\Throwable $notificationError) {
                // Intentionally ignored.
            }

            try {
                if (($booking['status'] ?? '') === 'created') {
                    $integration = new OperationsIntegrationService();
                    $integration->onBookingCreated($booking);
                }
            } catch (\Throwable $ignored) {
                // Non-blocking cross-module sync.
            }

            $statusCode = (($booking['status'] ?? '') === 'created') ? 201 : 200;
            $this->jsonResponse([
                'ok' => true,
                'booking' => $booking,
            ], $statusCode);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to create booking', 500);
        }
    }

    public function updateStatus() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $bookingId = $this->readPositiveInt($payload, 'booking_id');
        $status = strtolower(trim((string) ($payload['status'] ?? '')));

        if ($bookingId <= 0 || $status === '') {
            $this->jsonError('booking_id and status are required', 422);
        }

        try {
            $bookingService = new BookingService();

            if (isset($_SESSION['user_id'])) {
                RbacGuard::requirePermission('services.manage');
                $booking = $bookingService->updateStatusByAdmin($bookingId, $status, (int) $_SESSION['user_id']);
            } else {
                $customerId = $this->customerIdOrFail();
                $booking = $bookingService->updateStatusByCustomer($bookingId, $customerId, $status);
            }

            try {
                $notificationService = new NotificationService();
                $notificationService->notifyBookingStatusChanged($booking, $status);
            } catch (\Throwable $ignored) {
                // Notification failures are non-blocking.
            }

            try {
                $integration = new OperationsIntegrationService();
                $integration->onBookingStatusChanged($booking, $status);
            } catch (\Throwable $ignored) {
                // Non-blocking cross-module sync.
            }

            $this->jsonResponse([
                'ok' => true,
                'booking' => $booking,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to update booking status', 500);
        }
    }
}
