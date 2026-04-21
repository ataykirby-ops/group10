<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class BookingService {
    private PDO $db;
    private SchemaInspectorService $schema;

    private const ADMIN_TRANSITIONS = [
        'pending' => ['scheduled', 'cancelled'],
        'scheduled' => ['approved', 'cancelled', 'no_show'],
        'approved' => ['in_progress', 'cancelled', 'no_show'],
        'in_progress' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
        'no_show' => [],
    ];

    private const CUSTOMER_ALLOWED = ['cancelled'];

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<int, string>
     */
    public function listServiceTypes(string $search = '', int $limit = 25): array {
        $limit = max(1, min($limit, 100));
        $searchTerm = '%' . trim($search) . '%';

        $serviceColumns = $this->schema->getColumns('auto_services');
        $categoryColumn = isset($serviceColumns['category']) ? 'category' : 'service_type';

        $stmt = $this->db->prepare(
            'SELECT DISTINCT ' . $categoryColumn . ' AS service_category
             FROM auto_services
             WHERE status = \'available\' AND ' . $categoryColumn . ' LIKE :search
             ORDER BY ' . $categoryColumn . ' ASC
             LIMIT :limit'
        );

        $stmt->bindValue(':search', $searchTerm, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_values(array_map(static fn($row): string => (string) $row['service_category'], $stmt->fetchAll()));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listServices(string $serviceType = '', int $limit = 25, int $shopId = 0): array {
        $limit = max(1, min($limit, 100));

        $serviceColumns = $this->schema->getColumns('auto_services');
        $categoryColumn = isset($serviceColumns['category']) ? 'category' : 'service_type';

        $hasShopServices = $this->schema->tableExists('shop_services');

        if ($shopId > 0 && $hasShopServices) {
            $sql = 'SELECT a.id, a.service_type, a.' . $categoryColumn . ' AS category,
                           COALESCE(ss.custom_price, a.price) AS price,
                           a.duration_minutes, a.estimated_duration,
                           ss.supports_home_service, ss.home_service_fee
                    FROM auto_services a
                    JOIN shop_services ss ON ss.service_id = a.id AND ss.shop_id = :shop_id AND ss.is_available = 1
                    WHERE a.status = "available"';
            $params = [':shop_id' => $shopId];
        } else {
            $sql = 'SELECT id, service_type, ' . $categoryColumn . ' AS category, price, duration_minutes, estimated_duration FROM auto_services WHERE status = "available"';
            $params = [];
        }

        if ($serviceType !== '') {
            $sql .= ' AND ' . ($shopId > 0 && $hasShopServices ? 'a.' : '') . $categoryColumn . ' = :service_type';
            $params[':service_type'] = $serviceType;
        }

        $sql .= ' ORDER BY ' . ($shopId > 0 && $hasShopServices ? 'a.' : '') . 'service_type ASC LIMIT :limit';
        $stmt = $this->db->prepare($sql);

        foreach ($params as $name => $value) {
            if ($name === ':shop_id') {
                $stmt->bindValue($name, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($name, $value, PDO::PARAM_STR);
            }
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function listShopServices(int $shopId): array {
        $hasShopServices = $this->schema->tableExists('shop_services');

        if (!$hasShopServices) {
            return $this->listServices('', 100, 0);
        }

        $serviceColumns = $this->schema->getColumns('auto_services');
        $categoryColumn = isset($serviceColumns['category']) ? 'category' : 'service_type';

        $sql = 'SELECT a.id, a.service_type, a.' . $categoryColumn . ' AS category,
                       COALESCE(ss.custom_price, a.price) AS price,
                       a.duration_minutes, a.estimated_duration,
                       ss.supports_home_service, COALESCE(ss.home_service_fee, 0) AS home_service_fee
                FROM auto_services a
                JOIN shop_services ss ON ss.service_id = a.id AND ss.shop_id = :shop_id AND ss.is_available = 1
                WHERE a.status = "available"
                ORDER BY a.' . $categoryColumn . ' ASC, a.service_type ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':shop_id', $shopId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createBooking(int $customerId, array $payload): array {
        $shopId = (int) ($payload['shop_id'] ?? 0);
        $serviceId = (int) ($payload['service_id'] ?? 0);
        $bookingDate = trim((string) ($payload['booking_date'] ?? ''));
        $bookingTime = trim((string) ($payload['booking_time'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));
        $paymentMethod = strtolower(trim((string) ($payload['payment_method'] ?? 'paymongo')));
        $requiresOnlinePayment = $this->boolValue(defined('PAYMENT_REQUIRED_FOR_BOOKINGS') ? PAYMENT_REQUIRED_FOR_BOOKINGS : true, true);

        if ($shopId <= 0 || $serviceId <= 0 || $bookingDate === '' || $bookingTime === '') {
            throw new \InvalidArgumentException('shop_id, service_id, booking_date, and booking_time are required');
        }

        $allowedPaymentMethods = ['paymongo', 'online', 'on_site', 'cash', 'gcash'];
        if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
            throw new \InvalidArgumentException('Invalid booking payment method');
        }

        if ($requiresOnlinePayment && !in_array($paymentMethod, ['paymongo', 'online', 'gcash'], true)) {
            throw new \InvalidArgumentException('Online payment is required for booking confirmation');
        }

        if (in_array($paymentMethod, ['online', 'gcash'], true)) {
            $paymentMethod = 'paymongo';
        }

        $customerStmt = $this->db->prepare('SELECT customer_name, email, phone, address FROM customers WHERE id = :id LIMIT 1');
        $customerStmt->execute([':id' => $customerId]);
        $customer = $customerStmt->fetch() ?: [];

        $contactName = trim((string) ($payload['contact_name'] ?? ($customer['customer_name'] ?? '')));
        $contactEmail = trim((string) ($payload['contact_email'] ?? ($customer['email'] ?? '')));
        $contactPhone = trim((string) ($payload['contact_phone'] ?? ($customer['phone'] ?? '')));

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
            throw new \InvalidArgumentException('booking_date must be in YYYY-MM-DD format');
        }

        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $bookingTime)) {
            throw new \InvalidArgumentException('booking_time must be in HH:MM format');
        }

        // Validate booking date is a real calendar date and in the future
        $dateTimestamp = strtotime($bookingDate);
        if ($dateTimestamp === false || date('Y-m-d', $dateTimestamp) !== $bookingDate) {
            throw new \InvalidArgumentException('booking_date is not a valid calendar date');
        }
        $todayStr = date('Y-m-d');
        if ($bookingDate < $todayStr) {
            throw new \InvalidArgumentException('booking_date must be today or a future date');
        }

        // Validate booking time is within business hours (07:00 - 20:00)
        $timeParts = explode(':', $bookingTime);
        $hour = (int) $timeParts[0];
        if ($hour < 7 || $hour >= 20) {
            throw new \InvalidArgumentException('booking_time must be between 07:00 and 20:00');
        }

        $serviceStmt = $this->db->prepare('SELECT id, price FROM auto_services WHERE id = :id AND status = "available" LIMIT 1');
        $serviceStmt->execute([':id' => $serviceId]);
        $service = $serviceStmt->fetch();

        if (!$service) {
            throw new \RuntimeException('Selected service is not available');
        }

        $this->db->beginTransaction();
        try {
            // Guard against rapid duplicate submissions for the same slot (inside transaction).
            $duplicateStmt = $this->db->prepare(
                'SELECT id
                 FROM bookings
                 WHERE customer_id = :customer_id
                   AND shop_id = :shop_id
                   AND service_id = :service_id
                   AND booking_date = :booking_date
                   AND booking_time = :booking_time
                   AND status IN ("pending", "approved", "scheduled", "in_progress")
                 LIMIT 1
                 FOR UPDATE'
            );
            $duplicateStmt->execute([
                ':customer_id' => $customerId,
                ':shop_id' => $shopId,
                ':service_id' => $serviceId,
                ':booking_date' => $bookingDate,
                ':booking_time' => $bookingTime,
            ]);

            $existing = $duplicateStmt->fetch();
            if ($existing) {
                $this->db->rollBack();
                return [
                    'id' => (int) $existing['id'],
                    'status' => 'duplicate',
                ];
            }

            // Shop-level capacity check with row locking to prevent race conditions
            $capacityStmt = $this->db->prepare(
                'SELECT COUNT(*) AS cnt FROM bookings
                 WHERE shop_id = :shop_id AND booking_date = :booking_date AND booking_time = :booking_time
                 AND status IN ("pending","approved","scheduled","in_progress")
                 FOR UPDATE'
            );
            $capacityStmt->execute([
                ':shop_id' => $shopId,
                ':booking_date' => $bookingDate,
                ':booking_time' => $bookingTime,
            ]);
            $slotCount = (int) $capacityStmt->fetchColumn();
            if ($slotCount >= 5) {
                $this->db->rollBack();
                throw new \RuntimeException('This time slot is fully booked. Please choose a different time.');
            }

            $serviceLocation = trim((string) ($payload['service_location'] ?? 'in_shop'));
            if (!in_array($serviceLocation, ['in_shop', 'home_service'], true)) {
                $serviceLocation = 'in_shop';
            }
            $homeAddress = trim((string) ($payload['home_address'] ?? ''));
            if ($serviceLocation === 'home_service' && $homeAddress === '') {
                $this->db->rollBack();
                throw new \InvalidArgumentException('Home address is required for home service bookings');
            }

            $homeServiceFee = 0.0;
            if ($serviceLocation === 'home_service' && $this->schema->tableExists('shop_services')) {
                $feeStmt = $this->db->prepare('SELECT home_service_fee FROM shop_services WHERE shop_id = :shop_id AND service_id = :service_id AND supports_home_service = 1 LIMIT 1');
                $feeStmt->execute([':shop_id' => $shopId, ':service_id' => $serviceId]);
                $feeRow = $feeStmt->fetch();
                if ($feeRow) {
                    $homeServiceFee = (float) ($feeRow['home_service_fee'] ?? 0);
                }
            }

            $estimatedCost = ((float) ($service['price'] ?? 0)) + $homeServiceFee;

            $columns = [
                'customer_id' => $customerId,
                'shop_id' => $shopId,
                'service_id' => $serviceId,
                'booking_date' => $bookingDate,
                'booking_time' => $bookingTime,
                'status' => 'pending',
            ];

            if ($this->schema->hasColumn('bookings', 'payment_method')) {
                $columns['payment_method'] = $paymentMethod;
            }

            if ($this->schema->hasColumn('bookings', 'payment_status')) {
                $columns['payment_status'] = 'pending';
            }

            if ($this->schema->hasColumn('bookings', 'requires_online_payment')) {
                $columns['requires_online_payment'] = $requiresOnlinePayment ? 1 : 0;
            }

            if ($requiresOnlinePayment && $this->schema->hasColumn('bookings', 'payment_due_at')) {
                $columns['payment_due_at'] = date('Y-m-d H:i:s', strtotime('+1 day'));
            }

            if ($this->schema->hasColumn('bookings', 'estimated_cost')) {
                $columns['estimated_cost'] = $estimatedCost;
            }

            if ($notes !== '' && $this->schema->hasColumn('bookings', 'notes')) {
                $columns['notes'] = $notes;
            }

            if ($this->schema->hasColumn('bookings', 'service_location')) {
                $columns['service_location'] = $serviceLocation;
            }

            if ($serviceLocation === 'home_service' && $this->schema->hasColumn('bookings', 'home_address')) {
                $columns['home_address'] = $homeAddress;
            }

            if ($contactName !== '' && $this->schema->hasColumn('bookings', 'contact_name')) {
                $columns['contact_name'] = $contactName;
            }

            if ($contactEmail !== '' && $this->schema->hasColumn('bookings', 'contact_email')) {
                $columns['contact_email'] = $contactEmail;
            }

            if ($contactPhone !== '' && $this->schema->hasColumn('bookings', 'contact_phone')) {
                $columns['contact_phone'] = $contactPhone;
            }

            if ($homeServiceFee > 0 && $this->schema->hasColumn('bookings', 'home_service_fee')) {
                $columns['home_service_fee'] = $homeServiceFee;
            }

            if ($this->schema->hasColumn('bookings', 'updated_at')) {
                $columns['updated_at'] = date('Y-m-d H:i:s');
            }

            $fields = array_keys($columns);
            $placeholderMap = array_map(static fn($field): string => ':' . $field, $fields);

            $sql = 'INSERT INTO bookings (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholderMap) . ')';
            $stmt = $this->db->prepare($sql);
            foreach ($columns as $field => $value) {
                $stmt->bindValue(':' . $field, $value);
            }
            $stmt->execute();

            $bookingId = (int) $this->db->lastInsertId();

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        // Audit log (non-blocking, outside transaction)
        try {
            $audit = new AuditService();
            $audit->logBookingCreated($bookingId, $columns);
            $audit->trackCustomerActivity(
                $customerId,
                'booking_created',
                'New service booking #' . $bookingId . ' submitted',
                'booking',
                $bookingId
            );
        } catch (\Throwable $ignored) {
        }

        $response = [
            'id' => $bookingId,
            'status' => 'created',
            'customer_id' => $customerId,
            'shop_id' => $shopId,
            'service_id' => $serviceId,
            'booking_date' => $bookingDate,
            'booking_time' => $bookingTime,
            'estimated_cost' => $service['price'] ?? null,
            'payment_status' => 'pending',
            'requires_payment' => $requiresOnlinePayment,
        ];

        if ($requiresOnlinePayment) {
            try {
                $paymentService = new PaymentService();
                $checkout = $paymentService->createBookingCheckout($bookingId, $customerId);
                $response['payment_checkout_url'] = (string) ($checkout['checkout_url'] ?? '');
                $response['payment_reference'] = (string) ($checkout['provider_reference'] ?? '');
            } catch (\Throwable $paymentError) {
                $response['payment_error'] = $paymentError->getMessage();
            }
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    public function updateStatusByAdmin(int $bookingId, string $newStatus, ?int $staffUserId = null): array {
        return $this->updateStatusInternal($bookingId, $newStatus, null, $staffUserId, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function updateStatusByCustomer(int $bookingId, int $customerId, string $newStatus): array {
        if (!in_array($newStatus, self::CUSTOMER_ALLOWED, true)) {
            throw new \RuntimeException('Customer cannot set this status');
        }

        return $this->updateStatusInternal($bookingId, $newStatus, $customerId, null, false);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findBooking(int $bookingId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $bookingId]);
        $booking = $stmt->fetch();

        return $booking ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    private function updateStatusInternal(int $bookingId, string $newStatus, ?int $customerId, ?int $staffUserId, bool $adminMode): array {
        if ($bookingId <= 0) {
            throw new \InvalidArgumentException('booking_id is required');
        }

        $newStatus = strtolower(trim($newStatus));
        if (!isset(self::ADMIN_TRANSITIONS[$newStatus])) {
            throw new \InvalidArgumentException('Invalid booking status');
        }

        $this->db->beginTransaction();
        try {
            // Lock the booking row to prevent concurrent status changes
            $lockSql = 'SELECT * FROM bookings WHERE id = :id';
            if (!$adminMode && $customerId !== null) {
                $lockSql .= ' AND customer_id = :customer_id';
            }
            $lockSql .= ' LIMIT 1 FOR UPDATE';

            $lockStmt = $this->db->prepare($lockSql);
            $lockStmt->bindValue(':id', $bookingId, PDO::PARAM_INT);
            if (!$adminMode && $customerId !== null) {
                $lockStmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
            }
            $lockStmt->execute();
            $booking = $lockStmt->fetch();

            if (!$booking) {
                $this->db->rollBack();
                throw new \RuntimeException($adminMode ? 'Booking not found' : 'Booking not found for customer');
            }

            $currentStatus = strtolower((string) ($booking['status'] ?? 'pending'));
            if ($currentStatus !== $newStatus) {
                $allowed = self::ADMIN_TRANSITIONS[$currentStatus] ?? [];
                if (!in_array($newStatus, $allowed, true)) {
                    $this->db->rollBack();
                    throw new \RuntimeException('Invalid transition from ' . $currentStatus . ' to ' . $newStatus);
                }
            }

            $requiresOnlinePayment = (int) ($booking['requires_online_payment'] ?? 0) === 1;
            $paymentStatus = strtolower((string) ($booking['payment_status'] ?? 'pending'));
            if (in_array($newStatus, ['approved', 'in_progress'], true) && $requiresOnlinePayment && $paymentStatus !== 'paid') {
                $this->db->rollBack();
                throw new \RuntimeException('Booking must be paid online before it can be approved or started');
            }

            $columns = $this->schema->getColumns('bookings');
            $updates = ['status' => $newStatus];

            if ($newStatus === 'approved') {
                if (isset($columns['confirmed_at'])) {
                    $updates['confirmed_at'] = date('Y-m-d H:i:s');
                }
                if (isset($columns['approved_at'])) {
                    $updates['approved_at'] = date('Y-m-d H:i:s');
                }
                if ($staffUserId && isset($columns['approved_by'])) {
                    $updates['approved_by'] = $staffUserId;
                }
            }

            if ($newStatus === 'completed' && isset($columns['completed_at'])) {
                $updates['completed_at'] = date('Y-m-d H:i:s');
            }

            if (isset($columns['updated_at'])) {
                $updates['updated_at'] = date('Y-m-d H:i:s');
            }

            $set = [];
            foreach ($updates as $field => $value) {
                $set[] = $field . ' = :' . $field;
            }

            $sql = 'UPDATE bookings SET ' . implode(', ', $set) . ' WHERE id = :id';
            $stmt = $this->db->prepare($sql);
            foreach ($updates as $field => $value) {
                $stmt->bindValue(':' . $field, $value);
            }
            $stmt->bindValue(':id', $bookingId, PDO::PARAM_INT);
            $stmt->execute();

            $updated = $this->findBooking($bookingId) ?? $booking;

            // Side-effects on completion — inside transaction for atomicity
            if ($newStatus === 'completed') {
                $this->syncToServiceHistory($updated, $staffUserId);
                $this->deductSuppliesForService($updated);
                $this->syncServiceAccounting($updated);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        // Audit log (non-blocking, outside transaction)
        try {
            $audit = new AuditService();
            $audit->logBookingStatusChanged($bookingId, $currentStatus, $newStatus);
            $customerId2 = (int) ($updated['customer_id'] ?? 0);
            if ($customerId2 > 0) {
                $audit->trackCustomerActivity(
                    $customerId2,
                    'booking_status_change',
                    'Booking #' . $bookingId . ' status changed to ' . $newStatus,
                    'booking',
                    $bookingId
                );
            }
        } catch (\Throwable $ignored) {
        }

        return $updated;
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

    /**
     * @param array<string, mixed> $booking
     */
    private function syncToServiceHistory(array $booking, ?int $staffUserId): void {
        $columns = $this->schema->getColumns('service_history');
        if ($columns === []) {
            return;
        }

        if (isset($columns['booking_id'])) {
            $dup = $this->db->prepare('SELECT id FROM service_history WHERE booking_id = :booking_id LIMIT 1');
            $dup->execute([':booking_id' => (int) $booking['id']]);
            if ($dup->fetch()) {
                return;
            }
        }

        $payload = [
            'shop_id' => (int) ($booking['shop_id'] ?? 0),
            'customer_id' => (int) ($booking['customer_id'] ?? 0),
            'service_id' => (int) ($booking['service_id'] ?? 0),
            'service_date' => (string) ($booking['booking_date'] ?? date('Y-m-d')),
            'description' => 'Auto-generated from booking #' . (int) $booking['id'],
            'cost' => (float) ($booking['estimated_cost'] ?? 0),
            'notes' => (string) ($booking['notes'] ?? ''),
        ];

        if (isset($columns['booking_id'])) {
            $payload['booking_id'] = (int) $booking['id'];
        }

        if (isset($columns['technician'])) {
            $payload['technician'] = $staffUserId ? ('User #' . $staffUserId) : 'Unassigned';
        }

        $insertData = array_intersect_key($payload, $columns);
        if ($insertData === []) {
            return;
        }

        $fields = array_keys($insertData);
        $placeholders = array_map(static fn(string $field): string => ':' . $field, $fields);
        $sql = 'INSERT INTO service_history (' . implode(', ', $fields) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        foreach ($insertData as $field => $value) {
            $stmt->bindValue(':' . $field, $value);
        }
        $stmt->execute();
    }

    /**
     * Create journal entry + invoice for completed service booking.
     *
     * @param array<string, mixed> $booking
     */
    private function syncServiceAccounting(array $booking): void {
        try {
            $journalColumns = $this->schema->getColumns('journal_entries');
            if ($journalColumns === []) {
                return;
            }

            $bookingId = (int) ($booking['id'] ?? 0);
            $cost = (float) ($booking['estimated_cost'] ?? 0);
            $ref = 'BKG-' . $bookingId;

            // Already recorded?
            $dup = $this->db->prepare('SELECT id FROM journal_entries WHERE description LIKE :desc LIMIT 1');
            $dup->execute([':desc' => '%service%' . $ref . '%']);
            if ($dup->fetch()) {
                return;
            }

            $journal = [
                'entry_date' => date('Y-m-d'),
                'description' => 'Service revenue on completion of booking #' . $ref,
                'debit_account' => 'Cash / Bank',
                'credit_account' => 'Service Revenue',
                'amount' => $cost,
            ];
            if (isset($journalColumns['created_by']) && isset($_SESSION['user_id'])) {
                $journal['created_by'] = (int) $_SESSION['user_id'];
            }

            $allowed = array_intersect_key($journal, $journalColumns);
            if (empty($allowed)) {
                return;
            }
            $fields = array_keys($allowed);
            $placeholders = array_map(fn($f) => ':' . $f, $fields);
            $stmt = $this->db->prepare(
                'INSERT INTO journal_entries (' . implode(',', $fields) . ') VALUES (' . implode(',', $placeholders) . ')'
            );
            foreach ($allowed as $k => $v) {
                $stmt->bindValue(':' . $k, $v);
            }
            $stmt->execute();

            // Create invoice for the service
            $invoiceColumns = $this->schema->getColumns('invoices');
            if ($invoiceColumns !== [] && $cost > 0) {
                $customerId = (int) ($booking['customer_id'] ?? 0);
                $invData = [
                    'invoice_number' => 'SVC-' . date('Ymd') . '-' . $bookingId,
                    'customer_id' => $customerId,
                    'total_amount' => $cost,
                    'status' => 'paid',
                    'due_date' => date('Y-m-d'),
                ];
                if (isset($invoiceColumns['paid_at'])) {
                    $invData['paid_at'] = date('Y-m-d H:i:s');
                }
                $invData = array_intersect_key($invData, $invoiceColumns);
                if (!empty($invData)) {
                    $f = array_keys($invData);
                    $p = array_map(fn($k) => ':' . $k, $f);
                    $s = $this->db->prepare('INSERT INTO invoices (' . implode(',', $f) . ') VALUES (' . implode(',', $p) . ')');
                    foreach ($invData as $k => $v) {
                        $s->bindValue(':' . $k, $v);
                    }
                    $s->execute();
                }
            }
        } catch (\Throwable $e) {
            // Accounting sync is non-blocking
        }
    }

    /**
     * Deduct supplies used for a completed service booking.
     * Uses service_supply_requirements table if it exists, otherwise no-op.
     *
     * @param array<string, mixed> $booking
     */
    private function deductSuppliesForService(array $booking): void {
        try {
            $bookingId = (int) ($booking['id'] ?? 0);
            $serviceId = (int) ($booking['service_id'] ?? 0);
            if ($serviceId <= 0) {
                return;
            }

            // Check if service_supply_requirements table exists (admin-configured supply needs per service)
            $reqColumns = $this->schema->getColumns('service_supply_requirements');
            $ssuColumns = $this->schema->getColumns('service_supply_usage');

            if ($reqColumns === []) {
                return; // No requirements table configured yet
            }

            // Get what supplies this service needs
            $reqStmt = $this->db->prepare(
                'SELECT supply_id, quantity_required FROM service_supply_requirements WHERE service_id = :service_id'
            );
            $reqStmt->execute([':service_id' => $serviceId]);
            $requirements = $reqStmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($requirements)) {
                return;
            }

            // Find the service_history record for this booking
            $shId = null;
            $shColumns = $this->schema->getColumns('service_history');
            if (isset($shColumns['booking_id'])) {
                $shStmt = $this->db->prepare('SELECT id FROM service_history WHERE booking_id = :bid LIMIT 1');
                $shStmt->execute([':bid' => $bookingId]);
                $shRow = $shStmt->fetch();
                $shId = $shRow ? (int) $shRow['id'] : null;
            }

            foreach ($requirements as $req) {
                $supplyId = (int) $req['supply_id'];
                $qty = (int) $req['quantity_required'];
                if ($supplyId <= 0 || $qty <= 0) {
                    continue;
                }

                // Deduct from auto_supplies
                $this->db->prepare(
                    'UPDATE auto_supplies SET quantity = GREATEST(0, quantity - :qty) WHERE id = :id'
                )->execute([':qty' => $qty, ':id' => $supplyId]);

                // Get unit cost for record
                $costStmt = $this->db->prepare('SELECT unit_price FROM auto_supplies WHERE id = :id LIMIT 1');
                $costStmt->execute([':id' => $supplyId]);
                $unitCost = (float) ($costStmt->fetchColumn() ?: 0);

                // Log to service_supply_usage
                if ($ssuColumns !== [] && $shId !== null) {
                    $this->db->prepare(
                        'INSERT INTO service_supply_usage (service_history_id, booking_id, supply_id, quantity_used, unit_cost)
                         VALUES (:sh_id, :booking_id, :supply_id, :qty, :cost)'
                    )->execute([
                        ':sh_id' => $shId,
                        ':booking_id' => $bookingId,
                        ':supply_id' => $supplyId,
                        ':qty' => $qty,
                        ':cost' => $unitCost,
                    ]);
                }

                // Log inventory transaction
                $txColumns = $this->schema->getColumns('inventory_transactions');
                if ($txColumns !== []) {
                    $txData = [
                        'supply_id' => $supplyId,
                        'quantity' => -$qty,
                        'type' => 'service_usage',
                        'reference' => 'Booking #' . $bookingId,
                    ];
                    $txData = array_intersect_key($txData, $txColumns);
                    if (!empty($txData)) {
                        $f = array_keys($txData);
                        $p = array_map(fn($k) => ':' . $k, $f);
                        $s = $this->db->prepare('INSERT INTO inventory_transactions (' . implode(',', $f) . ') VALUES (' . implode(',', $p) . ')');
                        foreach ($txData as $k => $v) {
                            $s->bindValue(':' . $k, $v);
                        }
                        $s->execute();
                    }
                }

                // Trigger low stock alert
                try {
                    $alertService = new InventoryAlertService();
                    $alertService->notifyLowStock($supplyId);
                } catch (\Throwable $ignored) {
                }
            }
        } catch (\Throwable $e) {
            // Supply deduction is non-blocking
        }
    }
}
