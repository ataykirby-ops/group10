<?php
namespace App\Controllers\Api;

use App\Middleware\RbacGuard;
use App\Services\NotificationService;
use App\Services\OperationsIntegrationService;
use App\Services\OrderService;

class OrderController extends BaseApiController {
    public function updateStatus() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $orderId = $this->readPositiveInt($payload, 'order_id');
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        $cancelReason = trim((string) ($payload['cancel_reason'] ?? ''));

        if ($orderId <= 0 || $status === '') {
            $this->jsonError('order_id and status are required', 422);
        }

        try {
            $service = new OrderService();

            $isCustomerContext = isset($_SESSION['customer_id']) && !isset($_SESSION['user_id']);
            if ($isCustomerContext) {
                if ($status !== 'cancelled') {
                    $this->jsonError('Customers can only cancel orders', 403);
                }

                $order = $service->findOrder($orderId);
                if (!$order || (int) ($order['customer_id'] ?? 0) !== (int) $_SESSION['customer_id']) {
                    $this->jsonError('Order not found for customer', 404);
                }

                $order = $service->updateOrderStatus($orderId, $status, $cancelReason ?: null, true);
            } else {
                RbacGuard::requirePermission('orders.manage');
                $order = $service->updateOrderStatus($orderId, $status, $cancelReason ?: null, false);
            }

            try {
                $notification = new NotificationService();
                $notification->notifyOrderStatusChanged($order, $status);
            } catch (\Throwable $ignored) {
                // Non-blocking notification.
            }

            try {
                $integration = new OperationsIntegrationService();
                $integration->onOrderStatusChanged($order, $status);
            } catch (\Throwable $ignored) {
                // Non-blocking cross-module sync.
            }

            $this->jsonResponse([
                'ok' => true,
                'order' => $order,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to update order status', 500);
        }
    }

    public function listOrders() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        RbacGuard::requirePermission('orders.view');

        $filters = [
            'status' => trim((string) ($_GET['status'] ?? '')),
            'customer_id' => (int) ($_GET['customer_id'] ?? 0) ?: null,
            'date_from' => trim((string) ($_GET['date_from'] ?? '')),
            'date_to' => trim((string) ($_GET['date_to'] ?? '')),
        ];
        $filters = array_filter($filters);

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = max(1, min(50, (int) ($_GET['per_page'] ?? 20)));

        try {
            $service = new OrderService();
            $result = $service->listOrders($filters, $page, $perPage);
            $this->jsonResponse(['ok' => true, 'data' => $result]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to list orders', 500);
        }
    }

    public function details() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        RbacGuard::requirePermission('orders.view');

        $orderId = (int) ($_GET['order_id'] ?? 0);
        if ($orderId <= 0) {
            $this->jsonError('order_id is required', 422);
        }

        try {
            $service = new OrderService();
            $order = $service->getOrderDetails($orderId);
            if (!$order) {
                $this->jsonError('Order not found', 404);
            }
            $this->jsonResponse(['ok' => true, 'order' => $order]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to get order details', 500);
        }
    }
}
