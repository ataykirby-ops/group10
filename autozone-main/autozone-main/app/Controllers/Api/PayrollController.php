<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Middleware\RbacGuard;
use App\Services\PayrollService;

class PayrollController extends BaseApiController {
    private function currentUserId(): int {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        return (int) $_SESSION['user_id'];
    }

    private function tenantIdForUser(int $userId): int {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT tenant_id FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);

        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function listPeriods() {
        $userId = $this->currentUserId();
        RbacGuard::requirePermission('hr.view');

        try {
            $tenantId = $this->tenantIdForUser($userId);
            if ($tenantId <= 0) {
                $this->jsonError('Tenant context not found', 409);
            }

            $service = new PayrollService();
            $periods = $service->listPeriods($tenantId, (int) ($_GET['limit'] ?? 40));

            $this->jsonResponse([
                'ok' => true,
                'periods' => $periods,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load payroll periods', 500);
        }
    }

    public function createPeriod() {
        $userId = $this->currentUserId();
        RbacGuard::requirePermission('hr.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        try {
            $tenantId = $this->tenantIdForUser($userId);
            if ($tenantId <= 0) {
                $this->jsonError('Tenant context not found', 409);
            }

            $service = new PayrollService();
            $period = $service->createPeriod($tenantId, $payload, $userId);

            $this->jsonResponse([
                'ok' => true,
                'period' => $period,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to create payroll period', 500);
        }
    }

    public function generateEntries() {
        $userId = $this->currentUserId();
        RbacGuard::requirePermission('hr.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $periodId = $this->readPositiveInt($payload, 'period_id');
        if ($periodId <= 0) {
            $this->jsonError('period_id is required', 422);
        }

        try {
            $service = new PayrollService();
            $result = $service->generateEntries($periodId, $userId);

            $this->jsonResponse([
                'ok' => true,
                'result' => $result,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to generate payroll entries', 500);
        }
    }

    public function listEntries() {
        $this->currentUserId();
        RbacGuard::requirePermission('hr.view');

        $periodId = (int) ($_GET['period_id'] ?? 0);
        if ($periodId <= 0) {
            $this->jsonError('period_id is required', 422);
        }

        try {
            $service = new PayrollService();
            $entries = $service->listEntries($periodId);

            $this->jsonResponse([
                'ok' => true,
                'entries' => $entries,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load payroll entries', 500);
        }
    }

    public function approvePeriod() {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $periodId = $this->readPositiveInt($payload, 'period_id');
        $stage = strtolower(trim((string) ($payload['stage'] ?? 'hr')));

        if ($periodId <= 0) {
            $this->jsonError('period_id is required', 422);
        }

        if ($stage === 'finance') {
            RbacGuard::requirePermission('accounting.manage');
        } else {
            RbacGuard::requirePermission('hr.manage');
        }

        try {
            $service = new PayrollService();
            $period = $service->approvePeriod($periodId, $stage, $userId);

            $this->jsonResponse([
                'ok' => true,
                'period' => $period,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to approve payroll period', 500);
        }
    }

    public function releasePeriod() {
        $userId = $this->currentUserId();
        RbacGuard::requirePermission('accounting.manage');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $periodId = $this->readPositiveInt($payload, 'period_id');

        if ($periodId <= 0) {
            $this->jsonError('period_id is required', 422);
        }

        try {
            $service = new PayrollService();
            $period = $service->releasePeriod($periodId, $userId);

            $this->jsonResponse([
                'ok' => true,
                'period' => $period,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to release payroll period', 500);
        }
    }
}
