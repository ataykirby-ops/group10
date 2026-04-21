<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Middleware\RbacGuard;
use App\Services\ProductReviewService;
use App\Services\SchemaInspectorService;
use PDO;
use RuntimeException;

class ReviewController extends BaseApiController {

    public function list() {
        $scope = strtolower(trim((string) ($_GET['scope'] ?? '')));
        $supplyId = (int) ($_GET['supply_id'] ?? 0);

        if ($scope === 'product' || $supplyId > 0) {
            $this->listProductReviews($supplyId);
        }

        $db = Database::getConnection();
        $schema = new SchemaInspectorService();

        if ($schema->getColumns('reviews') === []) {
            $this->jsonResponse(['ok' => true, 'items' => []]);
        }

        $shopId = (int) ($_GET['shop_id'] ?? 0);
        $where = '';
        $params = [];

        if ($shopId > 0) {
            $where = 'WHERE r.shop_id = :shop_id AND r.status = "approved"';
            $params[':shop_id'] = $shopId;
        } else {
            $where = 'WHERE r.status = "approved"';
        }

        $stmt = $db->prepare(
            "SELECT r.id, r.rating, r.review_text, r.created_at,
                    c.customer_name, sh.shop_name
             FROM reviews r
             LEFT JOIN customers c ON r.customer_id = c.id
             LEFT JOIN shops sh ON r.shop_id = sh.id
             {$where}
             ORDER BY r.created_at DESC
             LIMIT 50"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_INT);
        }
        $stmt->execute();

        $this->jsonResponse([
            'ok' => true,
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $payload = $this->getJsonOrPostBody();
        if ($this->isProductReviewPayload($payload)) {
            $this->createProductReview((int) $_SESSION['customer_id'], $payload);
        }

        $schema = new SchemaInspectorService();
        if ($schema->getColumns('reviews') === []) {
            $this->jsonError('Reviews not available', 503);
        }

        $db = Database::getConnection();
        $customerId = (int) $_SESSION['customer_id'];

        $rating = max(1, min(5, (int) ($payload['rating'] ?? 5)));
        $reviewText = trim((string) ($payload['review_text'] ?? ''));
        $shopId = (int) ($payload['shop_id'] ?? 0);
        $orderId = (int) ($payload['order_id'] ?? 0);
        $bookingId = (int) ($payload['booking_id'] ?? 0);

        if ($shopId <= 0 && $orderId <= 0 && $bookingId <= 0) {
            $this->jsonError('At least one of shop_id, order_id, or booking_id is required', 422);
        }

        $data = [
            'customer_id' => $customerId,
            'rating' => $rating,
            'review_text' => $reviewText ?: null,
            'status' => 'pending',
        ];
        if ($shopId > 0) $data['shop_id'] = $shopId;
        if ($orderId > 0) $data['order_id'] = $orderId;
        if ($bookingId > 0) $data['booking_id'] = $bookingId;

        $columns = $schema->getColumns('reviews');
        $data = array_intersect_key($data, $columns);

        $fields = array_keys($data);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);
        $stmt = $db->prepare(
            'INSERT INTO reviews (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')'
        );
        foreach ($data as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->execute();

        $reviewId = (int) $db->lastInsertId();

        // Update shop avg_rating + total_reviews (non-blocking)
        if ($shopId > 0) {
            try {
                $shopCols = $schema->getColumns('shops');
                if (isset($shopCols['avg_rating'])) {
                    $db->prepare(
                        "UPDATE shops SET
                            avg_rating = (SELECT AVG(rating) FROM reviews WHERE shop_id = :sid AND status='approved'),
                            total_reviews = (SELECT COUNT(*) FROM reviews WHERE shop_id = :sid2 AND status='approved')
                         WHERE id = :id"
                    )->execute([':sid' => $shopId, ':sid2' => $shopId, ':id' => $shopId]);
                }
            } catch (\Throwable $ignored) {
            }
        }

        // Audit trail (non-blocking)
        try {
            $audit = new \App\Services\AuditService();
            $audit->trackCustomerActivity(
                $customerId,
                'review_submitted',
                'Review submitted (rating: ' . $rating . ')',
                'review',
                $reviewId
            );
        } catch (\Throwable $ignored) {
        }

        $this->jsonResponse(['ok' => true, 'review_id' => $reviewId], 201);
    }

    public function reviewableItems() {
        if (!isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $service = new ProductReviewService();
        if (!$service->isEnabled()) {
            $this->jsonResponse([
                'ok' => true,
                'items' => [],
                'message' => 'Product review schema is not available yet. Run the latest migrations.',
            ]);
        }

        $customerId = (int) $_SESSION['customer_id'];
        $supplyId = (int) ($_GET['supply_id'] ?? 0);
        $limit = max(1, min((int) ($_GET['limit'] ?? 20), 100));

        $items = $service->getReviewableOrderItems($customerId, $supplyId, $limit);

        $this->jsonResponse([
            'ok' => true,
            'items' => $items,
        ]);
    }

    public function delete() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $db = Database::getConnection();
        $schema = new SchemaInspectorService();

        if ($schema->getColumns('reviews') === []) {
            $this->jsonError('Reviews not available', 503);
        }

        $payload = $this->getJsonOrPostBody();
        $reviewId = (int) ($payload['review_id'] ?? 0);
        if ($reviewId <= 0) {
            $this->jsonError('review_id required', 422);
        }

        $reviewStmt = $db->prepare('SELECT id, customer_id, supply_id FROM reviews WHERE id = :id LIMIT 1');
        $reviewStmt->execute([':id' => $reviewId]);
        $review = $reviewStmt->fetch(PDO::FETCH_ASSOC);
        if (!$review) {
            $this->jsonError('Review not found', 404);
        }

        $isAdmin = isset($_SESSION['user_id']);
        $customerId = (int) ($_SESSION['customer_id'] ?? 0);

        // Admins can delete any; customers can only delete own
        if ($isAdmin) {
            RbacGuard::requirePermission('services.update');
            $this->softDeleteReview($db, $schema, $reviewId, (int) $_SESSION['user_id']);
        } elseif ($customerId > 0) {
            if ((int) ($review['customer_id'] ?? 0) !== $customerId) {
                $this->jsonError('Forbidden', 403);
            }

            $this->softDeleteReview($db, $schema, $reviewId, 0);
        } else {
            $this->jsonError('Unauthorized', 401);
        }

        $supplyId = (int) ($review['supply_id'] ?? 0);
        if ($supplyId > 0) {
            try {
                $service = new ProductReviewService();
                if ($service->isEnabled()) {
                    $service->refreshProductRatingSummary($supplyId);
                }
            } catch (\Throwable $ignored) {
            }
        }

        $this->jsonResponse(['ok' => true]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function isProductReviewPayload(array $payload): bool {
        $scope = strtolower(trim((string) ($payload['scope'] ?? '')));
        if ($scope === 'product') {
            return true;
        }

        return (int) ($payload['supply_id'] ?? 0) > 0 || (int) ($payload['order_item_id'] ?? 0) > 0;
    }

    private function listProductReviews(int $supplyId): void {
        if ($supplyId <= 0) {
            $this->jsonError('supply_id is required for product reviews', 422);
        }

        $service = new ProductReviewService();
        if (!$service->isEnabled()) {
            $this->jsonError('Product review schema is not available yet. Run the latest migrations first.', 503);
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = max(1, min((int) ($_GET['limit'] ?? 10), 100));

        $result = $service->listProductReviews($supplyId, $page, $limit);

        $customerId = (int) ($_SESSION['customer_id'] ?? 0);
        if ($customerId > 0) {
            $result['reviewable_items'] = $service->getReviewableOrderItems($customerId, $supplyId, 10);
        }

        $this->jsonResponse(array_merge(['ok' => true], $result));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function createProductReview(int $customerId, array $payload): void {
        $service = new ProductReviewService();
        if (!$service->isEnabled()) {
            $this->jsonError('Product review schema is not available yet. Run the latest migrations first.', 503);
        }

        try {
            $result = $service->createProductReview($customerId, $payload);
            $this->jsonResponse(array_merge(['ok' => true], $result), 201);
        } catch (RuntimeException $e) {
            $code = stripos($e->getMessage(), 'already reviewed') !== false ? 409 : 422;
            $this->jsonError($e->getMessage(), $code);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to submit product review right now.', 500);
        }
    }

    private function softDeleteReview(PDO $db, SchemaInspectorService $schema, int $reviewId, int $deletedBy): void {
        if ($schema->hasColumn('reviews', 'deleted_at')) {
            $updates = ['status = :status', 'deleted_at = NOW()'];
            $params = [
                ':status' => 'rejected',
                ':review_id' => $reviewId,
            ];

            if ($schema->hasColumn('reviews', 'deleted_by') && $deletedBy > 0) {
                $updates[] = 'deleted_by = :deleted_by';
                $params[':deleted_by'] = $deletedBy;
            }

            $sql = 'UPDATE reviews SET ' . implode(', ', $updates) . ' WHERE id = :review_id';
            $db->prepare($sql)->execute($params);
            return;
        }

        $db->prepare('DELETE FROM reviews WHERE id = :id')->execute([':id' => $reviewId]);
    }
}
