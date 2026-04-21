<?php
namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Centralized audit trail service. Every significant action in the system
 * is logged here for compliance, debugging, and analytics.
 */
class AuditService {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function log(
        string $action,
        ?string $tableName = null,
        ?int $recordId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): void {
        $userId = $userId ?? ($_SESSION['user_id'] ?? $_SESSION['customer_id'] ?? null);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent)
             VALUES (:user_id, :action, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':action' => $action,
            ':table_name' => $tableName,
            ':record_id' => $recordId,
            ':old_values' => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            ':new_values' => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            ':ip_address' => $ip,
            ':user_agent' => $ua,
        ]);
    }

    public function logOrderCreated(int $orderId, array $orderData): void {
        $this->log('order.created', 'orders', $orderId, null, $orderData);
    }

    public function logOrderStatusChanged(int $orderId, string $oldStatus, string $newStatus): void {
        $this->log('order.status_changed', 'orders', $orderId, ['status' => $oldStatus], ['status' => $newStatus]);
    }

    public function logBookingCreated(int $bookingId, array $bookingData): void {
        $this->log('booking.created', 'bookings', $bookingId, null, $bookingData);
    }

    public function logBookingStatusChanged(int $bookingId, string $oldStatus, string $newStatus): void {
        $this->log('booking.status_changed', 'bookings', $bookingId, ['status' => $oldStatus], ['status' => $newStatus]);
    }

    public function logInventoryChange(int $supplyId, int $oldQty, int $newQty, string $reason): void {
        $this->log('inventory.changed', 'auto_supplies', $supplyId, ['quantity' => $oldQty], ['quantity' => $newQty, 'reason' => $reason]);
    }

    public function logLogin(string $userType, int $userId): void {
        $this->log($userType . '.login', $userType === 'customer' ? 'customers' : 'users', $userId);
    }

    public function logPaymentReceived(int $invoiceId, float $amount, string $method): void {
        $this->log('payment.received', 'invoices', $invoiceId, null, ['amount' => $amount, 'method' => $method]);
    }

    /**
     * Track customer activity for timeline.
     */
    public function trackCustomerActivity(
        int $customerId,
        string $activityType,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $metadata = null
    ): void {
        $schema = new SchemaInspectorService();
        if ($schema->getColumns('customer_activity_timeline') === []) {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO customer_activity_timeline (customer_id, activity_type, entity_type, entity_id, description, metadata_json)
             VALUES (:customer_id, :activity_type, :entity_type, :entity_id, :description, :metadata_json)'
        );
        $stmt->execute([
            ':customer_id' => $customerId,
            ':activity_type' => $activityType,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':description' => $description,
            ':metadata_json' => $metadata !== null ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    /**
     * Get recent audit log entries.
     */
    public function getRecent(int $limit = 50, ?string $action = null): array {
        $sql = 'SELECT al.*, u.full_name AS user_name
                FROM audit_logs al
                LEFT JOIN users u ON u.id = al.user_id';
        $params = [];

        if ($action !== null) {
            $sql .= ' WHERE al.action LIKE :action';
            $params[':action'] = $action . '%';
        }

        $sql .= ' ORDER BY al.id DESC LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', max(1, min($limit, 500)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get customer activity timeline.
     */
    public function getCustomerTimeline(int $customerId, int $limit = 30): array {
        $schema = new SchemaInspectorService();
        if ($schema->getColumns('customer_activity_timeline') === []) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM customer_activity_timeline
             WHERE customer_id = :customer_id
             ORDER BY created_at DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
