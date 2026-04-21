<?php

class ShopSupplyModel
{
    private $conn;

    public function __construct($conn)
    {
        if (!($conn instanceof mysqli)) {
            throw new RuntimeException('ShopSupplyModel requires a valid mysqli connection.');
        }
        $this->conn = $conn;
    }

    public function getAll()
    {
        $stmt = $this->conn->prepare(
            'SELECT ss.*, s.part_name, sh.shop_name FROM shop_supplies ss JOIN auto_supplies s ON s.id = ss.supply_id JOIN shops sh ON sh.id = ss.shop_id ORDER BY ss.id DESC'
        );
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getBySupply($supply_id)
    {
        $stmt = $this->conn->prepare('SELECT ss.*, sh.shop_name FROM shop_supplies ss JOIN shops sh ON sh.id = ss.shop_id WHERE ss.supply_id = ?');
        $stmt->bind_param('i', $supply_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function create($supply_id, $shop_id, $quantity = 0, $is_available = 1)
    {
        $stmt = $this->conn->prepare('INSERT INTO shop_supplies (supply_id, shop_id, quantity, is_available) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('iiii', $supply_id, $shop_id, $quantity, $is_available);
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    public function update($id, $quantity, $is_available)
    {
        $stmt = $this->conn->prepare('UPDATE shop_supplies SET quantity = ?, is_available = ? WHERE id = ?');
        $stmt->bind_param('iii', $quantity, $is_available, $id);
        return $stmt->execute();
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare('DELETE FROM shop_supplies WHERE id = ?');
        $stmt->bind_param('i', $id);
        return $stmt->execute();
    }
}
