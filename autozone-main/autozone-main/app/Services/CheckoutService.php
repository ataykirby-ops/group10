<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class CheckoutService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createOrderFromCart(int $customerId, array $payload): array {
        if ($customerId <= 0) {
            throw new \InvalidArgumentException('customer_id is required');
        }

        $shopId = (int) ($payload['shop_id'] ?? 0);
        $paymentMethod = strtolower(trim((string) ($payload['payment_method'] ?? 'paymongo')));
        $notes = trim((string) ($payload['notes'] ?? ''));
        $deliveryDate = trim((string) ($payload['delivery_date'] ?? ''));
        $deliveryAddress = trim((string) ($payload['delivery_address'] ?? ''));

        // Validate payment method against allowlist
        $allowedPaymentMethods = ['paymongo', 'online', 'cash', 'gcash', 'bank_transfer', 'credit_card', 'cod', 'cash_on_delivery'];
        if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
            throw new \InvalidArgumentException('Invalid payment method. Allowed: ' . implode(', ', $allowedPaymentMethods));
        }

        $requiresOnlinePayment = $this->boolValue(defined('PAYMENT_REQUIRED_FOR_ORDERS') ? PAYMENT_REQUIRED_FOR_ORDERS : true, true);
        if ($requiresOnlinePayment && !$this->isOnlinePaymentMethod($paymentMethod)) {
            throw new \InvalidArgumentException('Online payment is required for checkout. Please select PayMongo.');
        }

        if ($this->isOnlinePaymentMethod($paymentMethod)) {
            $paymentMethod = 'paymongo';
        }

        // Validate shipping fee: must be non-negative and within reasonable range
        $shipping = (float) ($payload['shipping_fee'] ?? 200);
        if ($shipping < 0 || $shipping > 10000) {
            throw new \InvalidArgumentException('Shipping fee must be between 0 and 10,000');
        }
        $shipping = round($shipping, 2);

        // Validate delivery address length
        if ($deliveryAddress !== '' && mb_strlen($deliveryAddress) > 500) {
            throw new \InvalidArgumentException('Delivery address is too long (max 500 characters)');
        }

        // Validate notes length
        if ($notes !== '' && mb_strlen($notes) > 1000) {
            throw new \InvalidArgumentException('Notes are too long (max 1,000 characters)');
        }

        // Pre-fetch cart items (lightweight read, no lock needed here)
        $cartItemsStmt = $this->db->prepare(
            'SELECT c.product_id, c.quantity, c.unit_price, s.part_name
             FROM shopping_cart c
             JOIN auto_supplies s ON s.id = c.product_id
             WHERE c.customer_id = :customer_id
             ORDER BY c.id ASC'
        );
        $cartItemsStmt->execute([':customer_id' => $customerId]);
        $cartItems = $cartItemsStmt->fetchAll();

        if ($cartItems === []) {
            throw new \InvalidArgumentException('Cart is empty');
        }

        $ordersColumns = $this->schema->getColumns('orders');
        if ($ordersColumns === []) {
            throw new \RuntimeException('orders table is missing');
        }
        $itemColumns = $this->schema->getColumns('order_items');
        if ($itemColumns === []) {
            throw new \RuntimeException('order_items table is missing');
        }

        $orderStatusColumn = isset($ordersColumns['delivery_status']) ? 'delivery_status' : 'status';
        $itemProductColumn = isset($itemColumns['supply_id']) ? 'supply_id' : 'product_id';

        $this->db->beginTransaction();

        try {
            // Lock and validate stock inside the transaction using FOR UPDATE
            $productIds = array_map(fn($item) => (int) $item['product_id'], $cartItems);
            $inPlaceholders = implode(',', array_fill(0, count($productIds), '?'));
            $lockStmt = $this->db->prepare(
                'SELECT id, quantity, unit_price, part_name FROM auto_supplies WHERE id IN (' . $inPlaceholders . ') FOR UPDATE'
            );
            $lockStmt->execute($productIds);
            $lockedProducts = [];
            foreach ($lockStmt->fetchAll() as $row) {
                $lockedProducts[(int) $row['id']] = $row;
            }

            // Validate stock and calculate subtotal with locked (current) prices
            $subtotal = 0.0;
            $items = [];
            foreach ($cartItems as $cartItem) {
                $pid = (int) $cartItem['product_id'];
                $qty = (int) ($cartItem['quantity'] ?? 0);

                if (!isset($lockedProducts[$pid])) {
                    throw new \RuntimeException('Product not found: ' . ($cartItem['part_name'] ?? 'item'));
                }

                $locked = $lockedProducts[$pid];
                $stock = (int) ($locked['quantity'] ?? 0);

                if ($qty <= 0 || $stock < $qty) {
                    throw new \RuntimeException('Insufficient stock for ' . ($locked['part_name'] ?? 'item') . ' (available: ' . $stock . ', requested: ' . $qty . ')');
                }

                $unitPrice = (float) ($locked['unit_price'] ?? 0.0);
                $subtotal += $unitPrice * $qty;
                $items[] = [
                    'product_id' => $pid,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'part_name' => $locked['part_name'] ?? '',
                ];
            }

            $tax = round($subtotal * 0.12, 2);
            $total = round($subtotal + $tax + $shipping, 2);

            if ($total <= 0) {
                throw new \RuntimeException('Order total must be greater than zero');
            }

            $orderNumber = 'ORD-' . date('Ymd-His') . '-' . substr(strtoupper(bin2hex(random_bytes(4))), 0, 6);

            $orderData = [
                'customer_id' => $customerId,
                'total_amount' => $total,
            ];

            if (isset($ordersColumns['order_number'])) {
                $orderData['order_number'] = $orderNumber;
            }

            if (isset($ordersColumns['shop_id'])) {
                $orderData['shop_id'] = $shopId > 0 ? $shopId : null;
            }

            if (isset($ordersColumns['order_type'])) {
                $orderData['order_type'] = 'parts';
            }

            if (isset($ordersColumns[$orderStatusColumn])) {
                $orderData[$orderStatusColumn] = $requiresOnlinePayment ? 'awaiting_payment' : 'pending';
            }

            if (isset($ordersColumns['status'])) {
                $orderData['status'] = $requiresOnlinePayment ? 'awaiting_payment' : 'pending';
            }

            if (isset($ordersColumns['payment_status'])) {
                $orderData['payment_status'] = 'pending';
            }

            if (isset($ordersColumns['requires_online_payment'])) {
                $orderData['requires_online_payment'] = $requiresOnlinePayment ? 1 : 0;
            }

            if (isset($ordersColumns['payment_due_at']) && $requiresOnlinePayment) {
                $orderData['payment_due_at'] = date('Y-m-d H:i:s', strtotime('+1 day'));
            }

            if (isset($ordersColumns['payment_method'])) {
                $orderData['payment_method'] = $paymentMethod;
            }

            if (isset($ordersColumns['delivery_date']) && $deliveryDate !== '') {
                $orderData['delivery_date'] = $deliveryDate;
            }

            if (isset($ordersColumns['delivery_address']) && $deliveryAddress !== '') {
                $orderData['delivery_address'] = $deliveryAddress;
            }

            if (isset($ordersColumns['notes']) && $notes !== '') {
                $orderData['notes'] = $notes;
            }

            $orderId = $this->insertRow('orders', $orderData);

            foreach ($items as $item) {
                $qty = (int) $item['quantity'];
                $unitPrice = (float) $item['unit_price'];
                $subtotalItem = round($qty * $unitPrice, 2);

                $itemData = [
                    'order_id' => $orderId,
                    $itemProductColumn => (int) $item['product_id'],
                    'quantity' => $qty,
                ];

                if (isset($itemColumns['unit_price'])) {
                    $itemData['unit_price'] = $unitPrice;
                }

                if (isset($itemColumns['subtotal'])) {
                    $itemData['subtotal'] = $subtotalItem;
                }

                $this->insertRow('order_items', $itemData);

                $inventoryUpdate = $this->db->prepare(
                    'UPDATE auto_supplies
                     SET quantity = quantity - :deduct_qty
                     WHERE id = :id AND quantity >= :required_qty'
                );
                $inventoryUpdate->execute([
                    ':deduct_qty' => $qty,
                    ':required_qty' => $qty,
                    ':id' => (int) $item['product_id'],
                ]);

                if ($inventoryUpdate->rowCount() === 0) {
                    throw new \RuntimeException('Stock update failed for product #' . (int) $item['product_id']);
                }

                $this->recordInventoryTransaction((int) $item['product_id'], -$qty, $orderId);
            }

            $clearCart = $this->db->prepare('DELETE FROM shopping_cart WHERE customer_id = :customer_id');
            $clearCart->execute([':customer_id' => $customerId]);

            $this->syncAccounting($orderId, $customerId, $total, $orderNumber);
            $this->updateCustomerValue($customerId, $total);

            $this->db->commit();

            // Audit log and customer activity (non-blocking, outside transaction)
            try {
                $audit = new AuditService();
                $audit->logOrderCreated($orderId, $orderData);
                $audit->trackCustomerActivity(
                    $customerId,
                    'order_placed',
                    'Placed order #' . ($orderData['order_number'] ?? $orderId) . ' for ₱' . number_format($total, 2),
                    'order',
                    $orderId,
                    ['total' => $total, 'items_count' => count($items)]
                );
            } catch (\Throwable $ignored) {
            }

            // Check for low stock alerts after deduction
            try {
                $alertService = new InventoryAlertService();
                foreach ($items as $item) {
                    $alertService->notifyLowStock((int) $item['product_id']);
                }
            } catch (\Throwable $ignored) {
            }

            $response = [
                'id' => $orderId,
                'order_number' => $orderData['order_number'] ?? ('ORD-' . $orderId),
                'customer_id' => $customerId,
                'shop_id' => $orderData['shop_id'] ?? null,
                'status' => $requiresOnlinePayment ? 'awaiting_payment' : 'pending',
                'total_amount' => $total,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping' => $shipping,
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
                'requires_payment' => $requiresOnlinePayment,
            ];

            if ($requiresOnlinePayment) {
                try {
                    $paymentService = new PaymentService();
                    $checkout = $paymentService->createOrderCheckout($orderId, $customerId);
                    $response['payment_checkout_url'] = (string) ($checkout['checkout_url'] ?? '');
                    $response['payment_reference'] = (string) ($checkout['provider_reference'] ?? '');
                } catch (\Throwable $paymentError) {
                    // Keep order created while exposing payment initialization error to caller.
                    $response['payment_error'] = $paymentError->getMessage();
                }
            }

            return $response;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function insertRow(string $table, array $data): int {
        $fields = array_keys($data);
        $placeholders = array_map(static fn(string $f): string => ':' . $f, $fields);

        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        foreach ($data as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    private function recordInventoryTransaction(int $supplyId, int $quantityChange, int $orderId): void {
        $columns = $this->schema->getColumns('inventory_transactions');
        if ($columns === []) {
            return;
        }

        $payload = [
            'supply_id' => $supplyId,
            'transaction_type' => 'order_deduction',
            'quantity_change' => $quantityChange,
            'reason' => 'Order #' . $orderId,
            'reference_id' => $orderId,
        ];

        if (isset($columns['created_by']) && isset($_SESSION['user_id'])) {
            $payload['created_by'] = (int) $_SESSION['user_id'];
        }

        $allowed = array_intersect_key($payload, $columns);
        if ($allowed !== []) {
            $this->insertRow('inventory_transactions', $allowed);
        }
    }

    private function syncAccounting(int $orderId, int $customerId, float $total, string $orderNumber): void {
        $invoiceColumns = $this->schema->getColumns('invoices');
        if ($invoiceColumns !== []) {
            $invoice = [
                'customer_id' => $customerId,
                'total_amount' => $total,
            ];

            if (isset($invoiceColumns['invoice_number'])) {
                $invoice['invoice_number'] = 'INV-' . $orderNumber;
            }

            if (isset($invoiceColumns['status'])) {
                $invoice['status'] = 'draft';
            }

            if (isset($invoiceColumns['due_date'])) {
                $invoice['due_date'] = date('Y-m-d', strtotime('+7 days'));
            }

            $this->insertRow('invoices', array_intersect_key($invoice, $invoiceColumns));
        }

        $journalColumns = $this->schema->getColumns('journal_entries');
        if ($journalColumns !== []) {
            $journal = [
                'entry_date' => date('Y-m-d'),
                'description' => 'Order revenue recognized for order #' . $orderNumber,
                'debit_account' => 'Accounts Receivable',
                'credit_account' => 'Sales Revenue',
                'amount' => $total,
            ];

            if (isset($journalColumns['created_by']) && isset($_SESSION['user_id'])) {
                $journal['created_by'] = (int) $_SESSION['user_id'];
            }

            $this->insertRow('journal_entries', array_intersect_key($journal, $journalColumns));
        }
    }

    private function updateCustomerValue(int $customerId, float $total): void {
        $customerColumns = $this->schema->getColumns('customers');
        if ($customerColumns === []) {
            return;
        }

        $updates = [];
        if (isset($customerColumns['total_orders'])) {
            $updates[] = 'total_orders = COALESCE(total_orders, 0) + 1';
        }
        if (isset($customerColumns['total_spent'])) {
            $updates[] = 'total_spent = COALESCE(total_spent, 0) + :total';
        }
        if ($updates === []) {
            return;
        }

        $sql = 'UPDATE customers SET ' . implode(', ', $updates) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $customerId, PDO::PARAM_INT);
        if (strpos($sql, ':total') !== false) {
            $stmt->bindValue(':total', $total);
        }
        $stmt->execute();
    }

    private function isOnlinePaymentMethod(string $paymentMethod): bool {
        return in_array(strtolower(trim($paymentMethod)), ['paymongo', 'online', 'gcash', 'credit_card', 'bank_transfer'], true);
    }

    /**
     * @param mixed $value
     */
    private function boolValue($value, bool $default = false): bool {
        if (is_bool($value)) {
            return $value;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            return $default;
        }

        return $parsed;
    }
}
