<?php
namespace App\Controllers;

use App\Core\Database;
use PDO;

class HomeController {
    private ?PDO $db;

    /**
     * @var array<string, array<string, bool>>
     */
    private array $columnCache = [];

    public function __construct() {
        try {
            $this->db = Database::getConnection();
        } catch (\Throwable $e) {
            $this->db = null;
        }
    }

    public function landing() {
        $featuredShops = $this->fetchShops(6);
        $featuredServices = $this->fetchServices(6);
        $featuredProducts = $this->fetchProducts(8);

        $isCustomerLoggedIn = isset($_SESSION['customer_id']);
        $isStaffLoggedIn = isset($_SESSION['user_id']);
        $page_title = 'Cavite Auto Supplies & Services';

        require __DIR__ . '/../../views/public/landing.php';
    }

    public function test() {
        echo "<h1>MVC Routing Works!</h1>";
        try {
            if ($this->db) {
                echo "<p>Database connection via Core namespace successful.</p>";
            }
        } catch (\Exception $e) {
            echo "<p>Failure to connect: " . $e->getMessage() . "</p>";
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchShops(int $limit): array {
        if ($this->db === null || !$this->tableExists('shops')) {
            return [];
        }

        $imageExpr = $this->resolveImageExpression('shops', ['image_url', 'shop_image', 'logo']);
        $where = $this->hasColumn('shops', 'status') ? 'WHERE status = "active"' : '';

        $sql = 'SELECT id, shop_name, location, city, phone, COALESCE(avg_service_price, 0) AS avg_service_price, '
            . $imageExpr
            . ' FROM shops '
            . $where
            . ' ORDER BY id DESC LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', max(1, min($limit, 20)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchServices(int $limit): array {
        if ($this->db === null || !$this->tableExists('auto_services')) {
            return [];
        }

        $categoryColumn = $this->hasColumn('auto_services', 'category') ? 'category' : 'service_type';
        $where = $this->hasColumn('auto_services', 'status')
            ? 'WHERE status IN ("available", "active")'
            : '';
        $imageExpr = $this->resolveImageExpression('auto_services', ['image_url', 'image_path', 'service_image']);

        $sql = 'SELECT id, service_type, ' . $categoryColumn . ' AS category, COALESCE(price, 0) AS price, '
            . 'COALESCE(estimated_duration, duration_minutes, 0) AS duration_minutes, '
            . $imageExpr
            . ' FROM auto_services '
            . $where
            . ' ORDER BY id DESC LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', max(1, min($limit, 20)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchProducts(int $limit): array {
        if ($this->db === null || !$this->tableExists('auto_supplies')) {
            return [];
        }

        $where = $this->hasColumn('auto_supplies', 'status')
            ? 'WHERE status IN ("active", "available")'
            : '';
        $imageExpr = $this->resolveImageExpression('auto_supplies', ['image_url', 'image_path', 'product_image']);

        $sql = 'SELECT id, part_name, category, COALESCE(unit_price, 0) AS unit_price, COALESCE(quantity, 0) AS quantity, '
            . $imageExpr
            . ' FROM auto_supplies '
            . $where
            . ' ORDER BY id DESC LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', max(1, min($limit, 24)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function resolveImageExpression(string $table, array $candidateColumns): string {
        foreach ($candidateColumns as $column) {
            if ($this->hasColumn($table, $column)) {
                return $column . ' AS image';
            }
        }

        return 'NULL AS image';
    }

    private function tableExists(string $table): bool {
        if ($this->db === null) {
            return false;
        }

        try {
            $stmt = $this->db->prepare(
                'SELECT 1 FROM information_schema.TABLES '
                . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name LIMIT 1'
            );
            $stmt->execute([':table_name' => $table]);
            return (bool) $stmt->fetchColumn();
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function hasColumn(string $table, string $column): bool {
        if ($this->db === null) {
            return false;
        }

        if (!isset($this->columnCache[$table])) {
            $this->columnCache[$table] = [];
            try {
                $stmt = $this->db->query('SHOW COLUMNS FROM ' . $table);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $name = (string) ($row['Field'] ?? '');
                    if ($name !== '') {
                        $this->columnCache[$table][$name] = true;
                    }
                }
            } catch (\Throwable $e) {
                $this->columnCache[$table] = [];
            }
        }

        return isset($this->columnCache[$table][$column]);
    }
}