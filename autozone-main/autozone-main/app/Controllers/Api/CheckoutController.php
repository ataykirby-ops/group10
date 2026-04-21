<?php
namespace App\Controllers\Api;

use App\Services\CheckoutService;
use App\Services\NotificationService;
use App\Services\OperationsIntegrationService;

class CheckoutController extends BaseApiController {
    private function customerIdOrFail(): int {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        return (int) $_SESSION['customer_id'];
    }

    public function submit() {
        $customerId = $this->customerIdOrFail();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        try {
            $service = new CheckoutService();
            $order = $service->createOrderFromCart($customerId, $payload);

            if (!empty($order['requires_payment']) && empty($order['payment_checkout_url'])) {
                $this->jsonError(
                    (string) ($order['payment_error'] ?? 'Unable to initialize online payment checkout for this order.'),
                    409
                );
            }

            try {
                $notification = new NotificationService();
                $notification->notifyOrderCreated($order);
            } catch (\Throwable $ignored) {
                // Notification failures should not fail checkout.
            }

            try {
                $integration = new OperationsIntegrationService();
                $integration->onOrderCreated($order);
            } catch (\Throwable $ignored) {
                // Cross-module sync is non-blocking.
            }

            $this->jsonResponse([
                'ok' => true,
                'order' => $order,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Checkout failed', 500);
        }
    }
}
