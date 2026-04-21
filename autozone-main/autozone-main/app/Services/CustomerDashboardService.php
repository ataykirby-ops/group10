<?php
namespace App\Services;

use App\Core\Database;

class CustomerDashboardService {
    protected $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getCustomerStats($customerId) {
        $stats = [
            'total_orders' => 0,
            'total_spent' => 0,
            'active_bookings' => 0,
            'completed_services' => 0,
        ];

        $stmt = $this->db->prepare("SELECT COUNT(*) as total_orders, COALESCE(SUM(total_amount), 0) as total_spent FROM orders WHERE customer_id = :id");
        $stmt->execute([':id' => $customerId]);
        $orderStats = $stmt->fetch();
        $stats['total_orders'] = (int) ($orderStats['total_orders'] ?? 0);
        $stats['total_spent'] = (float) ($orderStats['total_spent'] ?? 0);

        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) as c FROM bookings WHERE customer_id = :id AND status IN ('pending','approved','scheduled','in_progress')"
            );
            $stmt->execute([':id' => $customerId]);
            $stats['active_bookings'] = (int) ($stmt->fetch()['c'] ?? 0);
        } catch (\Throwable $e) {
            $stats['active_bookings'] = 0;
        }

        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) as c FROM bookings WHERE customer_id = :id AND status = 'completed'"
            );
            $stmt->execute([':id' => $customerId]);
            $stats['completed_services'] = (int) ($stmt->fetch()['c'] ?? 0);
        } catch (\Throwable $e) {
            $stats['completed_services'] = 0;
        }

        return $stats;
    }

    public function getRecentOrders($customerId, $limit = 5) {
        $stmt = $this->db->prepare("
            SELECT o.*, COUNT(oi.id) as item_count 
            FROM orders o 
            LEFT JOIN order_items oi ON o.id = oi.order_id 
            WHERE o.customer_id = :id 
            GROUP BY o.id 
            ORDER BY o.order_date DESC 
            LIMIT :limit
        ");
        $stmt->bindValue(':id', $customerId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }

    /**
     * Get recent bookings for customer dashboard.
     */
    public function getRecentBookings(int $customerId, int $limit = 5): array {
        try {
            $stmt = $this->db->prepare(
                'SELECT b.*, asv.service_type, asv.price, s.shop_name
                 FROM bookings b
                 LEFT JOIN auto_services asv ON asv.id = b.service_id
                 LEFT JOIN shops s ON s.id = b.shop_id
                 WHERE b.customer_id = :id
                 ORDER BY b.id DESC LIMIT :limit'
            );
            $stmt->bindValue(':id', $customerId, \PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get notifications for customer.
     */
    public function getNotifications(int $customerId, int $limit = 10): array {
        try {
            $stmt = $this->db->prepare(
                'SELECT id, event_type, title, message, is_read, created_at
                 FROM app_notifications
                 WHERE recipient_customer_id = :id
                 ORDER BY id DESC LIMIT :limit'
            );
            $stmt->bindValue(':id', $customerId, \PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }
}