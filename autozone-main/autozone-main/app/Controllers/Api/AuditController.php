<?php
namespace App\Controllers\Api;

use App\Middleware\RbacGuard;
use App\Services\AuditService;

class AuditController extends BaseApiController {
    public function recent() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        RbacGuard::requirePermission('settings.view');

        $limit = max(1, min(200, (int) ($_GET['limit'] ?? 50)));
        $action = trim((string) ($_GET['action'] ?? ''));

        try {
            $service = new AuditService();
            $logs = $service->getRecent($limit, $action ?: null);
            $this->jsonResponse(['ok' => true, 'data' => $logs]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to retrieve audit log', 500);
        }
    }

    public function customerTimeline() {
        $customerId = (int) ($_GET['customer_id'] ?? 0);

        // Allow admin or the customer themselves
        if (isset($_SESSION['user_id'])) {
            RbacGuard::requirePermission('customers.view');
        } elseif (isset($_SESSION['customer_id'])) {
            $customerId = (int) $_SESSION['customer_id'];
        } else {
            $this->jsonError('Unauthorized', 401);
        }

        if ($customerId <= 0) {
            $this->jsonError('customer_id is required', 422);
        }

        try {
            $service = new AuditService();
            $timeline = $service->getCustomerTimeline($customerId);
            $this->jsonResponse(['ok' => true, 'data' => $timeline]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to retrieve timeline', 500);
        }
    }
}
