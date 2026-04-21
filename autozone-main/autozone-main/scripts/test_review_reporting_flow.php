<?php
/**
 * Product Review Reporting Flow Integration Test
 *
 * Covers:
 * - Creating a completed order fixture for a customer
 * - Submitting a product review
 * - Blocking duplicate review submission
 * - Reporting a review
 * - Blocking duplicate reports from same reporter
 * - Moderation decision to remove review
 * - Verifying removed review is hidden from listing
 *
 * Run:
 *   C:\xampp\php\php.exe scripts/test_review_reporting_flow.php
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

use App\Core\Database;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\ProductReviewService;
use App\Services\ReviewModerationService;
use App\Services\SchemaInspectorService;

$pdo = Database::getConnection();
$schema = new SchemaInspectorService();

$passed = 0;
$failed = 0;
$results = [];

$ctx = [
    'admin_user_id' => 0,
    'customer_id' => 0,
    'supply_id' => 0,
    'order_id' => 0,
    'order_number' => '',
    'order_item_id' => 0,
    'ordered_qty' => 0,
    'review_id' => 0,
    'report_id' => 0,
];

function queryOne(PDO $pdo, string $sql, array $params = []): ?array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function requireFixture(?array $row, string $label): array {
    if (!$row) {
        throw new RuntimeException('Missing fixture: ' . $label);
    }
    return $row;
}

function runTest(string $name, callable $fn): void {
    global $passed, $failed, $results;

    try {
        $detail = $fn();
        $passed++;
        $results[] = [
            'name' => $name,
            'status' => 'PASS',
            'detail' => is_string($detail) ? $detail : '',
        ];
        echo '  [PASS] ' . $name;
        if (is_string($detail) && $detail !== '') {
            echo ' (' . $detail . ')';
        }
        echo PHP_EOL;
    } catch (Throwable $e) {
        $failed++;
        $results[] = [
            'name' => $name,
            'status' => 'FAIL',
            'detail' => $e->getMessage() . ' in ' . basename($e->getFile()) . ':' . $e->getLine(),
        ];
        echo '  [FAIL] ' . $name . ' (' . $e->getMessage() . ')' . PHP_EOL;
    }
}

function cleanupFixtures(array $ctx, PDO $pdo, SchemaInspectorService $schema): void {
    try {
        if ($schema->tableExists('shopping_cart') && $ctx['customer_id'] > 0) {
            $stmt = $pdo->prepare('DELETE FROM shopping_cart WHERE customer_id = :customer_id');
            $stmt->execute([':customer_id' => (int) $ctx['customer_id']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($schema->tableExists('review_reports') && $ctx['review_id'] > 0) {
            $stmt = $pdo->prepare('DELETE FROM review_reports WHERE review_id = :review_id');
            $stmt->execute([':review_id' => (int) $ctx['review_id']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($schema->tableExists('reviews') && $ctx['review_id'] > 0) {
            $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = :id');
            $stmt->execute([':id' => (int) $ctx['review_id']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($schema->tableExists('customer_activity_timeline') && $schema->hasColumn('customer_activity_timeline', 'entity_type') && $schema->hasColumn('customer_activity_timeline', 'entity_id')) {
            if ($ctx['review_id'] > 0) {
                $stmt = $pdo->prepare("DELETE FROM customer_activity_timeline WHERE entity_type = 'review' AND entity_id = :entity_id");
                $stmt->execute([':entity_id' => (int) $ctx['review_id']]);
            }
            if ($ctx['order_id'] > 0) {
                $stmt = $pdo->prepare("DELETE FROM customer_activity_timeline WHERE entity_type = 'order' AND entity_id = :entity_id");
                $stmt->execute([':entity_id' => (int) $ctx['order_id']]);
            }
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($ctx['supply_id'] > 0 && $ctx['ordered_qty'] > 0 && $schema->tableExists('auto_supplies')) {
            $stmt = $pdo->prepare('UPDATE auto_supplies SET quantity = quantity + :qty WHERE id = :id');
            $stmt->execute([
                ':qty' => (int) $ctx['ordered_qty'],
                ':id' => (int) $ctx['supply_id'],
            ]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($schema->tableExists('inventory_transactions') && $schema->hasColumn('inventory_transactions', 'reference_id') && $ctx['order_id'] > 0) {
            $stmt = $pdo->prepare('DELETE FROM inventory_transactions WHERE reference_id = :reference_id');
            $stmt->execute([':reference_id' => (int) $ctx['order_id']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($schema->tableExists('order_items') && $ctx['order_id'] > 0) {
            $stmt = $pdo->prepare('DELETE FROM order_items WHERE order_id = :order_id');
            $stmt->execute([':order_id' => (int) $ctx['order_id']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($schema->tableExists('orders') && $ctx['order_id'] > 0) {
            $stmt = $pdo->prepare('DELETE FROM orders WHERE id = :id');
            $stmt->execute([':id' => (int) $ctx['order_id']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($ctx['order_number'] !== '' && $schema->tableExists('invoices') && $schema->hasColumn('invoices', 'invoice_number')) {
            $stmt = $pdo->prepare('DELETE FROM invoices WHERE invoice_number = :invoice_number');
            $stmt->execute([':invoice_number' => 'INV-' . $ctx['order_number']]);
        }
    } catch (Throwable $ignored) {
    }

    try {
        if ($ctx['order_number'] !== '' && $schema->tableExists('journal_entries') && $schema->hasColumn('journal_entries', 'description')) {
            $stmt = $pdo->prepare('DELETE FROM journal_entries WHERE description LIKE :description');
            $stmt->execute([':description' => '%' . $ctx['order_number'] . '%']);
        }
    } catch (Throwable $ignored) {
    }
}

try {
    $admin = requireFixture(
        queryOne(
            $pdo,
            "SELECT id, role, full_name, email
             FROM users
             WHERE COALESCE(status, 'active') = 'active'
               AND LOWER(COALESCE(role, '')) IN ('admin', 'owner', 'manager')
             ORDER BY id ASC
             LIMIT 1"
        ),
        'admin/owner/manager user'
    );

    $customer = requireFixture(
        queryOne(
            $pdo,
            "SELECT id, customer_name, email
             FROM customers
             WHERE COALESCE(status, 'active') = 'active'
             ORDER BY id ASC
             LIMIT 1"
        ),
        'active customer'
    );

    $supply = requireFixture(
        queryOne(
            $pdo,
            "SELECT id, part_name, quantity
             FROM auto_supplies
             WHERE LOWER(COALESCE(status, 'active')) = 'active'
               AND quantity >= 5
             ORDER BY id ASC
             LIMIT 1"
        ),
        'active supply with quantity >= 5'
    );

    $ctx['admin_user_id'] = (int) $admin['id'];
    $ctx['customer_id'] = (int) $customer['id'];
    $ctx['supply_id'] = (int) $supply['id'];

    $_SESSION = [];
    $_SESSION['user_id'] = $ctx['admin_user_id'];
    $_SESSION['role'] = (string) ($admin['role'] ?? 'admin');
    $_SESSION['user_role'] = (string) ($admin['role'] ?? 'admin');
    $_SESSION['full_name'] = (string) ($admin['full_name'] ?? 'Test Admin');
    $_SESSION['email'] = (string) ($admin['email'] ?? 'admin@example.com');
    $_SESSION['last_activity'] = time();

    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    $_SERVER['HTTP_USER_AGENT'] = 'ReviewReportingFlowTest/1.0';
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['REQUEST_URI'] = '/jc/scripts/test_review_reporting_flow.php';
    $_SERVER['PHP_SELF'] = '/jc/scripts/test_review_reporting_flow.php';

    $productReviewService = new ProductReviewService();
    $reviewModerationService = new ReviewModerationService();
    $cartService = new CartService();
    $checkoutService = new CheckoutService();
    $orderService = new OrderService();

    echo '============================================' . PHP_EOL;
    echo '  PRODUCT REVIEW REPORTING FLOW TEST' . PHP_EOL;
    echo '============================================' . PHP_EOL . PHP_EOL;

    runTest('Schema: product review extensions available', function () use ($productReviewService, $schema) {
        if (!$productReviewService->isEnabled()) {
            throw new RuntimeException('Product review schema is not enabled. Run latest migrations.');
        }

        if (!$schema->tableExists('review_reports')) {
            throw new RuntimeException('review_reports table is missing. Run latest migrations.');
        }

        return 'schema ready';
    });

    runTest('Fixture: create completed order item', function () use (&$ctx, $pdo, $schema, $cartService, $checkoutService, $orderService) {
        $customerId = (int) $ctx['customer_id'];
        $supplyId = (int) $ctx['supply_id'];

        $clearStmt = $pdo->prepare('DELETE FROM shopping_cart WHERE customer_id = :customer_id');
        $clearStmt->execute([':customer_id' => $customerId]);

        $cartService->addItem($customerId, $supplyId, 1, 'review-flow-' . uniqid('', true));

        $order = $checkoutService->createOrderFromCart($customerId, [
            'payment_method' => 'paymongo',
            'delivery_address' => 'Automated test address',
            'notes' => 'Automated review flow test order',
        ]);

        $ctx['order_id'] = (int) ($order['id'] ?? 0);
        $ctx['order_number'] = (string) ($order['order_number'] ?? '');

        if ($ctx['order_id'] <= 0) {
            throw new RuntimeException('Order creation failed');
        }

        // Advance from awaiting_payment to for_confirmation so status transitions remain valid.
        $latestOrder = $orderService->findOrder($ctx['order_id']);
        $currentStatus = strtolower((string) (($latestOrder['status'] ?? $latestOrder['delivery_status'] ?? 'pending')));
        if ($currentStatus === 'awaiting_payment') {
            $orderService->updateOrderStatus($ctx['order_id'], 'for_confirmation');
            $latestOrder = $orderService->findOrder($ctx['order_id']);
        }

        $requiresOnlinePayment = isset($latestOrder['requires_online_payment'])
            ? ((int) $latestOrder['requires_online_payment'] === 1)
            : true;
        $paymentStatus = strtolower((string) ($latestOrder['payment_status'] ?? 'pending'));

        // For integration tests, mark payment as verified when payment-first is active.
        if ($requiresOnlinePayment && $paymentStatus !== 'paid') {
            $columns = $schema->getColumns('orders');
            $updates = [];

            if (isset($columns['payment_status'])) {
                $updates[] = "payment_status = 'paid'";
            }

            if (isset($columns['payment_verified_at'])) {
                $updates[] = 'payment_verified_at = NOW()';
            }

            if (isset($columns['updated_at'])) {
                $updates[] = 'updated_at = NOW()';
            }

            if ($updates !== []) {
                $sql = 'UPDATE orders SET ' . implode(', ', $updates) . ' WHERE id = :id';
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':id' => $ctx['order_id']]);
            }
        }

        $orderService->updateOrderStatus($ctx['order_id'], 'confirmed');
        $orderService->updateOrderStatus($ctx['order_id'], 'processing');
        $orderService->updateOrderStatus($ctx['order_id'], 'completed');

        $productColumn = $schema->hasColumn('order_items', 'supply_id') ? 'supply_id' : 'product_id';
        $item = queryOne(
            $pdo,
            'SELECT id, ' . $productColumn . ' AS supply_id, quantity FROM order_items WHERE order_id = :order_id ORDER BY id ASC LIMIT 1',
            [':order_id' => $ctx['order_id']]
        );

        if (!$item) {
            throw new RuntimeException('No order_items row found for order');
        }

        $ctx['order_item_id'] = (int) $item['id'];
        $ctx['supply_id'] = (int) $item['supply_id'];
        $ctx['ordered_qty'] = (int) $item['quantity'];

        if ($ctx['order_item_id'] <= 0 || $ctx['supply_id'] <= 0 || $ctx['ordered_qty'] <= 0) {
            throw new RuntimeException('Invalid order item fixture values');
        }

        return 'order_id=' . $ctx['order_id'] . ', order_item_id=' . $ctx['order_item_id'];
    });

    runTest('Review: create product review', function () use (&$ctx, $productReviewService) {
        $result = $productReviewService->createProductReview((int) $ctx['customer_id'], [
            'rating' => 2,
            'review_text' => 'Automated product review for moderation flow validation.',
            'supply_id' => (int) $ctx['supply_id'],
            'order_id' => (int) $ctx['order_id'],
            'order_item_id' => (int) $ctx['order_item_id'],
        ]);

        $ctx['review_id'] = (int) ($result['review_id'] ?? 0);
        if ($ctx['review_id'] <= 0) {
            throw new RuntimeException('Review insert did not return an ID');
        }

        return 'review_id=' . $ctx['review_id'];
    });

    runTest('Review: duplicate review is blocked', function () use (&$ctx, $productReviewService) {
        try {
            $productReviewService->createProductReview((int) $ctx['customer_id'], [
                'rating' => 3,
                'review_text' => 'Duplicate should fail',
                'supply_id' => (int) $ctx['supply_id'],
                'order_id' => (int) $ctx['order_id'],
                'order_item_id' => (int) $ctx['order_item_id'],
            ]);
        } catch (RuntimeException $e) {
            if (stripos($e->getMessage(), 'already reviewed') !== false) {
                return 'duplicate blocked';
            }
            throw $e;
        }

        throw new RuntimeException('Expected duplicate review to be blocked');
    });

    runTest('Report: create review report', function () use (&$ctx, $reviewModerationService) {
        $result = $reviewModerationService->createReport(
            (int) $ctx['review_id'],
            'customer',
            (int) $ctx['customer_id'],
            'fake',
            'Automated test report for moderation workflow.'
        );

        $ctx['report_id'] = (int) ($result['report_id'] ?? 0);
        if ($ctx['report_id'] <= 0) {
            throw new RuntimeException('Report insert did not return an ID');
        }

        return 'report_id=' . $ctx['report_id'];
    });

    runTest('Report: duplicate report is blocked', function () use (&$ctx, $reviewModerationService) {
        try {
            $reviewModerationService->createReport(
                (int) $ctx['review_id'],
                'customer',
                (int) $ctx['customer_id'],
                'spam',
                'Duplicate report should fail.'
            );
        } catch (RuntimeException $e) {
            if (stripos($e->getMessage(), 'already reported') !== false) {
                return 'duplicate blocked';
            }
            throw $e;
        }

        throw new RuntimeException('Expected duplicate report to be blocked');
    });

    runTest('Report: list includes created report', function () use (&$ctx, $reviewModerationService) {
        $result = $reviewModerationService->listReports('open', 50, 0);
        $items = (array) ($result['items'] ?? []);

        foreach ($items as $item) {
            if ((int) ($item['id'] ?? 0) === (int) $ctx['report_id']) {
                return 'listed in open queue';
            }
        }

        throw new RuntimeException('Created report was not found in open queue');
    });

    runTest('Moderation: resolve report with remove action', function () use (&$ctx, $reviewModerationService, $pdo, $schema) {
        $result = $reviewModerationService->resolveReport(
            (int) $ctx['report_id'],
            'remove',
            (int) $ctx['admin_user_id'],
            'Automated moderation remove action.'
        );

        if ((string) ($result['status'] ?? '') !== 'valid') {
            throw new RuntimeException('Expected report status valid after remove action');
        }

        if ((bool) ($result['review_removed'] ?? false) !== true) {
            throw new RuntimeException('Expected review_removed flag to be true');
        }

        $reportRow = queryOne($pdo, 'SELECT status FROM review_reports WHERE id = :id', [':id' => (int) $ctx['report_id']]);
        if (!$reportRow || (string) ($reportRow['status'] ?? '') !== 'valid') {
            throw new RuntimeException('DB report status was not updated to valid');
        }

        $reviewRow = queryOne($pdo, 'SELECT status' . ($schema->hasColumn('reviews', 'deleted_at') ? ', deleted_at' : '') . ' FROM reviews WHERE id = :id', [':id' => (int) $ctx['review_id']]);
        if (!$reviewRow || (string) ($reviewRow['status'] ?? '') !== 'rejected') {
            throw new RuntimeException('DB review status was not updated to rejected');
        }

        if ($schema->hasColumn('reviews', 'deleted_at') && empty($reviewRow['deleted_at'])) {
            throw new RuntimeException('Expected deleted_at to be populated for removed review');
        }

        return 'report resolved and review removed';
    });

    runTest('Review list: removed review not publicly listed', function () use (&$ctx, $productReviewService) {
        $listing = $productReviewService->listProductReviews((int) $ctx['supply_id'], 1, 30);
        $items = (array) ($listing['items'] ?? []);

        foreach ($items as $item) {
            if ((int) ($item['id'] ?? 0) === (int) $ctx['review_id']) {
                throw new RuntimeException('Removed review is still visible in product listing');
            }
        }

        return 'removed review hidden from listing';
    });
} finally {
    cleanupFixtures($ctx, $pdo, $schema);
}

echo PHP_EOL;
echo '============================================' . PHP_EOL;
echo '  REVIEW REPORT FLOW RESULTS' . PHP_EOL;
echo '============================================' . PHP_EOL;
echo '  TOTAL: ' . ($passed + $failed) . '  |  PASS: ' . $passed . '  |  FAIL: ' . $failed . PHP_EOL;
echo '============================================' . PHP_EOL;

exit($failed > 0 ? 1 : 0);
