<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class SchemaInspectorService {
    private PDO $db;

    /**
     * @var array<string, array<string, bool>>
     */
    private array $columnCache = [];

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * @return array<string, bool>
     */
    public function getColumns(string $table): array {
        $table = trim($table);
        if ($table === '') {
            return [];
        }

        if (isset($this->columnCache[$table])) {
            return $this->columnCache[$table];
        }

        $stmt = $this->db->prepare(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table'
        );
        $stmt->execute([':table' => $table]);

        $columns = [];
        foreach ($stmt->fetchAll() as $row) {
            $column = (string) ($row['COLUMN_NAME'] ?? '');
            if ($column !== '') {
                $columns[$column] = true;
            }
        }

        $this->columnCache[$table] = $columns;
        return $columns;
    }

    public function hasColumn(string $table, string $column): bool {
        $columns = $this->getColumns($table);
        return isset($columns[$column]);
    }

    public function tableExists(string $table): bool {
        $table = trim($table);
        if ($table === '') {
            return false;
        }
        $columns = $this->getColumns($table);
        return !empty($columns);
    }

    public function firstExistingColumn(string $table, array $candidateColumns): ?string {
        $columns = $this->getColumns($table);

        foreach ($candidateColumns as $candidate) {
            if (isset($columns[$candidate])) {
                return $candidate;
            }
        }

        return null;
    }
}
