<?php
namespace App\Services;

use App\Core\Database;

class DashboardService {
    protected $db;
    protected SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    public function getAdminStats() {
        $stats = [
            'pending_orders' => 0,
            'active_jobs' => 0,
            'low_stock' => 0,
            'total_revenue' => 0,
            'supplies_count' => 0,
            'pending_bookings' => 0,
            'total_customers' => 0,
            'today_revenue' => 0,
            'pending_review_reports' => 0,
            'low_rated_products' => [],
            'top_rated_products' => [],
        ];

        try {
            // Supplies count
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM auto_supplies WHERE status='active'");
            $stats['supplies_count'] = $stmt->fetch()['count'] ?? 0;

            // Low stock
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM auto_supplies WHERE quantity <= min_stock AND status='active'");
            $stats['low_stock'] = $stmt->fetch()['count'] ?? 0;

            // Today's jobs
            $today = date('Y-m-d');
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM service_history WHERE DATE(service_date) = :today");
            $stmt->execute([':today' => $today]);
            $stats['active_jobs'] = $stmt->fetch()['count'] ?? 0;

            // Pending orders
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM orders WHERE LOWER(COALESCE(status, delivery_status, 'pending')) = 'pending'");
            $stats['pending_orders'] = $stmt->fetch()['count'] ?? 0;

            // Order revenue
            $stmt = $this->db->query("SELECT SUM(total_amount) as total FROM orders WHERE LOWER(COALESCE(status, 'pending')) IN ('completed', 'ready_for_pickup')");
            $order_revenue = $stmt->fetch()['total'] ?? 0;

            // Service revenue
            try {
                $stmt = $this->db->query("SELECT SUM(cost) as total FROM service_history");
                $service_revenue = $stmt->fetch()['total'] ?? 0;
            } catch (\Exception $e) {
                $service_revenue = 0;
            }

            $stats['total_revenue'] = $order_revenue + $service_revenue;

            // Pending bookings
            try {
                $stmt = $this->db->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'");
                $stats['pending_bookings'] = $stmt->fetch()['count'] ?? 0;
            } catch (\Exception $e) {
                $stats['pending_bookings'] = 0;
            }

            // Total customers
            $stmt = $this->db->query("SELECT COUNT(*) as count FROM customers WHERE status = 'active'");
            $stats['total_customers'] = $stmt->fetch()['count'] ?? 0;

            // Today's revenue
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE DATE(order_date) = :today AND LOWER(COALESCE(status, 'pending')) != 'cancelled'"
            );
            $stmt->execute([':today' => $today]);
            $stats['today_revenue'] = $stmt->fetch()['total'] ?? 0;

            if ($this->schema->tableExists('review_reports')) {
                $stmt = $this->db->query(
                    "SELECT COUNT(*) AS count
                     FROM review_reports
                     WHERE status IN ('open', 'under_review')"
                );
                $stats['pending_review_reports'] = (int) ($stmt->fetch()['count'] ?? 0);
            }

            if ($this->schema->hasColumn('auto_supplies', 'avg_rating') && $this->schema->hasColumn('auto_supplies', 'total_reviews')) {
                $scoreSelect = $this->schema->hasColumn('auto_supplies', 'dss_score')
                    ? 'COALESCE(dss_score, 0)'
                    : '0';
                $bandSelect = $this->schema->hasColumn('auto_supplies', 'dss_band')
                    ? "COALESCE(dss_band, 'neutral')"
                    : "'neutral'";

                $topStmt = $this->db->query(
                    "SELECT id,
                            part_name,
                            COALESCE(avg_rating, 0) AS avg_rating,
                            COALESCE(total_reviews, 0) AS total_reviews,
                            {$scoreSelect} AS dss_score,
                            {$bandSelect} AS dss_band
                     FROM auto_supplies
                     WHERE status = 'active'
                       AND COALESCE(total_reviews, 0) > 0
                     ORDER BY dss_score DESC, avg_rating DESC, total_reviews DESC
                     LIMIT 5"
                );
                $stats['top_rated_products'] = $topStmt->fetchAll();

                if ($this->schema->hasColumn('auto_supplies', 'low_rating_flag')) {
                    $lowStmt = $this->db->query(
                        "SELECT id,
                                part_name,
                                COALESCE(avg_rating, 0) AS avg_rating,
                                COALESCE(total_reviews, 0) AS total_reviews,
                                {$scoreSelect} AS dss_score,
                                {$bandSelect} AS dss_band
                         FROM auto_supplies
                         WHERE status = 'active'
                           AND low_rating_flag = 1
                         ORDER BY avg_rating ASC, total_reviews DESC
                         LIMIT 5"
                    );
                    $stats['low_rated_products'] = $lowStmt->fetchAll();
                } elseif ($this->schema->hasColumn('auto_supplies', 'dss_band')) {
                    $lowStmt = $this->db->query(
                        "SELECT id,
                                part_name,
                                COALESCE(avg_rating, 0) AS avg_rating,
                                COALESCE(total_reviews, 0) AS total_reviews,
                                {$scoreSelect} AS dss_score,
                                {$bandSelect} AS dss_band
                         FROM auto_supplies
                         WHERE status = 'active'
                           AND dss_band = 'low_performing'
                         ORDER BY dss_score ASC, avg_rating ASC
                         LIMIT 5"
                    );
                    $stats['low_rated_products'] = $lowStmt->fetchAll();
                } else {
                    $lowStmt = $this->db->query(
                        "SELECT id,
                                part_name,
                                COALESCE(avg_rating, 0) AS avg_rating,
                                COALESCE(total_reviews, 0) AS total_reviews,
                                {$scoreSelect} AS dss_score,
                                {$bandSelect} AS dss_band
                         FROM auto_supplies
                         WHERE status = 'active'
                           AND COALESCE(total_reviews, 0) >= 3
                           AND COALESCE(avg_rating, 0) < 3
                         ORDER BY avg_rating ASC, total_reviews DESC
                         LIMIT 5"
                    );
                    $stats['low_rated_products'] = $lowStmt->fetchAll();
                }
            }

        } catch (\PDOException $e) {
            error_log("Dashboard Stats Error: " . $e->getMessage());
        }

        return $stats;
    }

    /**
     * Get recent orders for dashboard.
     */
    public function getRecentOrders(int $limit = 5): array {
        try {
            $stmt = $this->db->prepare(
                'SELECT o.id, o.order_number, o.total_amount, o.status, o.order_date, c.customer_name
                 FROM orders o
                 LEFT JOIN customers c ON c.id = o.customer_id
                 ORDER BY o.id DESC LIMIT :limit'
            );
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Get recent bookings for dashboard.
     */
    public function getRecentBookings(int $limit = 5): array {
        try {
            $stmt = $this->db->prepare(
                'SELECT b.id, b.booking_date, b.booking_time, b.status, b.estimated_cost,
                        c.customer_name, asv.service_type, s.shop_name
                 FROM bookings b
                 LEFT JOIN customers c ON c.id = b.customer_id
                 LEFT JOIN auto_services asv ON asv.id = b.service_id
                 LEFT JOIN shops s ON s.id = b.shop_id
                 ORDER BY b.id DESC LIMIT :limit'
            );
            $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable $e) {
            return [];
        }
    }
}