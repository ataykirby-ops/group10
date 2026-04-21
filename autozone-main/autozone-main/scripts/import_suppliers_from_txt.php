<?php


require_once __DIR__ . '/../config/Database.php';

$files = [
    __DIR__ . '/../Name-Renz-Mharlon-Gueta.txt',
    __DIR__ . '/../KING.txt'
];

$dryRun = false;
if (isset($argv) && in_array('--dry-run', $argv)) {
    $dryRun = true;
}
$updateExisting = false;
if (isset($argv) && in_array('--update-existing', $argv)) {
    $updateExisting = true;
}

$db = Database::getInstance();
$conn = $db->getConnection();

function extract_name_and_content($path)
{
    $text = file_get_contents($path);
    $lines = preg_split('/\r?\n/', $text);
    $name = null;

    foreach ($lines as $line) {
        if (preg_match('/^Name:\s*(.+)/i', $line, $m)) {
            $name = trim($m[1]);
            break;
        }
    }

    if (!$name) {
        $name = pathinfo($path, PATHINFO_FILENAME);
    }

    $content = trim($text);
    return [$name, $content];
}

$inserted = 0;
$updated = 0;

$insertStmt = $conn->prepare("INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, province, payment_terms, status, created_at) VALUES (?, NULL, NULL, NULL, ?, NULL, NULL, NULL, 'active', NOW())");
$lookupStmt = $conn->prepare("SELECT id, address FROM suppliers WHERE LOWER(TRIM(supplier_name)) = LOWER(TRIM(?)) LIMIT 1");
$updateStmt = $conn->prepare("UPDATE suppliers SET address = ?, status = 'active', updated_at = NOW() WHERE id = ?");

foreach ($files as $f) {
    if (!file_exists($f)) {
        echo "Skipping missing file: {$f}\n";
        continue;
    }

    list($supplier_name, $content) = extract_name_and_content($f);

    $lookupStmt->bind_param('s', $supplier_name);
    $lookupStmt->execute();
    $res = $lookupStmt->get_result();
    $existing = $res->fetch_assoc();

    if ($existing) {
        if ($updateExisting) {
            if ($dryRun) {
                echo "[DRY-RUN] Would update supplier: {$supplier_name} (id={$existing['id']})\n";
                continue;
            }

            try {
                $updateStmt->bind_param('si', $content, $existing['id']);
                $updateStmt->execute();
                echo "Updated supplier: {$supplier_name} (id={$existing['id']})\n";
                $updated++;
            } catch (Exception $e) {
                echo "Failed to update {$supplier_name}: " . $e->getMessage() . "\n";
            }
            continue;
        }

        echo "Skipping existing supplier: {$supplier_name} (id={$existing['id']})\n";
        continue;
    }

    if ($dryRun) {
        echo "[DRY-RUN] Would insert supplier: {$supplier_name}\n";
        continue;
    }

    try {
        $insertStmt->bind_param('ss', $supplier_name, $content);
        $insertStmt->execute();
        echo "Inserted supplier: {$supplier_name} (id={$insertStmt->insert_id})\n";
        $inserted++;
    } catch (Exception $e) {
        echo "Failed to insert {$supplier_name}: " . $e->getMessage() . "\n";
    }
}

echo "Done. Inserted {$inserted} suppliers, Updated {$updated} suppliers." . ($dryRun ? " (dry-run)" : "") . "\n";

$insertStmt->close();
$lookupStmt->close();
$updateStmt->close();
$conn->close();

?>
