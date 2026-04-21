<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class NotificationService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    public function ensureTable(): void {
        $sql = "
            CREATE TABLE IF NOT EXISTS app_notifications (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                recipient_user_id INT NULL,
                recipient_customer_id INT NULL,
                recipient_tenant_id INT NULL,
                event_type VARCHAR(64) NOT NULL,
                title VARCHAR(150) NOT NULL,
                message VARCHAR(500) NOT NULL,
                entity_type VARCHAR(64) NULL,
                entity_id VARCHAR(64) NULL,
                payload_json LONGTEXT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                read_at DATETIME NULL,
                PRIMARY KEY (id),
                INDEX idx_notifications_recipient (recipient_user_id, is_read, id),
                INDEX idx_notifications_customer (recipient_customer_id, is_read, id),
                INDEX idx_notifications_tenant (recipient_tenant_id, is_read, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ";

        $this->db->exec($sql);

        // Ensure newer columns/indexes are available on older deployments.
        if (!$this->schema->hasColumn('app_notifications', 'recipient_customer_id')) {
            $this->db->exec('ALTER TABLE app_notifications ADD COLUMN recipient_customer_id INT NULL AFTER recipient_user_id');
            $this->db->exec('CREATE INDEX idx_notifications_customer ON app_notifications (recipient_customer_id, is_read, id)');
        }
    }

    /**
     * @param array<string, mixed> $booking
     */
    public function notifyBookingCreated(array $booking): void {
        $this->ensureTable();

        $shopId = (int) ($booking['shop_id'] ?? 0);
        if ($shopId <= 0) {
            return;
        }

        $recipientIds = $this->resolveRecipientUserIds($shopId);
        if ($recipientIds === []) {
            return;
        }

        $title = 'New service booking';
        $message = 'A customer submitted a new service booking request.';
        $payload = json_encode([
            'booking_id' => $booking['id'] ?? null,
            'shop_id' => $shopId,
            'customer_id' => $booking['customer_id'] ?? null,
            'service_id' => $booking['service_id'] ?? null,
            'booking_date' => $booking['booking_date'] ?? null,
            'booking_time' => $booking['booking_time'] ?? null,
        ], JSON_UNESCAPED_UNICODE);

        $stmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, recipient_tenant_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :recipient_tenant_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        foreach ($recipientIds as $recipientUserId) {
            $stmt->execute([
                ':recipient_user_id' => $recipientUserId,
                ':recipient_tenant_id' => $booking['tenant_id'] ?? null,
                ':event_type' => 'booking.created',
                ':title' => $title,
                ':message' => $message,
                ':entity_type' => 'booking',
                ':entity_id' => (string) ($booking['id'] ?? ''),
                ':payload_json' => $payload,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $order
     */
    public function notifyOrderCreated(array $order): void {
        $this->ensureTable();

        $shopId = (int) ($order['shop_id'] ?? 0);
        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId <= 0) {
            return;
        }

        $title = 'New product order';
        $message = 'A customer placed a new product order.';
        $payload = json_encode($order, JSON_UNESCAPED_UNICODE);

        $recipientIds = $shopId > 0 ? $this->resolveRecipientUserIds($shopId) : $this->resolveFallbackStaffRecipients();

        $stmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        foreach ($recipientIds as $recipientUserId) {
            $stmt->execute([
                ':recipient_user_id' => $recipientUserId,
                ':event_type' => 'order.created',
                ':title' => $title,
                ':message' => $message,
                ':entity_type' => 'order',
                ':entity_id' => (string) $orderId,
                ':payload_json' => $payload,
            ]);
        }
    }

    /**
     * @param array<string, mixed> $order
     */
    public function notifyOrderStatusChanged(array $order, string $status): void {
        $this->ensureTable();

        $orderId = (int) ($order['id'] ?? 0);
        $customerId = (int) ($order['customer_id'] ?? 0);
        if ($orderId <= 0 || $customerId <= 0) {
            return;
        }

        $title = 'Order status updated';
        $message = 'Your order is now ' . str_replace('_', ' ', $status) . '.';

        $customerUserId = $this->resolveCustomerUserId($customerId);

        $stmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, recipient_customer_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :recipient_customer_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        $stmt->execute([
            ':recipient_user_id' => $customerUserId,
            ':recipient_customer_id' => $customerId,
            ':event_type' => 'order.status_changed',
            ':title' => $title,
            ':message' => $message,
            ':entity_type' => 'order',
            ':entity_id' => (string) $orderId,
            ':payload_json' => json_encode(['order_id' => $orderId, 'status' => $status], JSON_UNESCAPED_UNICODE),
        ]);
    }

    /**
     * @param array<string, mixed> $booking
     */
    public function notifyBookingStatusChanged(array $booking, string $status): void {
        $this->ensureTable();

        $bookingId = (int) ($booking['id'] ?? 0);
        $customerId = (int) ($booking['customer_id'] ?? 0);
        if ($bookingId <= 0 || $customerId <= 0) {
            return;
        }

        $customerUserId = $this->resolveCustomerUserId($customerId);
        $stmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, recipient_customer_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :recipient_customer_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        $stmt->execute([
            ':recipient_user_id' => $customerUserId,
            ':recipient_customer_id' => $customerId,
            ':event_type' => 'booking.status_changed',
            ':title' => 'Booking status updated',
            ':message' => 'Your booking is now ' . str_replace('_', ' ', $status) . '.',
            ':entity_type' => 'booking',
            ':entity_id' => (string) $bookingId,
            ':payload_json' => json_encode(['booking_id' => $bookingId, 'status' => $status], JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function notifyReviewReported(
        int $reviewId,
        string $reason,
        string $reporterType,
        int $reporterId,
        int $supplyId = 0
    ): void {
        $this->ensureTable();

        if ($reviewId <= 0) {
            return;
        }

        $recipientIds = $this->resolveFallbackStaffRecipients();
        if ($recipientIds === []) {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        $payload = json_encode([
            'review_id' => $reviewId,
            'reason' => $reason,
            'reporter_type' => $reporterType,
            'reporter_id' => $reporterId,
            'supply_id' => $supplyId,
        ], JSON_UNESCAPED_UNICODE);

        foreach ($recipientIds as $recipientUserId) {
            $stmt->execute([
                ':recipient_user_id' => $recipientUserId,
                ':event_type' => 'review.reported',
                ':title' => 'Review reported',
                ':message' => 'A customer review was reported for moderation (' . str_replace('_', ' ', $reason) . ').',
                ':entity_type' => 'review',
                ':entity_id' => (string) $reviewId,
                ':payload_json' => $payload,
            ]);
        }
    }

    public function notifyReviewRemoved(int $reviewId, int $customerId, int $supplyId = 0, string $note = ''): void {
        $this->ensureTable();

        if ($reviewId <= 0 || $customerId <= 0) {
            return;
        }

        $customerUserId = $this->resolveCustomerUserId($customerId);

        $stmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, recipient_customer_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :recipient_customer_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        $payload = json_encode([
            'review_id' => $reviewId,
            'supply_id' => $supplyId,
            'note' => $note,
        ], JSON_UNESCAPED_UNICODE);

        $stmt->execute([
            ':recipient_user_id' => $customerUserId,
            ':recipient_customer_id' => $customerId,
            ':event_type' => 'review.removed',
            ':title' => 'Review updated',
            ':message' => 'Your review was removed after moderation review.',
            ':entity_type' => 'review',
            ':entity_id' => (string) $reviewId,
            ':payload_json' => $payload,
        ]);
    }

    public function notifyReviewLowRatingWarning(
        int $supplyId,
        float $avgRating,
        int $recentReviewCount,
        float $dssScore = 0
    ): void {
        $this->ensureTable();

        if ($supplyId <= 0) {
            return;
        }

        $recipientIds = $this->resolveFallbackStaffRecipients();
        if ($recipientIds === []) {
            return;
        }

        $partName = 'Product #' . $supplyId;
        try {
            $stmt = $this->db->prepare('SELECT part_name FROM auto_supplies WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $supplyId]);
            $row = $stmt->fetch();
            if (!empty($row['part_name'])) {
                $partName = (string) $row['part_name'];
            }
        } catch (\Throwable $ignored) {
        }

        $insertStmt = $this->db->prepare(
            'INSERT INTO app_notifications (recipient_user_id, event_type, title, message, entity_type, entity_id, payload_json)
             VALUES (:recipient_user_id, :event_type, :title, :message, :entity_type, :entity_id, :payload_json)'
        );

        $payload = json_encode([
            'supply_id' => $supplyId,
            'avg_rating' => round($avgRating, 2),
            'recent_review_count' => $recentReviewCount,
            'dss_score' => round($dssScore, 2),
        ], JSON_UNESCAPED_UNICODE);

        foreach ($recipientIds as $recipientUserId) {
            $insertStmt->execute([
                ':recipient_user_id' => $recipientUserId,
                ':event_type' => 'review.warning.low_rating',
                ':title' => 'Low-rated product alert',
                ':message' => $partName . ' is trending low in customer ratings.',
                ':entity_type' => 'product',
                ':entity_id' => (string) $supplyId,
                ':payload_json' => $payload,
            ]);
        }
    }

    /**
     * @return int[]
     */
    private function resolveRecipientUserIds(int $shopId): array {
        $usersColumns = $this->schema->getColumns('users');
        $shopsColumns = $this->schema->getColumns('shops');

        if ($usersColumns === []) {
            return [];
        }

        if (isset($shopsColumns['owner_user_id'])) {
            $stmt = $this->db->prepare('SELECT owner_user_id AS user_id FROM shops WHERE id = :shop_id LIMIT 1');
            $stmt->execute([':shop_id' => $shopId]);
            $row = $stmt->fetch();
            if ($row && !empty($row['user_id'])) {
                return [(int) $row['user_id']];
            }
        }

        if (isset($usersColumns['shop_id'])) {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE shop_id = :shop_id AND LOWER(COALESCE(role, '')) IN ('owner','manager','staff')");
            $stmt->execute([':shop_id' => $shopId]);
            return array_values(array_map(static fn($row): int => (int) $row['id'], $stmt->fetchAll()));
        }

        if (isset($usersColumns['tenant_id']) && isset($shopsColumns['tenant_id'])) {
            $stmt = $this->db->prepare(
                "SELECT u.id
                 FROM shops s
                 JOIN users u ON u.tenant_id = s.tenant_id
                 WHERE s.id = :shop_id
                   AND LOWER(COALESCE(u.role, '')) IN ('owner','manager','staff')"
            );
            $stmt->execute([':shop_id' => $shopId]);
            return array_values(array_map(static fn($row): int => (int) $row['id'], $stmt->fetchAll()));
        }

        $stmt = $this->db->query("SELECT id FROM users WHERE LOWER(COALESCE(role, '')) IN ('owner','admin') ORDER BY id ASC LIMIT 3");
        return array_values(array_map(static fn($row): int => (int) $row['id'], $stmt->fetchAll()));
    }

    /**
     * @return int[]
     */
    private function resolveFallbackStaffRecipients(): array {
        $stmt = $this->db->query("SELECT id FROM users WHERE LOWER(COALESCE(role, '')) IN ('owner','admin','manager','staff') ORDER BY id ASC LIMIT 10");
        return array_values(array_map(static fn($row): int => (int) $row['id'], $stmt->fetchAll()));
    }

    private function resolveCustomerUserId(int $customerId): ?int {
        $customersColumns = $this->schema->getColumns('customers');
        $usersColumns = $this->schema->getColumns('users');

        if ($customersColumns === [] || $usersColumns === []) {
            return null;
        }

        if (isset($customersColumns['user_id'])) {
            $stmt = $this->db->prepare('SELECT user_id FROM customers WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $customerId]);
            $row = $stmt->fetch();
            if ($row && !empty($row['user_id'])) {
                return (int) $row['user_id'];
            }
        }

        if (isset($customersColumns['email']) && isset($usersColumns['email'])) {
            $stmt = $this->db->prepare('SELECT u.id FROM customers c JOIN users u ON LOWER(u.email) = LOWER(c.email) WHERE c.id = :id LIMIT 1');
            $stmt->execute([':id' => $customerId]);
            $row = $stmt->fetch();
            if ($row && !empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getForUser(int $userId, int $afterId = 0, int $limit = 20): array {
        $this->ensureTable();

        $limit = max(1, min($limit, 100));

        $stmt = $this->db->prepare(
            'SELECT id, event_type, title, message, entity_type, entity_id, payload_json, is_read, created_at
             FROM app_notifications
             WHERE recipient_user_id = :user_id AND id > :after_id
             ORDER BY id DESC
             LIMIT :limit'
        );

        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':after_id', $afterId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getForCustomer(int $customerId, int $afterId = 0, int $limit = 20): array {
        $this->ensureTable();

        $limit = max(1, min($limit, 100));

        $stmt = $this->db->prepare(
            'SELECT id, event_type, title, message, entity_type, entity_id, payload_json, is_read, created_at
             FROM app_notifications
             WHERE recipient_customer_id = :customer_id AND id > :after_id
             ORDER BY id DESC
             LIMIT :limit'
        );

        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->bindValue(':after_id', $afterId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function markRead(int $userId, int $notificationId): bool {
        $this->ensureTable();

        $stmt = $this->db->prepare(
            'UPDATE app_notifications
             SET is_read = 1, read_at = NOW()
             WHERE id = :id AND recipient_user_id = :user_id'
        );

        $stmt->execute([
            ':id' => $notificationId,
            ':user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function markReadForCustomer(int $customerId, int $notificationId): bool {
        $this->ensureTable();

        $stmt = $this->db->prepare(
            'UPDATE app_notifications
             SET is_read = 1, read_at = NOW()
             WHERE id = :id AND recipient_customer_id = :customer_id'
        );

        $stmt->execute([
            ':id' => $notificationId,
            ':customer_id' => $customerId,
        ]);

        return $stmt->rowCount() > 0;
    }
}
