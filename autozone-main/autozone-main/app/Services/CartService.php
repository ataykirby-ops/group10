<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class CartService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<string, mixed>
     */
    public function addItem(int $customerId, int $productId, int $quantity, string $idempotencyKey = ''): array {
        if ($customerId <= 0 || $productId <= 0 || $quantity <= 0) {
            throw new \InvalidArgumentException('customer_id, product_id, and quantity are required');
        }

        if ($idempotencyKey !== '' && $this->isDuplicateAction($customerId, $idempotencyKey)) {
            return ['status' => 'duplicate_ignored'];
        }

        $this->db->beginTransaction();
        try {
            $productStmt = $this->db->prepare(
                'SELECT id, quantity, unit_price, status
                 FROM auto_supplies
                 WHERE id = :id
                 LIMIT 1
                 FOR UPDATE'
            );
            $productStmt->execute([':id' => $productId]);
            $product = $productStmt->fetch();

            if (!$product || strtolower((string) ($product['status'] ?? '')) !== 'active') {
                throw new \RuntimeException('Product is not available');
            }

            $availableStock = (int) ($product['quantity'] ?? 0);
            if ($availableStock <= 0) {
                throw new \RuntimeException('Product is out of stock');
            }

            $quantity = min($quantity, $availableStock);

            $existingStmt = $this->db->prepare('SELECT id, quantity FROM shopping_cart WHERE customer_id = :customer_id AND product_id = :product_id LIMIT 1');
            $existingStmt->execute([
                ':customer_id' => $customerId,
                ':product_id' => $productId,
            ]);

            $existing = $existingStmt->fetch();
            if ($existing) {
                $newQty = (int) $existing['quantity'] + $quantity;
                $newQty = min($newQty, $availableStock);

                $updateStmt = $this->db->prepare('UPDATE shopping_cart SET quantity = :quantity, unit_price = :unit_price WHERE id = :id');
                $updateStmt->execute([
                    ':quantity' => $newQty,
                    ':unit_price' => $product['unit_price'],
                    ':id' => $existing['id'],
                ]);
            } else {
                $insertStmt = $this->db->prepare(
                    'INSERT INTO shopping_cart (customer_id, product_id, quantity, unit_price)
                     VALUES (:customer_id, :product_id, :quantity, :unit_price)'
                );
                $insertStmt->execute([
                    ':customer_id' => $customerId,
                    ':product_id' => $productId,
                    ':quantity' => $quantity,
                    ':unit_price' => $product['unit_price'],
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'status' => 'added',
            'product_id' => $productId,
            'quantity_added' => $quantity,
        ];
    }

    public function removeItem(int $customerId, int $productId): bool {
        $stmt = $this->db->prepare('DELETE FROM shopping_cart WHERE customer_id = :customer_id AND product_id = :product_id');
        $stmt->execute([
            ':customer_id' => $customerId,
            ':product_id' => $productId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listItems(int $customerId): array {
        $imageColumn = $this->schema->firstExistingColumn('auto_supplies', [
            'image_url',
            'photo_url',
            'thumbnail_url',
            'image_path',
        ]);

        $imageSelect = $imageColumn ? 's.' . $imageColumn . ' AS image_url' : 'NULL AS image_url';

        $sql = "
            SELECT
                c.product_id,
                c.quantity,
                c.unit_price,
                s.part_name,
                s.category,
                $imageSelect
            FROM shopping_cart c
            JOIN auto_supplies s ON s.id = c.product_id
            WHERE c.customer_id = :customer_id
            ORDER BY c.product_id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':customer_id' => $customerId]);
        return $stmt->fetchAll();
    }

    private function isDuplicateAction(int $customerId, string $idempotencyKey): bool {
        if (!isset($_SESSION['cart_action_fingerprint'])) {
            $_SESSION['cart_action_fingerprint'] = [];
        }

        $bucketKey = $customerId . ':' . hash('sha256', $idempotencyKey);
        $now = time();

        foreach ($_SESSION['cart_action_fingerprint'] as $key => $timestamp) {
            if (!is_int($timestamp) || ($now - $timestamp) > 120) {
                unset($_SESSION['cart_action_fingerprint'][$key]);
            }
        }

        if (isset($_SESSION['cart_action_fingerprint'][$bucketKey])) {
            return true;
        }

        $_SESSION['cart_action_fingerprint'][$bucketKey] = $now;
        return false;
    }
}
