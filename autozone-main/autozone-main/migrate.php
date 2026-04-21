<?php
declare(strict_types=1);

/**
 * Portable migration runner.
 *
 * Usage (CLI):
 *   php migrate.php up
 *   php migrate.php up --seed
 *   php migrate.php status
 *   php migrate.php rollback --steps=1
 *   php migrate.php fresh
 *   php migrate.php fresh --seed
 *
 * Usage (Browser):
 *   /jc/migrate.php?action=up
 *   /jc/migrate.php?action=up&seed=1
 *   /jc/migrate.php?action=status
 *   /jc/migrate.php?action=rollback&steps=1
 *   /jc/migrate.php?action=fresh
 *   /jc/migrate.php?action=fresh&seed=1
 */

require_once __DIR__ . '/config/app.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

const MIGRATIONS_TABLE = 'schema_migrations';
const VERSIONED_TYPE = 'versioned';
const REPEATABLE_TYPE = 'repeatable';
const ACTION_UP = 'up';
const ACTION_STATUS = 'status';
const ACTION_ROLLBACK = 'rollback';
const ACTION_FRESH = 'fresh';
const MIGRATIONS_DIR = __DIR__ . '/database/migrations';
const REPEATABLE_DIR = __DIR__ . '/database/repeatable';
const SEED_FILE = __DIR__ . '/database/seed_data.php';

$isCli = PHP_SAPI === 'cli';

main($isCli);

function main(bool $isCli): void
{
    [$action, $options] = parseInput($isCli);
    $db = null;

    try {
        $db = connectDatabase();
        ensureMigrationsTable($db, $isCli);
        handleAction($db, $action, $options, $isCli);
    } catch (Throwable $e) {
        output("ERROR: {$e->getMessage()}", true, $isCli);
        if ($isCli) {
            exit(1);
        }
    } finally {
        if ($db instanceof mysqli) {
            $db->close();
        }
    }
}

function handleAction(mysqli $db, string $action, array $options, bool $isCli): void
{
    switch ($action) {
        case ACTION_STATUS:
            showStatus($db, $options, $isCli);
            return;

        case ACTION_ROLLBACK:
            rollbackMigrations($db, (int) ($options['steps'] ?? 1), $isCli);
            return;

        case ACTION_FRESH:
            freshDatabase($db, $options, $isCli);
            return;

        case ACTION_UP:
        default:
            runMigrations($db, $options, $isCli);
            return;
    }
}

function parseInput(bool $isCli): array
{
    return $isCli ? parseCliInput() : parseBrowserInput();
}

function parseCliInput(): array
{
    global $argv;

    $action = ACTION_UP;
    $options = defaultOptions();
    $args = $argv ?? [];

    if (isset($args[1]) && $args[1] !== '') {
        $action = strtolower((string) $args[1]);
    }

    foreach ($args as $arg) {
        if ($arg === '--seed') {
            $options['seed'] = true;
            continue;
        }

        if ($arg === '--no-repeatable') {
            $options['repeatable'] = false;
            continue;
        }

        if (str_starts_with($arg, '--steps=')) {
            $value = (int) substr($arg, 8);
            if ($value > 0) {
                $options['steps'] = $value;
            }
        }
    }

    return [$action, $options];
}

function parseBrowserInput(): array
{
    $action = strtolower((string) ($_GET['action'] ?? ACTION_UP));
    $options = defaultOptions();
    $options['seed'] = isset($_GET['seed']) && (string) $_GET['seed'] !== '0';
    $options['repeatable'] = !isset($_GET['repeatable']) || (string) $_GET['repeatable'] !== '0';

    $steps = (int) ($_GET['steps'] ?? 1);
    if ($steps > 0) {
        $options['steps'] = $steps;
    }

    return [$action, $options];
}

function defaultOptions(): array
{
    return [
        'seed' => false,
        'repeatable' => true,
        'steps' => 1,
    ];
}

function connectDatabase(): mysqli
{
    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $user = defined('DB_USER') ? DB_USER : 'root';
    $pass = defined('DB_PASS') ? DB_PASS : '';
    $dbName = defined('DB_NAME') ? DB_NAME : 'cavite_auto_dss';
    $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';

    $conn = new mysqli($host, $user, $pass);
    $conn->set_charset($charset);

    $escapedDbName = '`' . $conn->real_escape_string($dbName) . '`';
    $conn->query("CREATE DATABASE IF NOT EXISTS {$escapedDbName} CHARACTER SET {$charset} COLLATE {$charset}_unicode_ci");
    $conn->select_db($dbName);

    return $conn;
}

function ensureMigrationsTable(mysqli $db, bool $isCli): void
{
    createMigrationsTable($db);

    if (!isMigrationsTableHealthy($db)) {
        recoverMigrationsTable($db, $isCli);
    }

    ensureMigrationsTableColumns($db);
}

function createMigrationsTable(mysqli $db): void
{
    $sql = "
        CREATE TABLE IF NOT EXISTS " . MIGRATIONS_TABLE . " (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            type ENUM('versioned','repeatable') NOT NULL,
            checksum CHAR(64) NOT NULL,
            batch INT UNSIGNED NOT NULL DEFAULT 1,
            rollback_file VARCHAR(255) NULL,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_schema_migrations_name_type (name, type),
            KEY idx_schema_migrations_batch (batch)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ";

    $db->query($sql);
}

function isMigrationsTableHealthy(mysqli $db): bool
{
    try {
        $db->query('SELECT 1 FROM ' . MIGRATIONS_TABLE . ' LIMIT 1');
        return true;
    } catch (Throwable $e) {
        if (isMissingInEngineError($e)) {
            return false;
        }
        throw $e;
    }
}

function recoverMigrationsTable(mysqli $db, bool $isCli): void
{
    output("WARNING: Detected corrupted '" . MIGRATIONS_TABLE . "' table metadata. Rebuilding tracker table.", true, $isCli);

    try {
        $db->query('DROP TABLE IF EXISTS ' . MIGRATIONS_TABLE);
    } catch (Throwable $e) {
        if (!isMissingInEngineError($e)) {
            throw $e;
        }
    }

    $db->query(
        "CREATE TABLE " . MIGRATIONS_TABLE . " (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            type ENUM('versioned','repeatable') NOT NULL,
            checksum CHAR(64) NOT NULL,
            batch INT UNSIGNED NOT NULL DEFAULT 1,
            rollback_file VARCHAR(255) NULL,
            applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_schema_migrations_name_type (name, type),
            KEY idx_schema_migrations_batch (batch)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $existingTableCount = countNonMigrationTables($db);
    if ($existingTableCount <= 0) {
        output('INFO: Migration tracker rebuilt on an empty database.', false, $isCli);
        return;
    }

    $versionedCount = bootstrapVersionedMigrationRecords($db);
    $repeatableCount = bootstrapRepeatableMigrationRecords($db);

    output(
        "INFO: Restored migration tracker from files ({$versionedCount} versioned, {$repeatableCount} repeatable).",
        false,
        $isCli
    );
}

function countNonMigrationTables(mysqli $db): int
{
    $tables = $db->query('SHOW TABLES');
    $count = 0;

    while ($row = $tables->fetch_row()) {
        $tableName = (string) ($row[0] ?? '');
        if ($tableName === MIGRATIONS_TABLE) {
            continue;
        }
        $count++;
    }

    return $count;
}

function bootstrapVersionedMigrationRecords(mysqli $db): int
{
    $files = getSqlFiles(MIGRATIONS_DIR, true);
    $count = 0;

    foreach ($files as $relativeName) {
        $checksum = hash_file('sha256', MIGRATIONS_DIR . '/' . $relativeName) ?: '';
        $rollbackFile = resolveRollbackFile(MIGRATIONS_DIR . '/' . $relativeName, MIGRATIONS_DIR);
        recordMigration($db, $relativeName, VERSIONED_TYPE, $checksum, 1, $rollbackFile, false);
        $count++;
    }

    return $count;
}

function bootstrapRepeatableMigrationRecords(mysqli $db): int
{
    $files = getSqlFiles(REPEATABLE_DIR, false);
    $count = 0;

    foreach ($files as $relativeName) {
        $checksum = hash_file('sha256', REPEATABLE_DIR . '/' . $relativeName) ?: '';
        upsertRepeatableMigration($db, $relativeName, $checksum, 1);
        $count++;
    }

    return $count;
}

function isMissingInEngineError(Throwable $e): bool
{
    $message = strtolower($e->getMessage());

    return (int) $e->getCode() === 1932
        || str_contains($message, "doesn't exist in engine")
        || str_contains($message, 'does not exist in engine');
}

function ensureMigrationsTableColumns(mysqli $db): void
{
    $columns = [
        'batch' => "ALTER TABLE " . MIGRATIONS_TABLE . " ADD COLUMN batch INT UNSIGNED NOT NULL DEFAULT 1",
        'rollback_file' => "ALTER TABLE " . MIGRATIONS_TABLE . " ADD COLUMN rollback_file VARCHAR(255) NULL",
    ];

    foreach ($columns as $column => $ddl) {
        $check = $db->query("SHOW COLUMNS FROM " . MIGRATIONS_TABLE . " LIKE '" . $db->real_escape_string($column) . "'");
        if ($check->num_rows === 0) {
            $db->query($ddl);
        }
    }
}

function freshDatabase(mysqli $db, array $options, bool $isCli): void
{
    output('=== Fresh Database: Dropping All Tables ===', false, $isCli);

    $db->query('SET FOREIGN_KEY_CHECKS = 0');

    $result = $db->query('SHOW TABLES');
    $dropped = 0;
    while ($row = $result->fetch_row()) {
        $table = $row[0];
        $escapedTable = '`' . $db->real_escape_string($table) . '`';
        $db->query("DROP TABLE IF EXISTS {$escapedTable}");
        output("DROPPED: {$table}", false, $isCli);
        $dropped++;
    }

    output("Dropped {$dropped} table(s).", false, $isCli);

    ensureMigrationsTable($db, $isCli);
    runMigrations($db, $options, $isCli);

    $db->query('SET FOREIGN_KEY_CHECKS = 1');
}

function runMigrations(mysqli $db, array $options, bool $isCli): void
{
    output('=== Running Database Migrations ===', false, $isCli);

    $nextBatch = getNextBatch($db);
    $versionedAppliedCount = runVersionedMigrations($db, $nextBatch, $isCli);
    $repeatableAppliedCount = !empty($options['repeatable'])
        ? runRepeatableMigrations($db, $nextBatch, $isCli)
        : 0;

    output(
        "DONE: Versioned applied {$versionedAppliedCount}, repeatable applied/re-applied {$repeatableAppliedCount}",
        false,
        $isCli
    );

    if (!empty($options['seed'])) {
        runSeeder(SEED_FILE, $isCli);
    }
}

function runVersionedMigrations(mysqli $db, int $batch, bool $isCli): int
{
    $files = getSqlFiles(MIGRATIONS_DIR, true);
    $applied = getAppliedMigrations($db, VERSIONED_TYPE);
    $appliedCount = 0;

    foreach ($files as $relativeName) {
        $fullPath = MIGRATIONS_DIR . '/' . $relativeName;
        $checksum = hash_file('sha256', $fullPath) ?: '';
        $existing = $applied[$relativeName] ?? null;

        if ($existing !== null) {
            assertVersionedMigrationUnchanged($relativeName, $existing['checksum'], $checksum);
            output("SKIP: {$relativeName} (already applied)", false, $isCli);
            continue;
        }

        $rollbackFile = resolveRollbackFile($fullPath, MIGRATIONS_DIR);
        executeSqlFile($db, $fullPath, $isCli);
        recordMigration($db, $relativeName, VERSIONED_TYPE, $checksum, $batch, $rollbackFile, $isCli);
        $appliedCount++;
    }

    return $appliedCount;
}

function assertVersionedMigrationUnchanged(string $name, string $recordedChecksum, string $currentChecksum): void
{
    if ($recordedChecksum !== $currentChecksum) {
        throw new RuntimeException("Versioned migration changed after apply: {$name}");
    }
}

function runRepeatableMigrations(mysqli $db, int $batch, bool $isCli): int
{
    $files = getSqlFiles(REPEATABLE_DIR, false);
    $applied = getAppliedMigrations($db, REPEATABLE_TYPE);
    $appliedCount = 0;

    foreach ($files as $relativeName) {
        $fullPath = REPEATABLE_DIR . '/' . $relativeName;
        $checksum = hash_file('sha256', $fullPath) ?: '';
        $existing = $applied[$relativeName] ?? null;

        if ($existing !== null && $existing['checksum'] === $checksum) {
            output("SKIP: {$relativeName} (repeatable unchanged)", false, $isCli);
            continue;
        }

        executeSqlFile($db, $fullPath, $isCli);
        upsertRepeatableMigration($db, $relativeName, $checksum, $batch);
        $appliedCount++;
    }

    return $appliedCount;
}

function showStatus(mysqli $db, array $options, bool $isCli): void
{
    output('=== Migration Status ===', false, $isCli);

    $versionedStatus = getVersionedStatus($db);
    outputList('Pending versioned migrations', $versionedStatus['pending'], false, $isCli);
    outputList(
        'Changed versioned migrations (invalid)',
        $versionedStatus['changed'],
        count($versionedStatus['changed']) > 0,
        $isCli
    );

    if (!empty($options['repeatable'])) {
        $repeatableChanged = getChangedRepeatableMigrations($db);
        outputList('New/changed repeatable migrations', $repeatableChanged, false, $isCli);
    }
}

function getVersionedStatus(mysqli $db): array
{
    $files = getSqlFiles(MIGRATIONS_DIR, true);
    $applied = getAppliedMigrations($db, VERSIONED_TYPE);
    $pending = [];
    $changed = [];

    foreach ($files as $file) {
        $fullPath = MIGRATIONS_DIR . '/' . $file;
        $checksum = hash_file('sha256', $fullPath) ?: '';
        $existing = $applied[$file] ?? null;

        if ($existing === null) {
            $pending[] = $file;
            continue;
        }

        if ($existing['checksum'] !== $checksum) {
            $changed[] = $file;
        }
    }

    return [
        'pending' => $pending,
        'changed' => $changed,
    ];
}

function getChangedRepeatableMigrations(mysqli $db): array
{
    $files = getSqlFiles(REPEATABLE_DIR, false);
    $applied = getAppliedMigrations($db, REPEATABLE_TYPE);
    $changed = [];

    foreach ($files as $file) {
        $fullPath = REPEATABLE_DIR . '/' . $file;
        $checksum = hash_file('sha256', $fullPath) ?: '';
        $existing = $applied[$file] ?? null;

        if ($existing === null || $existing['checksum'] !== $checksum) {
            $changed[] = $file;
        }
    }

    return $changed;
}

function outputList(string $label, array $items, bool $isError, bool $isCli): void
{
    output($label . ': ' . count($items), $isError, $isCli);

    foreach ($items as $item) {
        output('  - ' . $item, $isError, $isCli);
    }
}

function rollbackMigrations(mysqli $db, int $steps, bool $isCli): void
{
    output("=== Rolling Back Last {$steps} Batch(es) ===", false, $isCli);

    $batches = getRollbackBatches($db, $steps);
    if ($batches === []) {
        output('No applied versioned migration batches found.', false, $isCli);
        return;
    }

    $rows = getRollbackRows($db, $batches);
    $appliedRollbackCount = 0;

    while ($row = $rows->fetch_assoc()) {
        if (rollbackMigrationRow($db, $row, $isCli)) {
            $appliedRollbackCount++;
        }
    }

    output("DONE: Applied rollback for {$appliedRollbackCount} migration(s)", false, $isCli);
}

function getRollbackBatches(mysqli $db, int $steps): array
{
    $batches = [];
    $query = $db->query(
        "SELECT batch FROM " . MIGRATIONS_TABLE . " WHERE type = '" . VERSIONED_TYPE . "' GROUP BY batch ORDER BY batch DESC LIMIT " . $steps
    );

    while ($row = $query->fetch_assoc()) {
        $batches[] = (int) $row['batch'];
    }

    return $batches;
}

function getRollbackRows(mysqli $db, array $batches): mysqli_result
{
    $batchList = implode(',', array_map('intval', $batches));

    return $db->query(
        "SELECT id, name, rollback_file, batch FROM " . MIGRATIONS_TABLE . "
         WHERE type = '" . VERSIONED_TYPE . "' AND batch IN ({$batchList})
         ORDER BY batch DESC, id DESC"
    );
}

function rollbackMigrationRow(mysqli $db, array $row, bool $isCli): bool
{
    $name = (string) $row['name'];
    $rollbackFile = (string) ($row['rollback_file'] ?? '');
    $batch = (int) $row['batch'];
    $recordId = (int) $row['id'];

    if ($rollbackFile === '' || !is_file(MIGRATIONS_DIR . '/' . $rollbackFile)) {
        output("SKIP: {$name} in batch {$batch} (no rollback file)", false, $isCli);
        return false;
    }

    executeSqlFile($db, MIGRATIONS_DIR . '/' . $rollbackFile, $isCli);
    $db->query('DELETE FROM ' . MIGRATIONS_TABLE . ' WHERE id = ' . $recordId);

    output("ROLLED BACK: {$name} using {$rollbackFile}", false, $isCli);
    return true;
}

function getSqlFiles(string $dir, bool $excludeDownFiles): array
{
    if (!is_dir($dir)) {
        return [];
    }

    $entries = scandir($dir);
    if ($entries === false) {
        return [];
    }

    $files = [];
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        $fullPath = $dir . '/' . $entry;
        if (!is_file($fullPath)) {
            continue;
        }

        if (strtolower(pathinfo($entry, PATHINFO_EXTENSION)) !== 'sql') {
            continue;
        }

        if ($excludeDownFiles && str_ends_with(strtolower($entry), '.down.sql')) {
            continue;
        }

        $files[] = $entry;
    }

    sort($files, SORT_NATURAL | SORT_FLAG_CASE);

    return $files;
}

function getAppliedMigrations(mysqli $db, string $type): array
{
    $safeType = $db->real_escape_string($type);
    $result = $db->query(
        "SELECT name, checksum, batch, rollback_file FROM " . MIGRATIONS_TABLE . " WHERE type = '{$safeType}' ORDER BY id ASC"
    );

    $map = [];
    while ($row = $result->fetch_assoc()) {
        $map[(string) $row['name']] = [
            'checksum' => (string) $row['checksum'],
            'batch' => isset($row['batch']) ? (int) $row['batch'] : 1,
            'rollback_file' => (string) ($row['rollback_file'] ?? ''),
        ];
    }

    return $map;
}

function getNextBatch(mysqli $db): int
{
    $result = $db->query('SELECT COALESCE(MAX(batch), 0) + 1 AS next_batch FROM ' . MIGRATIONS_TABLE);
    $row = $result->fetch_assoc();

    return (int) ($row['next_batch'] ?? 1);
}

function resolveRollbackFile(string $migrationPath, string $migrationDir): ?string
{
    $filename = basename($migrationPath);
    if (!str_ends_with(strtolower($filename), '.sql')) {
        return null;
    }

    $rollbackName = substr($filename, 0, -4) . '.down.sql';
    $rollbackPath = $migrationDir . '/' . $rollbackName;

    return is_file($rollbackPath) ? $rollbackName : null;
}

function executeSqlFile(mysqli $db, string $filePath, bool $isCli): void
{
    $name = basename($filePath);
    $raw = (string) file_get_contents($filePath);
    $sql = normalizeSql($raw);

    if (trim($sql) === '') {
        output("SKIP: {$name} (empty SQL)", false, $isCli);
        return;
    }

    output("RUN: {$name}", false, $isCli);

    $start = microtime(true);
    if (!$db->multi_query($sql)) {
        throw new RuntimeException("Failed running {$name}: " . $db->error);
    }

    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
    } while ($db->more_results() && $db->next_result());

    if ($db->errno) {
        throw new RuntimeException("SQL error in {$name}: " . $db->error);
    }

    $elapsedMs = (int) round((microtime(true) - $start) * 1000);
    output("OK: {$name} ({$elapsedMs}ms)", false, $isCli);
}

function normalizeSql(string $sql): string
{
    if (str_starts_with($sql, "\xEF\xBB\xBF")) {
        $sql = substr($sql, 3);
    }

    $lines = preg_split('/\R/', $sql) ?: [];
    $filtered = [];

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if (preg_match('/^CREATE\s+DATABASE\b/i', $trimmed)) {
            continue;
        }
        if (preg_match('/^USE\s+\S+/i', $trimmed)) {
            continue;
        }
        $filtered[] = $line;
    }

    return implode(PHP_EOL, $filtered);
}

function recordMigration(
    mysqli $db,
    string $name,
    string $type,
    string $checksum,
    int $batch,
    ?string $rollbackFile,
    bool $isCli
): void {
    $nameEscaped = $db->real_escape_string($name);
    $typeEscaped = $db->real_escape_string($type);
    $checksumEscaped = $db->real_escape_string($checksum);
    $rollbackEscaped = $rollbackFile !== null ? "'" . $db->real_escape_string($rollbackFile) . "'" : 'NULL';

    $sql = "INSERT INTO " . MIGRATIONS_TABLE . " (name, type, checksum, batch, rollback_file)
            VALUES ('{$nameEscaped}', '{$typeEscaped}', '{$checksumEscaped}', {$batch}, {$rollbackEscaped})";
    $db->query($sql);

    output("APPLIED: {$name}", false, $isCli);
}

function upsertRepeatableMigration(mysqli $db, string $name, string $checksum, int $batch): void
{
    $nameEscaped = $db->real_escape_string($name);
    $checksumEscaped = $db->real_escape_string($checksum);

    $sql = "
        INSERT INTO " . MIGRATIONS_TABLE . " (name, type, checksum, batch)
        VALUES ('{$nameEscaped}', '" . REPEATABLE_TYPE . "', '{$checksumEscaped}', {$batch})
        ON DUPLICATE KEY UPDATE
            checksum = VALUES(checksum),
            batch = VALUES(batch),
            applied_at = CURRENT_TIMESTAMP
    ";
    $db->query($sql);
}

function runSeeder(string $seedFile, bool $isCli): void
{
    if (!is_file($seedFile)) {
        output('SEED: seed file not found, skipping.', false, $isCli);
        return;
    }

    output('=== Running Seeder ===', false, $isCli);

    $previousCwd = getcwd();
    $seedDir = dirname($seedFile);
    if ($previousCwd !== false) {
        chdir($seedDir);
    }

    ob_start();
    include basename($seedFile);
    $seedOutput = trim((string) ob_get_clean());

    if ($previousCwd !== false) {
        chdir($previousCwd);
    }

    if ($seedOutput !== '') {
        output($seedOutput, false, $isCli);
    }

    output('SEED: completed.', false, $isCli);
}

function output(string $message, bool $isError, bool $isCli): void
{
    if ($isCli) {
        $prefix = $isError ? '[ERROR] ' : '[INFO]  ';
        echo $prefix . $message . PHP_EOL;
        return;
    }

    $color = $isError ? '#a11' : '#0a4';
    echo '<div style="font-family:Consolas,monospace;color:' . htmlspecialchars($color, ENT_QUOTES) . ';white-space:pre-wrap;">'
        . htmlspecialchars($message, ENT_QUOTES)
        . '</div>';
}
