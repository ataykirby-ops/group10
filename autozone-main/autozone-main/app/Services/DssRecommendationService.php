<?php
namespace App\Services;

use App\Core\Database;
use PDO;

/**
 * Decision Support System (DSS) service.
 * Generates smart recommendations, trend analysis, and actionable intelligence
 * based on cross-module data analysis.
 */
class DssRecommendationService {
    private PDO $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Generate all DSS recommendations for the admin dashboard.
     */
    public function getAllRecommendations(): array {
        return [
            'inventory' => $this->getInventoryRecommendations(),
            'services' => $this->getServiceDemandInsights(),
            'sales' => $this->getSalesTrends(),
            'customers' => $this->getCustomerInsights(),
            'product_reviews' => $this->getProductReviewInsights(),
            'workflow_health' => $this->getWorkflowHealth(),
            'generated_at' => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Product review intelligence for DSS pages and dashboard widgets.
     */
    public function getProductReviewInsights(int $limit = 10): array {
        $result = [
            'top_rated' => [],
            'low_performing' => [],
            'trusted' => [],
        ];

        $schema = new SchemaInspectorService();
        if (!$schema->tableExists('auto_supplies')
            || !$schema->hasColumn('auto_supplies', 'avg_rating')
            || !$schema->hasColumn('auto_supplies', 'total_reviews')) {
            return $result;
        }

        $limit = max(1, min($limit, 50));
        $scoreExpr = $schema->hasColumn('auto_supplies', 'dss_score') ? 'COALESCE(s.dss_score, 0)' : '0';
        $bandExpr = $schema->hasColumn('auto_supplies', 'dss_band') ? "COALESCE(s.dss_band, 'neutral')" : "'neutral'";

        $topStmt = $this->db->prepare(
            "SELECT s.id,
                    s.part_name,
                    COALESCE(s.avg_rating, 0) AS avg_rating,
                    COALESCE(s.total_reviews, 0) AS total_reviews,
                    {$scoreExpr} AS dss_score,
                    {$bandExpr} AS dss_band
             FROM auto_supplies s
             WHERE s.status = 'active'
               AND COALESCE(s.total_reviews, 0) > 0
             ORDER BY dss_score DESC, s.avg_rating DESC, s.total_reviews DESC
             LIMIT :limit"
        );
        $topStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $topStmt->execute();
        $result['top_rated'] = $topStmt->fetchAll();

        if ($schema->hasColumn('auto_supplies', 'low_rating_flag')) {
            $lowStmt = $this->db->prepare(
                "SELECT s.id,
                        s.part_name,
                        COALESCE(s.avg_rating, 0) AS avg_rating,
                        COALESCE(s.total_reviews, 0) AS total_reviews,
                        {$scoreExpr} AS dss_score,
                        {$bandExpr} AS dss_band
                 FROM auto_supplies s
                 WHERE s.status = 'active'
                   AND s.low_rating_flag = 1
                 ORDER BY s.avg_rating ASC, s.total_reviews DESC
                 LIMIT :limit"
            );
            $lowStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $lowStmt->execute();
            $result['low_performing'] = $lowStmt->fetchAll();
        } else {
            $lowStmt = $this->db->prepare(
                "SELECT s.id,
                        s.part_name,
                        COALESCE(s.avg_rating, 0) AS avg_rating,
                        COALESCE(s.total_reviews, 0) AS total_reviews,
                        {$scoreExpr} AS dss_score,
                        {$bandExpr} AS dss_band
                 FROM auto_supplies s
                 WHERE s.status = 'active'
                   AND COALESCE(s.total_reviews, 0) >= 3
                   AND COALESCE(s.avg_rating, 0) < 3
                 ORDER BY s.avg_rating ASC, s.total_reviews DESC
                 LIMIT :limit"
            );
            $lowStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $lowStmt->execute();
            $result['low_performing'] = $lowStmt->fetchAll();
        }

        $trustedStmt = $this->db->prepare(
            "SELECT s.id,
                    s.part_name,
                    COALESCE(s.avg_rating, 0) AS avg_rating,
                    COALESCE(s.total_reviews, 0) AS total_reviews,
                    {$scoreExpr} AS dss_score,
                    {$bandExpr} AS dss_band
             FROM auto_supplies s
             WHERE s.status = 'active'
               AND COALESCE(s.total_reviews, 0) >= 3
               AND COALESCE(s.avg_rating, 0) >= 4.2
             ORDER BY s.avg_rating DESC, s.total_reviews DESC
             LIMIT :limit"
        );
        $trustedStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $trustedStmt->execute();
        $result['trusted'] = $trustedStmt->fetchAll();

        return $result;
    }

    /**
     * Inventory intelligence: restock alerts, slow movers, fast movers.
     */
    public function getInventoryRecommendations(): array {
        $results = [
            'restock_needed' => [],
            'fast_movers' => [],
            'slow_movers' => [],
        ];

        // Items that need restocking
        $stmt = $this->db->query(
            'SELECT s.id, s.part_name, s.category, s.quantity, s.min_stock, s.unit_price,
                    sup.supplier_name,
                    COALESCE(s.max_stock, s.min_stock * 3) AS target_stock
             FROM auto_supplies s
             LEFT JOIN suppliers sup ON sup.id = s.supplier_id
             WHERE s.status = "active" AND s.quantity <= s.min_stock
             ORDER BY (s.min_stock - s.quantity) DESC
             LIMIT 15'
        );
        foreach ($stmt->fetchAll() as $row) {
            $row['recommendation'] = 'Restock ' . $row['part_name'] . ' — currently ' . $row['quantity'] . ' units (min: ' . $row['min_stock'] . ')';
            $row['urgency'] = (int) $row['quantity'] <= 0 ? 'critical' : 'high';
            $results['restock_needed'][] = $row;
        }

        // Fast movers: most ordered in last 30 days
        $stmt = $this->db->query(
            'SELECT s.id, s.part_name, s.category, s.quantity AS current_stock,
                    SUM(oi.quantity) AS units_sold_30d,
                    COUNT(DISTINCT oi.order_id) AS order_count_30d
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id AND o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             JOIN auto_supplies s ON s.id = oi.supply_id
             WHERE s.status = "active"
             GROUP BY s.id
             ORDER BY units_sold_30d DESC
             LIMIT 10'
        );
        $results['fast_movers'] = $stmt->fetchAll();

        // Slow movers: in stock but no orders in 60 days
        $stmt = $this->db->query(
            'SELECT s.id, s.part_name, s.category, s.quantity, s.unit_price,
                    (s.quantity * s.unit_price) AS tied_up_capital
             FROM auto_supplies s
             WHERE s.status = "active" AND s.quantity > 0
               AND s.id NOT IN (
                   SELECT DISTINCT oi.supply_id FROM order_items oi
                   JOIN orders o ON o.id = oi.order_id
                   WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 60 DAY)
               )
             ORDER BY tied_up_capital DESC
             LIMIT 10'
        );
        $results['slow_movers'] = $stmt->fetchAll();

        return $results;
    }

    /**
     * Service demand analysis.
     */
    public function getServiceDemandInsights(): array {
        $results = [
            'high_demand' => [],
            'trending_up' => [],
            'capacity_warnings' => [],
        ];

        // Most booked services in last 30 days
        try {
            $stmt = $this->db->query(
                'SELECT asv.id, asv.service_type, asv.price, asv.duration_minutes,
                        COUNT(b.id) AS booking_count_30d,
                        SUM(CASE WHEN b.status = "completed" THEN 1 ELSE 0 END) AS completed_count
                 FROM bookings b
                 JOIN auto_services asv ON asv.id = b.service_id
                 WHERE b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 GROUP BY asv.id
                 ORDER BY booking_count_30d DESC
                 LIMIT 10'
            );
            foreach ($stmt->fetchAll() as $row) {
                $row['recommendation'] = $row['service_type'] . ' is in high demand (' . $row['booking_count_30d'] . ' bookings this month)';
                $results['high_demand'][] = $row;
            }
        } catch (\Throwable $ignored) {
        }

        // Services with increasing demand (compare current 15 days vs previous 15 days)
        try {
            $stmt = $this->db->query(
                'SELECT asv.service_type,
                        SUM(CASE WHEN b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 15 DAY) THEN 1 ELSE 0 END) AS recent_count,
                        SUM(CASE WHEN b.booking_date < DATE_SUB(CURDATE(), INTERVAL 15 DAY) AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) AS previous_count
                 FROM bookings b
                 JOIN auto_services asv ON asv.id = b.service_id
                 WHERE b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 GROUP BY asv.service_type
                 HAVING recent_count > previous_count AND recent_count >= 2'
            );
            foreach ($stmt->fetchAll() as $row) {
                $growth = $row['previous_count'] > 0 ? round((($row['recent_count'] - $row['previous_count']) / $row['previous_count']) * 100) : 100;
                $row['growth_pct'] = $growth;
                $row['recommendation'] = $row['service_type'] . ' demand is trending up (+' . $growth . '%)';
                $results['trending_up'][] = $row;
            }
        } catch (\Throwable $ignored) {
        }

        return $results;
    }

    /**
     * Sales trend analysis.
     */
    public function getSalesTrends(): array {
        $results = [
            'daily_revenue' => [],
            'top_products' => [],
            'monthly_summary' => [],
        ];

        // Daily revenue for last 14 days
        $stmt = $this->db->query(
            'SELECT DATE(order_date) AS day, COUNT(*) AS order_count, SUM(total_amount) AS revenue
             FROM orders
             WHERE order_date >= DATE_SUB(NOW(), INTERVAL 14 DAY) AND LOWER(COALESCE(status, "pending")) != "cancelled"
             GROUP BY DATE(order_date)
             ORDER BY day DESC'
        );
        $results['daily_revenue'] = $stmt->fetchAll();

        // Top products by revenue
        $stmt = $this->db->query(
            'SELECT s.part_name, s.category, SUM(oi.quantity) AS total_qty, SUM(oi.subtotal) AS total_revenue
             FROM order_items oi
             JOIN auto_supplies s ON s.id = oi.supply_id
             JOIN orders o ON o.id = oi.order_id
             WHERE o.order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY s.id
             ORDER BY total_revenue DESC
             LIMIT 10'
        );
        $results['top_products'] = $stmt->fetchAll();

        return $results;
    }

    /**
     * Customer behavior insights.
     */
    public function getCustomerInsights(): array {
        $results = [
            'total_customers' => 0,
            'active_30d' => 0,
            'top_spenders' => [],
            'repeat_rate' => 0.0,
        ];

        $stmt = $this->db->query('SELECT COUNT(*) AS c FROM customers WHERE status = "active"');
        $results['total_customers'] = (int) $stmt->fetch()['c'];

        $stmt = $this->db->query(
            'SELECT COUNT(DISTINCT customer_id) AS c FROM orders WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)'
        );
        $results['active_30d'] = (int) $stmt->fetch()['c'];

        $stmt = $this->db->query(
            'SELECT c.id, c.customer_name, c.email, c.total_orders, c.total_spent
             FROM customers c
             WHERE c.status = "active"
             ORDER BY c.total_spent DESC
             LIMIT 10'
        );
        $results['top_spenders'] = $stmt->fetchAll();

        // Repeat customer rate
        $stmt = $this->db->query(
            'SELECT COUNT(*) AS c FROM (
                SELECT customer_id FROM orders GROUP BY customer_id HAVING COUNT(*) > 1
             ) repeat_customers'
        );
        $repeat = (int) $stmt->fetch()['c'];
        if ($results['total_customers'] > 0) {
            $results['repeat_rate'] = round(($repeat / $results['total_customers']) * 100, 1);
        }

        return $results;
    }

    /**
     * Overall workflow health score.
     */
    public function getWorkflowHealth(): array {
        $health = [
            'score' => 0.0,
            'grade' => 'N/A',
            'indicators' => [],
        ];

        $indicators = [];

        // Order fulfillment rate
        $stmt = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN LOWER(COALESCE(status, "pending")) = "completed" THEN 1 ELSE 0 END) AS completed
             FROM orders WHERE order_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)'
        );
        $row = $stmt->fetch();
        $orderRate = $row['total'] > 0 ? round(($row['completed'] / $row['total']) * 100, 1) : 100;
        $indicators['order_fulfillment_rate'] = $orderRate;

        // Booking completion rate
        try {
            $stmt = $this->db->query(
                'SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed
                 FROM bookings WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)'
            );
            $row = $stmt->fetch();
            $bookingRate = $row['total'] > 0 ? round(($row['completed'] / $row['total']) * 100, 1) : 100;
        } catch (\Throwable $ignored) {
            $bookingRate = 100;
        }
        $indicators['booking_completion_rate'] = $bookingRate;

        // Inventory health (% of items above min stock)
        $stmt = $this->db->query(
            'SELECT COUNT(*) AS total, SUM(CASE WHEN quantity > min_stock THEN 1 ELSE 0 END) AS healthy
             FROM auto_supplies WHERE status = "active"'
        );
        $row = $stmt->fetch();
        $invHealth = $row['total'] > 0 ? round(($row['healthy'] / $row['total']) * 100, 1) : 100;
        $indicators['inventory_health'] = $invHealth;

        // Pending work items penalty
        try {
            $stmt = $this->db->query('SELECT COUNT(*) AS c FROM hr_work_items WHERE LOWER(status) IN ("queued")');
            $queuedWork = (int) $stmt->fetch()['c'];
        } catch (\Throwable $ignored) {
            $queuedWork = 0;
        }
        $indicators['pending_work_items'] = $queuedWork;

        // Calculate composite score
        $avgRate = ($orderRate + $bookingRate + $invHealth) / 3;
        $penalty = min(20, $queuedWork * 2);
        $score = max(0, round($avgRate - $penalty, 1));

        $health['score'] = $score;
        $health['indicators'] = $indicators;
        $health['grade'] = $score >= 90 ? 'A' : ($score >= 75 ? 'B' : ($score >= 60 ? 'C' : ($score >= 40 ? 'D' : 'F')));

        return $health;
    }

    /**
     * Smart actionable suggestions for the dashboard.
     */
    public function getActionableSuggestions(int $limit = 8): array {
        $suggestions = [];
        $schema = new SchemaInspectorService();

        // Low stock items
        $stmt = $this->db->query(
            'SELECT part_name, quantity, min_stock FROM auto_supplies
             WHERE status = "active" AND quantity <= min_stock
             ORDER BY (min_stock - quantity) DESC LIMIT 3'
        );
        foreach ($stmt->fetchAll() as $item) {
            $suggestions[] = [
                'type' => 'restock',
                'severity' => (int) $item['quantity'] <= 0 ? 'critical' : 'warning',
                'message' => 'Restock "' . $item['part_name'] . '" — only ' . $item['quantity'] . ' left (min: ' . $item['min_stock'] . ')',
                'action_url' => 'modules/supplies/supplies.php',
            ];
        }

        // Pending orders
        $stmt = $this->db->query(
            'SELECT COUNT(*) AS c FROM orders WHERE LOWER(COALESCE(status, "pending")) = "pending"'
        );
        $pendingOrders = (int) $stmt->fetch()['c'];
        if ($pendingOrders > 0) {
            $suggestions[] = [
                'type' => 'orders',
                'severity' => $pendingOrders > 5 ? 'critical' : 'warning',
                'message' => $pendingOrders . ' order(s) pending confirmation — review and process them.',
                'action_url' => 'modules/orders/orders.php',
            ];
        }

        // Pending bookings
        try {
            $stmt = $this->db->query(
                'SELECT COUNT(*) AS c FROM bookings WHERE status = "pending"'
            );
            $pendingBookings = (int) $stmt->fetch()['c'];
            if ($pendingBookings > 0) {
                $suggestions[] = [
                    'type' => 'bookings',
                    'severity' => 'info',
                    'message' => $pendingBookings . ' booking(s) awaiting approval — schedule them.',
                    'action_url' => 'modules/service_history/service_history.php',
                ];
            }
        } catch (\Throwable $ignored) {
        }

        // Low-rated product alerts from review DSS columns
        if ($schema->tableExists('auto_supplies')
            && $schema->hasColumn('auto_supplies', 'avg_rating')
            && $schema->hasColumn('auto_supplies', 'total_reviews')) {
            try {
                if ($schema->hasColumn('auto_supplies', 'low_rating_flag')) {
                    $stmt = $this->db->query(
                        'SELECT part_name, avg_rating, total_reviews
                         FROM auto_supplies
                         WHERE status = "active" AND low_rating_flag = 1
                         ORDER BY avg_rating ASC, total_reviews DESC
                         LIMIT 2'
                    );
                } else {
                    $stmt = $this->db->query(
                        'SELECT part_name, avg_rating, total_reviews
                         FROM auto_supplies
                         WHERE status = "active"
                           AND COALESCE(total_reviews, 0) >= 5
                           AND COALESCE(avg_rating, 0) < 3
                         ORDER BY avg_rating ASC, total_reviews DESC
                         LIMIT 2'
                    );
                }

                foreach ($stmt->fetchAll() as $product) {
                    $suggestions[] = [
                        'type' => 'product_quality',
                        'severity' => 'warning',
                        'message' => '"' . $product['part_name'] . '" has low ratings (' . round((float) $product['avg_rating'], 1) . '/5 from ' . (int) $product['total_reviews'] . ' review(s)).',
                        'action_url' => 'admin/reviews/moderation',
                    ];
                }
            } catch (\Throwable $ignored) {
            }
        }

        // High demand services suggestion
        try {
            $stmt = $this->db->query(
                'SELECT asv.service_type, COUNT(b.id) AS cnt
                 FROM bookings b
                 JOIN auto_services asv ON asv.id = b.service_id
                 WHERE b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 14 DAY)
                 GROUP BY asv.service_type
                 HAVING cnt >= 5
                 ORDER BY cnt DESC LIMIT 2'
            );
            foreach ($stmt->fetchAll() as $svc) {
                $suggestions[] = [
                    'type' => 'insight',
                    'severity' => 'info',
                    'message' => '"' . $svc['service_type'] . '" is in high demand (' . $svc['cnt'] . ' bookings in 2 weeks). Consider adding more capacity.',
                    'action_url' => 'modules/services/services.php',
                ];
            }
        } catch (\Throwable $ignored) {
        }

        return array_slice($suggestions, 0, $limit);
    }
}
