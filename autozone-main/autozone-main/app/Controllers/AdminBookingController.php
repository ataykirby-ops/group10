<?php
namespace App\Controllers;

use App\Core\Database;
use PDO;

class AdminBookingController {

    public function index() {
        if (!isset($_SESSION['user_id'])) {
            header('Location: ' . base_url('index.php'));
            exit();
        }

        require_once __DIR__ . '/../../includes/rbac.php';
        require_page_permission_key('services.view');

        $db = Database::getConnection();

        // Filters
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $search = trim((string) ($_GET['search'] ?? ''));

        $where = [];
        $params = [];

        if ($statusFilter !== '') {
            $where[] = 'b.status = :status';
            $params[':status'] = $statusFilter;
        }

        if ($search !== '') {
            $where[] = '(c.customer_name LIKE :customer_search OR sh.shop_name LIKE :shop_search)';
            $params[':customer_search'] = '%' . $search . '%';
            $params[':shop_search'] = '%' . $search . '%';
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT b.*, c.customer_name, sh.shop_name,
                       COALESCE(s.service_type, 'N/A') AS service_type,
                       COALESCE(s.price, b.estimated_cost, 0) AS price
                FROM bookings b
                LEFT JOIN customers c ON b.customer_id = c.id
                LEFT JOIN shops sh ON b.shop_id = sh.id
                LEFT JOIN auto_services s ON b.service_id = s.id
                {$whereClause}
                ORDER BY b.created_at DESC
                LIMIT 200";

        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->execute();
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Status counts for filter tabs
        $countStmt = $db->query("SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status");
        $statusCounts = [];
        foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $statusCounts[$row['status']] = (int) $row['cnt'];
        }

        $page_title = 'Bookings Management - Cavite Auto Supplies & Services';

        require __DIR__ . '/../../views/admin/bookings.php';
    }
}
