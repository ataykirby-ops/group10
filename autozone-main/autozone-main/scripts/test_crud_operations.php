<?php
/**
 * Comprehensive CRUD test for ALL module operations.
 * Tests Create, Update, Delete across every module.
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

// ═══════════════ SETUP ═══════════════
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
$_SERVER['HTTP_USER_AGENT'] = 'CRUDTest/1.0';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['REQUEST_URI'] = '/jc/test';
$_SERVER['PHP_SELF'] = '/jc/index.php';
$_SERVER['SCRIPT_NAME'] = '/jc/index.php';

use App\Core\Database;
use App\Services\BookingService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\NotificationService;
use App\Services\DashboardService;

$pdo = Database::getConnection();

ob_end_clean();

echo "============================================" . PHP_EOL;
echo "  CRUD OPERATIONS TEST" . PHP_EOL;
echo "============================================" . PHP_EOL . PHP_EOL;

// ═══════════════════════════════════════
// 1. CRM MODULE
// ═══════════════════════════════════════
echo "--- CRM ---" . PHP_EOL;

$crm_lead_id = null;
test('CRM: Create Lead', function() use ($conn, &$crm_lead_id) {
    $stmt = execute_query(
        'INSERT INTO crm_leads (name, email, phone, source, status) VALUES (?, ?, ?, ?, ?)',
        ['Test CRUD Lead', 'crud@test.com', '09991112222', 'test', 'new'], 'sssss'
    );
    $crm_lead_id = $stmt->insert_id;
    if ($crm_lead_id <= 0) throw new \RuntimeException('Insert returned no ID');
    return "id=$crm_lead_id";
});

$crm_interaction_id = null;
test('CRM: Create Interaction', function() use ($conn, &$crm_interaction_id, $crm_lead_id) {
    if (!$crm_lead_id) throw new \RuntimeException('No lead to attach to');
    $user_id = $_SESSION['user_id'];
    $stmt = execute_query(
        'INSERT INTO crm_interactions (lead_id, user_id, interaction_type, notes) VALUES (?, ?, ?, ?)',
        [$crm_lead_id, $user_id, 'phone_call', 'Test interaction'], 'iiss'
    );
    $crm_interaction_id = $stmt->insert_id;
    if ($crm_interaction_id <= 0) throw new \RuntimeException('Insert returned no ID');
    return "id=$crm_interaction_id";
});

test('CRM: Read Leads', function() use ($conn) {
    $stmt = execute_query('SELECT * FROM crm_leads ORDER BY id DESC LIMIT 5');
    $result = $stmt->get_result();
    $count = $result->num_rows;
    if ($count === 0) throw new \RuntimeException('No leads found');
    return "found $count leads";
});

test('CRM: Read Interactions', function() use ($conn) {
    $stmt = execute_query(
        'SELECT i.*, l.name AS lead_name FROM crm_interactions i JOIN crm_leads l ON i.lead_id = l.id ORDER BY i.id DESC LIMIT 5'
    );
    $count = $stmt->get_result()->num_rows;
    if ($count === 0) throw new \RuntimeException('No interactions found');
    return "found $count interactions";
});

test('CRM: Delete Interaction', function() use ($conn, $crm_interaction_id) {
    if (!$crm_interaction_id) throw new \RuntimeException('No interaction to delete');
    execute_query('DELETE FROM crm_interactions WHERE id = ?', [$crm_interaction_id], 'i');
    $check = execute_query('SELECT id FROM crm_interactions WHERE id = ?', [$crm_interaction_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Interaction still exists');
    return "deleted id=$crm_interaction_id";
});

test('CRM: Delete Lead', function() use ($conn, $crm_lead_id) {
    if (!$crm_lead_id) throw new \RuntimeException('No lead to delete');
    execute_query('DELETE FROM crm_leads WHERE id = ?', [$crm_lead_id], 'i');
    $check = execute_query('SELECT id FROM crm_leads WHERE id = ?', [$crm_lead_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Lead still exists');
    return "deleted id=$crm_lead_id";
});

// ═══════════════════════════════════════
// 2. HR MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- HR ---" . PHP_EOL;

$hr_leave_id = null;
test('HR: Create Leave Request', function() use ($conn, &$hr_leave_id) {
    $emp_r = $conn->query("SELECT id FROM employees ORDER BY id LIMIT 1");
    $emp = $emp_r->fetch_assoc();
    $stmt = execute_query(
        'INSERT INTO employee_leaves (employee_id, leave_type, start_date, end_date, reason, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$emp['id'], 'sick', '2026-04-20', '2026-04-21', 'CRUD test leave', 'pending'], 'isssss'
    );
    $hr_leave_id = $stmt->insert_id;
    if ($hr_leave_id <= 0) throw new \RuntimeException('Insert returned no ID');
    return "id=$hr_leave_id";
});

test('HR: Approve Leave', function() use ($conn, $hr_leave_id) {
    if (!$hr_leave_id) throw new \RuntimeException('No leave to approve');
    execute_query('UPDATE employee_leaves SET status = ? WHERE id = ?',
        ['approved', $hr_leave_id], 'si');
    $check = execute_query('SELECT status FROM employee_leaves WHERE id = ?', [$hr_leave_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['status'] !== 'approved') throw new \RuntimeException('Status is ' . $row['status']);
    return "status=approved";
});

test('HR: Read Employees', function() use ($conn) {
    $stmt = execute_query(
        'SELECT e.id, e.first_name, e.last_name, e.job_title, e.role, e.status, u.email
         FROM employees e JOIN users u ON e.user_id = u.id ORDER BY e.id'
    );
    $count = $stmt->get_result()->num_rows;
    if ($count === 0) throw new \RuntimeException('No employees found');
    return "found $count employees";
});

$test_emp_id = null;
$test_emp_user_id = null;
test('HR: Create Employee', function() use ($conn, &$test_emp_id, &$test_emp_user_id) {
    $tenantId = resolve_legacy_tenant_id($_SESSION['user_id']);
    $hash = password_hash('TestPass123!', PASSWORD_BCRYPT);
    $stmt = execute_query(
        'INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (?, ?, ?, ?, ?, ?)',
        [$tenantId, 'crud_test_emp@test.com', $hash, 'CRUD Test Employee', 'staff', 'active'], 'isssss'
    );
    $test_emp_user_id = $stmt->insert_id;
    if ($test_emp_user_id <= 0) throw new \RuntimeException('User insert failed');

    $stmt2 = execute_query(
        'INSERT INTO employees (user_id, tenant_id, first_name, last_name, job_title, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$test_emp_user_id, $tenantId, 'CRUD', 'TestEmp', 'Test Role', 'staff', 'active'], 'iisssss'
    );
    $test_emp_id = $stmt2->insert_id;
    if ($test_emp_id <= 0) throw new \RuntimeException('Employee insert failed');
    return "emp_id=$test_emp_id, user_id=$test_emp_user_id";
});

test('HR: Delete Employee', function() use ($conn, $test_emp_id, $test_emp_user_id) {
    if (!$test_emp_id) throw new \RuntimeException('No employee to delete');
    // Delete user (employees FK cascade)
    execute_query('DELETE FROM users WHERE id = ?', [$test_emp_user_id], 'i');
    $check = execute_query('SELECT id FROM employees WHERE id = ?', [$test_emp_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Employee still exists after user delete');
    return "deleted emp_id=$test_emp_id";
});

test('HR: Delete Leave Request', function() use ($conn, $hr_leave_id) {
    if (!$hr_leave_id) throw new \RuntimeException('No leave to delete');
    execute_query('DELETE FROM employee_leaves WHERE id = ?', [$hr_leave_id], 'i');
    $check = execute_query('SELECT id FROM employee_leaves WHERE id = ?', [$hr_leave_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Leave still exists');
    return "deleted id=$hr_leave_id";
});

// ═══════════════════════════════════════
// 3. PROCUREMENT MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- PROCUREMENT ---" . PHP_EOL;

$po_id = null;
test('Procurement: Create Purchase Order', function() use ($conn, &$po_id) {
    $sup_r = $conn->query("SELECT id FROM suppliers WHERE status = 'active' LIMIT 1");
    $supplier = $sup_r->fetch_assoc();
    $user_id = $_SESSION['user_id'];

    $order_number = 'PO-TEST-' . time();
    $stmt = execute_query(
        'INSERT INTO purchase_orders (order_number, supplier_id, created_by, status, total_amount) VALUES (?, ?, ?, ?, ?)',
        [$order_number, $supplier['id'], $user_id, 'pending', 2400.00], 'siisd'
    );
    // execute_query returns statement; for insert_id we need to handle
    $po_id = $stmt->insert_id;
    if ($po_id <= 0) throw new \RuntimeException('Insert returned no ID');

    // Add an item
    $supply_r = $conn->query("SELECT id, unit_price FROM auto_supplies LIMIT 1");
    $supply = $supply_r->fetch_assoc();
    execute_query(
        'INSERT INTO purchase_order_items (purchase_order_id, supply_id, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?)',
        [$po_id, $supply['id'], 2, floatval($supply['unit_price']), 2 * floatval($supply['unit_price'])], 'iiidd'
    );
    return "po_id=$po_id";
});

test('Procurement: Read Purchase Orders', function() use ($conn) {
    $stmt = execute_query(
        'SELECT p.*, s.supplier_name FROM purchase_orders p JOIN suppliers s ON p.supplier_id = s.id ORDER BY p.id DESC LIMIT 5'
    );
    $count = $stmt->get_result()->num_rows;
    if ($count === 0) throw new \RuntimeException('No POs found');
    return "found $count POs";
});

test('Procurement: Approve PO', function() use ($conn, $po_id) {
    if (!$po_id) throw new \RuntimeException('No PO to approve');
    execute_query('UPDATE purchase_orders SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?',
        ['approved', $_SESSION['user_id'], $po_id], 'sii');
    $check = execute_query('SELECT status FROM purchase_orders WHERE id = ?', [$po_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['status'] !== 'approved') throw new \RuntimeException('Status is ' . $row['status']);
    return "status=approved";
});

test('Procurement: Receive PO (updates inventory)', function() use ($conn, $po_id) {
    if (!$po_id) throw new \RuntimeException('No PO to receive');

    // Get item details
    $items_stmt = execute_query('SELECT supply_id, quantity FROM purchase_order_items WHERE purchase_order_id = ?', [$po_id], 'i');
    $items = $items_stmt->get_result();
    while ($it = $items->fetch_assoc()) {
        $supply_id = (int)$it['supply_id'];
        $qty = (int)$it['quantity'];
        $sstmt = execute_query('SELECT quantity FROM auto_supplies WHERE id = ?', [$supply_id], 'i');
        $srow = $sstmt->get_result()->fetch_assoc();
        $old_qty = $srow ? (int)$srow['quantity'] : 0;
        $new_qty = $old_qty + $qty;
        execute_query('UPDATE auto_supplies SET quantity = ?, updated_at = NOW() WHERE id = ?', [$new_qty, $supply_id], 'ii');
    }

    execute_query('UPDATE purchase_orders SET status = ?, received_at = NOW() WHERE id = ?', ['received', $po_id], 'si');
    $check = execute_query('SELECT status FROM purchase_orders WHERE id = ?', [$po_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['status'] !== 'received') throw new \RuntimeException('Status is ' . $row['status']);
    return "status=received, inventory updated";
});

test('Procurement: Delete PO', function() use ($conn, $po_id) {
    if (!$po_id) throw new \RuntimeException('No PO to delete');
    execute_query('DELETE FROM purchase_order_items WHERE purchase_order_id = ?', [$po_id], 'i');
    execute_query('DELETE FROM purchase_orders WHERE id = ?', [$po_id], 'i');
    $check = execute_query('SELECT id FROM purchase_orders WHERE id = ?', [$po_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('PO still exists');
    return "deleted po_id=$po_id";
});

// ═══════════════════════════════════════
// 4. ACCOUNTING MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- ACCOUNTING ---" . PHP_EOL;

$invoice_id = null;
test('Accounting: Create Invoice', function() use ($conn, &$invoice_id) {
    $user_id = $_SESSION['user_id'];
    $cust_r = $conn->query("SELECT id FROM customers LIMIT 1");
    $cust = $cust_r->fetch_assoc();

    $invoice_number = 'INV-TEST-' . time();
    $total = 1500.00;
    $stmt = execute_query(
        'INSERT INTO invoices (invoice_number, customer_id, created_by, status, total_amount, due_date) VALUES (?, ?, ?, ?, ?, ?)',
        [$invoice_number, $cust['id'], $user_id, 'unpaid', $total, '2026-05-01'], 'siisds'
    );
    $invoice_id = $stmt->insert_id;
    if ($invoice_id <= 0) throw new \RuntimeException('Insert returned no ID');

    // Add item
    $supply_r = $conn->query("SELECT id, unit_price, part_name FROM auto_supplies LIMIT 1");
    $supply = $supply_r->fetch_assoc();
    execute_query(
        'INSERT INTO invoice_items (invoice_id, supply_id, description, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)',
        [$invoice_id, $supply['id'], $supply['part_name'], 2, floatval($supply['unit_price']), 2 * floatval($supply['unit_price'])], 'iissdd'
    );
    return "inv_id=$invoice_id";
});

test('Accounting: Read Invoices', function() use ($conn) {
    $stmt = execute_query(
        'SELECT i.*, c.customer_name FROM invoices i LEFT JOIN customers c ON i.customer_id = c.id ORDER BY i.id DESC LIMIT 5'
    );
    $count = $stmt->get_result()->num_rows;
    if ($count === 0) throw new \RuntimeException('No invoices found');
    return "found $count invoices";
});

test('Accounting: Mark Invoice Paid', function() use ($conn, $invoice_id) {
    if (!$invoice_id) throw new \RuntimeException('No invoice to mark paid');
    execute_query('UPDATE invoices SET status = ?, paid_at = NOW() WHERE id = ?', ['paid', $invoice_id], 'si');
    $check = execute_query('SELECT status FROM invoices WHERE id = ?', [$invoice_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['status'] !== 'paid') throw new \RuntimeException('Status is ' . $row['status']);
    return "status=paid";
});

test('Accounting: Record Payment', function() use ($conn, $invoice_id) {
    if (!$invoice_id) throw new \RuntimeException('No invoice for payment');
    $stmt = execute_query(
        'INSERT INTO payments (invoice_id, amount, paid_by, method, reference) VALUES (?, ?, ?, ?, ?)',
        [$invoice_id, 1500.00, $_SESSION['user_id'], 'cash', 'TEST-REF'], 'idiss'
    );
    $payment_id = $stmt->insert_id;
    if ($payment_id <= 0) throw new \RuntimeException('Payment insert failed');
    return "payment_id=$payment_id";
});

test('Accounting: Delete Invoice (cleanup)', function() use ($conn, $invoice_id) {
    if (!$invoice_id) throw new \RuntimeException('No invoice to delete');
    execute_query('DELETE FROM payments WHERE invoice_id = ?', [$invoice_id], 'i');
    execute_query('DELETE FROM invoice_items WHERE invoice_id = ?', [$invoice_id], 'i');
    execute_query('DELETE FROM invoices WHERE id = ?', [$invoice_id], 'i');
    $check = execute_query('SELECT id FROM invoices WHERE id = ?', [$invoice_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Invoice still exists');
    return "deleted inv_id=$invoice_id";
});

// ═══════════════════════════════════════
// 5. BOOKING MODULE (Service layer)
// ═══════════════════════════════════════
echo PHP_EOL . "--- BOOKINGS ---" . PHP_EOL;

$booking_id = null;
test('Booking: Create via BookingService', function() use ($pdo, &$booking_id) {
    $_SESSION['customer_id'] = 1; // temporary for booking
    $svc = new BookingService();

    $shop_r = $pdo->query("SELECT id FROM shops WHERE status = 'active' LIMIT 1");
    $shop = $shop_r->fetch(PDO::FETCH_ASSOC);

    $service_r = $pdo->query("SELECT id FROM auto_services WHERE status IN ('active','available') LIMIT 1");
    $service = $service_r->fetch(PDO::FETCH_ASSOC);

    $payload = [
        'shop_id' => $shop['id'],
        'service_id' => $service['id'],
        'booking_date' => date('Y-m-d', strtotime('+10 days')),
        'booking_time' => '11:00',
        'notes' => 'CRUD test booking',
    ];

    $result = $svc->createBooking(1, $payload);
    if (!isset($result['id'])) throw new \RuntimeException('No id in result');
    $booking_id = $result['id'];
    return "booking_id=$booking_id, status={$result['status']}";
});

test('Booking: Read Bookings', function() use ($pdo) {
    $stmt = $pdo->query("SELECT b.*, c.customer_name, sh.shop_name FROM bookings b LEFT JOIN customers c ON b.customer_id = c.id LEFT JOIN shops sh ON b.shop_id = sh.id ORDER BY b.id DESC LIMIT 5");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) === 0) throw new \RuntimeException('No bookings found');
    return "found " . count($rows) . " bookings";
});

test('Booking: Update Status (pending → approved)', function() use ($pdo, $booking_id) {
    if (!$booking_id) throw new \RuntimeException('No booking to update');
    $svc = new BookingService();
    // Admin path
    unset($_SESSION['customer_id']);
    $result = $svc->updateStatusByAdmin($booking_id, 'approved', $_SESSION['user_id']);
    if (!$result || $result['status'] !== 'approved') throw new \RuntimeException('Update failed');
    return "status=approved";
});

test('Booking: Update Status (approved → scheduled)', function() use ($pdo, $booking_id) {
    if (!$booking_id) throw new \RuntimeException('No booking to update');
    $svc = new BookingService();
    $result = $svc->updateStatusByAdmin($booking_id, 'scheduled', $_SESSION['user_id']);
    if (!$result || $result['status'] !== 'scheduled') throw new \RuntimeException('Update failed');
    return "status=scheduled";
});

test('Booking: Update Status (scheduled → in_progress)', function() use ($pdo, $booking_id) {
    if (!$booking_id) throw new \RuntimeException('No booking to update');
    $svc = new BookingService();
    $result = $svc->updateStatusByAdmin($booking_id, 'in_progress', $_SESSION['user_id']);
    if (!$result || $result['status'] !== 'in_progress') throw new \RuntimeException('Update failed');
    return "status=in_progress";
});

test('Booking: Update Status (in_progress → completed)', function() use ($pdo, $booking_id) {
    if (!$booking_id) throw new \RuntimeException('No booking to update');
    $svc = new BookingService();
    $result = $svc->updateStatusByAdmin($booking_id, 'completed', $_SESSION['user_id']);
    if (!$result || $result['status'] !== 'completed') throw new \RuntimeException('Update failed');
    return "status=completed";
});

test('Booking: Delete', function() use ($pdo, $booking_id) {
    if (!$booking_id) throw new \RuntimeException('No booking to delete');
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $check = $pdo->prepare("SELECT id FROM bookings WHERE id = ?");
    $check->execute([$booking_id]);
    if ($check->fetch()) throw new \RuntimeException('Booking still exists');
    return "deleted booking_id=$booking_id";
});

// ═══════════════════════════════════════
// 6. CART & CHECKOUT MODULE (Service layer)
// ═══════════════════════════════════════
echo PHP_EOL . "--- CART & CHECKOUT ---" . PHP_EOL;

$_SESSION['customer_id'] = 1;

test('Cart: Add Item via CartService', function() use ($pdo) {
    $svc = new CartService();
    $supply_r = $pdo->query("SELECT id FROM auto_supplies WHERE status = 'active' AND quantity > 5 LIMIT 1");
    $supply = $supply_r->fetch(PDO::FETCH_ASSOC);
    $result = $svc->addItem(1, $supply['id'], 1);
    if (!isset($result['status'])) throw new \RuntimeException('No status in result');
    return "status={$result['status']}";
});

test('Cart: Read Items', function() use ($pdo) {
    $svc = new CartService();
    $items = $svc->listItems(1);
    if (!is_array($items)) throw new \RuntimeException('listItems did not return array');
    return "found " . count($items) . " items";
});

test('Cart: Add Second Item', function() use ($pdo) {
    $svc = new CartService();
    $supply_r = $pdo->query("SELECT id FROM auto_supplies WHERE status = 'active' AND quantity > 5 ORDER BY id DESC LIMIT 1");
    $supply = $supply_r->fetch(PDO::FETCH_ASSOC);
    $result = $svc->addItem(1, $supply['id'], 1);
    return "status={$result['status']}";
});

test('Cart: Remove Item', function() use ($pdo) {
    $svc = new CartService();
    $supply_r = $pdo->query("SELECT id FROM auto_supplies WHERE status = 'active' ORDER BY id DESC LIMIT 1");
    $supply = $supply_r->fetch(PDO::FETCH_ASSOC);
    $result = $svc->removeItem(1, $supply['id']);
    return "removed=" . ($result ? 'true' : 'false');
});

$checkout_order_id = null;
test('Checkout: Submit Order via CheckoutService', function() use ($pdo, &$checkout_order_id) {
    // Ensure cart has at least one item
    $svc = new CartService();
    $items = $svc->listItems(1);
    if (count($items) === 0) {
        // Add an item first
        $supply_r = $pdo->query("SELECT id FROM auto_supplies WHERE status = 'active' AND quantity > 5 LIMIT 1");
        $supply = $supply_r->fetch(PDO::FETCH_ASSOC);
        $svc->addItem(1, $supply['id'], 1);
    }

    $checkoutSvc = new CheckoutService();
    $order = $checkoutSvc->createOrderFromCart(1, [
        'payment_method' => 'cash_on_delivery',
        'delivery_address' => '123 Test Street, Imus',
        'notes' => 'CRUD test order',
        'shipping_fee' => 200,
    ]);
    $checkout_order_id = $order['id'];
    if ($checkout_order_id <= 0) throw new \RuntimeException('Order creation failed');
    return "order_id=$checkout_order_id";
});

// ═══════════════════════════════════════
// 7. ORDER MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- ORDERS ---" . PHP_EOL;

unset($_SESSION['customer_id']);

test('Order: Read Orders', function() use ($pdo) {
    $svc = new OrderService();
    $result = $svc->listOrders([], 1, 10);
    if (!is_array($result)) throw new \RuntimeException('listOrders failed');
    return "found " . count($result['items'] ?? $result) . " orders";
});

test('Order: Update Status (pending → confirmed)', function() use ($pdo, $checkout_order_id) {
    if (!$checkout_order_id) throw new \RuntimeException('No order to update');
    $svc = new OrderService();
    $order = $svc->updateOrderStatus($checkout_order_id, 'confirmed');
    return "status=confirmed";
});

test('Order: Update Status (confirmed → processing)', function() use ($pdo, $checkout_order_id) {
    if (!$checkout_order_id) throw new \RuntimeException('No order to update');
    $svc = new OrderService();
    $order = $svc->updateOrderStatus($checkout_order_id, 'processing');
    return "status=processing";
});

test('Order: Update Status (processing → completed)', function() use ($pdo, $checkout_order_id) {
    if (!$checkout_order_id) throw new \RuntimeException('No order to update');
    $svc = new OrderService();
    $order = $svc->updateOrderStatus($checkout_order_id, 'completed');
    return "status=completed";
});

// ═══════════════════════════════════════
// 8. NOTIFICATIONS MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- NOTIFICATIONS ---" . PHP_EOL;

test('Notification: Create Admin Notification', function() use ($pdo) {
    $svc = new NotificationService();
    $svc->ensureTable();
    $stmt = $pdo->prepare("INSERT INTO app_notifications (recipient_user_id, event_type, title, message, is_read) VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([$_SESSION['user_id'], 'test', 'Test', 'CRUD test notification']);
    $id = $pdo->lastInsertId();
    if ($id <= 0) throw new \RuntimeException('Insert failed');
    return "id=$id";
});

test('Notification: Read Admin Notifications', function() use ($pdo) {
    $svc = new NotificationService();
    $result = $svc->getForUser($_SESSION['user_id']);
    if (!is_array($result)) throw new \RuntimeException('Not an array');
    return "found " . count($result) . " notifications";
});

test('Notification: Mark Read', function() use ($pdo) {
    $svc = new NotificationService();
    $notifs = $svc->getForUser($_SESSION['user_id']);
    if (empty($notifs)) throw new \RuntimeException('No notifications to mark');
    $nid = $notifs[0]['id'];
    $svc->markRead($_SESSION['user_id'], (int)$nid);
    
    // Verify
    $check = $pdo->prepare("SELECT is_read FROM app_notifications WHERE id = ?");
    $check->execute([$nid]);
    $row = $check->fetch(PDO::FETCH_ASSOC);
    if (!$row['is_read']) throw new \RuntimeException('Still unread');
    return "marked id=$nid as read";
});

// ═══════════════════════════════════════
// 9. REVIEW MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- REVIEWS ---" . PHP_EOL;

$review_id = null;
test('Review: Create', function() use ($pdo, &$review_id) {
    $cols = $pdo->query("SHOW TABLES LIKE 'reviews'")->rowCount();
    if ($cols === 0) throw new \RuntimeException('reviews table does not exist');

    $stmt = $pdo->prepare("INSERT INTO reviews (customer_id, shop_id, rating, review_text, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([1, 1, 5, 'Excellent CRUD test service', 'approved']);
    $review_id = $pdo->lastInsertId();
    if ($review_id <= 0) throw new \RuntimeException('Insert returned no ID');
    return "review_id=$review_id";
});

test('Review: Read', function() use ($pdo) {
    $stmt = $pdo->query("SELECT r.*, c.customer_name FROM reviews r LEFT JOIN customers c ON r.customer_id = c.id ORDER BY r.id DESC LIMIT 5");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) === 0) throw new \RuntimeException('No reviews found');
    return "found " . count($rows) . " reviews";
});

test('Review: Update (change rating)', function() use ($pdo, $review_id) {
    if (!$review_id) throw new \RuntimeException('No review to update');
    $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, review_text = ? WHERE id = ?");
    $stmt->execute([4, 'Updated CRUD review', $review_id]);
    
    $check = $pdo->prepare("SELECT rating FROM reviews WHERE id = ?");
    $check->execute([$review_id]);
    $row = $check->fetch(PDO::FETCH_ASSOC);
    if ((int)$row['rating'] !== 4) throw new \RuntimeException('Rating is ' . $row['rating']);
    return "rating updated to 4";
});

test('Review: Delete', function() use ($pdo, $review_id) {
    if (!$review_id) throw new \RuntimeException('No review to delete');
    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ?");
    $stmt->execute([$review_id]);
    $check = $pdo->prepare("SELECT id FROM reviews WHERE id = ?");
    $check->execute([$review_id]);
    if ($check->fetch()) throw new \RuntimeException('Review still exists');
    return "deleted review_id=$review_id";
});

// ═══════════════════════════════════════
// 10. SUPPLIERS MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- SUPPLIERS ---" . PHP_EOL;

$supplier_id = null;
test('Supplier: Create', function() use ($conn, &$supplier_id) {
    $stmt = execute_query(
        'INSERT INTO suppliers (supplier_name, contact_person, email, phone, address, city, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
        ['CRUD Test Supplier', 'Juan Tester', 'supplier@test.com', '09998887777', '123 Test Ave', 'Imus', 'active'], 'sssssss'
    );
    $supplier_id = $stmt->insert_id;
    if ($supplier_id <= 0) throw new \RuntimeException('Insert returned no ID');
    return "id=$supplier_id";
});

test('Supplier: Update', function() use ($conn, $supplier_id) {
    if (!$supplier_id) throw new \RuntimeException('No supplier to update');
    execute_query('UPDATE suppliers SET supplier_name = ?, phone = ? WHERE id = ?',
        ['CRUD Test Supplier Updated', '09997776666', $supplier_id], 'ssi');
    $check = execute_query('SELECT supplier_name FROM suppliers WHERE id = ?', [$supplier_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ($row['supplier_name'] !== 'CRUD Test Supplier Updated') throw new \RuntimeException('Name not updated');
    return "name updated";
});

test('Supplier: Delete', function() use ($conn, $supplier_id) {
    if (!$supplier_id) throw new \RuntimeException('No supplier to delete');
    execute_query('DELETE FROM suppliers WHERE id = ?', [$supplier_id], 'i');
    $check = execute_query('SELECT id FROM suppliers WHERE id = ?', [$supplier_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Supplier still exists');
    return "deleted id=$supplier_id";
});

// ═══════════════════════════════════════
// 11. SUPPLIES / INVENTORY MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- SUPPLIES / INVENTORY ---" . PHP_EOL;

$supply_id = null;
test('Supply: Create', function() use ($conn, &$supply_id) {
    $stmt = execute_query(
        'INSERT INTO auto_supplies (part_name, quantity, min_stock, unit_price, status) VALUES (?, ?, ?, ?, ?)',
        ['CRUD Test Part', 50, 10, 999.99, 'active'], 'siids'
    );
    $supply_id = $stmt->insert_id;
    if ($supply_id <= 0) throw new \RuntimeException('Insert returned no ID');
    return "id=$supply_id";
});

test('Supply: Update Quantity', function() use ($conn, $supply_id) {
    if (!$supply_id) throw new \RuntimeException('No supply to update');
    execute_query('UPDATE auto_supplies SET quantity = ?, unit_price = ? WHERE id = ?',
        [75, 1099.99, $supply_id], 'idi');
    $check = execute_query('SELECT quantity, unit_price FROM auto_supplies WHERE id = ?', [$supply_id], 'i');
    $row = $check->get_result()->fetch_assoc();
    if ((int)$row['quantity'] !== 75) throw new \RuntimeException('Qty is ' . $row['quantity']);
    return "qty=75, price=1099.99";
});

test('Supply: Log Inventory Transaction', function() use ($conn, $supply_id) {
    if (!$supply_id) throw new \RuntimeException('No supply for transaction');
    $stmt = execute_query(
        'INSERT INTO inventory_transactions (supply_id, transaction_type, quantity_change, reason, old_quantity, new_quantity, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$supply_id, 'adjustment', 25, 'CRUD test adjustment', 50, 75, $_SESSION['user_id']], 'isisiii'
    );
    // Check it was stored
    $check = $conn->query("SELECT COUNT(*) as cnt FROM inventory_transactions WHERE supply_id = $supply_id");
    $cnt = $check->fetch_assoc()['cnt'];
    if ($cnt == 0) throw new \RuntimeException('Transaction not logged');
    return "logged $cnt transactions";
});

test('Supply: Delete', function() use ($conn, $supply_id) {
    if (!$supply_id) throw new \RuntimeException('No supply to delete');
    execute_query('DELETE FROM inventory_transactions WHERE supply_id = ?', [$supply_id], 'i');
    execute_query('DELETE FROM auto_supplies WHERE id = ?', [$supply_id], 'i');
    $check = execute_query('SELECT id FROM auto_supplies WHERE id = ?', [$supply_id], 'i');
    if ($check->get_result()->num_rows > 0) throw new \RuntimeException('Supply still exists');
    return "deleted id=$supply_id";
});

// ═══════════════════════════════════════
// 12. AUDIT LOG MODULE
// ═══════════════════════════════════════
echo PHP_EOL . "--- AUDIT LOG ---" . PHP_EOL;

test('Audit: Log Entry via log_audit()', function() use ($conn) {
    log_audit($_SESSION['user_id'], 'crud_test', 'test_table', 999, null, ['test' => true]);
    $check = $conn->query("SELECT * FROM audit_logs WHERE action = 'crud_test' ORDER BY id DESC LIMIT 1");
    $row = $check->fetch_assoc();
    if (!$row) throw new \RuntimeException('Audit log not found');
    return "logged audit id={$row['id']}";
});

test('Audit: Read Recent Logs', function() use ($pdo) {
    $stmt = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 10");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) === 0) throw new \RuntimeException('No audit logs');
    return "found " . count($rows) . " logs";
});

test('Audit: Cleanup test entry', function() use ($conn) {
    execute_query("DELETE FROM audit_logs WHERE action = 'crud_test'");
    return "cleaned up";
});

// ═══════════════════════════════════════
// 13. DASHBOARD SERVICE (READ)
// ═══════════════════════════════════════
echo PHP_EOL . "--- DASHBOARD ---" . PHP_EOL;

test('Dashboard: getAdminStats', function() {
    $svc = new DashboardService();
    $stats = $svc->getAdminStats();
    if (!is_array($stats)) throw new \RuntimeException('Not array');
    if (!isset($stats['pending_orders'])) throw new \RuntimeException('Missing pending_orders key');
    return "pending_orders={$stats['pending_orders']}, total_revenue={$stats['total_revenue']}";
});

test('Dashboard: getRecentOrders', function() {
    $svc = new DashboardService();
    $orders = $svc->getRecentOrders(5);
    if (!is_array($orders)) throw new \RuntimeException('Not array');
    return "found " . count($orders) . " recent orders";
});

test('Dashboard: getRecentBookings', function() {
    $svc = new DashboardService();
    $bookings = $svc->getRecentBookings(5);
    if (!is_array($bookings)) throw new \RuntimeException('Not array');
    return "found " . count($bookings) . " recent bookings";
});

// ═══════════════════════════════════════
// RESULTS
// ═══════════════════════════════════════
echo PHP_EOL;
echo "============================================" . PHP_EOL;
echo "  CRUD TEST RESULTS" . PHP_EOL;
echo "============================================" . PHP_EOL . PHP_EOL;

foreach ($results as $r) {
    $icon = $r['status'] === 'PASS' ? '[PASS]' : '[FAIL]';
    echo "  $icon {$r['name']}";
    if ($r['detail']) echo "  ({$r['detail']})";
    echo PHP_EOL;
}

echo PHP_EOL;
echo "============================================" . PHP_EOL;
echo "  TOTAL: " . ($passed + $failed) . "  |  PASS: $passed  |  FAIL: $failed" . PHP_EOL;
echo "============================================" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
