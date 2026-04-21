<?php
namespace App\Controllers\Api;

use App\Middleware\RbacGuard;
use App\Services\OperationsIntegrationService;

class OperationsController extends BaseApiController {
    public function summary() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        RbacGuard::requirePermission('reports.view');

        $days = (int) ($_GET['days'] ?? 30);

        try {
            $service = new OperationsIntegrationService();
            $summary = $service->getOperationsSummary($days);

            $this->jsonResponse([
                'ok' => true,
                'summary' => $summary,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to load operations summary', 500);
        }
    }
}
