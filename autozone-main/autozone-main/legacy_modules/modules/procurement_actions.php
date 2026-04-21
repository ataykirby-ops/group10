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
    header('Location: ../procurement_orders.php');
    exit();
}

$action = $_POST['action'] ?? '';

if ($action === 'create') {
    require_permission_key('procurement.manage');
    $supplier_id = intval($_POST['supplier_id'] ?? 0);
    $items_json = $_POST['items_json'] ?? '';
    $creator = $_SESSION['user_id'];

    if ($supplier_id <= 0 || empty($items_json)) {
        header('Location: ../procurement_orders.php?error=invalid');
        exit();
    }

    $items = json_decode($items_json, true);
    if (!is_array($items) || count($items) === 0) {
        header('Location: ../procurement_orders.php?error=invalid_items');
        exit();
    }

    // calculate totals
    $total = 0;
    foreach ($items as $it) {
        $qty = intval($it['quantity'] ?? 0);
        $unit = floatval($it['unit_price'] ?? 0);
        $total += $qty * $unit;
    }

    // create PO
    $order_number = 'PO-' . time() . '-' . rand(100,999);
    $stmt = execute_query('INSERT INTO purchase_orders (order_number, supplier_id, created_by, status, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?)', [$order_number, $supplier_id, $creator, 'pending', $total, null], 'siisds');
    if (!$stmt) {
        header('Location: ../procurement_orders.php?error=failed');
        exit();
    }
    $po_id = $stmt->insert_id;

    foreach ($items as $it) {
        $supply_id = intval($it['supply_id'] ?? 0);
        $qty = intval($it['quantity'] ?? 0);
        $unit = floatval($it['unit_price'] ?? 0);
        $subtotal = $qty * $unit;
        execute_query('INSERT INTO purchase_order_items (purchase_order_id, supply_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)', [$po_id, $supply_id, $qty, $unit, $subtotal], 'iiidd');
    }

    log_audit($creator, 'create_purchase_order', 'purchase_orders', $po_id, null, ['total'=>$total,'supplier_id'=>$supplier_id]);

    header('Location: ../procurement_orders.php?created=1');
    exit();
}

if ($action === 'approve') {
    require_permission_key('procurement.approve');
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        header('Location: ../procurement_orders.php');
        exit();
    }
    execute_query('UPDATE purchase_orders SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?', ['approved', $_SESSION['user_id'], $id], 'sii');
    log_audit($_SESSION['user_id'], 'approve_purchase_order', 'purchase_orders', $id, null, ['status'=>'approved']);
    header('Location: ../procurement_orders.php?approved=1');
    exit();
}

if ($action === 'receive') {
    require_permission_key('procurement.manage');
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        header('Location: ../procurement_orders.php');
        exit();
    }

    // ensure PO approved
    $stmt = execute_query('SELECT status FROM purchase_orders WHERE id = ?', [$id], 'i');
    $po = $stmt->get_result()->fetch_assoc();
    if (!$po || $po['status'] !== 'approved') {
        header('Location: ../procurement_orders.php?error=not_approved');
        exit();
    }

    // fetch items and update inventory
    $items_stmt = execute_query('SELECT supply_id, quantity FROM purchase_order_items WHERE purchase_order_id = ?', [$id], 'i');
    $items = $items_stmt->get_result();
    while ($it = $items->fetch_assoc()) {
        $supply_id = (int)$it['supply_id'];
        $qty = (int)$it['quantity'];
        $sstmt = execute_query('SELECT quantity FROM auto_supplies WHERE id = ?', [$supply_id], 'i');
        $srow = $sstmt->get_result()->fetch_assoc();
        $old_qty = $srow ? (int)$srow['quantity'] : 0;
        $new_qty = $old_qty + $qty;
        execute_query('UPDATE auto_supplies SET quantity = ?, updated_at = NOW() WHERE id = ?', [$new_qty, $supply_id], 'ii');
        execute_query('INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, reference_id, old_quantity, new_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$supply_id, 'purchase_receive', $qty, 'Received from PO', $id, $old_qty, $new_qty, $_SESSION['user_id']], 'isisiiii');
    }

    execute_query('UPDATE purchase_orders SET status = ?, received_at = NOW() WHERE id = ?', ['received', $id], 'si');
    log_audit($_SESSION['user_id'], 'receive_purchase_order', 'purchase_orders', $id, null, ['status'=>'received']);
    header('Location: ../procurement_orders.php?received=1');
    exit();
}

header('Location: ../procurement_orders.php');
exit();



