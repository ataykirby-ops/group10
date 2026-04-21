<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class PaymentService {
    private PDO $db;
    private SchemaInspectorService $schema;
    private PaymentGatewayService $gateway;

    public function __construct(?PaymentGatewayService $gateway = null) {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
        $this->gateway = $gateway ?? new PaymentGatewayService();
    }

    public function onlinePaymentRequiredForOrders(): bool {
        return $this->boolValue(defined('PAYMENT_REQUIRED_FOR_ORDERS') ? PAYMENT_REQUIRED_FOR_ORDERS : true, true);
    }

    public function onlinePaymentRequiredForBookings(): bool {
        return $this->boolValue(defined('PAYMENT_REQUIRED_FOR_BOOKINGS') ? PAYMENT_REQUIRED_FOR_BOOKINGS : true, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function createOrderCheckout(int $orderId, int $customerId = 0, array $options = []): array {
        if (!$this->gateway->isConfigured()) {
            throw new \RuntimeException('Online payment is not configured yet. Please contact support.');
        }

        $order = $this->findOrder($orderId);
        if ($order === null) {
            throw new \RuntimeException('Order not found');
        }

        if ($customerId > 0 && (int) ($order['customer_id'] ?? 0) !== $customerId) {
            throw new \RuntimeException('You are not allowed to pay for this order');
        }

        $amount = (float) ($order['total_amount'] ?? 0);
        if ($amount <= 0) {
            throw new \RuntimeException('Order amount must be greater than zero');
        }

        $existing = $this->findLatestActiveTransaction('order_id', $orderId);
        if ($existing !== null) {
            return [
                'transaction_id' => (int) ($existing['id'] ?? 0),
                'provider_reference' => (string) ($existing['provider_reference'] ?? ''),
                'checkout_url' => (string) ($existing['checkout_url'] ?? ''),
                'status' => (string) ($existing['status'] ?? 'pending'),
                'amount' => (float) ($existing['amount'] ?? $amount),
            ];
        }

        $orderNumber = (string) ($order['order_number'] ?? ('ORD-' . $orderId));
        $successUrl = (string) ($options['success_url'] ?? app_url('customer_order_confirmation.php?order_id=' . $orderId . '&payment=success'));
        $failedUrl = (string) ($options['failed_url'] ?? app_url('customer_order_confirmation.php?order_id=' . $orderId . '&payment=failed'));
        $currency = (string) ($options['currency'] ?? (defined('PAYMENT_CURRENCY') ? PAYMENT_CURRENCY : 'PHP'));

        $idempotencyKey = 'order-' . $orderId . '-' . bin2hex(random_bytes(6));
        $checkout = $this->gateway->createCheckoutSource(
            $amount,
            'Order payment #' . $orderNumber,
            $successUrl,
            $failedUrl,
            [],
            'gcash',
            $currency,
            $idempotencyKey
        );

        $this->db->beginTransaction();
        try {
            $transactionId = $this->insertPaymentTransaction([
                'order_id' => $orderId,
                'customer_id' => (int) ($order['customer_id'] ?? 0),
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'provider' => 'paymongo',
                'payment_method' => 'gcash',
                'status' => 'awaiting_source',
                'provider_reference' => (string) ($checkout['provider_reference'] ?? ''),
                'checkout_url' => (string) ($checkout['checkout_url'] ?? ''),
                'idempotency_key' => $idempotencyKey,
                'metadata_json' => json_encode([
                    'entity' => 'order',
                    'entity_id' => $orderId,
                    'gateway_payload' => $checkout['raw'] ?? [],
                ], JSON_UNESCAPED_UNICODE),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            ]);

            $this->setOrderAwaitingPayment($order, [
                'payment_reference' => (string) ($checkout['provider_reference'] ?? ''),
                'payment_url' => (string) ($checkout['checkout_url'] ?? ''),
                'payment_method' => 'paymongo',
            ]);

            $this->db->commit();

            return [
                'transaction_id' => $transactionId,
                'provider_reference' => (string) ($checkout['provider_reference'] ?? ''),
                'checkout_url' => (string) ($checkout['checkout_url'] ?? ''),
                'status' => 'awaiting_source',
                'amount' => $amount,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function createBookingCheckout(int $bookingId, int $customerId = 0, array $options = []): array {
        if (!$this->gateway->isConfigured()) {
            throw new \RuntimeException('Online payment is not configured yet. Please contact support.');
        }

        $booking = $this->findBooking($bookingId);
        if ($booking === null) {
            throw new \RuntimeException('Booking not found');
        }

        if ($customerId > 0 && (int) ($booking['customer_id'] ?? 0) !== $customerId) {
            throw new \RuntimeException('You are not allowed to pay for this booking');
        }

        $amount = (float) ($booking['estimated_cost'] ?? 0);
        if ($amount <= 0) {
            throw new \RuntimeException('Booking amount must be greater than zero');
        }

        $existing = $this->findLatestActiveTransaction('booking_id', $bookingId);
        if ($existing !== null) {
            return [
                'transaction_id' => (int) ($existing['id'] ?? 0),
                'provider_reference' => (string) ($existing['provider_reference'] ?? ''),
                'checkout_url' => (string) ($existing['checkout_url'] ?? ''),
                'status' => (string) ($existing['status'] ?? 'pending'),
                'amount' => (float) ($existing['amount'] ?? $amount),
            ];
        }

        $successUrl = (string) ($options['success_url'] ?? app_url('customer_bookings.php?booking_id=' . $bookingId . '&payment=success'));
        $failedUrl = (string) ($options['failed_url'] ?? app_url('customer_bookings.php?booking_id=' . $bookingId . '&payment=failed'));
        $currency = (string) ($options['currency'] ?? (defined('PAYMENT_CURRENCY') ? PAYMENT_CURRENCY : 'PHP'));
        $idempotencyKey = 'booking-' . $bookingId . '-' . bin2hex(random_bytes(6));

        $checkout = $this->gateway->createCheckoutSource(
            $amount,
            'Service booking payment #' . $bookingId,
            $successUrl,
            $failedUrl,
            [],
            'gcash',
            $currency,
            $idempotencyKey
        );

        $this->db->beginTransaction();
        try {
            $transactionId = $this->insertPaymentTransaction([
                'booking_id' => $bookingId,
                'customer_id' => (int) ($booking['customer_id'] ?? 0),
                'amount' => $amount,
                'currency' => strtoupper($currency),
                'provider' => 'paymongo',
                'payment_method' => 'gcash',
                'status' => 'awaiting_source',
                'provider_reference' => (string) ($checkout['provider_reference'] ?? ''),
                'checkout_url' => (string) ($checkout['checkout_url'] ?? ''),
                'idempotency_key' => $idempotencyKey,
                'metadata_json' => json_encode([
                    'entity' => 'booking',
                    'entity_id' => $bookingId,
                    'gateway_payload' => $checkout['raw'] ?? [],
                ], JSON_UNESCAPED_UNICODE),
                'expires_at' => date('Y-m-d H:i:s', strtotime('+1 day')),
            ]);

            $this->setBookingAwaitingPayment($booking, [
                'payment_reference' => (string) ($checkout['provider_reference'] ?? ''),
                'payment_url' => (string) ($checkout['checkout_url'] ?? ''),
                'payment_method' => 'paymongo',
            ]);

            $this->db->commit();

            return [
                'transaction_id' => $transactionId,
                'provider_reference' => (string) ($checkout['provider_reference'] ?? ''),
                'checkout_url' => (string) ($checkout['checkout_url'] ?? ''),
                'status' => 'awaiting_source',
                'amount' => $amount,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function handleWebhook(string $rawPayload, string $signatureHeader): array {
        $event = $this->gateway->extractWebhookEvent($rawPayload);
        $eventKey = (string) ($event['event_key'] ?? sha1($rawPayload));
        $eventType = strtolower((string) ($event['event_type'] ?? 'unknown'));

        if (!$this->gateway->verifyWebhookSignature($rawPayload, $signatureHeader)) {
            throw new \RuntimeException('Invalid webhook signature');
        }

        $reserved = $this->reserveWebhookEvent($eventKey, $eventType, $signatureHeader, $rawPayload);
        if (!$reserved) {
            return [
                'ok' => true,
                'duplicate' => true,
                'event_key' => $eventKey,
            ];
        }

        $providerReference = (string) ($event['provider_reference'] ?? '');
        if ($providerReference === '') {
            $this->updateWebhookEvent($eventKey, 'ignored', 'No provider reference in webhook payload');
            return [
                'ok' => true,
                'ignored' => true,
                'event_key' => $eventKey,
            ];
        }

        $transaction = $this->findTransactionByReference($providerReference);
        if ($transaction === null) {
            $this->updateWebhookEvent($eventKey, 'ignored', 'No matching payment transaction for reference ' . $providerReference);
            return [
                'ok' => true,
                'ignored' => true,
                'event_key' => $eventKey,
            ];
        }

        $normalizedStatus = $this->normalizeGatewayStatus($eventType, (string) ($event['status'] ?? ''));

        $this->db->beginTransaction();
        try {
            $this->updatePaymentTransactionStatus((int) ($transaction['id'] ?? 0), $normalizedStatus, $rawPayload);

            if ($normalizedStatus === 'paid') {
                if (!empty($transaction['order_id'])) {
                    $this->applyOrderPaymentSuccess((int) $transaction['order_id'], $transaction);
                }
                if (!empty($transaction['booking_id'])) {
                    $this->applyBookingPaymentSuccess((int) $transaction['booking_id'], $transaction);
                }

                // Generate and attach a simple receipt for the transaction when payment is confirmed
                try {
                    $receiptUrl = $this->generateReceiptForTransaction((int) ($transaction['id'] ?? 0));

                    // If we have a receipt URL, attempt to email it to the customer (best-effort)
                    if (!empty($receiptUrl) && !empty($transaction['order_id'])) {
                        try {
                            $orderId = (int) $transaction['order_id'];
                            $custStmt = $this->db->prepare('SELECT c.email, c.customer_name FROM customers c WHERE c.id = (SELECT customer_id FROM orders WHERE id = :id LIMIT 1) LIMIT 1');
                            $custStmt->execute([':id' => $orderId]);
                            $cust = $custStmt->fetch();
                            if ($cust && !empty($cust['email']) && filter_var($cust['email'], FILTER_VALIDATE_EMAIL)) {
                                $to = (string) $cust['email'];
                                $custName = htmlspecialchars((string) ($cust['customer_name'] ?? ''), ENT_QUOTES);
                                $subject = 'Your payment receipt for Order #' . $orderId;
                                $html = '<p>Hi ' . $custName . ',</p>';
                                $html .= '<p>Thank you — your payment for Order #' . $orderId . ' has been received. You can download your receipt <a href="' . htmlspecialchars($receiptUrl, ENT_QUOTES) . '">here</a>.</p>';
                                $html .= '<p>If you have questions, reply to this email or contact support.</p>';

                                $smtpPath = dirname(__DIR__, 2) . '/includes/smtp.php';
                                if (file_exists($smtpPath)) {
                                    require_once $smtpPath;
                                    if (function_exists('send_mail_via_smtp')) {
                                        @send_mail_via_smtp($to, $subject, $html, strip_tags($html));
                                    }
                                }
                            }
                        } catch (\Throwable $ignored) {
                        }
                    }
                } catch (\Throwable $ignored) {
                }
            } elseif (in_array($normalizedStatus, ['failed', 'cancelled', 'expired'], true)) {
                if (!empty($transaction['order_id'])) {
                    $this->applyOrderPaymentFailure((int) $transaction['order_id'], $normalizedStatus);
                }
                if (!empty($transaction['booking_id'])) {
                    $this->applyBookingPaymentFailure((int) $transaction['booking_id'], $normalizedStatus);
                }
            }

            $this->updateWebhookEvent($eventKey, 'processed', 'Applied status ' . $normalizedStatus);
            $this->db->commit();

            return [
                'ok' => true,
                'event_key' => $eventKey,
                'payment_status' => $normalizedStatus,
                'transaction_id' => (int) ($transaction['id'] ?? 0),
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->updateWebhookEvent($eventKey, 'failed', $e->getMessage());
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLatestOrderPayment(int $orderId): ?array {
        return $this->findLatestTransaction('order_id', $orderId);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLatestBookingPayment(int $bookingId): ?array {
        return $this->findLatestTransaction('booking_id', $bookingId);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findOrder(int $orderId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findBooking(int $bookingId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $bookingId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findLatestTransaction(string $entityColumn, int $entityId): ?array {
        if (!$this->schema->tableExists('payment_transactions')) {
            return null;
        }

        $entityColumn = $entityColumn === 'booking_id' ? 'booking_id' : 'order_id';
        $stmt = $this->db->prepare('SELECT * FROM payment_transactions WHERE ' . $entityColumn . ' = :id ORDER BY id DESC LIMIT 1');
        $stmt->execute([':id' => $entityId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findLatestActiveTransaction(string $entityColumn, int $entityId): ?array {
        $latest = $this->findLatestTransaction($entityColumn, $entityId);
        if ($latest === null) {
            return null;
        }

        $status = strtolower((string) ($latest['status'] ?? ''));
        if (in_array($status, ['pending', 'awaiting_source', 'processing'], true) && !empty($latest['checkout_url'])) {
            return $latest;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function insertPaymentTransaction(array $data): int {
        if (!$this->schema->tableExists('payment_transactions')) {
            throw new \RuntimeException('payment_transactions table is missing');
        }

        $columns = $this->schema->getColumns('payment_transactions');
        $allowed = array_intersect_key($data, $columns);
        if ($allowed === []) {
            throw new \RuntimeException('No valid payment transaction columns available');
        }

        $fields = array_keys($allowed);
        $placeholders = array_map(static fn(string $field): string => ':' . $field, $fields);

        $sql = 'INSERT INTO payment_transactions (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        foreach ($allowed as $field => $value) {
            $stmt->bindValue(':' . $field, $value);
        }
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, string> $payment
     */
    private function setOrderAwaitingPayment(array $order, array $payment): void {
        $columns = $this->schema->getColumns('orders');
        if ($columns === []) {
            return;
        }

        $updates = [];

        if (isset($columns['payment_method'])) {
            $updates['payment_method'] = (string) ($payment['payment_method'] ?? 'paymongo');
        }
        if (isset($columns['payment_status'])) {
            $updates['payment_status'] = 'pending';
        }
        if (isset($columns['requires_online_payment'])) {
            $updates['requires_online_payment'] = 1;
        }
        if (isset($columns['payment_due_at'])) {
            $updates['payment_due_at'] = date('Y-m-d H:i:s', strtotime('+1 day'));
        }
        if (isset($columns['payment_reference'])) {
            $updates['payment_reference'] = (string) ($payment['payment_reference'] ?? '');
        }
        if (isset($columns['payment_url'])) {
            $updates['payment_url'] = (string) ($payment['payment_url'] ?? '');
        }

        $currentStatus = strtolower((string) ($order['status'] ?? 'pending'));
        if (isset($columns['status']) && in_array($currentStatus, ['pending', 'for_confirmation'], true)) {
            $updates['status'] = 'awaiting_payment';
        }

        $currentDeliveryStatus = strtolower((string) ($order['delivery_status'] ?? 'pending'));
        if (isset($columns['delivery_status']) && in_array($currentDeliveryStatus, ['', 'pending', 'for_confirmation'], true)) {
            $updates['delivery_status'] = 'awaiting_payment';
        }

        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->updateRow('orders', (int) ($order['id'] ?? 0), $updates);
    }

    /**
     * @param array<string, mixed> $booking
     * @param array<string, string> $payment
     */
    private function setBookingAwaitingPayment(array $booking, array $payment): void {
        $columns = $this->schema->getColumns('bookings');
        if ($columns === []) {
            return;
        }

        $updates = [];

        if (isset($columns['payment_method'])) {
            $updates['payment_method'] = (string) ($payment['payment_method'] ?? 'paymongo');
        }
        if (isset($columns['payment_status'])) {
            $updates['payment_status'] = 'pending';
        }
        if (isset($columns['requires_online_payment'])) {
            $updates['requires_online_payment'] = 1;
        }
        if (isset($columns['payment_due_at'])) {
            $updates['payment_due_at'] = date('Y-m-d H:i:s', strtotime('+1 day'));
        }
        if (isset($columns['payment_reference'])) {
            $updates['payment_reference'] = (string) ($payment['payment_reference'] ?? '');
        }
        if (isset($columns['payment_url'])) {
            $updates['payment_url'] = (string) ($payment['payment_url'] ?? '');
        }
        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->updateRow('bookings', (int) ($booking['id'] ?? 0), $updates);
    }

    private function reserveWebhookEvent(string $eventKey, string $eventType, string $signature, string $payload): bool {
        if (!$this->schema->tableExists('payment_webhook_events')) {
            return true;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO payment_webhook_events (provider, event_key, event_type, signature, payload, status) VALUES (:provider, :event_key, :event_type, :signature, :payload, :status)'
            );
            $stmt->execute([
                ':provider' => 'paymongo',
                ':event_key' => $eventKey,
                ':event_type' => $eventType,
                ':signature' => $signature,
                ':payload' => $payload,
                ':status' => 'pending',
            ]);
            return true;
        } catch (\PDOException $e) {
            if ($e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    private function updateWebhookEvent(string $eventKey, string $status, string $notes = ''): void {
        if (!$this->schema->tableExists('payment_webhook_events')) {
            return;
        }

        $updates = [
            'status' => $status,
            'processing_notes' => $notes,
            'processed_at' => date('Y-m-d H:i:s'),
        ];

        $set = [];
        foreach ($updates as $field => $_) {
            $set[] = $field . ' = :' . $field;
        }

        $stmt = $this->db->prepare('UPDATE payment_webhook_events SET ' . implode(', ', $set) . ' WHERE provider = :provider AND event_key = :event_key');
        foreach ($updates as $field => $value) {
            $stmt->bindValue(':' . $field, $value);
        }
        $stmt->bindValue(':provider', 'paymongo');
        $stmt->bindValue(':event_key', $eventKey);
        $stmt->execute();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findTransactionByReference(string $providerReference): ?array {
        if (!$this->schema->tableExists('payment_transactions')) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT * FROM payment_transactions WHERE provider = :provider AND provider_reference = :ref ORDER BY id DESC LIMIT 1');
        $stmt->execute([
            ':provider' => 'paymongo',
            ':ref' => $providerReference,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    private function updatePaymentTransactionStatus(int $transactionId, string $status, string $rawPayload): void {
        if (!$this->schema->tableExists('payment_transactions') || $transactionId <= 0) {
            return;
        }

        $columns = $this->schema->getColumns('payment_transactions');
        $updates = [
            'status' => $status,
        ];

        if (isset($columns['metadata_json'])) {
            $updates['metadata_json'] = $rawPayload;
        }
        if ($status === 'paid' && isset($columns['paid_at'])) {
            $updates['paid_at'] = date('Y-m-d H:i:s');
        }
        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $set = [];
        foreach ($updates as $field => $_) {
            $set[] = $field . ' = :' . $field;
        }

        $stmt = $this->db->prepare('UPDATE payment_transactions SET ' . implode(', ', $set) . ' WHERE id = :id');
        foreach ($updates as $field => $value) {
            $stmt->bindValue(':' . $field, $value);
        }
        $stmt->bindValue(':id', $transactionId, PDO::PARAM_INT);
        $stmt->execute();
    }

    /**
     * Generate a simple HTML receipt for a successful transaction and save it under assets/receipts/.
     * Returns the public URL to the receipt or empty string on failure.
     */
    private function generateReceiptForTransaction(int $transactionId): string {
        if ($transactionId <= 0) {
            return '';
        }

        $stmt = $this->db->prepare('SELECT * FROM payment_transactions WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $transactionId]);
        $tx = $stmt->fetch();
        if (!$tx) {
            return '';
        }

        $order = null;
        if (!empty($tx['order_id'])) {
            $orderStmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
            $orderStmt->execute([':id' => (int) $tx['order_id']]);
            $order = $orderStmt->fetch();
        }

        $items = [];
        if ($order && $this->schema->tableExists('order_items')) {
            $itemsStmt = $this->db->prepare('SELECT * FROM order_items WHERE order_id = :order_id');
            $itemsStmt->execute([':order_id' => (int) $order['id']]);
            $items = $itemsStmt->fetchAll();
        }

        $receiptHtml = '<!doctype html><html><head><meta charset="utf-8"><title>Receipt #' . htmlspecialchars((string) ($tx['id'] ?? $transactionId), ENT_QUOTES) . '</title>'
            . '<style>body{font-family:Arial,Helvetica,sans-serif;max-width:800px;margin:20px}table{width:100%;border-collapse:collapse}th,td{padding:8px;border:1px solid #ddd;text-align:left}h1{font-size:18px}</style></head><body>';

        $receiptHtml .= '<h1>Payment Receipt</h1>';
        $receiptHtml .= '<p><strong>Transaction ID:</strong> ' . htmlspecialchars((string) ($tx['id'] ?? '')) . '</p>';
        $receiptHtml .= '<p><strong>Provider:</strong> ' . htmlspecialchars((string) ($tx['provider'] ?? '')) . '</p>';
        $receiptHtml .= '<p><strong>Reference:</strong> ' . htmlspecialchars((string) ($tx['provider_reference'] ?? '')) . '</p>';
        $receiptHtml .= '<p><strong>Amount:</strong> ' . htmlspecialchars(number_format((float) ($tx['amount'] ?? 0), 2)) . ' ' . htmlspecialchars((string) ($tx['currency'] ?? '')) . '</p>';
        $receiptHtml .= '<p><strong>Date:</strong> ' . htmlspecialchars((string) ($tx['paid_at'] ?? $tx['created_at'] ?? date('Y-m-d H:i:s'))) . '</p>';

        if ($order) {
            $receiptHtml .= '<p><strong>Order:</strong> ' . htmlspecialchars((string) ($order['order_number'] ?? ('ORD-' . $order['id']))) . '</p>';
        }

        if ($items !== []) {
            $receiptHtml .= '<h2>Items</h2><table><thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Subtotal</th></tr></thead><tbody>';
            foreach ($items as $it) {
                $name = htmlspecialchars((string) ($it['part_name'] ?? $it['name'] ?? '')); 
                $qty = (int) ($it['quantity'] ?? 0);
                $unit = htmlspecialchars(number_format((float) ($it['unit_price'] ?? 0), 2));
                $sub = htmlspecialchars(number_format((float) ($it['subtotal'] ?? ($qty * ($it['unit_price'] ?? 0))), 2));
                $receiptHtml .= '<tr><td>' . $name . '</td><td>' . $qty . '</td><td>' . $unit . '</td><td>' . $sub . '</td></tr>';
            }
            $receiptHtml .= '</tbody></table>';
        }

        $receiptHtml .= '<p>Thank you for your payment.</p>';
        $receiptHtml .= '</body></html>';

        // Ensure receipts directory exists
        $publicRoot = dirname(__DIR__, 2);
        $receiptsDir = $publicRoot . '/assets/receipts';
        if (!is_dir($receiptsDir)) {
            @mkdir($receiptsDir, 0755, true);
        }

        $filename = 'receipt_' . $transactionId . '.html';
        $filePath = $receiptsDir . '/' . $filename;

        $ok = @file_put_contents($filePath, $receiptHtml);
        if ($ok === false) {
            return '';
        }

        $publicUrl = asset_url('receipts/' . $filename);

        // Update the payment transaction with the receipt URL if column exists
        if ($this->schema->getColumns('payment_transactions')) {
            $cols = $this->schema->getColumns('payment_transactions');
            if (isset($cols['receipt_url'])) {
                $u = $this->db->prepare('UPDATE payment_transactions SET receipt_url = :receipt_url WHERE id = :id');
                $u->execute([':receipt_url' => $publicUrl, ':id' => $transactionId]);
            }
        }

        return $publicUrl;
    }

    private function applyOrderPaymentSuccess(int $orderId, array $transaction): void {
        $order = $this->findOrder($orderId);
        if ($order === null) {
            return;
        }

        $columns = $this->schema->getColumns('orders');
        if ($columns === []) {
            return;
        }

        $updates = [];
        if (isset($columns['payment_status'])) {
            $updates['payment_status'] = 'paid';
        }
        if (isset($columns['payment_verified_at'])) {
            $updates['payment_verified_at'] = date('Y-m-d H:i:s');
        }
        if (isset($columns['payment_reference']) && empty($order['payment_reference'])) {
            $updates['payment_reference'] = (string) ($transaction['provider_reference'] ?? '');
        }

        $currentStatus = strtolower((string) ($order['status'] ?? 'pending'));
        if (isset($columns['status']) && in_array($currentStatus, ['awaiting_payment', 'pending'], true)) {
            $updates['status'] = 'for_confirmation';
        }

        $currentDeliveryStatus = strtolower((string) ($order['delivery_status'] ?? 'pending'));
        if (isset($columns['delivery_status']) && in_array($currentDeliveryStatus, ['awaiting_payment', 'pending', ''], true)) {
            $updates['delivery_status'] = 'for_confirmation';
        }

        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->updateRow('orders', $orderId, $updates);
        $this->syncPaidOrderAccounting($order, $transaction);

        try {
            $audit = new AuditService();
            $audit->logOrderStatusChanged($orderId, $currentStatus, (string) ($updates['status'] ?? $currentStatus));
            $audit->trackCustomerActivity(
                (int) ($order['customer_id'] ?? 0),
                'payment_received',
                'Payment confirmed for order #' . ((string) ($order['order_number'] ?? $orderId)),
                'order',
                $orderId,
                ['payment_reference' => (string) ($transaction['provider_reference'] ?? '')]
            );
        } catch (\Throwable $ignored) {
        }
    }

    private function applyBookingPaymentSuccess(int $bookingId, array $transaction): void {
        $booking = $this->findBooking($bookingId);
        if ($booking === null) {
            return;
        }

        $columns = $this->schema->getColumns('bookings');
        if ($columns === []) {
            return;
        }

        $updates = [];
        if (isset($columns['payment_status'])) {
            $updates['payment_status'] = 'paid';
        }
        if (isset($columns['payment_verified_at'])) {
            $updates['payment_verified_at'] = date('Y-m-d H:i:s');
        }
        if (isset($columns['payment_reference']) && empty($booking['payment_reference'])) {
            $updates['payment_reference'] = (string) ($transaction['provider_reference'] ?? '');
        }
        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->updateRow('bookings', $bookingId, $updates);

        try {
            $audit = new AuditService();
            $audit->trackCustomerActivity(
                (int) ($booking['customer_id'] ?? 0),
                'booking_payment_received',
                'Payment confirmed for booking #' . $bookingId,
                'booking',
                $bookingId,
                ['payment_reference' => (string) ($transaction['provider_reference'] ?? '')]
            );
        } catch (\Throwable $ignored) {
        }
    }

    private function applyOrderPaymentFailure(int $orderId, string $status): void {
        $order = $this->findOrder($orderId);
        if ($order === null) {
            return;
        }

        $columns = $this->schema->getColumns('orders');
        $updates = [];

        if (isset($columns['payment_status'])) {
            $updates['payment_status'] = $status;
        }
        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->updateRow('orders', $orderId, $updates);
    }

    private function applyBookingPaymentFailure(int $bookingId, string $status): void {
        $columns = $this->schema->getColumns('bookings');
        $updates = [];

        if (isset($columns['payment_status'])) {
            $updates['payment_status'] = $status;
        }
        if (isset($columns['updated_at'])) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
        }

        $this->updateRow('bookings', $bookingId, $updates);
    }

    /**
     * @param array<string, mixed> $order
     * @param array<string, mixed> $transaction
     */
    private function syncPaidOrderAccounting(array $order, array $transaction): void {
        $orderNumber = (string) ($order['order_number'] ?? ('ORD-' . (int) ($order['id'] ?? 0)));
        $amount = (float) ($transaction['amount'] ?? $order['total_amount'] ?? 0);
        $reference = (string) ($transaction['provider_reference'] ?? '');

        if ($amount <= 0) {
            return;
        }

        if ($this->schema->tableExists('invoices')) {
            $invoiceId = null;
            $stmt = $this->db->prepare('SELECT id FROM invoices WHERE invoice_number = :invoice_number LIMIT 1');
            $stmt->execute([':invoice_number' => 'INV-' . $orderNumber]);
            $invoice = $stmt->fetch();
            if ($invoice) {
                $invoiceId = (int) $invoice['id'];
                $this->db->prepare('UPDATE invoices SET status = "paid", paid_at = NOW() WHERE id = :id')->execute([':id' => $invoiceId]);
            }

            if ($invoiceId && $this->schema->tableExists('payments')) {
                $dup = $this->db->prepare('SELECT id FROM payments WHERE invoice_id = :invoice_id AND reference = :reference LIMIT 1');
                $dup->execute([':invoice_id' => $invoiceId, ':reference' => $reference]);
                if (!$dup->fetch()) {
                    $insert = $this->db->prepare('INSERT INTO payments (invoice_id, amount, paid_by, method, reference) VALUES (:invoice_id, :amount, :paid_by, :method, :reference)');
                    $insert->execute([
                        ':invoice_id' => $invoiceId,
                        ':amount' => $amount,
                        ':paid_by' => $_SESSION['user_id'] ?? null,
                        ':method' => 'paymongo',
                        ':reference' => $reference,
                    ]);
                }
            }
        }

        if ($this->schema->tableExists('journal_entries')) {
            $description = 'Payment received for order #' . $orderNumber . ' via PayMongo';
            $dup = $this->db->prepare('SELECT id FROM journal_entries WHERE description = :description LIMIT 1');
            $dup->execute([':description' => $description]);
            if (!$dup->fetch()) {
                $insert = $this->db->prepare(
                    'INSERT INTO journal_entries (entry_date, description, debit_account, credit_account, amount, created_by) VALUES (:entry_date, :description, :debit, :credit, :amount, :created_by)'
                );
                $insert->execute([
                    ':entry_date' => date('Y-m-d'),
                    ':description' => $description,
                    ':debit' => 'Cash / Bank',
                    ':credit' => 'Accounts Receivable',
                    ':amount' => $amount,
                    ':created_by' => $_SESSION['user_id'] ?? null,
                ]);
            }
        }
    }

    private function normalizeGatewayStatus(string $eventType, string $rawStatus): string {
        $eventType = strtolower(trim($eventType));
        $rawStatus = strtolower(trim($rawStatus));

        if ($rawStatus !== '') {
            if (in_array($rawStatus, ['paid', 'succeeded', 'success'], true)) {
                return 'paid';
            }
            if (in_array($rawStatus, ['failed', 'failure', 'error'], true)) {
                return 'failed';
            }
            if (in_array($rawStatus, ['cancelled', 'canceled'], true)) {
                return 'cancelled';
            }
            if ($rawStatus === 'expired') {
                return 'expired';
            }
            if (in_array($rawStatus, ['chargeable', 'processing', 'pending'], true)) {
                return 'processing';
            }
        }

        if (strpos($eventType, 'paid') !== false || strpos($eventType, 'succeeded') !== false) {
            return 'paid';
        }
        if (strpos($eventType, 'failed') !== false) {
            return 'failed';
        }
        if (strpos($eventType, 'cancel') !== false) {
            return 'cancelled';
        }
        if (strpos($eventType, 'expire') !== false) {
            return 'expired';
        }

        return 'processing';
    }

    /**
     * @param array<string, mixed> $updates
     */
    private function updateRow(string $table, int $id, array $updates): void {
        if ($id <= 0 || $updates === []) {
            return;
        }

        $set = [];
        foreach ($updates as $field => $_) {
            $set[] = $field . ' = :' . $field;
        }

        $stmt = $this->db->prepare('UPDATE ' . $table . ' SET ' . implode(', ', $set) . ' WHERE id = :id');
        foreach ($updates as $field => $value) {
            $stmt->bindValue(':' . $field, $value);
        }
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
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
