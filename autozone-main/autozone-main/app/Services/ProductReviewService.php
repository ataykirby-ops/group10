<?php
namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;

class ProductReviewService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    public function isEnabled(): bool {
        return $this->schema->hasColumn('reviews', 'review_scope')
            && $this->schema->hasColumn('reviews', 'supply_id')
            && $this->schema->hasColumn('reviews', 'order_item_id');
    }

    public function computeSentimentLabel(int $rating): string {
        if ($rating >= 4) {
            return 'positive';
        }
        if ($rating <= 2) {
            return 'negative';
        }

        return 'neutral';
    }

    public function listProductReviews(int $supplyId, int $page = 1, int $limit = 10): array {
        if ($supplyId <= 0 || !$this->schema->hasColumn('reviews', 'supply_id')) {
            return [
                'summary' => $this->emptySummary(),
                'distribution' => $this->emptyDistribution(),
                'items' => [],
                'pagination' => ['page' => 1, 'limit' => max(1, $limit), 'total' => 0],
            ];
        }

        $page = max(1, $page);
        $limit = max(1, min($limit, 100));
        $offset = ($page - 1) * $limit;
        $approvedWhere = $this->buildApprovedProductReviewWhereClause('r');

        $summaryStmt = $this->db->prepare(
            "SELECT COALESCE(ROUND(AVG(r.rating), 2), 0) AS avg_rating,
                    COUNT(*) AS total_reviews
             FROM reviews r
             WHERE r.supply_id = :supply_id{$approvedWhere}"
        );
        $summaryStmt->execute([':supply_id' => $supplyId]);
        $summary = $summaryStmt->fetch() ?: $this->emptySummary();
        $total = (int) ($summary['total_reviews'] ?? 0);

        $distributionStmt = $this->db->prepare(
            "SELECT r.rating, COUNT(*) AS count_per_rating
             FROM reviews r
             WHERE r.supply_id = :supply_id{$approvedWhere}
             GROUP BY r.rating"
        );
        $distributionStmt->execute([':supply_id' => $supplyId]);

        $distribution = $this->emptyDistribution();
        foreach ($distributionStmt->fetchAll() as $row) {
            $rating = (int) ($row['rating'] ?? 0);
            if ($rating >= 1 && $rating <= 5) {
                $distribution[$rating] = (int) ($row['count_per_rating'] ?? 0);
            }
        }

        $itemsStmt = $this->db->prepare(
            "SELECT r.id,
                    r.rating,
                    r.review_text,
                    r.created_at,
                    " . ($this->schema->hasColumn('reviews', 'sentiment_label')
                        ? 'r.sentiment_label'
                        : "CASE WHEN r.rating >= 4 THEN 'positive' WHEN r.rating <= 2 THEN 'negative' ELSE 'neutral' END") . " AS sentiment_label,
                    " . ($this->schema->hasColumn('reviews', 'report_count') ? 'r.report_count' : '0') . " AS report_count,
                    COALESCE(c.customer_name, 'Customer') AS customer_name,
                    CASE WHEN " . ($this->schema->hasColumn('reviews', 'order_item_id') ? 'r.order_item_id IS NOT NULL' : 'r.order_id IS NOT NULL') . " THEN 1 ELSE 0 END AS is_verified_buyer
             FROM reviews r
             LEFT JOIN customers c ON c.id = r.customer_id
             WHERE r.supply_id = :supply_id{$approvedWhere}
             ORDER BY r.created_at DESC
             LIMIT :limit OFFSET :offset"
        );
        $itemsStmt->bindValue(':supply_id', $supplyId, PDO::PARAM_INT);
        $itemsStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $itemsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $itemsStmt->execute();

        return [
            'summary' => [
                'avg_rating' => (float) ($summary['avg_rating'] ?? 0),
                'total_reviews' => $total,
            ],
            'distribution' => $distribution,
            'items' => $itemsStmt->fetchAll(),
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getReviewableOrderItems(int $customerId, int $supplyId = 0, int $limit = 20): array {
        if ($customerId <= 0 || !$this->schema->tableExists('order_items')) {
            return [];
        }

        $limit = max(1, min($limit, 100));

        $duplicateJoin = '';
        if ($this->schema->hasColumn('reviews', 'order_item_id')) {
            $duplicateJoin = 'LEFT JOIN reviews r ON r.order_item_id = oi.id AND r.customer_id = :dup_customer_id';
        } else {
            $duplicateJoin = 'LEFT JOIN reviews r ON r.order_id = o.id AND r.customer_id = :dup_customer_id';
        }
        if ($this->schema->hasColumn('reviews', 'deleted_at')) {
            $duplicateJoin .= ' AND r.deleted_at IS NULL';
        }

        $where = "WHERE o.customer_id = :customer_id
                  AND LOWER(COALESCE(o.status, 'pending')) = 'completed'
                  AND r.id IS NULL";

        if ($supplyId > 0) {
            $where .= ' AND oi.supply_id = :supply_id';
        }

        $stmt = $this->db->prepare(
            "SELECT oi.id AS order_item_id,
                    o.id AS order_id,
                    oi.supply_id,
                    s.part_name,
                    oi.quantity,
                    o.order_date
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             JOIN auto_supplies s ON s.id = oi.supply_id
             {$duplicateJoin}
             {$where}
             ORDER BY o.order_date DESC, oi.id DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->bindValue(':dup_customer_id', $customerId, PDO::PARAM_INT);
        if ($supplyId > 0) {
            $stmt->bindValue(':supply_id', $supplyId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createProductReview(int $customerId, array $payload): array {
        if ($customerId <= 0) {
            throw new RuntimeException('Customer context is required.');
        }

        if (!$this->schema->hasColumn('reviews', 'supply_id') || !$this->schema->hasColumn('reviews', 'order_item_id')) {
            throw new RuntimeException('Product review schema is not available. Please run migrations first.');
        }

        $rating = (int) ($payload['rating'] ?? 0);
        $reviewText = trim((string) ($payload['review_text'] ?? ''));
        $supplyId = (int) ($payload['supply_id'] ?? 0);
        $orderId = (int) ($payload['order_id'] ?? 0);
        $orderItemId = (int) ($payload['order_item_id'] ?? 0);

        if ($rating < 1 || $rating > 5) {
            throw new RuntimeException('Rating must be between 1 and 5.');
        }

        if ($supplyId <= 0 || $orderId <= 0 || $orderItemId <= 0) {
            throw new RuntimeException('supply_id, order_id, and order_item_id are required.');
        }

        if (mb_strlen($reviewText) > 1000) {
            throw new RuntimeException('Review text must be 1000 characters or fewer.');
        }

        $eligibility = $this->validateReviewEligibility($customerId, $orderId, $orderItemId, $supplyId);
        if (!$eligibility['is_eligible']) {
            throw new RuntimeException((string) ($eligibility['reason'] ?? 'You cannot review this item.'));
        }

        $sentiment = $this->computeSentimentLabel($rating);

        $columns = ['customer_id', 'rating', 'review_text', 'status', 'order_id'];
        $values = [
            ':customer_id' => $customerId,
            ':rating' => $rating,
            ':review_text' => $reviewText !== '' ? $reviewText : null,
            ':status' => 'approved',
            ':order_id' => $orderId,
        ];

        if ($this->schema->hasColumn('reviews', 'review_scope')) {
            $columns[] = 'review_scope';
            $values[':review_scope'] = 'product';
        }

        if ($this->schema->hasColumn('reviews', 'supply_id')) {
            $columns[] = 'supply_id';
            $values[':supply_id'] = $supplyId;
        }

        if ($this->schema->hasColumn('reviews', 'order_item_id')) {
            $columns[] = 'order_item_id';
            $values[':order_item_id'] = $orderItemId;
        }

        if ($this->schema->hasColumn('reviews', 'sentiment_label')) {
            $columns[] = 'sentiment_label';
            $values[':sentiment_label'] = $sentiment;
        }

        $placeholders = [];
        foreach ($columns as $column) {
            $placeholders[] = ':' . $column;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO reviews (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')'
            );
            $stmt->execute($values);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new RuntimeException('You already reviewed this purchased item.');
            }

            throw $e;
        }

        $reviewId = (int) $this->db->lastInsertId();
        $summary = $this->refreshProductRatingSummary($supplyId);

        try {
            $audit = new AuditService();
            $audit->trackCustomerActivity(
                $customerId,
                'product_review_submitted',
                'Submitted a product review for ' . (string) ($eligibility['part_name'] ?? 'an item'),
                'review',
                $reviewId,
                [
                    'order_id' => $orderId,
                    'order_item_id' => $orderItemId,
                    'supply_id' => $supplyId,
                    'rating' => $rating,
                ]
            );
        } catch (\Throwable $ignored) {
        }

        return [
            'review_id' => $reviewId,
            'summary' => $summary,
            'sentiment_label' => $sentiment,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function refreshProductRatingSummary(int $supplyId): array {
        if ($supplyId <= 0 || !$this->schema->hasColumn('reviews', 'supply_id')) {
            return $this->emptySummary();
        }

        $where = $this->buildApprovedProductReviewWhereClause('r');

        $statsStmt = $this->db->prepare(
            "SELECT COALESCE(ROUND(AVG(r.rating), 2), 0) AS avg_rating,
                    COUNT(*) AS total_reviews,
                    SUM(CASE WHEN r.rating >= 4 THEN 1 ELSE 0 END) AS positive_count,
                    SUM(CASE WHEN r.rating = 3 THEN 1 ELSE 0 END) AS neutral_count,
                    SUM(CASE WHEN r.rating <= 2 THEN 1 ELSE 0 END) AS negative_count
             FROM reviews r
             WHERE r.supply_id = :supply_id{$where}"
        );
        $statsStmt->execute([':supply_id' => $supplyId]);
        $stats = $statsStmt->fetch() ?: [];

        $avgRating = (float) ($stats['avg_rating'] ?? 0);
        $totalReviews = (int) ($stats['total_reviews'] ?? 0);
        $positiveCount = (int) ($stats['positive_count'] ?? 0);
        $negativeCount = (int) ($stats['negative_count'] ?? 0);

        $globalStmt = $this->db->query(
            "SELECT COALESCE(AVG(r.rating), 0) AS global_avg_rating
             FROM reviews r
             WHERE 1 = 1" . $this->buildApprovedProductReviewWhereClause('r')
        );
        $globalRating = (float) (($globalStmt->fetch()['global_avg_rating'] ?? 0));
        if ($globalRating <= 0) {
            $globalRating = 3.5;
        }

        $recentStmt = $this->db->prepare(
            "SELECT COUNT(*) AS recent_count,
                    COALESCE(AVG(r.rating), 0) AS recent_avg
             FROM reviews r
             WHERE r.supply_id = :supply_id{$where}
               AND r.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"
        );
        $recentStmt->execute([':supply_id' => $supplyId]);
        $recent = $recentStmt->fetch() ?: [];

        $previousStmt = $this->db->prepare(
            "SELECT COALESCE(AVG(r.rating), 0) AS previous_avg
             FROM reviews r
             WHERE r.supply_id = :supply_id{$where}
               AND r.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)
               AND r.created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY)"
        );
        $previousStmt->execute([':supply_id' => $supplyId]);
        $previous = $previousStmt->fetch() ?: [];

        $recentCount = (int) ($recent['recent_count'] ?? 0);
        $recentAvg = (float) ($recent['recent_avg'] ?? 0);
        $previousAvg = (float) ($previous['previous_avg'] ?? 0);

        $m = 10;
        $weightedRating = $totalReviews > 0
            ? (($totalReviews / ($totalReviews + $m)) * $avgRating) + (($m / ($totalReviews + $m)) * $globalRating)
            : $globalRating;

        $wr100 = $weightedRating * 20;
        $sentimentScore = (($positiveCount - $negativeCount) / max(1, $totalReviews) + 1) * 50;
        $volumeScore = min(100, $totalReviews * 5);

        $trendScore = 50;
        if ($recentCount > 0 && $previousAvg > 0) {
            $trendScore = 50 + (($recentAvg - $previousAvg) * 20);
        } elseif ($recentCount > 0) {
            $trendScore = 60;
        }
        $trendScore = $this->clamp($trendScore, 0, 100);

        $finalScore = (0.60 * $wr100) + (0.20 * $sentimentScore) + (0.15 * $volumeScore) + (0.05 * $trendScore);
        $finalScore = round($this->clamp($finalScore, 0, 100), 2);

        $band = $this->resolveScoreBand($finalScore, $avgRating, $totalReviews);
        $lowRatingFlag = ($recentCount >= 5 && $recentAvg < 3.0) ? 1 : 0;

        $previousLowFlag = 0;
        if ($this->schema->hasColumn('auto_supplies', 'low_rating_flag')) {
            $existingStmt = $this->db->prepare('SELECT low_rating_flag FROM auto_supplies WHERE id = :id LIMIT 1');
            $existingStmt->execute([':id' => $supplyId]);
            $previousLowFlag = (int) (($existingStmt->fetch()['low_rating_flag'] ?? 0));
        }

        $updates = [];
        $params = [':id' => $supplyId];

        if ($this->schema->hasColumn('auto_supplies', 'avg_rating')) {
            $updates[] = 'avg_rating = :avg_rating';
            $params[':avg_rating'] = $avgRating;
        }

        if ($this->schema->hasColumn('auto_supplies', 'total_reviews')) {
            $updates[] = 'total_reviews = :total_reviews';
            $params[':total_reviews'] = $totalReviews;
        }

        if ($this->schema->hasColumn('auto_supplies', 'dss_score')) {
            $updates[] = 'dss_score = :dss_score';
            $params[':dss_score'] = $finalScore;
        }

        if ($this->schema->hasColumn('auto_supplies', 'dss_band')) {
            $updates[] = 'dss_band = :dss_band';
            $params[':dss_band'] = $band;
        }

        if ($this->schema->hasColumn('auto_supplies', 'low_rating_flag')) {
            $updates[] = 'low_rating_flag = :low_rating_flag';
            $params[':low_rating_flag'] = $lowRatingFlag;
        }

        if ($updates !== []) {
            $stmt = $this->db->prepare('UPDATE auto_supplies SET ' . implode(', ', $updates) . ' WHERE id = :id');
            $stmt->execute($params);
        }

        if ($this->schema->tableExists('product_dss_metrics')) {
            $metricsStmt = $this->db->prepare(
                'INSERT INTO product_dss_metrics
                 (supply_id, weighted_rating, sentiment_score, volume_score, trend_score, final_score, score_band)
                 VALUES
                 (:supply_id, :weighted_rating, :sentiment_score, :volume_score, :trend_score, :final_score, :score_band)
                 ON DUPLICATE KEY UPDATE
                    weighted_rating = VALUES(weighted_rating),
                    sentiment_score = VALUES(sentiment_score),
                    volume_score = VALUES(volume_score),
                    trend_score = VALUES(trend_score),
                    final_score = VALUES(final_score),
                    score_band = VALUES(score_band),
                    computed_at = CURRENT_TIMESTAMP'
            );
            $metricsStmt->execute([
                ':supply_id' => $supplyId,
                ':weighted_rating' => round($weightedRating * 20, 2),
                ':sentiment_score' => round($sentimentScore, 2),
                ':volume_score' => round($volumeScore, 2),
                ':trend_score' => round($trendScore, 2),
                ':final_score' => $finalScore,
                ':score_band' => $band,
            ]);
        }

        if ($lowRatingFlag === 1 && $previousLowFlag === 0) {
            try {
                $notifier = new NotificationService();
                $notifier->notifyReviewLowRatingWarning($supplyId, $avgRating, $recentCount, $finalScore);
            } catch (\Throwable $ignored) {
            }
        }

        return [
            'avg_rating' => $avgRating,
            'total_reviews' => $totalReviews,
            'dss_score' => $finalScore,
            'dss_band' => $band,
            'low_rating_flag' => $lowRatingFlag,
            'positive_count' => $positiveCount,
            'negative_count' => $negativeCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validateReviewEligibility(int $customerId, int $orderId, int $orderItemId, int $supplyId): array {
        $stmt = $this->db->prepare(
            "SELECT oi.id AS order_item_id,
                    oi.supply_id,
                    o.id AS order_id,
                    o.customer_id,
                    LOWER(COALESCE(o.status, 'pending')) AS order_status,
                    s.part_name
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             JOIN auto_supplies s ON s.id = oi.supply_id
             WHERE oi.id = :order_item_id
               AND oi.order_id = :order_id
               AND oi.supply_id = :supply_id
               AND o.customer_id = :customer_id
             LIMIT 1"
        );
        $stmt->execute([
            ':order_item_id' => $orderItemId,
            ':order_id' => $orderId,
            ':supply_id' => $supplyId,
            ':customer_id' => $customerId,
        ]);
        $row = $stmt->fetch();

        if (!$row) {
            return [
                'is_eligible' => false,
                'reason' => 'This order item is not available for your account.',
            ];
        }

        if (($row['order_status'] ?? 'pending') !== 'completed') {
            return [
                'is_eligible' => false,
                'reason' => 'You can rate this item after the order is marked completed.',
            ];
        }

        $duplicateWhere = 'customer_id = :customer_id AND order_item_id = :order_item_id';
        if ($this->schema->hasColumn('reviews', 'deleted_at')) {
            $duplicateWhere .= ' AND deleted_at IS NULL';
        }

        $duplicateStmt = $this->db->prepare('SELECT id FROM reviews WHERE ' . $duplicateWhere . ' LIMIT 1');
        $duplicateStmt->execute([
            ':customer_id' => $customerId,
            ':order_item_id' => $orderItemId,
        ]);

        if ($duplicateStmt->fetch()) {
            return [
                'is_eligible' => false,
                'reason' => 'You already reviewed this purchased item.',
            ];
        }

        return [
            'is_eligible' => true,
            'order_item_id' => (int) $row['order_item_id'],
            'order_id' => (int) $row['order_id'],
            'supply_id' => (int) $row['supply_id'],
            'part_name' => (string) ($row['part_name'] ?? ''),
        ];
    }

    private function resolveScoreBand(float $finalScore, float $avgRating, int $totalReviews): string {
        if ($finalScore >= 85 && $totalReviews >= 10) {
            return 'top_rated';
        }

        if ($finalScore >= 75 && $totalReviews >= 5) {
            return 'recommended';
        }

        if ($avgRating >= 4.2 && $totalReviews >= 3) {
            return 'trusted';
        }

        if ($finalScore < 60 && $totalReviews >= 3) {
            return 'low_performing';
        }

        return 'neutral';
    }

    private function buildApprovedProductReviewWhereClause(string $alias): string {
        $clauses = ["{$alias}.status = 'approved'"];

        if ($this->schema->hasColumn('reviews', 'review_scope')) {
            $clauses[] = "{$alias}.review_scope = 'product'";
        }

        if ($this->schema->hasColumn('reviews', 'deleted_at')) {
            $clauses[] = "{$alias}.deleted_at IS NULL";
        }

        return ' AND ' . implode(' AND ', $clauses);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptySummary(): array {
        return [
            'avg_rating' => 0.0,
            'total_reviews' => 0,
            'dss_score' => 0.0,
            'dss_band' => 'neutral',
            'low_rating_flag' => 0,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function emptyDistribution(): array {
        return [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
    }

    private function clamp(float $value, float $min, float $max): float {
        if ($value < $min) {
            return $min;
        }

        if ($value > $max) {
            return $max;
        }

        return $value;
    }
}
