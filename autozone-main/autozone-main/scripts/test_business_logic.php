<?php
/**
 * Business Logic Integration Test
 * 
 * Tests all critical business flows end-to-end via the service layer.
 * Run: C:\xampp\php\php.exe scripts/test_business_logic.php
 */

require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

use App\Core\Database;
use App\Services\BookingService;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\NotificationService;
use App\Services\AuditService;
use App\Services\RbacService;
use App\Services\DashboardService;
use App\Services\CustomerDashboardService;
use App\Services\DssRecommendationService;
use App\Services\InventoryAlertService;
use App\Services\OperationsIntegrationService;
use App\Services\SchemaInspectorService;
use App\Models\User;
use App\Models\Customer;

$pdo = Database::getConnection();
$passed = 0;
$failed = 0;
$tests = [];

function fetchFixtureRow(PDO $pdo, string $sql, array $params = []): ?array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function requireFixtureRow(?array $row, string $label): array {
    if (!$row) {
        throw new \RuntimeException('Missing fixture: ' . $label);
    }
    return $row;
}

function fixture(string $path) {
    $current = $GLOBALS['testFixture'] ?? [];
    foreach (explode('.', $path) as $segment) {
        if (!is_array($current) || !array_key_exists($segment, $current)) {
            throw new \RuntimeException('Fixture path not found: ' . $path);
        }
        $current = $current[$segment];
    }
    return $current;
}

function resolveTestFixture(PDO $pdo): array {
    $sessionUser = requireFixtureRow(fetchFixtureRow($pdo, "
        SELECT id, email, full_name, role, tenant_id
        FROM users
        WHERE COALESCE(status, 'active') = 'active'
        ORDER BY
            CASE LOWER(COALESCE(role, ''))
                WHEN 'admin' THEN 0
                WHEN 'owner' THEN 1
                WHEN 'manager' THEN 2
                ELSE 3
            END,
            id ASC
        LIMIT 1
    "), 'active session user');

    $rbacUser = requireFixtureRow(fetchFixtureRow($pdo, "
        SELECT
            u.id,
            u.email,
            u.full_name,
            u.role,
            u.tenant_id,
            e.id AS staff_id
        FROM users u
        LEFT JOIN employees e ON e.user_id = u.id
        WHERE COALESCE(u.status, 'active') = 'active'
        ORDER BY
            CASE WHEN e.id IS NULL THEN 1 ELSE 0 END,
            CASE LOWER(COALESCE(u.role, ''))
                WHEN 'manager' THEN 0
                WHEN 'admin' THEN 1
                WHEN 'owner' THEN 2
                ELSE 3
            END,
            u.id ASC
        LIMIT 1
    "), 'RBAC-capable user');

    $customer = requireFixtureRow(fetchFixtureRow($pdo, "
        SELECT id, customer_name, email, status
        FROM customers
        WHERE COALESCE(status, 'active') = 'active'
          AND COALESCE(email, '') <> ''
        ORDER BY id ASC
        LIMIT 1
    "), 'active customer');

    $shop = requireFixtureRow(fetchFixtureRow($pdo, "
        SELECT id
        FROM shops
        WHERE COALESCE(status, 'active') = 'active'
        ORDER BY id ASC
        LIMIT 1
    "), 'active shop');

    $service = requireFixtureRow(fetchFixtureRow($pdo, "
        SELECT id
        FROM auto_services
        WHERE COALESCE(status, 'active') IN ('active', 'available')
        ORDER BY id ASC
        LIMIT 1
    "), 'active service');

    $supply = requireFixtureRow(fetchFixtureRow($pdo, "
        SELECT id, part_name
        FROM auto_supplies
        WHERE LOWER(COALESCE(status, 'active')) = 'active'
          AND quantity >= 5
        ORDER BY id ASC
        LIMIT 1
    "), 'active in-stock supply');

    return [
        'session_user' => [
            'id' => (int) $sessionUser['id'],
            'email' => (string) $sessionUser['email'],
            'role' => (string) $sessionUser['role'],
            'tenant_id' => (int) $sessionUser['tenant_id'],
        ],
        'rbac_user' => [
            'id' => (int) $rbacUser['id'],
            'email' => (string) $rbacUser['email'],
            'role' => (string) $rbacUser['role'],
            'tenant_id' => (int) $rbacUser['tenant_id'],
            'staff_id' => isset($rbacUser['staff_id']) ? (int) $rbacUser['staff_id'] : null,
        ],
        'customer' => [
            'id' => (int) $customer['id'],
            'email' => (string) $customer['email'],
            'name' => (string) $customer['customer_name'],
        ],
        'shop' => [
            'id' => (int) $shop['id'],
        ],
        'service' => [
            'id' => (int) $service['id'],
        ],
        'supply' => [
            'id' => (int) $supply['id'],
            'part_name' => (string) $supply['part_name'],
        ],
    ];
}

$testFixture = resolveTestFixture($pdo);
$GLOBALS['testFixture'] = $testFixture;

// Mock session for testing using live fixture records
$_SESSION['user_id'] = fixture('session_user.id');
$_SESSION['customer_id'] = fixture('customer.id');
$_SESSION['role'] = fixture('session_user.role');
$_SESSION['user_role'] = fixture('session_user.role');
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'BusinessLogicTest/1.0';
$_SERVER['SCRIPT_NAME'] = '/jc/scripts/test_business_logic.php';

function test(string $name, callable $fn) {
    global $passed, $failed, $tests;
    try {
        $result = $fn();
        if ($result === false) {
            throw new \RuntimeException('Returned false');
        }
        echo "  [PASS] $name\n";
        $passed++;
        $tests[$name] = true;
    } catch (\Throwable $e) {
        echo "  [FAIL] $name — " . $e->getMessage() . "\n";
        $failed++;
        $tests[$name] = false;
    }
}

echo "\n=== BUSINESS LOGIC INTEGRATION TESTS ===\n\n";

// ═══════════════════════════════════════════════════════════════
echo "--- Core Framework ---\n";
// ═══════════════════════════════════════════════════════════════

test('Database connection works', function() {
    $pdo = Database::getConnection();
    return $pdo instanceof PDO;
});

test('base_url() helper works', function() {
    $url = base_url('dashboard.php');
    return strpos($url, 'dashboard.php') !== false;
});

test('User model find works', function() {
    $model = new User();
    $user = $model->find((int) fixture('session_user.id'));
    return $user && !empty($user['email']);
});

test('User model findByEmail works', function() {
    $model = new User();
    $user = $model->findByEmail((string) fixture('session_user.email'));
    return $user && (int)$user['id'] === (int) fixture('session_user.id');
});

test('Customer model find works', function() {
    $model = new Customer();
    $customer = $model->find((int) fixture('customer.id'));
    return $customer && !empty($customer['customer_name']);
});

test('Customer model findActiveByEmail works', function() {
    $model = new Customer();
    $customer = $model->findActiveByEmail((string) fixture('customer.email'));
    return $customer && (int)$customer['id'] === (int) fixture('customer.id');
});

test('Base Model create works', function() use ($pdo) {
    // Test on a safe table
    $model = new class extends \App\Core\Model {
        protected $table = 'audit_logs';
    };
    $id = $model->create([
        'user_id' => (int) fixture('session_user.id'),
        'action' => 'TEST_BUSINESS_LOGIC',
        'table_name' => 'test',
        'record_id' => 0,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'test',
    ]);
    // Clean up
    $pdo->exec("DELETE FROM audit_logs WHERE action = 'TEST_BUSINESS_LOGIC'");
    return $id > 0;
});

test('Base Model where works', function() {
    $model = new class extends \App\Core\Model {
        protected $table = 'users';
    };
    $users = $model->where('status', 'active');
    return is_array($users) && count($users) > 0;
});

test('Base Model count works', function() {
    $model = new class extends \App\Core\Model {
        protected $table = 'users';
    };
    return $model->count() > 0;
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- RBAC System ---\n";
// ═══════════════════════════════════════════════════════════════

test('RbacService getStaffAccessByUserId', function() {
    $rbac = new RbacService();
    $access = $rbac->getStaffAccessByUserId((int) fixture('rbac_user.id'));
    return $access && isset($access['user_id']) && isset($access['tenant_id']);
});

test('RbacService getUserPermissions', function() {
    $rbac = new RbacService();
    $access = $rbac->getStaffAccessByUserId((int) fixture('rbac_user.id'));
    if (!$access || $access['staff_id'] === null) {
        // Admin/owner - test that it doesn't crash
        return true;
    }
    $perms = $rbac->getUserPermissions((int)$access['staff_id']);
    return is_array($perms);
});

test('RbacService hasPermission (DB function)', function() {
    $rbac = new RbacService();
    $access = $rbac->getStaffAccessByUserId((int) fixture('rbac_user.id'));
    if (!$access || $access['staff_id'] === null) return true;
    // Should not crash
    $result = $rbac->hasPermission((int)$access['staff_id'], 'dashboard.view');
    return is_bool($result);
});

test('RbacService userHasAssignedRoles (DB function)', function() {
    $rbac = new RbacService();
    $access = $rbac->getStaffAccessByUserId((int) fixture('rbac_user.id'));
    if (!$access || $access['staff_id'] === null) return true;
    $result = $rbac->userHasAssignedRoles((int)$access['staff_id']);
    return is_bool($result);
});

test('RbacService fetchModulesWithPermissions', function() {
    $rbac = new RbacService();
    $modules = $rbac->fetchModulesWithPermissions();
    return is_array($modules) && count($modules) > 0;
});

test('RbacService getRolesByTenant', function() {
    $rbac = new RbacService();
    $roles = $rbac->getRolesByTenant((int) fixture('rbac_user.tenant_id'));
    return is_array($roles) && count($roles) > 0;
});

test('RbacService getStaffDirectoryByTenant', function() {
    $rbac = new RbacService();
    $staff = $rbac->getStaffDirectoryByTenant((int) fixture('rbac_user.tenant_id'));
    return is_array($staff) && count($staff) > 0;
});

test('RbacService getJobTitlesByTenant', function() {
    $rbac = new RbacService();
    $titles = $rbac->getJobTitlesByTenant((int) fixture('rbac_user.tenant_id'));
    return is_array($titles);
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Booking System ---\n";
// ═══════════════════════════════════════════════════════════════

test('BookingService listServiceTypes', function() {
    $svc = new BookingService();
    $types = $svc->listServiceTypes();
    return is_array($types) && count($types) > 0;
});

test('BookingService listServices', function() {
    $svc = new BookingService();
    $items = $svc->listServices();
    return is_array($items) && count($items) > 0;
});

test('BookingService listShopServices', function() {
    $svc = new BookingService();
    $items = $svc->listShopServices((int) fixture('shop.id'));
    return is_array($items) && count($items) > 0;
});

test('BookingService createBooking', function() use ($pdo) {
    $svc = new BookingService();
    $futureDate = date('Y-m-d', strtotime('+3 days'));
    $booking = $svc->createBooking((int) fixture('customer.id'), [
        'shop_id' => (int) fixture('shop.id'),
        'service_id' => (int) fixture('service.id'),
        'booking_date' => $futureDate,
        'booking_time' => '10:00',
        'notes' => 'Integration test booking',
    ]);
    
    $success = is_array($booking) && isset($booking['id']);
    
    // Clean up test booking
    if ($success && ($booking['status'] ?? '') !== 'duplicate') {
        $pdo->exec("DELETE FROM bookings WHERE id = " . (int)$booking['id']);
    }
    
    return $success;
});

test('BookingService rejects past dates', function() {
    $svc = new BookingService();
    try {
        $svc->createBooking((int) fixture('customer.id'), [
            'shop_id' => (int) fixture('shop.id'),
            'service_id' => (int) fixture('service.id'),
            'booking_date' => '2020-01-01',
            'booking_time' => '10:00',
        ]);
        return false; // Should have thrown
    } catch (\InvalidArgumentException $e) {
        return strpos($e->getMessage(), 'future') !== false || strpos($e->getMessage(), 'today') !== false;
    }
});

test('BookingService rejects invalid time', function() {
    $svc = new BookingService();
    $futureDate = date('Y-m-d', strtotime('+3 days'));
    try {
        $svc->createBooking((int) fixture('customer.id'), [
            'shop_id' => (int) fixture('shop.id'),
            'service_id' => (int) fixture('service.id'),
            'booking_date' => $futureDate,
            'booking_time' => '22:00',
        ]);
        return false;
    } catch (\InvalidArgumentException $e) {
        return strpos($e->getMessage(), '07:00') !== false || strpos($e->getMessage(), '20:00') !== false;
    }
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Cart & Checkout System ---\n";
// ═══════════════════════════════════════════════════════════════

test('CartService addItem', function() use ($pdo) {
    $svc = new CartService();
    $customerId = (int) fixture('customer.id');
    $supplyId = (int) fixture('supply.id');
    $result = $svc->addItem($customerId, $supplyId, 1);
    
    // Clean up
    $pdo->exec("DELETE FROM shopping_cart WHERE customer_id = {$customerId} AND product_id = {$supplyId}");
    
    return is_array($result);
});

test('CartService listItems (empty)', function() {
    $svc = new CartService();
    $items = $svc->listItems((int) fixture('customer.id'));
    return is_array($items);
});

test('Full Cart→Checkout→Order flow', function() use ($pdo) {
    $customerId = (int) fixture('customer.id');
    $supplyId = (int) fixture('supply.id');

    // 1. Add item to cart
    $cart = new CartService();
    $pdo->exec("DELETE FROM shopping_cart WHERE customer_id = {$customerId} AND product_id = {$supplyId}");
    $cart->addItem($customerId, $supplyId, 2);
    
    // 2. Verify cart has items
    $items = $cart->listItems($customerId);
    if (empty($items)) {
        throw new \RuntimeException('Cart is empty after adding item');
    }
    
    // 3. Checkout
    $checkout = new CheckoutService();
    $order = $checkout->createOrderFromCart($customerId, [
        'shipping_fee' => 50.00,
    ]);
    
    if (!is_array($order) || (!isset($order['order_id']) && !isset($order['id']))) {
        throw new \RuntimeException('Checkout failed to create order');
    }
    
    $orderId = (int)($order['order_id'] ?? $order['id']);
    
    // 4. Verify order exists
    $orderSvc = new OrderService();
    $details = $orderSvc->getOrderDetails($orderId);
    if (!$details || (int)$details['id'] !== $orderId) {
        throw new \RuntimeException('Order not found after checkout');
    }
    
    // 5. Test order status transition
    $updateResult = $orderSvc->updateOrderStatus($orderId, 'processing');
    
    // 6. Cart should be empty now
    $remainingItems = $cart->listItems($customerId);
    if (!empty($remainingItems)) {
        throw new \RuntimeException('Cart not cleared after checkout');
    }
    
    // Clean up: cancel the test order and restore inventory
    try {
        $orderSvc->updateOrderStatus($orderId, 'cancelled');
    } catch (\Throwable $e) {
        // Try direct cleanup
        $pdo->exec("UPDATE orders SET status = 'cancelled' WHERE id = $orderId");
    }
    
    return true;
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Order Management ---\n";
// ═══════════════════════════════════════════════════════════════

test('OrderService listOrders', function() {
    $svc = new OrderService();
    $result = $svc->listOrders();
    return is_array($result) && isset($result['items']);
});

test('OrderService listOrders with filter', function() {
    $svc = new OrderService();
    $result = $svc->listOrders(['status' => 'completed']);
    return is_array($result) && isset($result['items']);
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Notifications ---\n";
// ═══════════════════════════════════════════════════════════════

test('NotificationService ensureTable', function() {
    $svc = new NotificationService();
    // Just instantiation should work
    return true;
});

test('NotificationService getForUser', function() {
    $svc = new NotificationService();
    $result = $svc->getForUser((int) fixture('session_user.id'));
    return is_array($result);
});

test('NotificationService getForCustomer', function() {
    $svc = new NotificationService();
    $result = $svc->getForCustomer((int) fixture('customer.id'));
    return is_array($result);
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Audit Trail ---\n";
// ═══════════════════════════════════════════════════════════════

test('AuditService log', function() use ($pdo) {
    $svc = new AuditService();
    $svc->log('TEST', 'test_table', 0, null, null, (int) fixture('session_user.id'));
    // Clean up
    $pdo->exec("DELETE FROM audit_logs WHERE action = 'TEST' AND table_name = 'test_table'");
    return true;
});

test('AuditService getRecent', function() {
    $svc = new AuditService();
    $items = $svc->getRecent(5);
    return is_array($items);
});

test('AuditService getCustomerTimeline', function() {
    $svc = new AuditService();
    $items = $svc->getCustomerTimeline((int) fixture('customer.id'));
    return is_array($items);
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Dashboard Services ---\n";
// ═══════════════════════════════════════════════════════════════

test('DashboardService getAdminStats', function() {
    $svc = new DashboardService();
    $stats = $svc->getAdminStats();
    return is_array($stats) && isset($stats['supplies_count']);
});

test('DashboardService getRecentOrders', function() {
    $svc = new DashboardService();
    $orders = $svc->getRecentOrders(5);
    return is_array($orders);
});

test('CustomerDashboardService getCustomerStats', function() {
    $svc = new CustomerDashboardService();
    $stats = $svc->getCustomerStats((int) fixture('customer.id'));
    return is_array($stats);
});

test('CustomerDashboardService getRecentOrders', function() {
    $svc = new CustomerDashboardService();
    $orders = $svc->getRecentOrders((int) fixture('customer.id'));
    return is_array($orders);
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- DSS & Analytics ---\n";
// ═══════════════════════════════════════════════════════════════

test('DssRecommendationService getAllRecommendations', function() {
    $svc = new DssRecommendationService();
    $data = $svc->getAllRecommendations();
    return is_array($data);
});

test('DssRecommendationService getActionableSuggestions', function() {
    $svc = new DssRecommendationService();
    $suggestions = $svc->getActionableSuggestions(5);
    return is_array($suggestions);
});

test('InventoryAlertService getActiveAlerts', function() {
    $svc = new InventoryAlertService();
    $alerts = $svc->getActiveAlerts();
    return is_array($alerts);
});

test('InventoryAlertService getRestockRecommendations', function() {
    $svc = new InventoryAlertService();
    $data = $svc->getRestockRecommendations();
    return is_array($data);
});

// ═══════════════════════════════════════════════════════════════
echo "\n--- Operations Integration ---\n";
// ═══════════════════════════════════════════════════════════════

test('OperationsIntegrationService getOperationsSummary', function() {
    $svc = new OperationsIntegrationService();
    $summary = $svc->getOperationsSummary();
    return is_array($summary);
});

test('SchemaInspectorService tableExists', function() {
    $svc = new SchemaInspectorService();
    return $svc->tableExists('users') === true && $svc->tableExists('nonexistent_table_xyz') === false;
});

test('SchemaInspectorService getColumns', function() {
    $svc = new SchemaInspectorService();
    $cols = $svc->getColumns('users');
    return is_array($cols) && isset($cols['email']);
});

// ═══════════════════════════════════════════════════════════════
// Results
// ═══════════════════════════════════════════════════════════════

echo "\n═══════════════════════════════════════════════════════\n";
echo "RESULTS: $passed passed, $failed failed, " . ($passed + $failed) . " total\n";
echo "═══════════════════════════════════════════════════════\n";

if ($failed > 0) {
    echo "\nFailed tests:\n";
    foreach ($tests as $name => $result) {
        if (!$result) {
            echo "  ✗ $name\n";
        }
    }
}

exit($failed > 0 ? 1 : 0);
