<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class OrderService {
    private PDO $db;
    private SchemaInspectorService $schema;

    private const TRANSITIONS = [
        'awaiting_payment' => ['for_confirmation', 'pending', 'cancelled'],
        'for_confirmation' => ['confirmed', 'processing', 'cancelled'],
        'pending' => ['confirmed', 'processing', 'cancelled'],
        'confirmed' => ['processing', 'ready_for_pickup', 'cancelled'],
        'processing' => ['ready_for_pickup', 'completed', 'cancelled'],
        'ready_for_pickup' => ['completed', 'cancelled'],
        'completed' => ['refunded'],
        'cancelled' => [],
        'refunded' => [],
    ];

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<string, mixed>
     */
    public function updateOrderStatus(int $orderId, string $newStatus, ?string $cancelReason = null, bool $requireCancellationReason = false): array {
        if ($orderId <= 0) {
            throw new \InvalidArgumentException('order_id is required');
        }

        $newStatus = strtolower(trim($newStatus));
        if (!isset(self::TRANSITIONS[$newStatus])) {
            throw new \InvalidArgumentException('Invalid order status');
        }

        $cancelReason = trim((string) $cancelReason);

        $this->db->beginTransaction();
        try {
            // Lock the row to prevent concurrent status changes
            $lockStmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1 FOR UPDATE');
            $lockStmt->execute([':id' => $orderId]);
            $order = $lockStmt->fetch();

            if (!$order) {
                $this->db->rollBack();
                throw new \RuntimeException('Order not found');
            }

            $statusColumn = isset($order['status']) ? 'status' : 'delivery_status';
            $currentStatus = strtolower((string) ($order[$statusColumn] ?? 'pending'));

            if ($currentStatus !== $newStatus) {
                $allowed = self::TRANSITIONS[$currentStatus] ?? [];
                if (!in_array($newStatus, $allowed, true)) {
                    throw new \RuntimeException('Invalid status transition from ' . $currentStatus . ' to ' . $newStatus);
                }
            }

            $requiresOnlineDefault = $this->toBoolean(defined('PAYMENT_REQUIRED_FOR_ORDERS') ? PAYMENT_REQUIRED_FOR_ORDERS : true, true);
            $requiresOnlinePayment = isset($order['requires_online_payment'])
                ? ((int) $order['requires_online_payment'] === 1)
                : $requiresOnlineDefault;
            $paymentStatus = strtolower((string) ($order['payment_status'] ?? 'pending'));
            $protectedStatuses = ['confirmed', 'processing', 'ready_for_pickup', 'completed'];

            if (in_array($newStatus, $protectedStatuses, true) && $requiresOnlinePayment && $paymentStatus !== 'paid') {
                throw new \RuntimeException('Order must be paid online before it can move to this status');
            }

            if ($newStatus === 'refunded' && $paymentStatus !== 'paid') {
                throw new \RuntimeException('Only paid orders can be refunded');
            }

            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled' && $requireCancellationReason) {
                if ($cancelReason === '') {
                    throw new \InvalidArgumentException('Cancellation reason is required');
                }

                if (strlen($cancelReason) < 5) {
                    throw new \InvalidArgumentException('Cancellation reason must be at least 5 characters');
                }
            }

            $columns = $this->schema->getColumns('orders');
            $updates = [
                $statusColumn => $newStatus,
            ];

            if ($statusColumn !== 'status' && isset($columns['status'])) {
                $updates['status'] = $newStatus;
            }

            if ($newStatus === 'confirmed' && isset($columns['approved_at'])) {
                $updates['approved_at'] = date('Y-m-d H:i:s');
            }

            if ($newStatus === 'ready_for_pickup' && isset($columns['shipped_at'])) {
                $updates['shipped_at'] = date('Y-m-d H:i:s');
            }

            if ($newStatus === 'completed' && isset($columns['delivery_date']) && empty($order['delivery_date'])) {
                $updates['delivery_date'] = date('Y-m-d H:i:s');
            }

            if ($newStatus === 'cancelled' && isset($columns['cancelled_at'])) {
                $updates['cancelled_at'] = date('Y-m-d H:i:s');
            }

            if ($newStatus === 'cancelled' && isset($columns['cancel_reason'])) {
                $updates['cancel_reason'] = $cancelReason;
            }

            if ($newStatus === 'cancelled' && isset($columns['cancellation_reason'])) {
                $updates['cancellation_reason'] = $cancelReason;
            }

            if ($newStatus === 'cancelled' && isset($columns['cancelled_by']) && isset($_SESSION['customer_id'])) {
                $updates['cancelled_by'] = 'customer:' . (int) $_SESSION['customer_id'];
            } elseif ($newStatus === 'cancelled' && isset($columns['cancelled_by']) && isset($_SESSION['user_id'])) {
                $updates['cancelled_by'] = 'staff:' . (int) $_SESSION['user_id'];
            }

            if (isset($columns['payment_status'])) {
                if ($newStatus === 'cancelled' && $paymentStatus !== 'paid') {
                    $updates['payment_status'] = 'cancelled';
                } elseif ($newStatus === 'completed') {
                    $updates['payment_status'] = 'paid';
                } elseif ($newStatus === 'refunded') {
                    $updates['payment_status'] = 'refunded';
                }
            }

            if ($newStatus === 'refunded' && isset($columns['refunded_at'])) {
                $updates['refunded_at'] = date('Y-m-d H:i:s');
            }

            if (isset($columns['updated_at'])) {
                $updates['updated_at'] = date('Y-m-d H:i:s');
            }

            $set = [];
            foreach ($updates as $field => $value) {
                $set[] = $field . ' = :' . $field;
            }

            $sql = 'UPDATE orders SET ' . implode(', ', $set) . ' WHERE id = :id';
            $stmt = $this->db->prepare($sql);
            foreach ($updates as $field => $value) {
                $stmt->bindValue(':' . $field, $value);
            }
            $stmt->bindValue(':id', $orderId, PDO::PARAM_INT);
            $stmt->execute();

            // On cancellation: restore inventory
            if ($newStatus === 'cancelled' && $currentStatus !== 'cancelled') {
                $this->restoreInventoryForOrder($orderId);
            }

            // On completion: sync accounting (revenue recognized on completion)
            if ($newStatus === 'completed') {
                $this->syncCompletionAccounting($order);
            }

            // On refund: create refund journal entry
            if ($newStatus === 'refunded') {
                $this->syncRefundAccounting($order);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        // Audit log (non-blocking)
        try {
            $audit = new AuditService();
            $audit->logOrderStatusChanged($orderId, $currentStatus, $newStatus);
            if (isset($order['customer_id'])) {
                $audit->trackCustomerActivity(
                    (int) $order['customer_id'],
                    'order_status_change',
                    'Order #' . ($order['order_number'] ?? $orderId) . ' status changed to ' . $newStatus,
                    'order',
                    $orderId
                );
            }
        } catch (\Throwable $ignored) {
        }

        $updated = $this->findOrder($orderId);
        return $updated ?? $order;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOrder(int $orderId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * List orders with filtering and pagination.
     */
    public function listOrders(array $filters = [], int $page = 1, int $perPage = 20): array {
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'LOWER(COALESCE(o.status, o.delivery_status, "pending")) = :status';
            $params[':status'] = strtolower($filters['status']);
        }

        if (!empty($filters['customer_id'])) {
            $where[] = 'o.customer_id = :customer_id';
            $params[':customer_id'] = (int) $filters['customer_id'];
        }

        if (!empty($filters['shop_id'])) {
            $where[] = 'o.shop_id = :shop_id';
            $params[':shop_id'] = (int) $filters['shop_id'];
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'o.order_date >= :date_from';
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'o.order_date <= :date_to';
            $params[':date_to'] = $filters['date_to'];
        }

        $whereClause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $offset = max(0, ($page - 1) * $perPage);

        $countSql = 'SELECT COUNT(*) AS total FROM orders o' . $whereClause;
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $k => $v) {
            $countStmt->bindValue($k, $v);
        }
        $countStmt->execute();
        $total = (int) $countStmt->fetch()['total'];

        $sql = 'SELECT o.*, c.customer_name, c.phone AS customer_phone, s.shop_name
                FROM orders o
                LEFT JOIN customers c ON c.id = o.customer_id
                LEFT JOIN shops s ON s.id = o.shop_id'
                . $whereClause
                . ' ORDER BY o.id DESC LIMIT :limit OFFSET :offset';

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get order with full details (items, customer, shop).
     */
    public function getOrderDetails(int $orderId): ?array {
        $order = $this->findOrder($orderId);
        if (!$order) {
            return null;
        }

        // Get customer
        $custStmt = $this->db->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $custStmt->execute([':id' => (int) ($order['customer_id'] ?? 0)]);
        $order['customer'] = $custStmt->fetch() ?: null;

        // Get items
        $itemStmt = $this->db->prepare(
            'SELECT oi.*, s.part_name, s.category FROM order_items oi
             LEFT JOIN auto_supplies s ON s.id = oi.supply_id
             WHERE oi.order_id = :order_id'
        );
        $itemStmt->execute([':order_id' => $orderId]);
        $order['items'] = $itemStmt->fetchAll();

        // Get shop
        if (!empty($order['shop_id'])) {
            $shopStmt = $this->db->prepare('SELECT * FROM shops WHERE id = :id LIMIT 1');
            $shopStmt->execute([':id' => (int) $order['shop_id']]);
            $order['shop'] = $shopStmt->fetch() ?: null;
        }

        return $order;
    }

    /**
     * Restore inventory when order is cancelled.
     */
    private function restoreInventoryForOrder(int $orderId): void {
        // Idempotency: check if inventory was already restored for this order
        $txnColumns = $this->schema->getColumns('inventory_transactions');
        if ($txnColumns !== []) {
            $check = $this->db->prepare(
                'SELECT id FROM inventory_transactions WHERE reference_id = :id AND transaction_type = :type LIMIT 1'
            );
            $check->execute([':id' => $orderId, ':type' => 'order_cancelled_restore']);
            if ($check->fetch()) {
                return; // Already restored
            }
        }

        $items = $this->db->prepare('SELECT supply_id, quantity FROM order_items WHERE order_id = :id');
        $items->execute([':id' => $orderId]);

        foreach ($items->fetchAll() as $item) {
            $restore = $this->db->prepare(
                'UPDATE auto_supplies SET quantity = quantity + :qty WHERE id = :id'
            );
            $restore->execute([':qty' => (int) $item['quantity'], ':id' => (int) $item['supply_id']]);

            // Record inventory transaction
            $columns = $this->schema->getColumns('inventory_transactions');
            if ($columns !== []) {
                $txn = [
                    'supply_id' => (int) $item['supply_id'],
                    'transaction_type' => 'order_cancelled_restore',
                    'quantity_change' => (int) $item['quantity'],
                    'reason' => 'Order #' . $orderId . ' cancelled - stock restored',
                    'reference_id' => $orderId,
                ];
                if (isset($columns['created_by']) && isset($_SESSION['user_id'])) {
                    $txn['created_by'] = (int) $_SESSION['user_id'];
                }
                $allowed = array_intersect_key($txn, $columns);
                $fields = array_keys($allowed);
                $placeholders = array_map(fn($f) => ':' . $f, $fields);
                $sql = 'INSERT INTO inventory_transactions (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
                $stmt = $this->db->prepare($sql);
                foreach ($allowed as $k => $v) {
                    $stmt->bindValue(':' . $k, $v);
                }
                $stmt->execute();
            }
        }
    }

    /**
     * Generate accounting entries on order completion.
     */
    private function syncCompletionAccounting(array $order): void {
        $journalColumns = $this->schema->getColumns('journal_entries');
        if ($journalColumns === []) {
            return;
        }

        $orderId = (int) ($order['id'] ?? 0);
        $total = (float) ($order['total_amount'] ?? 0);
        $orderNumber = $order['order_number'] ?? ('ORD-' . $orderId);

        // Check if already recorded
        $existing = $this->db->prepare(
            'SELECT id FROM journal_entries WHERE description LIKE :desc LIMIT 1'
        );
        $existing->execute([':desc' => '%completion%' . $orderNumber . '%']);
        if ($existing->fetch()) {
            return;
        }

        $journal = [
            'entry_date' => date('Y-m-d'),
            'description' => 'Revenue recognized on completion of order #' . $orderNumber,
            'debit_account' => 'Cash / Bank',
            'credit_account' => 'Sales Revenue',
            'amount' => $total,
        ];
        if (isset($journalColumns['created_by']) && isset($_SESSION['user_id'])) {
            $journal['created_by'] = (int) $_SESSION['user_id'];
        }

        $allowed = array_intersect_key($journal, $journalColumns);
        $fields = array_keys($allowed);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);
        $sql = 'INSERT INTO journal_entries (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        foreach ($allowed as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->execute();

        // Update invoice status to paid if exists
        $invoiceColumns = $this->schema->getColumns('invoices');
        if ($invoiceColumns !== []) {
            $this->db->prepare(
                'UPDATE invoices SET status = "paid", paid_at = NOW()
                 WHERE customer_id = :customer_id AND status IN ("draft","sent")
                   AND invoice_number LIKE :inv_num LIMIT 1'
            )->execute([
                ':customer_id' => (int) ($order['customer_id'] ?? 0),
                ':inv_num' => '%' . $orderNumber . '%',
            ]);
        }
    }

    /**
     * Generate refund accounting entry.
     */
    private function syncRefundAccounting(array $order): void {
        $journalColumns = $this->schema->getColumns('journal_entries');
        if ($journalColumns === []) {
            return;
        }

        $total = (float) ($order['total_amount'] ?? 0);
        $orderNumber = $order['order_number'] ?? ('ORD-' . ($order['id'] ?? 0));

        // Idempotency: skip if refund journal entry already exists
        $existing = $this->db->prepare(
            'SELECT id FROM journal_entries WHERE description LIKE :desc LIMIT 1'
        );
        $existing->execute([':desc' => '%Refund%' . $orderNumber . '%']);
        if ($existing->fetch()) {
            return;
        }

        $journal = [
            'entry_date' => date('Y-m-d'),
            'description' => 'Refund issued for order #' . $orderNumber,
            'debit_account' => 'Sales Returns',
            'credit_account' => 'Cash / Bank',
            'amount' => $total,
        ];
        if (isset($journalColumns['created_by']) && isset($_SESSION['user_id'])) {
            $journal['created_by'] = (int) $_SESSION['user_id'];
        }

        $allowed = array_intersect_key($journal, $journalColumns);
        $fields = array_keys($allowed);
        $placeholders = array_map(fn($f) => ':' . $f, $fields);
        $sql = 'INSERT INTO journal_entries (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        foreach ($allowed as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->execute();
    }

    /**
     * @param mixed $value
     */
    private function toBoolean($value, bool $default = false): bool {
        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            return $default;
        }

        return $parsed;
    }
}
