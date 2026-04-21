<?php
require_once __DIR__ . '/../../includes/admin_auth.php';
require_once __DIR__ . '/../../includes/rbac.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ' . base_url('admin/login'));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../inventory_requests.php');
    exit();
}

$action = $_POST['action'] ?? '';
$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: ../inventory_requests.php');
    exit();
}

if ($action === 'approve') {
    require_permission_key('inventory.approve');
    // load request
    $stmt = execute_query('SELECT supply_id, quantity, status FROM supply_requests WHERE id = ?', [$id], 'i');
    $req = $stmt->get_result()->fetch_assoc();
    if (!$req) {
        header('Location: ../inventory_requests.php?error=notfound');
        exit();
    }
    if ($req['status'] !== 'pending') {
        header('Location: ../inventory_requests.php?error=invalid_status');
        exit();
    }

    $supply_id = (int)$req['supply_id'];
    $add_qty = (int)$req['quantity'];

    // get current supply
    $sstmt = execute_query('SELECT quantity FROM auto_supplies WHERE id = ?', [$supply_id], 'i');
    $srow = $sstmt->get_result()->fetch_assoc();
    $old_qty = $srow ? (int)$srow['quantity'] : 0;
    $new_qty = $old_qty + $add_qty;

    // update supply quantity
    execute_query('UPDATE auto_supplies SET quantity = ?, updated_at = NOW() WHERE id = ?', [$new_qty, $supply_id], 'ii');

    // insert inventory transaction
    execute_query('INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, reference_id, old_quantity, new_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$supply_id, 'addition', $add_qty, 'Approved supply request', $id, $old_qty, $new_qty, $_SESSION['user_id']], 'isisiiii');

    // update request status
    execute_query('UPDATE supply_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', ['approved', $_SESSION['user_id'], $id], 'sii');

    // audit
    log_audit($_SESSION['user_id'], 'approve_supply_request', 'supply_requests', $id, ['supply_id'=>$supply_id,'quantity'=>$add_qty,'status'=>'pending'], ['status'=>'approved','reviewed_by'=>$_SESSION['user_id']]);

    header('Location: ../inventory_requests.php?approved=1');
    exit();
} elseif ($action === 'decline') {
    require_permission_key('inventory.approve');
    execute_query('UPDATE supply_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?', ['declined', $_SESSION['user_id'], $id], 'sii');
    log_audit($_SESSION['user_id'], 'decline_supply_request', 'supply_requests', $id, null, ['status'=>'declined','reviewed_by'=>$_SESSION['user_id']]);
    header('Location: ../inventory_requests.php?declined=1');
    exit();
}

header('Location: ../inventory_requests.php');
exit();



