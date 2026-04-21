<?php
/**
 * Comprehensive SQL Error Test
 * Tests every INSERT, UPDATE, DELETE across all modules for SQL errors.
 * Includes FK constraint tests, column existence tests, and bind param tests.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/audit.php';

ob_start();

$passed = 0;
$failed = 0;
$results = [];

function test($name, $callable) {
    global $passed, $failed, $results;
    try {
        $result = $callable();
        $passed++;
        $detail = is_string($result) ? $result : '';
        $results[] = ['name' => $name, 'status' => 'PASS', 'detail' => $detail];
        return true;
    } catch (\Throwable $e) {
        $failed++;
        $results[] = ['name' => $name, 'status' => 'FAIL', 'detail' => $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine()];
        return false;
    }
}

// ═══ SETUP ═══
$_SESSION = [];
$admin_r = $conn->query("SELECT id, role, full_name, email FROM users WHERE role IN ('admin','owner') LIMIT 1");
$admin = $admin_r->fetch_assoc();
if (!$admin) {
    $admin_r = $conn->query("SELECT id, role, full_name, email FROM users ORDER BY id LIMIT 1");
    $admin = $admin_r->fetch_assoc();
}
$_SESSION['user_id'] = (int)$admin['id'];
$_SESSION['role'] = $admin['role'];
$_SESSION['user_role'] = $admin['role'];
$_SESSION['full_name'] = $admin['full_name'];
$_SESSION['email'] = $admin['email'];
$_SESSION['ip_address'] = '127.0.0.1';
$_SESSION['last_activity'] = time();
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'SQLTest/1.0';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/jc/test';

use App\Core\Database;
$pdo = Database::getConnection();

ob_end_clean();

echo "============================================" . PHP_EOL;
echo "  SQL ERROR TEST" . PHP_EOL;
echo "============================================" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════
// FK CONSTRAINT TESTS (DELETE parent rows)
// ═══════════════════════════════════════
echo "--- FK CONSTRAINT: DELETE users ---" . PHP_EOL;

$test_user_id = null;
test('FK: Create test user', function() use ($conn, &$test_user_id) {
    $tenantId = resolve_legacy_tenant_id($_SESSION['user_id']);
    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $stmt = execute_query(
        'INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$tenantId, 'fk_test_user@test.com', $hash, 'FK Test User', 'staff', 'active'], 'isssss'
    );
    $test_user_id = $stmt->insert_id;
    if ($test_user_id <= 0) throw new \RuntimeException('Insert failed');
    return "user_id=$test_user_id";
});

test('FK: Create audit_log referencing user', function() use ($conn, $test_user_id) {
    if (!$test_user_id) throw new \RuntimeException('No user');
    log_audit($test_user_id, 'fk_test', 'test', 1, null, ['test' => true]);
    return "audit logged";
});

test('FK: Create employee for user', function() use ($conn, $test_user_id) {
    if (!$test_user_id) throw new \RuntimeException('No user');
    $tenantId = resolve_legacy_tenant_id($_SESSION['user_id']);
    execute_query(
        'INSERT INTO employees (user_id, tenant_id, first_name, last_name, job_title, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$test_user_id, $tenantId, 'FK', 'Test', 'Tester', 'staff', 'active'], 'iisssss'
    );
    return "employee created";
});

test('FK: Create inventory_transaction referencing user', function() use ($conn, $test_user_id) {
    if (!$test_user_id) throw new \RuntimeException('No user');
    $supply_r = $conn->query("SELECT id FROM auto_supplies LIMIT 1");
    $supply = $supply_r->fetch_assoc();
    execute_query(
        'INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, old_quantity, new_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$supply['id'], 'adjustment', 0, 'FK test', 0, 0, $test_user_id], 'isisiii'
    );
    return "transaction logged";
});

test('FK: DELETE user with child records (should SET NULL)', function() use ($conn, $test_user_id) {
    if (!$test_user_id) throw new \RuntimeException('No user');
    $tenantId = resolve_legacy_tenant_id($_SESSION['user_id']);
    execute_query('DELETE FROM users WHERE id = ? AND tenant_id = ?', [$test_user_id, $tenantId], 'ii');
    // Verify deleted
    $check = execute_query('SELECT id FROM users WHERE id = ?', [$test_user_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('User still exists');
    return "user deleted, child records preserved with NULL";
});

test('FK: Verify audit_log preserved with NULL user_id', function() use ($conn, $test_user_id) {
    $r = $conn->query("SELECT user_id FROM audit_logs WHERE action = 'fk_test' ORDER BY id DESC LIMIT 1");
    $row = $r->fetch_assoc();
    if (!$row) throw new \RuntimeException('Audit log not found');
    if ($row['user_id'] !== null) throw new \RuntimeException('user_id not NULLed, got: ' . $row['user_id']);
    // cleanup
    $conn->query("DELETE FROM audit_logs WHERE action = 'fk_test'");
    return "user_id=NULL (correct)";
});

test('FK: Verify inventory_transaction preserved', function() use ($conn, $test_user_id) {
    $r = $conn->query("SELECT created_by FROM inventory_transactions WHERE reason = 'FK test' ORDER BY id DESC LIMIT 1");
    $row = $r->fetch_assoc();
    if (!$row) throw new \RuntimeException('Transaction not found');
    if ($row['created_by'] !== null) throw new \RuntimeException('created_by not NULLed');
    // cleanup
    $conn->query("DELETE FROM inventory_transactions WHERE reason = 'FK test'");
    return "created_by=NULL (correct)";
});

// ═══════════════════════════════════════
echo PHP_EOL . "--- FK CONSTRAINT: DELETE customers ---" . PHP_EOL;

$test_cust_id = null;
test('FK: Create test customer', function() use ($conn, &$test_cust_id) {
    $stmt = $conn->prepare("INSERT INTO customers (customer_name, email, phone, city, status) VALUES (?, ?, ?, ?, 'active')");
    $name = 'FK Test Customer';
    $email = 'fk_cust@test.com';
    $phone = '09991110000';
    $city = 'Imus';
    $stmt->bind_param("ssss", $name, $email, $phone, $city);
    $stmt->execute();
    $test_cust_id = $stmt->insert_id;
    return "cust_id=$test_cust_id";
});

test('FK: Create invoice referencing customer', function() use ($conn, $test_cust_id) {
    if (!$test_cust_id) throw new \RuntimeException('No customer');
    $inv_num = 'INV-FKTEST-' . time();
    execute_query(
        'INSERT INTO invoices (invoice_number, customer_id, status, total_amount, due_date) VALUES (?, ?, ?, ?, ?)',
        [$inv_num, $test_cust_id, 'unpaid', 100.00, '2026-06-01'], 'sisds'
    );
    return "invoice created";
});

test('FK: DELETE customer with invoices (should SET NULL)', function() use ($conn, $test_cust_id) {
    if (!$test_cust_id) throw new \RuntimeException('No customer');
    // Simulate the full delete flow from customers.php
    $conn->begin_transaction();
    try {
        $stmt1 = $conn->prepare("UPDATE orders SET customer_id = NULL WHERE customer_id = ?");
        $stmt1->bind_param("i", $test_cust_id); $stmt1->execute(); $stmt1->close();
        $stmt2 = $conn->prepare("UPDATE service_history SET customer_id = NULL WHERE customer_id = ?");
        $stmt2->bind_param("i", $test_cust_id); $stmt2->execute(); $stmt2->close();

        $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->bind_param("i", $test_cust_id);
        $stmt->execute();
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    // Verify
    $check = execute_query('SELECT id FROM customers WHERE id = ?', [$test_cust_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Customer still exists');
    return "customer deleted";
});

test('FK: Verify invoice preserved with NULL customer_id', function() use ($conn) {
    $r = $conn->query("SELECT customer_id FROM invoices WHERE invoice_number LIKE 'INV-FKTEST-%' ORDER BY id DESC LIMIT 1");
    $row = $r->fetch_assoc();
    if (!$row) throw new \RuntimeException('Invoice not found');
    if ($row['customer_id'] !== null) throw new \RuntimeException('customer_id not NULLed');
    // cleanup
    $conn->query("DELETE FROM invoice_items WHERE invoice_id IN (SELECT id FROM invoices WHERE invoice_number LIKE 'INV-FKTEST-%')");
    $conn->query("DELETE FROM invoices WHERE invoice_number LIKE 'INV-FKTEST-%'");
    return "customer_id=NULL (correct)";
});

// ═══════════════════════════════════════
echo PHP_EOL . "--- FK CONSTRAINT: DELETE suppliers ---" . PHP_EOL;

$test_sup_id = null;
test('FK: Create test supplier', function() use ($conn, &$test_sup_id) {
    $stmt = execute_query(
        'INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        ['FK Test Supplier', 'Tester', 'fk_sup@test.com', '09991112222', '123 Test', 'Imus', 'active'], 'sssssss'
    );
    $test_sup_id = $stmt->insert_id;
    return "sup_id=$test_sup_id";
});

test('FK: Create PO referencing supplier', function() use ($conn, $test_sup_id) {
    if (!$test_sup_id) throw new \RuntimeException('No supplier');
    execute_query(
        'INSERT INTO purchase_orders (order_number, supplier_id, status, total_amount) VALUES (?, ?, ?, ?)',
        ['PO-FKTEST-' . time(), $test_sup_id, 'draft', 100.00], 'sisd'
    );
    return "PO created";
});

test('FK: DELETE supplier with POs (supplier handler flow)', function() use ($conn, $test_sup_id) {
    if (!$test_sup_id) throw new \RuntimeException('No supplier');
    $conn->begin_transaction();
    try {
        $s1 = $conn->prepare("UPDATE auto_supplies SET supplier_id = NULL WHERE supplier_id = ?");
        $s1->bind_param("i", $test_sup_id); $s1->execute(); $s1->close();
        $s2 = $conn->prepare("UPDATE purchase_orders SET supplier_id = NULL WHERE supplier_id = ?");
        $s2->bind_param("i", $test_sup_id); $s2->execute(); $s2->close();
        $stmt = $conn->prepare("DELETE FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $test_sup_id);
        $stmt->execute();
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    $check = execute_query('SELECT id FROM suppliers WHERE id = ?', [$test_sup_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Supplier still exists');
    // cleanup test PO
    $conn->query("DELETE FROM purchase_orders WHERE order_number LIKE 'PO-FKTEST-%'");
    return "supplier deleted";
});

// ═══════════════════════════════════════
echo PHP_EOL . "--- FK CONSTRAINT: DELETE shops ---" . PHP_EOL;

$test_shop_id = null;
test('FK: Create test shop', function() use ($conn, &$test_shop_id) {
    $stmt = $conn->prepare("INSERT INTO shops (shop_name, location, city, province, status) VALUES (?, ?, ?, ?, 'active')");
    $name = 'FK Test Shop'; $loc = '123 Test St'; $city = 'Imus'; $province = 'Cavite';
    $stmt->bind_param("ssss", $name, $loc, $city, $province);
    $stmt->execute();
    $test_shop_id = $stmt->insert_id;
    return "shop_id=$test_shop_id";
});

test('FK: Create customer referencing shop', function() use ($conn, $test_shop_id) {
    if (!$test_shop_id) throw new \RuntimeException('No shop');
    $stmt = $conn->prepare("INSERT INTO customers (customer_name, email, shop_id, city, status) VALUES (?, ?, ?, ?, 'active')");
    $name = 'FK Shop Customer'; $email = 'fk_shop_cust@test.com'; $city = 'Imus';
    $stmt->bind_param("ssis", $name, $email, $test_shop_id, $city);
    $stmt->execute();
    return "customer linked to shop";
});

test('FK: DELETE shop (shops_map handler flow)', function() use ($conn, $test_shop_id) {
    if (!$test_shop_id) throw new \RuntimeException('No shop');
    $conn->begin_transaction();
    try {
        $s1 = $conn->prepare("UPDATE customers SET shop_id = NULL WHERE shop_id = ?");
        $s1->bind_param("i", $test_shop_id); $s1->execute(); $s1->close();
        $s2 = $conn->prepare("UPDATE orders SET shop_id = NULL WHERE shop_id = ?");
        $s2->bind_param("i", $test_shop_id); $s2->execute(); $s2->close();
        $s3 = $conn->prepare("DELETE FROM shop_services WHERE shop_id = ?");
        $s3->bind_param("i", $test_shop_id); $s3->execute(); $s3->close();
        $stmt = $conn->prepare("DELETE FROM shops WHERE id = ?");
        $stmt->bind_param("i", $test_shop_id);
        $stmt->execute();
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
    $check = execute_query('SELECT id FROM shops WHERE id = ?', [$test_shop_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Shop still exists');
    // cleanup test customer
    $conn->query("DELETE FROM customers WHERE email = 'fk_shop_cust@test.com'");
    return "shop deleted";
});

// ═══════════════════════════════════════
// COLUMN EXISTENCE TESTS
// ═══════════════════════════════════════
echo PHP_EOL . "--- COLUMN TESTS: customers ---" . PHP_EOL;

$test_cust2_id = null;
test('Customers: INSERT (no notes column)', function() use ($conn, &$test_cust2_id) {
    $stmt = $conn->prepare("
        INSERT INTO customers (customer_name, email, phone, address, city, total_orders, total_spent, status)
        VALUES (?, ?, ?, ?, ?, 0, 0, 'active')
    ");
    $name = 'ColTest Customer'; $email = 'coltest@test.com'; $phone = '09991113333';
    $address = '123 Test'; $city = 'Imus';
    $stmt->bind_param("sssss", $name, $email, $phone, $address, $city);
    $stmt->execute();
    $test_cust2_id = $stmt->insert_id;
    return "cust_id=$test_cust2_id";
});

test('Customers: UPDATE (no notes column)', function() use ($conn, $test_cust2_id) {
    if (!$test_cust2_id) throw new \RuntimeException('No customer');
    $stmt = $conn->prepare("
        UPDATE customers SET customer_name = ?, email = ?, phone = ?, address = ?, city = ?
        WHERE id = ?
    ");
    $name = 'ColTest Updated'; $email = 'coltest@test.com'; $phone = '09991113333';
    $address = '456 Updated'; $city = 'Bacoor';
    $stmt->bind_param("sssssi", $name, $email, $phone, $address, $city, $test_cust2_id);
    $stmt->execute();
    // cleanup
    $conn->query("DELETE FROM customers WHERE id = $test_cust2_id");
    return "updated OK";
});

echo PHP_EOL . "--- COLUMN TESTS: shops ---" . PHP_EOL;

$test_shop2_id = null;
test('Shops: INSERT (no contact_person column)', function() use ($conn, &$test_shop2_id) {
    $stmt = $conn->prepare("
        INSERT INTO shops (shop_name, location, city, province, phone, latitude, longitude, operating_hours, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active')
    ");
    $name = 'ColTest Shop'; $loc = 'Test St'; $city = 'Imus'; $prov = 'Cavite';
    $phone = '09881234567'; $lat = 14.1994; $lng = 120.9842; $hours = '8AM-6PM';
    $stmt->bind_param("sssssdds", $name, $loc, $city, $prov, $phone, $lat, $lng, $hours);
    $stmt->execute();
    $test_shop2_id = $stmt->insert_id;
    return "shop_id=$test_shop2_id";
});

test('Shops: UPDATE (no contact_person column)', function() use ($conn, $test_shop2_id) {
    if (!$test_shop2_id) throw new \RuntimeException('No shop');
    $stmt = $conn->prepare("
        UPDATE shops SET shop_name = ?, location = ?, city = ?, phone = ?, latitude = ?, longitude = ?, operating_hours = ?
        WHERE id = ?
    ");
    $name = 'ColTest Updated'; $loc = 'Updated St'; $city = 'Bacoor'; $phone = '09887654321';
    $lat = 14.2; $lng = 120.98; $hours = '9AM-5PM';
    $stmt->bind_param("ssssddsi", $name, $loc, $city, $phone, $lat, $lng, $hours, $test_shop2_id);
    $stmt->execute();
    // cleanup
    $conn->query("DELETE FROM shops WHERE id = $test_shop2_id");
    return "updated OK";
});

echo PHP_EOL . "--- COLUMN TESTS: employee_leaves ---" . PHP_EOL;

$test_leave_id = null;
test('HR: Create leave (approve/decline without reviewed_by)', function() use ($conn, &$test_leave_id) {
    $emp_r = $conn->query("SELECT id FROM employees ORDER BY id LIMIT 1");
    $emp = $emp_r->fetch_assoc();
    $stmt = execute_query(
        'INSERT INTO employee_leaves (employee_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$emp['id'], 'sick', '2026-05-01', '2026-05-02', 'SQL test', 'pending'], 'isssss'
    );
    $test_leave_id = $stmt->insert_id;
    return "leave_id=$test_leave_id";
});

test('HR: Approve leave (no reviewed_by col)', function() use ($conn, $test_leave_id) {
    if (!$test_leave_id) throw new \RuntimeException('No leave');
    execute_query('UPDATE employee_leaves SET status = ? WHERE id = ?', ['approved', $test_leave_id], 'si');
    $check = execute_query('SELECT status FROM employee_leaves WHERE id = ?', [$test_leave_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['status'] !== 'approved') throw new \RuntimeException('Status not updated');
    return "status=approved";
});

test('HR: Decline leave (no reviewed_by col)', function() use ($conn, $test_leave_id) {
    if (!$test_leave_id) throw new \RuntimeException('No leave');
    execute_query('UPDATE employee_leaves SET status = ? WHERE id = ?', ['declined', $test_leave_id], 'si');
    $check = execute_query('SELECT status FROM employee_leaves WHERE id = ?', [$test_leave_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['status'] !== 'declined') throw new \RuntimeException('Status not updated');
    execute_query('DELETE FROM employee_leaves WHERE id = ?', [$test_leave_id], 'i');
    return "status=declined, cleaned up";
});

echo PHP_EOL . "--- COLUMN TESTS: auto_supplies (ProductModel) ---" . PHP_EOL;

test('ProductModel: Create (supplier_id, no location)', function() use ($conn) {
    require_once __DIR__ . '/../legacy_modules/modules/supplies/ProductModel.php';
    $model = new ProductModel($conn);
    $id = $model->create([
        'part_name' => 'SQL Test Part',
        'description' => 'Test description',
        'category' => 'Testing',
        'unit_price' => 99.99,
        'quantity' => 10,
        'min_stock' => 5,
        'supplier_id' => null,
    ]);
    if (!$id) throw new \RuntimeException('Create failed');
    return "supply_id=$id";
});

test('ProductModel: Update (supplier_id, no location)', function() use ($conn) {
    $model = new ProductModel($conn);
    $r = $conn->query("SELECT id FROM auto_supplies WHERE part_name = 'SQL Test Part' LIMIT 1");
    $row = $r->fetch_assoc();
    if (!$row) throw new \RuntimeException('Test part not found');
    $ok = $model->update($row['id'], [
        'part_name' => 'SQL Test Part Updated',
        'description' => 'Updated',
        'category' => 'Testing',
        'unit_price' => 109.99,
        'quantity' => 20,
        'min_stock' => 5,
        'supplier_id' => null,
    ]);
    if (!$ok) throw new \RuntimeException('Update failed');
    return "updated OK";
});

test('ProductModel: Delete (soft)', function() use ($conn) {
    $model = new ProductModel($conn);
    $r = $conn->query("SELECT id FROM auto_supplies WHERE part_name = 'SQL Test Part Updated' LIMIT 1");
    $row = $r->fetch_assoc();
    if (!$row) throw new \RuntimeException('Test part not found');
    $ok = $model->delete($row['id']);
    if (!$ok) throw new \RuntimeException('Delete failed');
    // Hard delete for cleanup
    $conn->query("DELETE FROM auto_supplies WHERE id = {$row['id']}");
    return "soft-deleted, cleaned up";
});

// ═══════════════════════════════════════
// BIND PARAM TYPE TESTS
// ═══════════════════════════════════════
echo PHP_EOL . "--- BIND PARAMS: orders ---" . PHP_EOL;

test('Orders: INSERT with correct total_amount (decimal)', function() use ($conn) {
    $cust_r = $conn->query("SELECT id FROM customers LIMIT 1"); $cust = $cust_r->fetch_assoc();
    $shop_r = $conn->query("SELECT id FROM shops LIMIT 1"); $shop = $shop_r->fetch_assoc();
    $order_number = 'ORD-SQLTEST-' . time();
    $stmt = $conn->prepare("
        INSERT INTO orders (order_number, customer_id, shop_id, order_date, delivery_date, total_amount, status, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $cid = $cust['id']; $sid = $shop['id'];
    $odate = '2026-05-01'; $ddate = '2026-05-05';
    $total = 1234.56; $status = 'pending'; $notes = 'SQL test order';
    $stmt->bind_param("siissdss", $order_number, $cid, $sid, $odate, $ddate, $total, $status, $notes);
    $stmt->execute();
    $oid = $stmt->insert_id;
    if ($oid <= 0) throw new \RuntimeException('Insert failed');
    // Verify decimal preserved
    $check = $conn->query("SELECT total_amount FROM orders WHERE id = $oid");
    $row = $check->fetch_assoc();
    if (abs(floatval($row['total_amount']) - 1234.56) > 0.01) throw new \RuntimeException('Decimal truncated: ' . $row['total_amount']);
    // cleanup
    $conn->query("DELETE FROM order_items WHERE order_id = $oid");
    $conn->query("DELETE FROM orders WHERE id = $oid");
    return "total_amount=1234.56 (preserved)";
});

// ═══════════════════════════════════════
// PROCUREMENT BIND PARAM TEST
// ═══════════════════════════════════════
echo PHP_EOL . "--- BIND PARAMS: purchase_orders ---" . PHP_EOL;

test('PO: INSERT with correct types', function() use ($conn) {
    $sup_r = $conn->query("SELECT id FROM suppliers WHERE status = 'active' LIMIT 1");
    $sup = $sup_r->fetch_assoc();
    $order_number = 'PO-SQLTEST-' . time();
    $stmt = execute_query(
        'INSERT INTO purchase_orders (order_number, supplier_id, created_by, status, total_amount) VALUES (?, ?, ?, ?, ?)',
        [$order_number, $sup['id'], $_SESSION['user_id'], 'pending', 2400.50], 'siisd'
    );
    $po_id = $stmt->insert_id;
    if ($po_id <= 0) throw new \RuntimeException('Insert failed');
    // Verify
    $check = $conn->query("SELECT total_amount FROM purchase_orders WHERE id = $po_id");
    $row = $check->fetch_assoc();
    if (abs(floatval($row['total_amount']) - 2400.50) > 0.01) throw new \RuntimeException('Decimal wrong: ' . $row['total_amount']);
    // cleanup
    $conn->query("DELETE FROM purchase_orders WHERE id = $po_id");
    return "total_amount=2400.50 (correct)";
});

// ═══════════════════════════════════════
// INVENTORY TRANSACTION BIND TEST
// ═══════════════════════════════════════
echo PHP_EOL . "--- BIND PARAMS: inventory_transactions ---" . PHP_EOL;

test('Inventory: INSERT transaction with correct types', function() use ($conn) {
    $supply_r = $conn->query("SELECT id FROM auto_supplies LIMIT 1");
    $supply = $supply_r->fetch_assoc();
    $stmt = execute_query(
        'INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, old_quantity, new_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$supply['id'], 'adjustment', 10, 'SQL bind test', 50, 60, $_SESSION['user_id']], 'isisiii'
    );
    $tid = $stmt->insert_id;
    if ($tid <= 0) throw new \RuntimeException('Insert failed');
    // cleanup
    $conn->query("DELETE FROM inventory_transactions WHERE id = $tid");
    return "transaction_id=$tid";
});

// ═══════════════════════════════════════
// NOTIFICATION TABLE TEST (app_notifications)
// ═══════════════════════════════════════
echo PHP_EOL . "--- NOTIFICATIONS ---" . PHP_EOL;

test('Notifications: app_notifications table exists', function() use ($pdo) {
    $svc = new App\Services\NotificationService();
    $svc->ensureTable();
    $stmt = $pdo->query("SELECT COUNT(*) FROM app_notifications");
    $count = $stmt->fetchColumn();
    return "table exists, $count rows";
});

test('Notifications: INSERT and READ via service', function() use ($pdo) {
    $svc = new App\Services\NotificationService();
    $stmt = $pdo->prepare("INSERT INTO app_notifications (recipient_user_id, event_type, title, message, is_read) VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([$_SESSION['user_id'], 'sql_test', 'SQL Test', 'SQL test notification']);
    $id = $pdo->lastInsertId();
    $notifs = $svc->getForUser($_SESSION['user_id']);
    if (empty($notifs)) throw new \RuntimeException('No notifications returned');
    // cleanup
    $pdo->exec("DELETE FROM app_notifications WHERE event_type = 'sql_test'");
    return "insert+read OK";
});

// ═══════════════════════════════════════
// PASSWORD RESET TABLE TEST
// ═══════════════════════════════════════
echo PHP_EOL . "--- PASSWORD RESET ---" . PHP_EOL;

test('Password Reset: CREATE TABLE IF NOT EXISTS', function() use ($conn) {
    execute_query('CREATE TABLE IF NOT EXISTS password_reset_tokens (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, token_hash VARCHAR(255) NOT NULL, expires_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_user (user_id), INDEX idx_token (token_hash))');
    // Verify table exists
    $r = $conn->query("SHOW TABLES LIKE 'password_reset_tokens'");
    if ($r->num_rows === 0) throw new \RuntimeException('Table not created');
    return "table exists";
});

test('Password Reset: INSERT token', function() use ($conn) {
    $token_hash = hash('sha256', 'test_token_123');
    $expires = date('Y-m-d H:i:s', time() + 3600);
    execute_query(
        'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
        [$_SESSION['user_id'], $token_hash, $expires], 'iss'
    );
    return "token stored";
});

test('Password Reset: SELECT and DELETE token', function() use ($conn) {
    $token_hash = hash('sha256', 'test_token_123');
    $stmt = execute_query('SELECT id, user_id, expires_at FROM password_reset_tokens WHERE token_hash = ? LIMIT 1', [$token_hash], 's');
    $res = $stmt->get_result();
    if ($res->num_rows === 0) throw new \RuntimeException('Token not found');
    $row = $res->fetch_assoc();
    execute_query('DELETE FROM password_reset_tokens WHERE id = ?', [$row['id']], 'i');
    return "token found and deleted";
});

// ═══════════════════════════════════════
// Re-run the existing CRUD test operations
// ═══════════════════════════════════════
echo PHP_EOL . "--- PREVIOUSLY PASSING CRUD (spot check) ---" . PHP_EOL;

test('CRM: Create+Delete Lead', function() use ($conn) {
    $stmt = execute_query(
        'INSERT INTO crm_leads (name, email, phone, source, status) VALUES (?, ?, ?, ?, ?)',
        ['SQL Test Lead', 'sqltest@test.com', '09990001111', 'test', 'new'], 'sssss'
    );
    $id = $stmt->insert_id;
    execute_query('DELETE FROM crm_leads WHERE id = ?', [$id], 'i');
    return "create+delete OK";
});

test('Review: Create+Update+Delete', function() use ($pdo) {
    $stmt = $pdo->prepare("INSERT INTO reviews (customer_id, shop_id, rating, review_text, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([1, 1, 5, 'SQL test review', 'approved']);
    $id = $pdo->lastInsertId();
    $pdo->prepare("UPDATE reviews SET rating = ? WHERE id = ?")->execute([3, $id]);
    $pdo->prepare("DELETE FROM reviews WHERE id = ?")->execute([$id]);
    return "create+update+delete OK";
});

test('Supplier: Create+Update+Delete', function() use ($conn) {
    $stmt = execute_query(
        'INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        ['SQL Test Supplier', 'Tester', 'sqlsup@test.com', '09991112222', 'Test Ave', 'Imus', 'active'], 'sssssss'
    );
    $id = $stmt->insert_id;
    execute_query('UPDATE suppliers SET supplier_name = ? WHERE id = ?', ['Updated Supplier', $id], 'si');
    execute_query('DELETE FROM suppliers WHERE id = ?', [$id], 'i');
    return "create+update+delete OK";
});

test('Booking: Full lifecycle', function() use ($pdo) {
    $svc = new App\Services\BookingService();
    $shop_r = $pdo->query("SELECT id FROM shops WHERE status = 'active' LIMIT 1");
    $shop = $shop_r->fetch(\PDO::FETCH_ASSOC);
    $svc_r = $pdo->query("SELECT id FROM auto_services WHERE status IN ('active','available') LIMIT 1");
    $service = $svc_r->fetch(\PDO::FETCH_ASSOC);

    $result = $svc->createBooking(1, [
        'shop_id' => $shop['id'],
        'service_id' => $service['id'],
        'booking_date' => date('Y-m-d', strtotime('+15 days')),
        'booking_time' => '14:00',
        'notes' => 'SQL lifecycle test',
    ]);
    $bid = $result['id'];

    $svc->updateStatusByAdmin($bid, 'approved', $_SESSION['user_id']);
    $svc->updateStatusByAdmin($bid, 'scheduled', $_SESSION['user_id']);
    $svc->updateStatusByAdmin($bid, 'in_progress', $_SESSION['user_id']);
    $svc->updateStatusByAdmin($bid, 'completed', $_SESSION['user_id']);

    $pdo->prepare("DELETE FROM bookings WHERE id = ?")->execute([$bid]);
    return "full lifecycle OK (booking_id=$bid)";
});

test('Cart+Checkout: Full flow', function() use ($pdo) {
    $cartSvc = new App\Services\CartService();
    $checkoutSvc = new App\Services\CheckoutService();

    $supply_r = $pdo->query("SELECT id FROM auto_supplies WHERE status = 'active' AND quantity > 5 LIMIT 1");
    $supply = $supply_r->fetch(\PDO::FETCH_ASSOC);

    $cartSvc->addItem(1, $supply['id'], 1);
    $order = $checkoutSvc->createOrderFromCart(1, [
        'payment_method' => 'cash_on_delivery',
        'delivery_address' => '123 SQL Test St',
        'notes' => 'SQL test order',
        'shipping_fee' => 100,
    ]);
    if (!isset($order['id'])) throw new \RuntimeException('Order not created');
    return "checkout OK, order_id={$order['id']}";
});

// ═══════════════════════════════════════
// PRINT RESULTS
// ═══════════════════════════════════════
echo PHP_EOL . "============================================" . PHP_EOL;
echo "  SQL ERROR TEST RESULTS" . PHP_EOL;
echo "============================================" . PHP_EOL . PHP_EOL;

foreach ($results as $r) {
    $icon = $r['status'] === 'PASS' ? 'PASS' : 'FAIL';
    $detail = $r['detail'] ? "  ({$r['detail']})" : '';
    echo "  [$icon] {$r['name']}$detail" . PHP_EOL;
}

echo PHP_EOL . "============================================" . PHP_EOL;
echo "  TOTAL: " . ($passed + $failed) . "  |  PASS: $passed  |  FAIL: $failed" . PHP_EOL;
echo "============================================" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
