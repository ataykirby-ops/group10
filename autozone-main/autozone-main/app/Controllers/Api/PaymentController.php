<?php
namespace App\Controllers\Api;

use App\Services\PaymentService;

class PaymentController extends BaseApiController {
    private function customerIdOrFail(): int {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        return (int) $_SESSION['customer_id'];
    }

    public function createOrderCheckout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $customerId = $this->customerIdOrFail();
        $payload = $this->getJsonOrPostBody();
        $orderId = $this->readPositiveInt($payload, 'order_id');

        if ($orderId <= 0) {
            $this->jsonError('order_id is required', 422);
        }

        try {
            $service = new PaymentService();
            $checkout = $service->createOrderCheckout($orderId, $customerId);

            $this->jsonResponse([
                'ok' => true,
                'checkout' => $checkout,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to initialize payment checkout', 500);
        }
    }

    public function createBookingCheckout() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $customerId = $this->customerIdOrFail();
        $payload = $this->getJsonOrPostBody();
        $bookingId = $this->readPositiveInt($payload, 'booking_id');

        if ($bookingId <= 0) {
            $this->jsonError('booking_id is required', 422);
        }

        try {
            $service = new PaymentService();
            $checkout = $service->createBookingCheckout($bookingId, $customerId);

            $this->jsonResponse([
                'ok' => true,
                'checkout' => $checkout,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to initialize payment checkout', 500);
        }
    }

    public function orderStatus() {
        $customerId = $this->customerIdOrFail();
        $orderId = (int) ($_GET['order_id'] ?? 0);

        if ($orderId <= 0) {
            $this->jsonError('order_id is required', 422);
        }

        try {
            $service = new PaymentService();
            $payment = $service->getLatestOrderPayment($orderId);

            $this->jsonResponse([
                'ok' => true,
                'customer_id' => $customerId,
                'order_id' => $orderId,
                'payment' => $payment,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to fetch order payment status', 500);
        }
    }

    public function bookingStatus() {
        $customerId = $this->customerIdOrFail();
        $bookingId = (int) ($_GET['booking_id'] ?? 0);

        if ($bookingId <= 0) {
            $this->jsonError('booking_id is required', 422);
        }

        try {
            $service = new PaymentService();
            $payment = $service->getLatestBookingPayment($bookingId);

            $this->jsonResponse([
                'ok' => true,
                'customer_id' => $customerId,
                'booking_id' => $bookingId,
                'payment' => $payment,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to fetch booking payment status', 500);
        }
    }
}
