<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Middleware\RbacGuard;
use App\Services\AttendanceService;
use PDO;

class AttendanceController extends BaseApiController {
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

    public function myRecords() {
        $userId = $this->currentUserId();

        try {
            $db = Database::getConnection();
            $employeeStmt = $db->prepare('SELECT id FROM employees WHERE user_id = :user_id LIMIT 1');
            $employeeStmt->execute([':user_id' => $userId]);
            $employeeId = (int) ($employeeStmt->fetchColumn() ?: 0);

            if ($employeeId <= 0) {
                $this->jsonError('Employee profile not found', 404);
            }

            $service = new AttendanceService();
            $records = $service->listRecords([
                'employee_id' => $employeeId,
                'date_from' => trim((string) ($_GET['date_from'] ?? '')),
                'date_to' => trim((string) ($_GET['date_to'] ?? '')),
            ], (int) ($_GET['limit'] ?? 60));

            $this->jsonResponse([
                'ok' => true,
                'employee_id' => $employeeId,
                'records' => $records,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load attendance records', 500);
        }
    }

    public function checkIn() {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        try {
            $service = new AttendanceService();
            $record = $service->checkInByUser($userId, $payload);

            $this->jsonResponse([
                'ok' => true,
                'record' => $record,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to check in', 500);
        }
    }

    public function checkOut() {
        $userId = $this->currentUserId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        try {
            $service = new AttendanceService();
            $record = $service->checkOutByUser($userId, $payload);

            $this->jsonResponse([
                'ok' => true,
                'record' => $record,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to check out', 500);
        }
    }

    public function listRecords() {
        $this->currentUserId();
        RbacGuard::requirePermission('hr.view');

        try {
            $service = new AttendanceService();
            $records = $service->listRecords([
                'employee_id' => (int) ($_GET['employee_id'] ?? 0),
                'date_from' => trim((string) ($_GET['date_from'] ?? '')),
                'date_to' => trim((string) ($_GET['date_to'] ?? '')),
            ], (int) ($_GET['limit'] ?? 100));

            $this->jsonResponse([
                'ok' => true,
                'records' => $records,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to list attendance records', 500);
        }
    }

    public function getSettings() {
        $userId = $this->currentUserId();
        RbacGuard::requirePermission('hr.view');

        try {
            $tenantId = $this->tenantIdForUser($userId);
            if ($tenantId <= 0) {
                $this->jsonError('Tenant context not found', 409);
            }

            $service = new AttendanceService();
            $settings = $service->getSettings($tenantId, isset($_GET['shop_id']) ? (int) $_GET['shop_id'] : null);

            $this->jsonResponse([
                'ok' => true,
                'settings' => $settings,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load attendance settings', 500);
        }
    }

    public function updateSettings() {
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

            $service = new AttendanceService();
            $settings = $service->updateSettings($tenantId, $payload);

            $this->jsonResponse([
                'ok' => true,
                'settings' => $settings,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to update attendance settings', 500);
        }
    }
}
