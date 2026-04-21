<?php
namespace App\Core;

use PDO;

abstract class Model {
    protected $db;
    protected $table;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function find($id) {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function all() {
        $stmt = $this->db->query("SELECT * FROM {$this->table}");
        return $stmt->fetchAll();
    }

    public function create(array $data) {
        $columns = [];
        $placeholders = [];
        foreach (array_keys($data) as $key) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key)) {
                throw new \InvalidArgumentException("Invalid column name: {$key}");
            }
            $columns[] = "`{$key}`";
            $placeholders[] = ":{$key}";
        }

        $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    public function update($id, array $data) {
        // Sanitize column names: allow only alphanumeric characters and underscores
        // to prevent SQL injection via attacker-controlled array keys.
        $setClauses = [];
        foreach (array_keys($data) as $key) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $key)) {
                throw new \InvalidArgumentException("Invalid column name: {$key}");
            }
            $setClauses[] = "`{$key}` = :{$key}";
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $setClauses) . " WHERE id = :id";
        $data['id'] = $id;

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($data);
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public function where(string $column, $value, string $operator = '=') {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new \InvalidArgumentException("Invalid column name: {$column}");
        }
        if (!in_array($operator, ['=', '!=', '<', '>', '<=', '>=', 'LIKE'], true)) {
            throw new \InvalidArgumentException("Invalid operator: {$operator}");
        }

        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE `{$column}` {$operator} :value");
        $stmt->execute([':value' => $value]);
        return $stmt->fetchAll();
    }

    public function count(string $column = '*', $value = null): int {
        if ($value === null) {
            return (int) $this->db->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            throw new \InvalidArgumentException("Invalid column name: {$column}");
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM {$this->table} WHERE `{$column}` = :value");
        $stmt->execute([':value' => $value]);
        return (int) $stmt->fetchColumn();
    }
}