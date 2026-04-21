<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

class ReviewModerationService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<string, mixed>
     */
    public function createReport(
        int $reviewId,
        string $reporterType,
        int $reporterId,
        string $reason,
        string $details = ''
    ): array {
        $this->ensureReportsTable();

        $reporterType = strtolower(trim($reporterType));
        if (!in_array($reporterType, ['customer', 'staff'], true)) {
            throw new RuntimeException('Invalid reporter type.');
        }

        $reason = strtolower(trim($reason));
        $allowedReasons = ['inappropriate', 'abusive', 'fake', 'irrelevant', 'spam', 'other'];
        if (!in_array($reason, $allowedReasons, true)) {
            throw new RuntimeException('Invalid report reason.');
        }

        $details = trim($details);
        if (mb_strlen($details) > 500) {
            throw new RuntimeException('Report details must be 500 characters or fewer.');
        }

        if ($reviewId <= 0 || $reporterId <= 0) {
            throw new RuntimeException('Invalid report payload.');
        }

        $review = $this->getReviewForReporting($reviewId);
        if (!$review) {
            throw new RuntimeException('Review not found.');
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO review_reports (review_id, reporter_type, reporter_id, reason, details, status)
                 VALUES (:review_id, :reporter_type, :reporter_id, :reason, :details, :status)'
            );
            $stmt->execute([
                ':review_id' => $reviewId,
                ':reporter_type' => $reporterType,
                ':reporter_id' => $reporterId,
                ':reason' => $reason,
                ':details' => $details !== '' ? $details : null,
                ':status' => 'open',
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('You already reported this review.');
            }
            throw $e;
        }

        $reportId = (int) $this->db->lastInsertId();
        $this->refreshReviewReportCount($reviewId);

        try {
            $notifier = new NotificationService();
            $notifier->notifyReviewReported($reviewId, $reason, $reporterType, $reporterId, (int) ($review['supply_id'] ?? 0));
        } catch (\Throwable $ignored) {
        }

        return [
            'report_id' => $reportId,
            'review_id' => $reviewId,
            'status' => 'open',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function listReports(string $status = 'open', int $limit = 50, int $offset = 0): array {
        $this->ensureReportsTable();

        $status = strtolower(trim($status));
        $allowedStatuses = ['open', 'under_review', 'valid', 'invalid', 'dismissed', 'all'];
        if (!in_array($status, $allowedStatuses, true)) {
            $status = 'open';
        }

        $limit = max(1, min($limit, 200));
        $offset = max(0, $offset);

        $where = '';
        $params = [];
        if ($status !== 'all') {
            $where = 'WHERE rr.status = :status';
            $params[':status'] = $status;
        }

        $sql = "SELECT rr.id,
                       rr.review_id,
                       rr.reporter_type,
                       rr.reporter_id,
                       rr.reason,
                       rr.details,
                       rr.status,
                       rr.resolved_by,
                       rr.resolved_at,
                       rr.resolution_note,
                       rr.created_at,
                       r.rating,
                       r.review_text,
                       r.customer_id AS review_customer_id,
                       r.supply_id,
                       COALESCE(c.customer_name, 'Customer') AS review_customer_name,
                       COALESCE(s.part_name, 'Unknown product') AS part_name,
                       COALESCE(u.full_name, CONCAT('User #', rr.resolved_by)) AS resolved_by_name
                FROM review_reports rr
                JOIN reviews r ON r.id = rr.review_id
                LEFT JOIN customers c ON c.id = r.customer_id
                LEFT JOIN auto_supplies s ON s.id = r.supply_id
                LEFT JOIN users u ON u.id = rr.resolved_by
                {$where}
                ORDER BY FIELD(rr.status, 'open', 'under_review', 'valid', 'invalid', 'dismissed'), rr.created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $countsStmt = $this->db->query(
            "SELECT status, COUNT(*) AS total
             FROM review_reports
             GROUP BY status"
        );

        $counts = [
            'open' => 0,
            'under_review' => 0,
            'valid' => 0,
            'invalid' => 0,
            'dismissed' => 0,
        ];
        foreach ($countsStmt->fetchAll() as $row) {
            $rowStatus = (string) ($row['status'] ?? '');
            if (isset($counts[$rowStatus])) {
                $counts[$rowStatus] = (int) ($row['total'] ?? 0);
            }
        }

        return [
            'items' => $stmt->fetchAll(),
            'counts' => $counts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveReport(
        int $reportId,
        string $action,
        int $resolverUserId,
        string $resolutionNote = ''
    ): array {
        $this->ensureReportsTable();

        if ($reportId <= 0 || $resolverUserId <= 0) {
            throw new RuntimeException('Invalid moderation payload.');
        }

        $action = strtolower(trim($action));
        $map = [
            'remove' => ['status' => 'valid', 'remove_review' => true],
            'remove_review' => ['status' => 'valid', 'remove_review' => true],
            'valid' => ['status' => 'valid', 'remove_review' => true],
            'keep' => ['status' => 'invalid', 'remove_review' => false],
            'keep_review' => ['status' => 'invalid', 'remove_review' => false],
            'invalid' => ['status' => 'invalid', 'remove_review' => false],
            'dismiss' => ['status' => 'dismissed', 'remove_review' => false],
            'dismissed' => ['status' => 'dismissed', 'remove_review' => false],
            'under_review' => ['status' => 'under_review', 'remove_review' => false],
        ];

        if (!isset($map[$action])) {
            throw new RuntimeException('Unsupported moderation action.');
        }

        $target = $map[$action];
        $resolutionNote = trim($resolutionNote);

        $this->db->beginTransaction();
        try {
            $reportStmt = $this->db->prepare(
                'SELECT rr.id, rr.review_id, rr.status,
                        r.customer_id, r.supply_id
                 FROM review_reports rr
                 JOIN reviews r ON r.id = rr.review_id
                 WHERE rr.id = :id
                 LIMIT 1
                 FOR UPDATE'
            );
            $reportStmt->execute([':id' => $reportId]);
            $report = $reportStmt->fetch();
            if (!$report) {
                throw new RuntimeException('Report not found.');
            }

            $newStatus = (string) $target['status'];
            $removeReview = (bool) $target['remove_review'];

            $updateReport = $this->db->prepare(
                'UPDATE review_reports
                 SET status = :status,
                     resolved_by = :resolved_by,
                     resolved_at = CASE WHEN :resolved_at_status = "under_review" THEN NULL ELSE NOW() END,
                     resolution_note = :resolution_note,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $updateReport->execute([
                ':status' => $newStatus,
                ':resolved_at_status' => $newStatus,
                ':resolved_by' => $resolverUserId,
                ':resolution_note' => $resolutionNote !== '' ? $resolutionNote : null,
                ':id' => $reportId,
            ]);

            if ($removeReview) {
                $reviewUpdates = ['status = :review_status'];
                $reviewParams = [
                    ':review_status' => 'rejected',
                    ':review_id' => (int) $report['review_id'],
                ];

                if ($this->schema->hasColumn('reviews', 'deleted_at')) {
                    $reviewUpdates[] = 'deleted_at = NOW()';
                }
                if ($this->schema->hasColumn('reviews', 'deleted_by')) {
                    $reviewUpdates[] = 'deleted_by = :deleted_by';
                    $reviewParams[':deleted_by'] = $resolverUserId;
                }
                if ($this->schema->hasColumn('reviews', 'moderation_note')) {
                    $reviewUpdates[] = 'moderation_note = :moderation_note';
                    $reviewParams[':moderation_note'] = $resolutionNote !== '' ? $resolutionNote : 'Removed by moderation';
                }

                $reviewSql = 'UPDATE reviews SET ' . implode(', ', $reviewUpdates) . ' WHERE id = :review_id';
                $updateReview = $this->db->prepare($reviewSql);
                $updateReview->execute($reviewParams);
            }

            $this->refreshReviewReportCount((int) $report['review_id']);

            $supplyId = (int) ($report['supply_id'] ?? 0);
            if ($supplyId > 0) {
                $reviewService = new ProductReviewService();
                $reviewService->refreshProductRatingSummary($supplyId);
            }

            $this->db->commit();

            if ($removeReview) {
                try {
                    $notifier = new NotificationService();
                    $notifier->notifyReviewRemoved(
                        (int) $report['review_id'],
                        (int) ($report['customer_id'] ?? 0),
                        $supplyId,
                        $resolutionNote
                    );
                } catch (\Throwable $ignored) {
                }
            }

            return [
                'report_id' => (int) $report['id'],
                'review_id' => (int) $report['review_id'],
                'status' => $newStatus,
                'review_removed' => $removeReview,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getPendingReportCount(): int {
        if (!$this->schema->tableExists('review_reports')) {
            return 0;
        }

        $stmt = $this->db->query(
            "SELECT COUNT(*) AS c
             FROM review_reports
             WHERE status IN ('open', 'under_review')"
        );

        return (int) (($stmt->fetch()['c'] ?? 0));
    }

    private function refreshReviewReportCount(int $reviewId): void {
        if ($reviewId <= 0 || !$this->schema->hasColumn('reviews', 'report_count')) {
            return;
        }

        if (!$this->schema->tableExists('review_reports')) {
            return;
        }

        $stmt = $this->db->prepare(
            "UPDATE reviews
             SET report_count = (
                 SELECT COUNT(*)
                 FROM review_reports
                 WHERE review_id = :review_id
                   AND status IN ('open', 'under_review')
             )
             WHERE id = :review_id_2"
        );
        $stmt->execute([
            ':review_id' => $reviewId,
            ':review_id_2' => $reviewId,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function getReviewForReporting(int $reviewId): ?array {
        if ($reviewId <= 0 || !$this->schema->tableExists('reviews')) {
            return null;
        }

        $where = "WHERE r.id = :id AND r.status = 'approved'";
        if ($this->schema->hasColumn('reviews', 'review_scope')) {
            $where .= " AND r.review_scope = 'product'";
        }
        if ($this->schema->hasColumn('reviews', 'deleted_at')) {
            $where .= ' AND r.deleted_at IS NULL';
        }

        $stmt = $this->db->prepare(
            "SELECT r.id, r.customer_id, r.supply_id, r.order_id
             FROM reviews r
             {$where}
             LIMIT 1"
        );
        $stmt->execute([':id' => $reviewId]);

        $review = $stmt->fetch();
        if (!$review) {
            return null;
        }

        return $review;
    }

    private function ensureReportsTable(): void {
        if (!$this->schema->tableExists('review_reports')) {
            throw new RuntimeException('Review reporting is not available yet. Run the latest migrations first.');
        }
    }
}
