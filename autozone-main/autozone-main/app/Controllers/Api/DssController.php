<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Services\OperationsIntegrationService;
use App\Services\DssRecommendationService;
use App\Services\InventoryAlertService;
use App\Middleware\RbacGuard;

class DssController extends BaseApiController {

    public function calculateScore() {
        RbacGuard::requirePermission('reports.view');

        // Extremely simplified example of the DSS score calculated securely via MVC
        $partId = filter_input(INPUT_POST, 'part_id', FILTER_VALIDATE_INT);
        $supplierId = filter_input(INPUT_POST, 'supplier_id', FILTER_VALIDATE_INT);

        if (!$partId || !$supplierId) {
            $this->jsonError('Invalid parameters', 400);
        }

        try {
            $db = Database::getConnection();
            
            $score = [
                'final_score' => 85.5,
                'factors' => [
                    'price' => 20,
                    'reliability' => 30,
                    'delivery_time' => 35.5
                ]
            ];

            $this->jsonResponse(['success' => true, 'data' => $score]);
        } catch (\PDOException $e) {
            $this->jsonError('Database error', 500);
        }
    }

    public function operationsHealth() {
        RbacGuard::requirePermission('reports.view');

        $days = (int) ($_GET['days'] ?? 30);

        try {
            $service = new OperationsIntegrationService();
            $summary = $service->getOperationsSummary($days);

            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'score' => $summary['dss']['workflow_health_score'] ?? 0,
                    'summary' => $summary,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to calculate operations health', 500);
        }
    }

    /**
     * Full DSS recommendations endpoint.
     */
    public function recommendations() {
        RbacGuard::requirePermission('reports.view');

        try {
            $dss = new DssRecommendationService();
            $data = $dss->getAllRecommendations();

            $this->jsonResponse(['success' => true, 'data' => $data]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to generate recommendations', 500);
        }
    }

    /**
     * Restock recommendations endpoint.
     */
    public function restockRecommendations() {
        RbacGuard::requirePermission('reports.view');

        try {
            $alertService = new InventoryAlertService();
            $recommendations = $alertService->getRestockRecommendations(15);
            $activeAlerts = $alertService->getActiveAlerts();

            $this->jsonResponse([
                'success' => true,
                'data' => [
                    'recommendations' => $recommendations,
                    'active_alerts' => $activeAlerts,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to generate restock recommendations', 500);
        }
    }

    /**
     * Actionable DSS suggestions for dashboard widgets.
     */
    public function suggestions() {
        RbacGuard::requirePermission('reports.view');

        $limit = (int) ($_GET['limit'] ?? 8);

        try {
            $dss = new DssRecommendationService();
            $suggestions = $dss->getActionableSuggestions($limit);

            $this->jsonResponse(['success' => true, 'data' => $suggestions]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to generate suggestions', 500);
        }
    }
}