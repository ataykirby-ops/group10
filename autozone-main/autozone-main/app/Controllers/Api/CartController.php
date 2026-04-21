<?php
namespace App\Controllers\Api;

use App\Services\CartService;

class CartController extends BaseApiController {
    private function customerIdOrFail(): int {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        return (int) $_SESSION['customer_id'];
    }

    public function list() {
        $customerId = $this->customerIdOrFail();

        try {
            $service = new CartService();
            $items = $service->listItems($customerId);

            $this->jsonResponse([
                'ok' => true,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to fetch cart', 500);
        }
    }

    public function add() {
        $customerId = $this->customerIdOrFail();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $productId = (int) ($payload['product_id'] ?? 0);
        $quantity = (int) ($payload['quantity'] ?? 1);
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ($_SERVER['HTTP_X_IDEMPOTENCY_KEY'] ?? '')));

        try {
            $service = new CartService();
            $result = $service->addItem($customerId, $productId, $quantity, $idempotencyKey);

            $this->jsonResponse([
                'ok' => true,
                'result' => $result,
            ], (($result['status'] ?? '') === 'added') ? 201 : 200);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to add item to cart', 500);
        }
    }

    public function remove() {
        $customerId = $this->customerIdOrFail();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $productId = (int) ($payload['product_id'] ?? 0);

        if ($productId <= 0) {
            $this->jsonError('product_id is required', 422);
        }

        try {
            $service = new CartService();
            $removed = $service->removeItem($customerId, $productId);

            $this->jsonResponse([
                'ok' => true,
                'removed' => $removed,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to remove item from cart', 500);
        }
    }
}
