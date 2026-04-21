<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Services\SchemaInspectorService;

class SearchController extends BaseApiController {

    public function search() {
        if (!isset($_SESSION['user_id']) && !isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $search_query = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
        $search_type = filter_input(INPUT_GET, 'type', FILTER_SANITIZE_SPECIAL_CHARS) ?? 'all';
        $allowedTypes = ['all', 'supplies', 'services', 'shops'];
        if (!in_array($search_type, $allowedTypes, true)) {
            $search_type = 'all';
        }

        $results = [
            'supplies' => [],
            'services' => [],
            'shops' => []
        ];

        if (strlen($search_query) < 2) {
            $this->jsonResponse(['results' => $results, 'message' => 'Search query must be at least 2 characters']);
        }

        $db = Database::getConnection();
        $schema = new SchemaInspectorService();
        $searchTerm = '%' . $search_query . '%';
        $supplyImageColumn = $schema->firstExistingColumn('auto_supplies', ['image_url', 'photo_url', 'thumbnail_url', 'image_path']);
        $shopImageColumn = $schema->firstExistingColumn('shops', ['image_url', 'logo_url', 'photo_url', 'thumbnail_url', 'shop_logo']);
        $supplyImageSelect = $supplyImageColumn ? ($supplyImageColumn . ' AS image_url') : 'NULL AS image_url';
        $shopImageSelect = $shopImageColumn ? ($shopImageColumn . ' AS image_url') : 'NULL AS image_url';
        $fallbackSupplyImage = $this->assetUrl('images/placeholders/supply.svg');
        $fallbackShopImage = $this->assetUrl('images/placeholders/shop.svg');

        try {
            if ($search_type === 'all' || $search_type === 'supplies') {
                $stmt = $db->prepare("SELECT id, part_name, quantity, min_stock, unit_price, category, $supplyImageSelect FROM auto_supplies WHERE (part_name LIKE :q1 OR category LIKE :q2 OR sku LIKE :q3) AND status = 'active' LIMIT 5");
                $stmt->execute([':q1' => $searchTerm, ':q2' => $searchTerm, ':q3' => $searchTerm]);
                $results['supplies'] = array_map(static function ($row) use ($fallbackSupplyImage) {
                    $row['has_fallback_image'] = empty($row['image_url']);
                    if ($row['has_fallback_image']) {
                        $row['image_url'] = $fallbackSupplyImage;
                    }

                    return $row;
                }, $stmt->fetchAll());
            }

            if ($search_type === 'all' || $search_type === 'services') {
                $stmt = $db->prepare("SELECT id, service_type, price, duration_minutes FROM auto_services WHERE (service_type LIKE :q1 OR description LIKE :q2) AND status = 'available' LIMIT 5");
                $stmt->execute([':q1' => $searchTerm, ':q2' => $searchTerm]);
                $results['services'] = $stmt->fetchAll();
            }

            if ($search_type === 'all' || $search_type === 'shops') {
                $stmt = $db->prepare("SELECT id, shop_name, city, province, $shopImageSelect FROM shops WHERE (shop_name LIKE :q1 OR city LIKE :q2 OR address LIKE :q3) AND status = 'active' LIMIT 5");
                $stmt->execute([':q1' => $searchTerm, ':q2' => $searchTerm, ':q3' => $searchTerm]);
                $results['shops'] = array_map(static function ($row) use ($fallbackShopImage) {
                    $row['has_fallback_image'] = empty($row['image_url']);
                    if ($row['has_fallback_image']) {
                        $row['image_url'] = $fallbackShopImage;
                    }

                    return $row;
                }, $stmt->fetchAll());
            }

            $this->jsonResponse(['results' => $results]);
        } catch (\PDOException $e) {
            $this->jsonError('Database error', 500);
        }
    }

    public function searchShops() {
        if (!isset($_SESSION['user_id']) && !isset($_SESSION['customer_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $search = filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS) ?? '';
        $db = Database::getConnection();
        $schema = new SchemaInspectorService();
        $searchTerm = '%' . $search . '%';
        $shopImageColumn = $schema->firstExistingColumn('shops', ['image_url', 'logo_url', 'photo_url', 'thumbnail_url', 'shop_logo']);
        $shopImageSelect = $shopImageColumn ? ($shopImageColumn . ' AS image_url') : 'NULL AS image_url';
        $fallbackShopImage = $this->assetUrl('images/placeholders/shop.svg');

        try {
            $stmt = $db->prepare("SELECT id, shop_name, city, address, operating_hours, $shopImageSelect FROM shops WHERE (shop_name LIKE :q1 OR city LIKE :q2) AND status = 'active' ORDER BY shop_name ASC LIMIT 20");
            $stmt->execute([':q1' => $searchTerm, ':q2' => $searchTerm]);
            $shops = array_map(static function ($row) use ($fallbackShopImage) {
                $row['has_fallback_image'] = empty($row['image_url']);
                if ($row['has_fallback_image']) {
                    $row['image_url'] = $fallbackShopImage;
                }

                return $row;
            }, $stmt->fetchAll());

            $this->jsonResponse($shops);
        } catch (\PDOException $e) {
            $this->jsonError('Database error', 500);
        }
    }
}
