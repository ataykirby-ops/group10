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
    header('Location: ../invoices.php');
    exit();
}

$action = $_POST['action'] ?? '';

if ($action === 'create_invoice') {
    require_permission_key('accounting.manage');
    $customer_id = intval($_POST['customer_id'] ?? 0) ?: null;
    $items_json = $_POST['items_json'] ?? '';
    $due_date = $_POST['due_date'] ?? null;
    $creator = $_SESSION['user_id'];

    $items = json_decode($items_json, true);
    if (!is_array($items) || count($items) === 0) {
        header('Location: ../invoices.php?error=invalid_items');
        exit();
    }

    $total = 0;
    foreach ($items as $it) {
        $qty = intval($it['quantity'] ?? 0);
        $unit = floatval($it['unit_price'] ?? 0);
        $total += $qty * $unit;
    }

    $invoice_number = 'INV-' . time() . '-' . rand(100,999);
    $stmt = execute_query('INSERT INTO invoices (invoice_number, customer_id, created_by, status, total_amount, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)', [$invoice_number, $customer_id, $creator, 'unpaid', $total, $due_date, null], 'siisdss');
    if (!$stmt) {
        header('Location: ../invoices.php?error=failed');
        exit();
    }
    $inv_id = $stmt->insert_id;

    foreach ($items as $it) {
        $supply_id = intval($it['supply_id'] ?? 0) ?: null;
        $desc = sanitize_input($it['description'] ?? '');
        $qty = intval($it['quantity'] ?? 0);
        $unit = floatval($it['unit_price'] ?? 0);
        $subtotal = $qty * $unit;
        execute_query('INSERT INTO invoice_items (invoice_id, supply_id, description, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)', [$inv_id, $supply_id, $desc, $qty, $unit, $subtotal], 'iisidd');
    }

    log_audit($creator, 'create_invoice', 'invoices', $inv_id, null, ['total'=>$total]);
    header('Location: ../invoices.php?created=1');
    exit();
}

if ($action === 'mark_paid') {
    require_permission_key('accounting.manage');
    $id = intval($_POST['id'] ?? 0);
    if ($id <= 0) {
        header('Location: ../invoices.php');
        exit();
    }
    execute_query('UPDATE invoices SET status = ?, paid_at = NOW() WHERE id = ?', ['paid', $id], 'si');
    log_audit($_SESSION['user_id'], 'mark_invoice_paid', 'invoices', $id, null, ['status'=>'paid']);
    header('Location: ../invoices.php?paid=1');
    exit();
}

if ($action === 'record_payment') {
    require_permission_key('accounting.manage');
    $invoice_id = intval($_POST['invoice_id'] ?? 0);
    $amount = floatval($_POST['amount'] ?? 0);
    $method = sanitize_input($_POST['method'] ?? '');
    $reference = sanitize_input($_POST['reference'] ?? '');
    if ($invoice_id <= 0 || $amount <= 0) {
        header('Location: ../invoices.php?error=invalid');
        exit();
    }
    execute_query('INSERT INTO payments (invoice_id, amount, paid_by, method, reference) VALUES (?, ?, ?, ?, ?)', [$invoice_id, $amount, $_SESSION['user_id'], $method, $reference], 'idiss');
    // mark invoice as paid if total covered (simple approach)
    $stmt = execute_query('SELECT SUM(amount) as paid_total FROM payments WHERE invoice_id = ?', [$invoice_id], 'i');
    $paid_total = $stmt->get_result()->fetch_assoc()['paid_total'] ?? 0;
    $stmt2 = execute_query('SELECT total_amount FROM invoices WHERE id = ?', [$invoice_id], 'i');
    $inv_total = $stmt2->get_result()->fetch_assoc()['total_amount'] ?? 0;
    if ($paid_total >= $inv_total) {
        execute_query('UPDATE invoices SET status = ?, paid_at = NOW() WHERE id = ?', ['paid', $invoice_id], 'si');
    }
    log_audit($_SESSION['user_id'], 'record_payment', 'payments', null, null, ['invoice_id'=>$invoice_id,'amount'=>$amount]);
    header('Location: ../accounting_view.php?id=' . $invoice_id . '&payment=1');
    exit();
}

header('Location: ../invoices.php');
exit();



