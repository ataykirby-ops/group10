<?php

class ProductModel
{
    private $conn;

    public function __construct($conn = null)
    {
        if ($conn === null) {
            global $conn;
        }

        if (!($conn instanceof mysqli)) {
            throw new RuntimeException('ProductModel requires a valid mysqli connection.');
        }

        $this->conn = $conn;
    }

    /**
     * Get all active products
     */
    public function getAll()
    {
        // If a shop_supplies mapping table exists, return aggregated shop names per supply.
        $hasTable = false;
        $tblRes = $this->conn->query("SHOW TABLES LIKE 'shop_supplies'");
        if ($tblRes && $tblRes->num_rows > 0) {
            $hasTable = true;
        }

        if ($hasTable) {
            $sql = "
                SELECT s.*, COALESCE(GROUP_CONCAT(DISTINCT sh.shop_name SEPARATOR ', '), '') AS shops
                FROM auto_supplies s
                LEFT JOIN shop_supplies ss ON ss.supply_id = s.id AND (ss.is_available IS NULL OR ss.is_available = 1)
                LEFT JOIN shops sh ON sh.id = ss.shop_id
                WHERE s.status = 'active'
                GROUP BY s.id
                ORDER BY s.id DESC
            ";
            $stmt = $this->conn->prepare($sql);
        } else {
            // No mapping table — return supplies with an empty shops field for backward compatibility.
            $stmt = $this->conn->prepare("SELECT s.*, '' AS shops FROM auto_supplies s WHERE s.status = 'active' ORDER BY s.id DESC");
        }

        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Get low stock products
     */
    public function getLowStock()
    {
        $stmt = $this->conn->prepare("
            SELECT * FROM auto_supplies 
            WHERE quantity <= min_stock 
            AND status = 'active' 
            ORDER BY quantity ASC
        ");
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Create a new product
     */
    public function create($data)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO auto_supplies (part_name, description, category, unit_price, quantity, min_stock, supplier_id) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");

        $supplierId = !empty($data['supplier_id']) ? intval($data['supplier_id']) : null;
        $stmt->bind_param(
            "sssdiis",
            $data['part_name'],
            $data['description'],
            $data['category'],
            $data['unit_price'],
            $data['quantity'],
            $data['min_stock'],
            $supplierId
        );

        // Detect if `image_path` column exists so we can optionally insert it
        $hasImage = false;
        $colRes = $this->conn->query("SHOW COLUMNS FROM auto_supplies LIKE 'image_path'");
        if ($colRes && $colRes->num_rows > 0) {
            $hasImage = true;
        }

        if ($hasImage) {
            $stmt = $this->conn->prepare(
                "INSERT INTO auto_supplies (part_name, description, category, unit_price, quantity, min_stock, supplier_id, image_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            $supplierId = !empty($data['supplier_id']) ? intval($data['supplier_id']) : null;
            $imagePath = !empty($data['image_path']) ? $data['image_path'] : null;
            $stmt->bind_param(
                "sssdiiss",
                $data['part_name'],
                $data['description'],
                $data['category'],
                $data['unit_price'],
                $data['quantity'],
                $data['min_stock'],
                $supplierId,
                $imagePath
            );
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO auto_supplies (part_name, description, category, unit_price, quantity, min_stock, supplier_id) VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $supplierId = !empty($data['supplier_id']) ? intval($data['supplier_id']) : null;
            $stmt->bind_param(
                "sssdiis",
                $data['part_name'],
                $data['description'],
                $data['category'],
                $data['unit_price'],
                $data['quantity'],
                $data['min_stock'],
                $supplierId
            );
        }

        if ($stmt->execute()) {
            return $stmt->insert_id;
        }
        return false;
    }

    /**
     * Update an existing product
     */
    public function update($id, $data)
    {
        $stmt = $this->conn->prepare("
            UPDATE auto_supplies 
            SET part_name = ?, description = ?, category = ?, unit_price = ?, quantity = ?, min_stock = ?, supplier_id = ? 
            WHERE id = ?
        ");

        $supplierId = !empty($data['supplier_id']) ? intval($data['supplier_id']) : null;
        $stmt->bind_param(
            "sssdiisi",
            $data['part_name'],
            $data['description'],
            $data['category'],
            $data['unit_price'],
            $data['quantity'],
            $data['min_stock'],
            $supplierId,
            $id
        );

        return $stmt->execute();
    }

    /**
     * Soft delete a product (set status to inactive)
     */
    public function delete($id)
    {
        $stmt = $this->conn->prepare("UPDATE auto_supplies SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }

    /**
     * Get a single product by ID
     */
    public function getById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM auto_supplies WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }
}

