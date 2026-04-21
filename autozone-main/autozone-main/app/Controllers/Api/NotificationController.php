<?php
namespace App\Controllers\Api;

use App\Services\NotificationService;

class NotificationController extends BaseApiController {
    private function userIdOrFail(): int {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        return (int) $_SESSION['user_id'];
    }

    public function poll() {
        $userId = $this->userIdOrFail();

        $afterId = (int) ($_GET['after_id'] ?? 0);
        $limit = (int) ($_GET['limit'] ?? 20);

        try {
            $service = new NotificationService();
            $items = $service->getForUser($userId, $afterId, $limit);

            $this->jsonResponse([
                'ok' => true,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to load notifications', 500);
        }
    }

    public function markRead() {
        $userId = $this->userIdOrFail();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $notificationId = (int) ($payload['notification_id'] ?? 0);

        if ($notificationId <= 0) {
            $this->jsonError('notification_id is required', 422);
        }

        try {
            $service = new NotificationService();
            $updated = $service->markRead($userId, $notificationId);

            $this->jsonResponse([
                'ok' => true,
                'updated' => $updated,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to update notification', 500);
        }
    }

    public function customerPoll() {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $customerId = (int) $_SESSION['customer_id'];
        $afterId = (int) ($_GET['after_id'] ?? 0);
        $limit = (int) ($_GET['limit'] ?? 20);

        try {
            $service = new NotificationService();
            $items = $service->getForCustomer($customerId, $afterId, $limit);

            $this->jsonResponse([
                'ok' => true,
                'items' => $items,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to load customer notifications', 500);
        }
    }

    public function customerMarkRead() {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $notificationId = (int) ($payload['notification_id'] ?? 0);

        if ($notificationId <= 0) {
            $this->jsonError('notification_id is required', 422);
        }

        try {
            $service = new NotificationService();
            $updated = $service->markReadForCustomer((int) $_SESSION['customer_id'], $notificationId);

            $this->jsonResponse([
                'ok' => true,
                'updated' => $updated,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to update customer notification', 500);
        }
    }
}
