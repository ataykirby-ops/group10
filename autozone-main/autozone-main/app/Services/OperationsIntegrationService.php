<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class OperationsIntegrationService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    public function ensureTables(): void {
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS app_business_events (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                module VARCHAR(50) NOT NULL,
                entity_type VARCHAR(50) NOT NULL,
                entity_id VARCHAR(64) NOT NULL,
                event_type VARCHAR(80) NOT NULL,
                status VARCHAR(50) NULL,
                customer_id INT NULL,
                shop_id INT NULL,
                actor_user_id INT NULL,
                payload_json LONGTEXT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                INDEX idx_business_events_module_date (module, created_at),
                INDEX idx_business_events_entity (entity_type, entity_id),
                INDEX idx_business_events_status_date (status, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS hr_work_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                employee_id INT NOT NULL,
                work_type VARCHAR(50) NOT NULL,
                source_type VARCHAR(50) NOT NULL,
                source_id VARCHAR(64) NOT NULL,
                title VARCHAR(160) NOT NULL,
                details TEXT NULL,
                status VARCHAR(30) NOT NULL DEFAULT "queued",
                due_at DATETIME NULL,
                assigned_by INT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uq_work_source (source_type, source_id, work_type),
                INDEX idx_hr_work_employee_status (employee_id, status, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @param array<string, mixed> $order
     */
    public function onOrderCreated(array $order): void {
        $this->ensureTables();

        $orderId = (int) ($order['id'] ?? 0);
        $customerId = (int) ($order['customer_id'] ?? 0);
        if ($orderId <= 0) {
            return;
        }

        $leadId = $customerId > 0 ? $this->upsertLeadFromCustomer($customerId, 'order') : null;
        if ($leadId !== null) {
            $this->insertCrmInteraction($leadId, 'order_created', 'New order #' . ($order['order_number'] ?? $orderId));
        }

        $this->insertBusinessEvent('commerce', 'order', (string) $orderId, 'order.created', (string) ($order['status'] ?? 'pending'), $order);

        $status = strtolower((string) ($order['status'] ?? 'pending'));
        if (in_array($status, ['pending', 'confirmed', 'processing'], true)) {
            $this->assignWorkItem(
                'order_fulfillment',
                'order',
                (string) $orderId,
                'Fulfill order #' . ($order['order_number'] ?? $orderId),
                'Prepare and process customer order.'
            );
        }
    }

    /**
     * @param array<string, mixed> $order
     */
    public function onOrderStatusChanged(array $order, string $newStatus): void {
        $this->ensureTables();

        $orderId = (int) ($order['id'] ?? 0);
        $customerId = (int) ($order['customer_id'] ?? 0);
        if ($orderId <= 0) {
            return;
        }

        $leadId = $customerId > 0 ? $this->upsertLeadFromCustomer($customerId, 'order') : null;
        if ($leadId !== null) {
            $this->insertCrmInteraction($leadId, 'order_status_changed', 'Order #' . $orderId . ' is now ' . $newStatus);
        }

        $this->insertBusinessEvent('commerce', 'order', (string) $orderId, 'order.status_changed', $newStatus, $order);

        if (in_array($newStatus, ['processing', 'ready_for_pickup'], true)) {
            $this->assignWorkItem(
                'order_fulfillment',
                'order',
                (string) $orderId,
                'Continue order #' . ($order['order_number'] ?? $orderId),
                'Order moved to ' . $newStatus . '.'
            );
        }
    }

    /**
     * @param array<string, mixed> $booking
     */
    public function onBookingCreated(array $booking): void {
        $this->ensureTables();

        $bookingId = (int) ($booking['id'] ?? 0);
        $customerId = (int) ($booking['customer_id'] ?? 0);
        if ($bookingId <= 0) {
            return;
        }

        $leadId = $customerId > 0 ? $this->upsertLeadFromCustomer($customerId, 'booking') : null;
        if ($leadId !== null) {
            $this->insertCrmInteraction($leadId, 'booking_created', 'New booking #' . $bookingId . ' submitted');
        }

        $this->insertBusinessEvent('service', 'booking', (string) $bookingId, 'booking.created', (string) ($booking['status'] ?? 'pending'), $booking);

        $this->assignWorkItem(
            'service_booking',
            'booking',
            (string) $bookingId,
            'Review booking #' . $bookingId,
            'Customer booking request needs scheduling.'
        );
    }

    /**
     * @param array<string, mixed> $booking
     */
    public function onBookingStatusChanged(array $booking, string $newStatus): void {
        $this->ensureTables();

        $bookingId = (int) ($booking['id'] ?? 0);
        $customerId = (int) ($booking['customer_id'] ?? 0);
        if ($bookingId <= 0) {
            return;
        }

        $leadId = $customerId > 0 ? $this->upsertLeadFromCustomer($customerId, 'booking') : null;
        if ($leadId !== null) {
            $this->insertCrmInteraction($leadId, 'booking_status_changed', 'Booking #' . $bookingId . ' is now ' . $newStatus);
        }

        $this->insertBusinessEvent('service', 'booking', (string) $bookingId, 'booking.status_changed', $newStatus, $booking);

        if (in_array($newStatus, ['approved', 'scheduled', 'in_progress'], true)) {
            $this->assignWorkItem(
                'service_execution',
                'booking',
                (string) $bookingId,
                'Execute booking #' . $bookingId,
                'Booking moved to ' . $newStatus . '.'
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getOperationsSummary(int $days = 30): array {
        $this->ensureTables();
        $days = max(1, min($days, 365));

        $summary = [
            'window_days' => $days,
            'orders' => [
                'total' => 0,
                'pending' => 0,
                'processing' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'completion_rate' => 0.0,
            ],
            'bookings' => [
                'total' => 0,
                'pending' => 0,
                'scheduled' => 0,
                'in_progress' => 0,
                'completed' => 0,
                'cancelled' => 0,
                'completion_rate' => 0.0,
            ],
            'hr_work_items' => [
                'queued' => 0,
                'active' => 0,
                'done' => 0,
            ],
            'dss' => [
                'workflow_health_score' => 0.0,
            ],
        ];

        $orderRows = $this->db->prepare(
            'SELECT LOWER(COALESCE(status, delivery_status, "pending")) AS st, COUNT(*) AS c
             FROM orders
             WHERE order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
             GROUP BY st'
        );
        $orderRows->bindValue(':days', $days, PDO::PARAM_INT);
        $orderRows->execute();
        foreach ($orderRows->fetchAll() as $row) {
            $st = (string) ($row['st'] ?? 'pending');
            $count = (int) ($row['c'] ?? 0);
            $summary['orders']['total'] += $count;
            if (isset($summary['orders'][$st])) {
                $summary['orders'][$st] += $count;
            }
        }

        $bookingRows = $this->db->prepare(
            'SELECT LOWER(COALESCE(status, "pending")) AS st, COUNT(*) AS c
             FROM bookings
             WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
             GROUP BY st'
        );
        $bookingRows->bindValue(':days', $days, PDO::PARAM_INT);
        $bookingRows->execute();
        foreach ($bookingRows->fetchAll() as $row) {
            $st = (string) ($row['st'] ?? 'pending');
            $count = (int) ($row['c'] ?? 0);
            $summary['bookings']['total'] += $count;
            if (isset($summary['bookings'][$st])) {
                $summary['bookings'][$st] += $count;
            }
        }

        $workRows = $this->db->query('SELECT LOWER(status) AS st, COUNT(*) AS c FROM hr_work_items GROUP BY st');
        foreach ($workRows->fetchAll() as $row) {
            $st = (string) ($row['st'] ?? 'queued');
            $count = (int) ($row['c'] ?? 0);
            if ($st === 'queued') {
                $summary['hr_work_items']['queued'] += $count;
            } elseif (in_array($st, ['in_progress', 'assigned', 'active'], true)) {
                $summary['hr_work_items']['active'] += $count;
            } elseif (in_array($st, ['done', 'completed'], true)) {
                $summary['hr_work_items']['done'] += $count;
            }
        }

        if ($summary['orders']['total'] > 0) {
            $summary['orders']['completion_rate'] = round(($summary['orders']['completed'] / $summary['orders']['total']) * 100, 2);
        }

        if ($summary['bookings']['total'] > 0) {
            $summary['bookings']['completion_rate'] = round(($summary['bookings']['completed'] / $summary['bookings']['total']) * 100, 2);
        }

        $orderRate = (float) $summary['orders']['completion_rate'];
        $bookingRate = (float) $summary['bookings']['completion_rate'];
        $workPenalty = min(30.0, (float) $summary['hr_work_items']['queued']);
        $summary['dss']['workflow_health_score'] = max(0.0, round((($orderRate + $bookingRate) / 2.0) - $workPenalty, 2));

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCrmSnapshot(int $days = 30): array {
        $days = max(1, min($days, 365));

        $snapshot = [
            'window_days' => $days,
            'totals' => [
                'leads' => 0,
                'interactions_window' => 0,
                'orders_window' => 0,
                'bookings_window' => 0,
            ],
            'frequent_customers' => [],
        ];

        try {
            $row = $this->db->query('SELECT COUNT(*) AS c FROM crm_leads')->fetch();
            $snapshot['totals']['leads'] = (int) ($row['c'] ?? 0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) AS c FROM crm_interactions WHERE interaction_date >= DATE_SUB(NOW(), INTERVAL :days DAY)');
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $snapshot['totals']['interactions_window'] = (int) ($row['c'] ?? 0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) AS c FROM orders WHERE order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)');
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $snapshot['totals']['orders_window'] = (int) ($row['c'] ?? 0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) AS c FROM bookings WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)');
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $snapshot['totals']['bookings_window'] = (int) ($row['c'] ?? 0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT c.id, c.customer_name,
                        COALESCE(SUM(o.customer_id IS NOT NULL), 0) AS order_count,
                        COALESCE(SUM(b.customer_id IS NOT NULL), 0) AS booking_count,
                        COALESCE(MAX(o.order_date), MAX(b.booking_date)) AS latest_activity
                 FROM customers c
                 LEFT JOIN orders o
                   ON o.customer_id = c.id
                  AND o.order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)
                 LEFT JOIN bookings b
                   ON b.customer_id = c.id
                  AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
                 GROUP BY c.id, c.customer_name
                 HAVING (order_count + booking_count) > 0
                 ORDER BY (order_count + booking_count) DESC, latest_activity DESC
                 LIMIT 10'
            );
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $snapshot['frequent_customers'] = $stmt->fetchAll();
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public function getHrWorkloadSnapshot(): array {
        $this->ensureTables();

        $snapshot = [
            'counts' => [
                'queued' => 0,
                'active' => 0,
                'completed' => 0,
            ],
            'recent_items' => [],
        ];

        $statusRows = $this->db->query('SELECT LOWER(status) AS st, COUNT(*) AS c FROM hr_work_items GROUP BY st');
        foreach ($statusRows->fetchAll() as $row) {
            $status = (string) ($row['st'] ?? 'queued');
            $count = (int) ($row['c'] ?? 0);
            if ($status === 'queued') {
                $snapshot['counts']['queued'] += $count;
            } elseif (in_array($status, ['assigned', 'in_progress', 'active'], true)) {
                $snapshot['counts']['active'] += $count;
            } elseif (in_array($status, ['done', 'completed'], true)) {
                $snapshot['counts']['completed'] += $count;
            }
        }

        try {
            $stmt = $this->db->query(
                'SELECT w.id, w.work_type, w.source_type, w.source_id, w.title, w.status, w.created_at,
                        e.first_name, e.last_name
                 FROM hr_work_items w
                 LEFT JOIN employees e ON e.id = w.employee_id
                 ORDER BY w.id DESC
                 LIMIT 12'
            );
            $snapshot['recent_items'] = $stmt->fetchAll();
        } catch (\Throwable $ignored) {
            // Keep counts response available.
        }

        return $snapshot;
    }

    /**
     * @return array<string, mixed>
     */
    public function getAccountingSnapshot(int $days = 30): array {
        $days = max(1, min($days, 365));

        $snapshot = [
            'window_days' => $days,
            'totals' => [
                'order_revenue' => 0.0,
                'service_revenue' => 0.0,
                'supply_expense' => 0.0,
                'net' => 0.0,
            ],
        ];

        try {
            $stmt = $this->db->prepare(
                'SELECT COALESCE(SUM(total_amount), 0) AS total
                 FROM orders
                 WHERE LOWER(COALESCE(status, delivery_status, "pending")) = "completed"
                   AND order_date >= DATE_SUB(NOW(), INTERVAL :days DAY)'
            );
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $snapshot['totals']['order_revenue'] = (float) ($row['total'] ?? 0.0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT COALESCE(SUM(cost), 0) AS total
                 FROM service_history
                 WHERE service_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)'
            );
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $snapshot['totals']['service_revenue'] = (float) ($row['total'] ?? 0.0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT COALESCE(SUM(ABS(it.quantity_change) * COALESCE(s.unit_price, 0)), 0) AS total
                 FROM inventory_transactions it
                 JOIN auto_supplies s ON s.id = it.supply_id
                 WHERE it.quantity_change < 0
                   AND it.created_at >= DATE_SUB(NOW(), INTERVAL :days DAY)'
            );
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch();
            $snapshot['totals']['supply_expense'] = (float) ($row['total'] ?? 0.0);
        } catch (\Throwable $ignored) {
            // Optional table in older installs.
        }

        $revenue = (float) $snapshot['totals']['order_revenue'] + (float) $snapshot['totals']['service_revenue'];
        $expense = (float) $snapshot['totals']['supply_expense'];
        $snapshot['totals']['net'] = round($revenue - $expense, 2);

        return $snapshot;
    }

    private function upsertLeadFromCustomer(int $customerId, string $source): ?int {
        $customer = $this->db->prepare('SELECT customer_name, email, phone FROM customers WHERE id = :id LIMIT 1');
        $customer->execute([':id' => $customerId]);
        $row = $customer->fetch();
        if (!$row) {
            return null;
        }

        $email = trim((string) ($row['email'] ?? ''));
        $phone = trim((string) ($row['phone'] ?? ''));
        $name = trim((string) ($row['customer_name'] ?? 'Customer #' . $customerId));

        if ($email !== '') {
            $stmt = $this->db->prepare('SELECT id FROM crm_leads WHERE LOWER(email) = LOWER(:email) LIMIT 1');
            $stmt->execute([':email' => $email]);
            $found = $stmt->fetch();
            if ($found) {
                return (int) $found['id'];
            }
        }

        if ($phone !== '') {
            $stmt = $this->db->prepare('SELECT id FROM crm_leads WHERE phone = :phone LIMIT 1');
            $stmt->execute([':phone' => $phone]);
            $found = $stmt->fetch();
            if ($found) {
                return (int) $found['id'];
            }
        }

        $insert = $this->db->prepare(
            'INSERT INTO crm_leads (name, email, phone, source, status, notes)
             VALUES (:name, :email, :phone, :source, :status, :notes)'
        );
        $insert->execute([
            ':name' => $name,
            ':email' => ($email !== '') ? $email : null,
            ':phone' => ($phone !== '') ? $phone : null,
            ':source' => $source,
            ':status' => 'qualified',
            ':notes' => 'Auto-synced from customer lifecycle event.',
        ]);

        return (int) $this->db->lastInsertId();
    }

    private function insertCrmInteraction(int $leadId, string $type, string $notes): void {
        $stmt = $this->db->prepare(
            'INSERT INTO crm_interactions (lead_id, user_id, interaction_type, notes, interaction_date)
             VALUES (:lead_id, :user_id, :interaction_type, :notes, NOW())'
        );
        $stmt->execute([
            ':lead_id' => $leadId,
            ':user_id' => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
            ':interaction_type' => $type,
            ':notes' => $notes,
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function insertBusinessEvent(string $module, string $entityType, string $entityId, string $eventType, string $status, array $payload): void {
        $stmt = $this->db->prepare(
            'INSERT INTO app_business_events (module, entity_type, entity_id, event_type, status, customer_id, shop_id, actor_user_id, payload_json)
             VALUES (:module, :entity_type, :entity_id, :event_type, :status, :customer_id, :shop_id, :actor_user_id, :payload_json)'
        );
        $stmt->execute([
            ':module' => $module,
            ':entity_type' => $entityType,
            ':entity_id' => $entityId,
            ':event_type' => $eventType,
            ':status' => $status,
            ':customer_id' => isset($payload['customer_id']) ? (int) $payload['customer_id'] : null,
            ':shop_id' => isset($payload['shop_id']) ? (int) $payload['shop_id'] : null,
            ':actor_user_id' => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
            ':payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function assignWorkItem(string $workType, string $sourceType, string $sourceId, string $title, string $details): void {
        $employeeId = $this->pickEmployeeForAssignment();
        if ($employeeId <= 0) {
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO hr_work_items (employee_id, work_type, source_type, source_id, title, details, status, due_at, assigned_by)
             VALUES (:employee_id, :work_type, :source_type, :source_id, :title, :details, :status, :due_at, :assigned_by)
             ON DUPLICATE KEY UPDATE
                 employee_id = VALUES(employee_id),
                 title = VALUES(title),
                 details = VALUES(details),
                 status = IF(status IN ("done", "completed"), status, "in_progress"),
                 updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([
            ':employee_id' => $employeeId,
            ':work_type' => $workType,
            ':source_type' => $sourceType,
            ':source_id' => $sourceId,
            ':title' => $title,
            ':details' => $details,
            ':status' => 'queued',
            ':due_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            ':assigned_by' => isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null,
        ]);
    }

    private function pickEmployeeForAssignment(): int {
        $stmt = $this->db->query(
            'SELECT e.id
             FROM employees e
             LEFT JOIN hr_work_items w
               ON w.employee_id = e.id
              AND LOWER(w.status) IN ("queued", "in_progress", "assigned", "active")
             WHERE LOWER(COALESCE(e.status, "active")) = "active"
             GROUP BY e.id
             ORDER BY COUNT(w.id) ASC, e.id ASC
             LIMIT 1'
        );
        $row = $stmt->fetch();
        return $row ? (int) $row['id'] : 0;
    }
}
