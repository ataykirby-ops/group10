<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Services\InventoryAlertService;
use App\Services\DssRecommendationService;

class SystemHealthController extends BaseApiController {
    public function check() {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $health = [
            'status' => 'healthy',
            'checks' => [],
            'timestamp' => date('Y-m-d H:i:s'),
        ];

        // Database connectivity
        try {
            $db = Database::getConnection();
            $db->query('SELECT 1');
            $health['checks']['database'] = ['status' => 'ok'];
        } catch (\Throwable $e) {
            $health['checks']['database'] = ['status' => 'error', 'message' => 'Database unreachable'];
            $health['status'] = 'degraded';
        }

        // Inventory health
        try {
            $alertService = new InventoryAlertService();
            $alerts = $alertService->getActiveAlerts();
            $criticalAlerts = array_filter($alerts, fn($a) => ($a['alert_type'] ?? '') === 'out_of_stock');
            $health['checks']['inventory'] = [
                'status' => count($criticalAlerts) > 0 ? 'warning' : 'ok',
                'active_alerts' => count($alerts),
                'critical_alerts' => count($criticalAlerts),
            ];
        } catch (\Throwable $e) {
            $health['checks']['inventory'] = ['status' => 'unknown'];
        }

        // Workflow health
        try {
            $dss = new DssRecommendationService();
            $wh = $dss->getWorkflowHealth();
            $health['checks']['workflow'] = [
                'status' => $wh['score'] >= 60 ? 'ok' : 'warning',
                'score' => $wh['score'],
                'grade' => $wh['grade'],
            ];
        } catch (\Throwable $e) {
            $health['checks']['workflow'] = ['status' => 'unknown'];
        }

        // Session health
        $health['checks']['session'] = [
            'status' => 'ok',
            'user_id' => $_SESSION['user_id'] ?? null,
            'role' => $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null),
        ];

        // Log health check
        try {
            $db = Database::getConnection();
            $schema = new \App\Services\SchemaInspectorService();
            if ($schema->getColumns('system_health_log') !== []) {
                $stmt = $db->prepare(
                    'INSERT INTO system_health_log (metric_name, metric_value, context_json)
                     VALUES (:name, :value, :context)'
                );
                $score = $health['checks']['workflow']['score'] ?? 0;
                $stmt->execute([
                    ':name' => 'system_health_check',
                    ':value' => $score,
                    ':context' => json_encode($health['checks'], JSON_UNESCAPED_UNICODE),
                ]);
            }
        } catch (\Throwable $ignored) {
        }

        $this->jsonResponse($health);
    }
}
