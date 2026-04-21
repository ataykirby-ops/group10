<?php
namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Monitors inventory levels and generates alerts for low/out-of-stock items.
 * Integrates with notifications and DSS recommendations.
 */
class InventoryAlertService {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Check all supplies and create/resolve alerts as needed.
     */
    public function runAlertScan(): array {
        $stmt = $this->db->query(
            'SELECT id, part_name, quantity, min_stock, category, supplier_id
             FROM auto_supplies
             WHERE status = "active"'
        );
        $supplies = $stmt->fetchAll();

        $newAlerts = 0;
        $resolved = 0;

        foreach ($supplies as $supply) {
            $qty = (int) $supply['quantity'];
            $minStock = (int) $supply['min_stock'];
            $supplyId = (int) $supply['id'];

            if ($qty <= 0) {
                $newAlerts += $this->createOrUpdateAlert($supplyId, 'out_of_stock', $qty, $minStock);
            } elseif ($qty <= $minStock) {
                $newAlerts += $this->createOrUpdateAlert($supplyId, 'low_stock', $qty, $minStock);
            } else {
                $resolved += $this->resolveAlerts($supplyId);
            }
        }

        return ['new_alerts' => $newAlerts, 'resolved' => $resolved];
    }

    private function createOrUpdateAlert(int $supplyId, string $alertType, int $currentQty, int $threshold): int {
        $existing = $this->db->prepare(
            'SELECT id FROM inventory_alerts WHERE supply_id = :supply_id AND status = "active" LIMIT 1'
        );
        $existing->execute([':supply_id' => $supplyId]);
        $alert = $existing->fetch();

        if ($alert) {
            $update = $this->db->prepare(
                'UPDATE inventory_alerts SET alert_type = :alert_type, current_quantity = :current_qty, threshold_quantity = :threshold WHERE id = :id'
            );
            $update->execute([
                ':alert_type' => $alertType,
                ':current_qty' => $currentQty,
                ':threshold' => $threshold,
                ':id' => $alert['id'],
            ]);
            return 0;
        }

        $insert = $this->db->prepare(
            'INSERT INTO inventory_alerts (supply_id, alert_type, current_quantity, threshold_quantity, status)
             VALUES (:supply_id, :alert_type, :current_qty, :threshold, "active")'
        );
        $insert->execute([
            ':supply_id' => $supplyId,
            ':alert_type' => $alertType,
            ':current_qty' => $currentQty,
            ':threshold' => $threshold,
        ]);
        return 1;
    }

    private function resolveAlerts(int $supplyId): int {
        $stmt = $this->db->prepare(
            'UPDATE inventory_alerts SET status = "resolved", resolved_at = NOW() WHERE supply_id = :supply_id AND status = "active"'
        );
        $stmt->execute([':supply_id' => $supplyId]);
        return $stmt->rowCount();
    }

    /**
     * Get all active alerts with supply details.
     */
    public function getActiveAlerts(): array {
        $stmt = $this->db->query(
            'SELECT ia.*, s.part_name, s.category, s.unit_price, s.supplier_id, sup.supplier_name
             FROM inventory_alerts ia
             JOIN auto_supplies s ON s.id = ia.supply_id
             LEFT JOIN suppliers sup ON sup.id = s.supplier_id
             WHERE ia.status = "active"
             ORDER BY ia.alert_type DESC, s.part_name ASC'
        );
        return $stmt->fetchAll();
    }

    /**
     * Get restock recommendations for DSS.
     */
    public function getRestockRecommendations(int $limit = 10): array {
        $stmt = $this->db->prepare(
            'SELECT s.id, s.part_name, s.category, s.quantity, s.min_stock, s.max_stock, s.unit_price,
                    s.supplier_id, sup.supplier_name,
                    COALESCE(s.max_stock, s.min_stock * 3) - s.quantity AS recommended_reorder_qty,
                    (SELECT COUNT(*) FROM order_items oi
                     JOIN orders o ON o.id = oi.order_id
                     WHERE oi.supply_id = s.id
                       AND o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS recent_demand
             FROM auto_supplies s
             LEFT JOIN suppliers sup ON sup.id = s.supplier_id
             WHERE s.status = "active" AND s.quantity <= s.min_stock
             ORDER BY (s.min_stock - s.quantity) DESC, recent_demand DESC
             LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Notify staff about low stock after checkout/service completion.
     */
    public function notifyLowStock(int $supplyId): void {
        $stmt = $this->db->prepare(
            'SELECT id, part_name, quantity, min_stock FROM auto_supplies WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $supplyId]);
        $supply = $stmt->fetch();

        if (!$supply || (int) $supply['quantity'] > (int) $supply['min_stock']) {
            return;
        }

        $this->createOrUpdateAlert($supplyId, (int) $supply['quantity'] <= 0 ? 'out_of_stock' : 'low_stock', (int) $supply['quantity'], (int) $supply['min_stock']);

        $notification = new NotificationService();
        $notification->ensureTable();

        $alertType = (int) $supply['quantity'] <= 0 ? 'Out of Stock' : 'Low Stock';
        $title = $alertType . ': ' . $supply['part_name'];
        $message = $supply['part_name'] . ' has ' . $supply['quantity'] . ' units remaining (min: ' . $supply['min_stock'] . '). Reorder recommended.';

        $staffIds = $this->getStaffForAlerts();
        foreach ($staffIds as $staffId) {
            try {
                $insertStmt = $this->db->prepare(
                    'INSERT INTO app_notifications (recipient_user_id, event_type, title, message, entity_type, entity_id)
                     VALUES (:user_id, :event_type, :title, :message, :entity_type, :entity_id)'
                );
                $insertStmt->execute([
                    ':user_id' => $staffId,
                    ':event_type' => 'inventory.low_stock',
                    ':title' => $title,
                    ':message' => $message,
                    ':entity_type' => 'supply',
                    ':entity_id' => (string) $supplyId,
                ]);
            } catch (\Throwable $ignored) {
            }
        }
    }

    private function getStaffForAlerts(): array {
        $stmt = $this->db->query(
            "SELECT id FROM users WHERE LOWER(COALESCE(role, '')) IN ('owner','admin','manager') ORDER BY id ASC LIMIT 10"
        );
        return array_map(static fn($r) => (int) $r['id'], $stmt->fetchAll());
    }
}
