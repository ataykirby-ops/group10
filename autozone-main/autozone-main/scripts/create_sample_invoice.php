<?php
require_once __DIR__ . '/../config/db.php';

echo "Creating sample invoice...\n";

$creator = 1;
// Ensure a user with id=1 exists; if not, create a test admin user
$stmt = execute_query('SELECT id FROM users WHERE id = ?', [$creator], 'i');
$res = $stmt->get_result();
if ($res->num_rows === 0) {
    $tenantId = resolve_legacy_tenant_id();
    $email = 'test_admin@example.local';
    $password = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $full_name = 'Test Admin';
    $role = 'admin';
    $stmt2 = execute_query(
        'INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$tenantId, $email, $password, $full_name, $role, 'active'],
        'isssss'
    );
    $creator = $stmt2->insert_id;
    echo "Created test admin user with id={$creator}\n";
} else {
    echo "User id=1 exists, using as creator.\n";
}

$invoice_number = 'INV-TEST-' . time();
$total = 0;
$items = [
    ['supply_id' => null, 'description' => 'Sample Brake Pad', 'quantity' => 2, 'unit_price' => 150.00],
    ['supply_id' => null, 'description' => 'Sample Oil Filter', 'quantity' => 1, 'unit_price' => 250.00]
];
foreach ($items as $it) $total += $it['quantity'] * $it['unit_price'];

$stmt = execute_query('INSERT INTO invoices (invoice_number, customer_id, created_by, status, total_amount, due_date, notes) VALUES (?, ?, ?, ?, ?, ?, ?)', [$invoice_number, null, $creator, 'unpaid', $total, null, 'Created by automated script'], 'siissss');
if (!$stmt) {
    echo "Failed to create invoice.\n";
    exit(1);
}
$inv_id = $stmt->insert_id;
foreach ($items as $it) {
    execute_query('INSERT INTO invoice_items (invoice_id, supply_id, description, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)', [$inv_id, $it['supply_id'], $it['description'], $it['quantity'], $it['unit_price'], $it['quantity'] * $it['unit_price']], 'iissdd');
}

// audit_logs entry
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? 'cli';
execute_query('INSERT INTO audit_logs (user_id, action, table_name, record_id, old_values, new_values, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$creator, 'create_invoice_script', 'invoices', $inv_id, null, json_encode(['total'=>$total]), $ip, $ua], 'ississss');

echo "Created invoice id={$inv_id} number={$invoice_number} total={$total}\n";
echo "You can view it at: /accounting_view.php?id={$inv_id} or /invoices.php\n";
exit(0);
