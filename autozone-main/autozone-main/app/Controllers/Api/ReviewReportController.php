<?php
namespace App\Controllers\Api;

use App\Middleware\RbacGuard;
use App\Services\AuditService;
use App\Services\ReviewModerationService;
use RuntimeException;

class ReviewReportController extends BaseApiController {
    private ReviewModerationService $service;

    public function __construct() {
        $this->service = new ReviewModerationService();
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $reporter = $this->resolveReporter();
        $payload = $this->getJsonOrPostBody();

        $reviewId = (int) ($payload['review_id'] ?? 0);
        $reason = (string) ($payload['reason'] ?? '');
        $details = trim((string) ($payload['details'] ?? ''));

        try {
            $result = $this->service->createReport(
                $reviewId,
                (string) $reporter['type'],
                (int) $reporter['id'],
                $reason,
                $details
            );

            $this->auditReportCreated($reporter, $result, $reason);
            $this->jsonResponse(array_merge(['ok' => true], $result), 201);
        } catch (RuntimeException $e) {
            $code = stripos($e->getMessage(), 'already reported') !== false ? 409 : 422;
            $this->jsonError($e->getMessage(), $code);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to submit review report right now.', 500);
        }
    }

    public function list() {
        RbacGuard::requirePermission('reviews.view');

        $status = (string) ($_GET['status'] ?? 'open');
        $limit = max(1, min((int) ($_GET['limit'] ?? 50), 200));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        try {
            $result = $this->service->listReports($status, $limit, $offset);
            $result['pending_count'] = $this->service->getPendingReportCount();
            $this->jsonResponse(array_merge(['ok' => true], $result));
        } catch (RuntimeException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load review reports right now.', 500);
        }
    }

    public function resolve() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        RbacGuard::requirePermission('reviews.approve');

        $payload = $this->getJsonOrPostBody();
        $reportId = (int) ($payload['report_id'] ?? 0);
        $action = trim((string) ($payload['action'] ?? ''));
        $resolutionNote = trim((string) ($payload['resolution_note'] ?? ''));
        $resolverUserId = (int) ($_SESSION['user_id'] ?? 0);

        try {
            $result = $this->service->resolveReport($reportId, $action, $resolverUserId, $resolutionNote);
            $this->auditReportResolution($reportId, $action, $result, $resolutionNote);
            $this->jsonResponse([
                'ok' => true,
                'result' => $result,
            ]);
        } catch (RuntimeException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to resolve this review report right now.', 500);
        }
    }

    public function remove() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        RbacGuard::requirePermission('reviews.approve');

        $payload = $this->getJsonOrPostBody();
        $reportId = (int) ($payload['report_id'] ?? 0);
        $resolutionNote = trim((string) ($payload['resolution_note'] ?? ''));
        $resolverUserId = (int) ($_SESSION['user_id'] ?? 0);

        try {
            $result = $this->service->resolveReport($reportId, 'remove', $resolverUserId, $resolutionNote);
            $this->auditReportResolution($reportId, 'remove', $result, $resolutionNote);
            $this->jsonResponse([
                'ok' => true,
                'result' => $result,
            ]);
        } catch (RuntimeException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to remove the reported review right now.', 500);
        }
    }

    /**
     * @return array<string, int|string>
     */
    private function resolveReporter(): array {
        if (isset($_SESSION['customer_id'])) {
            return [
                'type' => 'customer',
                'id' => (int) $_SESSION['customer_id'],
            ];
        }

        if (isset($_SESSION['user_id'])) {
            return [
                'type' => 'staff',
                'id' => (int) $_SESSION['user_id'],
            ];
        }

        $this->jsonError('Unauthorized', 401);
    }

    /**
     * @param array<string, int|string> $reporter
     * @param array<string, mixed> $result
     */
    private function auditReportCreated(array $reporter, array $result, string $reason): void {
        try {
            $audit = new AuditService();
            $audit->log(
                'review_report.created',
                'review_reports',
                (int) ($result['report_id'] ?? 0),
                null,
                [
                    'review_id' => (int) ($result['review_id'] ?? 0),
                    'reason' => $reason,
                    'reporter_type' => (string) ($reporter['type'] ?? 'unknown'),
                    'reporter_id' => (int) ($reporter['id'] ?? 0),
                ],
                isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null
            );

            if (($reporter['type'] ?? '') === 'customer') {
                $audit->trackCustomerActivity(
                    (int) ($reporter['id'] ?? 0),
                    'review_reported',
                    'Reported a product review for moderation.',
                    'review',
                    (int) ($result['review_id'] ?? 0),
                    [
                        'report_id' => (int) ($result['report_id'] ?? 0),
                        'reason' => $reason,
                    ]
                );
            }
        } catch (\Throwable $ignored) {
        }
    }

    /**
     * @param array<string, mixed> $result
     */
    private function auditReportResolution(int $reportId, string $action, array $result, string $resolutionNote): void {
        try {
            $audit = new AuditService();
            $audit->log(
                'review_report.resolved',
                'review_reports',
                $reportId,
                null,
                [
                    'action' => $action,
                    'status' => (string) ($result['status'] ?? ''),
                    'review_id' => (int) ($result['review_id'] ?? 0),
                    'review_removed' => (bool) ($result['review_removed'] ?? false),
                    'resolution_note' => $resolutionNote,
                ],
                (int) ($_SESSION['user_id'] ?? 0)
            );
        } catch (\Throwable $ignored) {
        }
    }
}
