<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../../config/db.php';
require_once __DIR__ . '/../../../config/helpers.php';
require_once __DIR__ . '/../../../includes/rbac.php';

require_login();
require_page_permission_key('suppliers.manage');

$message = null;
$results = [];

// files to import (project root)
$files = [
    __DIR__ . '/../../Name-Renz-Mharlon-Gueta.txt',
    __DIR__ . '/../../KING.txt'
];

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

    if (!$name) $name = pathinfo($path, PATHINFO_FILENAME);
    return [$name, trim($text)];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dryRun = isset($_POST['dry_run']);
    $updateExisting = isset($_POST['update_existing']);

    $insertStmt = $conn->prepare("INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, province, payment_terms, status, created_at) VALUES (?, NULL, NULL, NULL, ?, NULL, NULL, NULL, 'active', NOW())");
    $lookupStmt = $conn->prepare("SELECT id FROM suppliers WHERE LOWER(TRIM(supplier_name)) = LOWER(TRIM(?)) LIMIT 1");
    $updateStmt = $conn->prepare("UPDATE suppliers SET address = ?, status = 'active', updated_at = NOW() WHERE id = ?");

    foreach ($files as $f) {
        if (!file_exists($f)) {
            $results[] = ['file'=>basename($f),'status'=>'missing'];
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
                    $results[] = ['file'=>basename($f),'name'=>$supplier_name,'action'=>'would-update','id'=>$existing['id']];
                    continue;
                }
                $updateStmt->bind_param('si', $content, $existing['id']);
                $updateStmt->execute();
                $results[] = ['file'=>basename($f),'name'=>$supplier_name,'action'=>'updated','id'=>$existing['id']];
                continue;
            }
            $results[] = ['file'=>basename($f),'name'=>$supplier_name,'action'=>'skipped-existing','id'=>$existing['id']];
            continue;
        }

        if ($dryRun) {
            $results[] = ['file'=>basename($f),'name'=>$supplier_name,'action'=>'would-insert'];
            continue;
        }

        $insertStmt->bind_param('ss', $supplier_name, $content);
        if ($insertStmt->execute()) {
            $results[] = ['file'=>basename($f),'name'=>$supplier_name,'action'=>'inserted','id'=>$insertStmt->insert_id];
        } else {
            $results[] = ['file'=>basename($f),'name'=>$supplier_name,'action'=>'error','error'=>$insertStmt->error];
        }
    }

    $insertStmt->close();
    $lookupStmt->close();
    $updateStmt->close();
}

$page_title = 'Import Suppliers - Cavite Auto Supplies & Services';
include __DIR__ . '/../../../includes/header.php';
include __DIR__ . '/../../../includes/sidebar.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../../../includes/topbar.php'; ?>

    <div class="page-content">
        <div class="page-header">
            <h1><i class="fas fa-file-import" style="color:#1a3a5c;"></i> Import Suppliers from TXT</h1>
            <p style="color:var(--text-muted);">Import the two supplied TXT files into the suppliers table.</p>
        </div>

        <div class="card" style="padding:20px;">
            <form method="post">
                <div style="display:flex; gap:12px; align-items:center; margin-bottom:12px;">
                    <label><input type="checkbox" name="dry_run" checked> Dry-run (no DB changes)</label>
                    <label><input type="checkbox" name="update_existing"> Update existing supplier records</label>
                </div>
                <button class="btn" type="submit">Run Import</button>
            </form>

            <?php if (!empty($results)) { ?>
                <h3 style="margin-top:18px;">Results</h3>
                <table style="width:100%; border-collapse:collapse;">
                    <thead>
                        <tr style="text-align:left; border-bottom:1px solid var(--border-color);">
                            <th style="padding:8px;">File</th>
                            <th style="padding:8px;">Name</th>
                            <th style="padding:8px;">Action</th>
                            <th style="padding:8px;">Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $r) { ?>
                            <tr>
                                <td style="padding:8px;"><?php echo htmlspecialchars($r['file'] ?? ''); ?></td>
                                <td style="padding:8px;"><?php echo htmlspecialchars($r['name'] ?? ''); ?></td>
                                <td style="padding:8px; font-weight:600; color:var(--text-main);"><?php echo htmlspecialchars($r['action']); ?></td>
                                <td style="padding:8px; color:var(--text-muted);">
                                    <?php
                                        if (isset($r['id'])) echo 'id=' . intval($r['id']);
                                        if (isset($r['error'])) echo htmlspecialchars($r['error']);
                                    ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            <?php } ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>

