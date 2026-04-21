<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class MessagingService {
    private PDO $db;
    private SchemaInspectorService $schema;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->schema = new SchemaInspectorService();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listConversationsForCustomer(int $customerId, int $limit = 40): array {
        if ($customerId <= 0) {
            throw new \InvalidArgumentException('customer_id is required');
        }

        $this->assertTables();
        $limit = max(1, min($limit, 100));

        $sql = 'SELECT c.*, s.shop_name, o.order_number, b.booking_date, b.booking_time
                FROM conversations c
                LEFT JOIN shops s ON s.id = c.shop_id
                LEFT JOIN orders o ON o.id = c.order_id
                LEFT JOIN bookings b ON b.id = c.booking_id
                WHERE c.customer_id = :customer_id
                ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
                LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':customer_id', $customerId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listConversationsForStaff(int $userId, int $limit = 80): array {
        if ($userId <= 0) {
            throw new \InvalidArgumentException('user_id is required');
        }

        $this->assertTables();
        $limit = max(1, min($limit, 150));

        $sql = 'SELECT c.*, s.shop_name, o.order_number, b.booking_date, b.booking_time,
                       cu.customer_name
                FROM conversations c
                LEFT JOIN shops s ON s.id = c.shop_id
                LEFT JOIN orders o ON o.id = c.order_id
                LEFT JOIN bookings b ON b.id = c.booking_id
                LEFT JOIN customers cu ON cu.id = c.customer_id
                ORDER BY COALESCE(c.last_message_at, c.created_at) DESC
                LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function openConversationForCustomer(int $customerId, array $payload): array {
        if ($customerId <= 0) {
            throw new \InvalidArgumentException('customer_id is required');
        }

        $this->assertTables();

        $orderId = (int) ($payload['order_id'] ?? 0);
        $bookingId = (int) ($payload['booking_id'] ?? 0);
        $shopId = (int) ($payload['shop_id'] ?? 0);
        $subject = trim((string) ($payload['subject'] ?? ''));
        $initialMessage = trim((string) ($payload['message'] ?? ''));

        if ($orderId <= 0 && $bookingId <= 0 && $shopId <= 0) {
            throw new \InvalidArgumentException('order_id, booking_id, or shop_id is required');
        }

        if ($subject === '') {
            if ($orderId > 0) {
                $subject = 'Order inquiry #' . $orderId;
            } elseif ($bookingId > 0) {
                $subject = 'Booking inquiry #' . $bookingId;
            } else {
                $subject = 'Shop inquiry';
            }
        }

        if ($orderId > 0) {
            $order = $this->findOwnedOrder($orderId, $customerId);
            if ($order === null) {
                throw new \RuntimeException('Order not found for customer');
            }
            if ($shopId <= 0) {
                $shopId = (int) ($order['shop_id'] ?? 0);
            }
        }

        if ($bookingId > 0) {
            $booking = $this->findOwnedBooking($bookingId, $customerId);
            if ($booking === null) {
                throw new \RuntimeException('Booking not found for customer');
            }
            if ($shopId <= 0) {
                $shopId = (int) ($booking['shop_id'] ?? 0);
            }
        }

        $existing = $this->findExistingConversation($customerId, $orderId, $bookingId, $shopId);
        if ($existing !== null) {
            if ($initialMessage !== '') {
                $this->postMessage((int) $existing['id'], 'customer', $customerId, $initialMessage);
            }
            return $existing;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO conversations (customer_id, shop_id, order_id, booking_id, subject, status, last_message_at, created_by_type, created_by_id)
                 VALUES (:customer_id, :shop_id, :order_id, :booking_id, :subject, :status, :last_message_at, :created_by_type, :created_by_id)'
            );
            $stmt->execute([
                ':customer_id' => $customerId,
                ':shop_id' => $shopId > 0 ? $shopId : null,
                ':order_id' => $orderId > 0 ? $orderId : null,
                ':booking_id' => $bookingId > 0 ? $bookingId : null,
                ':subject' => $subject,
                ':status' => 'open',
                ':last_message_at' => date('Y-m-d H:i:s'),
                ':created_by_type' => 'customer',
                ':created_by_id' => $customerId,
            ]);

            $conversationId = (int) $this->db->lastInsertId();

            if ($initialMessage !== '') {
                $this->insertMessage($conversationId, 'customer', $customerId, $initialMessage);
            }

            $this->db->commit();

            return $this->findConversationById($conversationId) ?? [
                'id' => $conversationId,
                'customer_id' => $customerId,
                'shop_id' => $shopId > 0 ? $shopId : null,
                'order_id' => $orderId > 0 ? $orderId : null,
                'booking_id' => $bookingId > 0 ? $bookingId : null,
                'subject' => $subject,
                'status' => 'open',
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listMessages(int $conversationId, string $actorType, int $actorId, int $limit = 100): array {
        $conversation = $this->findConversationById($conversationId);
        if ($conversation === null) {
            throw new \RuntimeException('Conversation not found');
        }

        $this->assertConversationAccess($conversation, $actorType, $actorId);

        $limit = max(1, min($limit, 200));
        $stmt = $this->db->prepare(
            'SELECT * FROM conversation_messages
             WHERE conversation_id = :conversation_id
             ORDER BY id ASC
             LIMIT :limit'
        );
        $stmt->bindValue(':conversation_id', $conversationId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string, mixed>
     */
    public function postMessage(int $conversationId, string $senderType, int $senderId, string $messageBody): array {
        $senderType = strtolower(trim($senderType));
        if (!in_array($senderType, ['customer', 'staff', 'system'], true)) {
            throw new \InvalidArgumentException('Invalid sender_type');
        }

        $messageBody = trim($messageBody);
        if ($messageBody === '') {
            throw new \InvalidArgumentException('Message body is required');
        }

        $conversation = $this->findConversationById($conversationId);
        if ($conversation === null) {
            throw new \RuntimeException('Conversation not found');
        }

        $this->assertConversationAccess($conversation, $senderType, $senderId);

        $this->db->beginTransaction();
        try {
            $message = $this->insertMessage($conversationId, $senderType, $senderId, $messageBody);

            $updateStmt = $this->db->prepare(
                'UPDATE conversations
                 SET status = :status, last_message_at = :last_message_at, updated_at = :updated_at
                 WHERE id = :id'
            );
            $updateStmt->execute([
                ':status' => 'open',
                ':last_message_at' => date('Y-m-d H:i:s'),
                ':updated_at' => date('Y-m-d H:i:s'),
                ':id' => $conversationId,
            ]);

            $this->db->commit();
            return $message;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function markAsRead(int $conversationId, string $actorType, int $actorId): void {
        $conversation = $this->findConversationById($conversationId);
        if ($conversation === null) {
            throw new \RuntimeException('Conversation not found');
        }

        $this->assertConversationAccess($conversation, $actorType, $actorId);

        $actorType = strtolower(trim($actorType));
        $stmt = $this->db->prepare(
            'UPDATE conversation_messages
             SET is_read = 1, read_at = :read_at
             WHERE conversation_id = :conversation_id AND sender_type <> :sender_type AND is_read = 0'
        );
        $stmt->execute([
            ':read_at' => date('Y-m-d H:i:s'),
            ':conversation_id' => $conversationId,
            ':sender_type' => $actorType,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findConversationById(int $conversationId): ?array {
        $this->assertTables();

        $stmt = $this->db->prepare('SELECT * FROM conversations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $conversationId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findExistingConversation(int $customerId, int $orderId, int $bookingId, int $shopId): ?array {
        $conditions = ['customer_id = :customer_id'];
        $params = [':customer_id' => $customerId];

        if ($orderId > 0) {
            $conditions[] = 'order_id = :order_id';
            $params[':order_id'] = $orderId;
        }
        if ($bookingId > 0) {
            $conditions[] = 'booking_id = :booking_id';
            $params[':booking_id'] = $bookingId;
        }
        if ($shopId > 0) {
            $conditions[] = 'shop_id = :shop_id';
            $params[':shop_id'] = $shopId;
        }

        $sql = 'SELECT * FROM conversations WHERE ' . implode(' AND ', $conditions) . ' ORDER BY id DESC LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findOwnedOrder(int $orderId, int $customerId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id AND customer_id = :customer_id LIMIT 1');
        $stmt->execute([':id' => $orderId, ':customer_id' => $customerId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findOwnedBooking(int $bookingId, int $customerId): ?array {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE id = :id AND customer_id = :customer_id LIMIT 1');
        $stmt->execute([':id' => $bookingId, ':customer_id' => $customerId]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    private function insertMessage(int $conversationId, string $senderType, int $senderId, string $body): array {
        $stmt = $this->db->prepare(
            'INSERT INTO conversation_messages (conversation_id, sender_type, sender_id, body, is_read)
             VALUES (:conversation_id, :sender_type, :sender_id, :body, :is_read)'
        );

        $stmt->execute([
            ':conversation_id' => $conversationId,
            ':sender_type' => $senderType,
            ':sender_id' => $senderId > 0 ? $senderId : null,
            ':body' => $body,
            ':is_read' => 0,
        ]);

        $messageId = (int) $this->db->lastInsertId();

        $getStmt = $this->db->prepare('SELECT * FROM conversation_messages WHERE id = :id LIMIT 1');
        $getStmt->execute([':id' => $messageId]);
        $message = $getStmt->fetch(PDO::FETCH_ASSOC);

        return $message ?: [
            'id' => $messageId,
            'conversation_id' => $conversationId,
            'sender_type' => $senderType,
            'sender_id' => $senderId > 0 ? $senderId : null,
            'body' => $body,
            'is_read' => 0,
        ];
    }

    /**
     * @param array<string, mixed> $conversation
     */
    private function assertConversationAccess(array $conversation, string $actorType, int $actorId): void {
        $actorType = strtolower(trim($actorType));

        if ($actorType === 'customer') {
            if ((int) ($conversation['customer_id'] ?? 0) !== $actorId) {
                throw new \RuntimeException('Conversation access denied');
            }
            return;
        }

        if ($actorType === 'staff' || $actorType === 'system') {
            if ($actorId <= 0) {
                throw new \RuntimeException('Invalid staff context');
            }
            return;
        }

        throw new \RuntimeException('Conversation access denied');
    }

    private function assertTables(): void {
        if (!$this->schema->tableExists('conversations') || !$this->schema->tableExists('conversation_messages')) {
            throw new \RuntimeException('Messaging tables are not available. Please run database migrations.');
        }
    }
}
