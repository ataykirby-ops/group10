<?php
namespace App\Controllers\Api;

use App\Services\MessagingService;

class MessagingController extends BaseApiController {
    /**
     * @return array{type:string,id:int,is_customer:bool}
     */
    private function actorContext(): array {
        if (isset($_SESSION['customer_id'])) {
            return [
                'type' => 'customer',
                'id' => (int) $_SESSION['customer_id'],
                'is_customer' => true,
            ];
        }

        if (isset($_SESSION['user_id'])) {
            return [
                'type' => 'staff',
                'id' => (int) $_SESSION['user_id'],
                'is_customer' => false,
            ];
        }

        $this->jsonError('Unauthorized', 401);
    }

    public function listConversations() {
        $actor = $this->actorContext();
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 40)));

        try {
            $service = new MessagingService();
            if ($actor['is_customer']) {
                $items = $service->listConversationsForCustomer($actor['id'], $limit);
            } else {
                $items = $service->listConversationsForStaff($actor['id'], $limit);
            }

            $this->jsonResponse([
                'ok' => true,
                'items' => $items,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load conversations', 500);
        }
    }

    public function createConversation() {
        $actor = $this->actorContext();
        if (!$actor['is_customer']) {
            $this->jsonError('Only customers can create new conversations from this endpoint', 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        try {
            $service = new MessagingService();
            $conversation = $service->openConversationForCustomer($actor['id'], $payload);

            $this->jsonResponse([
                'ok' => true,
                'conversation' => $conversation,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to create conversation', 500);
        }
    }

    public function listMessages() {
        $actor = $this->actorContext();
        $conversationId = (int) ($_GET['conversation_id'] ?? 0);
        $limit = max(1, min(200, (int) ($_GET['limit'] ?? 100)));

        if ($conversationId <= 0) {
            $this->jsonError('conversation_id is required', 422);
        }

        try {
            $service = new MessagingService();
            $messages = $service->listMessages($conversationId, $actor['type'], $actor['id'], $limit);
            $service->markAsRead($conversationId, $actor['type'], $actor['id']);

            $this->jsonResponse([
                'ok' => true,
                'messages' => $messages,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to load messages', 500);
        }
    }

    public function sendMessage() {
        $actor = $this->actorContext();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $conversationId = $this->readPositiveInt($payload, 'conversation_id');
        $messageBody = trim((string) ($payload['message'] ?? ''));

        if ($conversationId <= 0 || $messageBody === '') {
            $this->jsonError('conversation_id and message are required', 422);
        }

        try {
            $service = new MessagingService();
            $message = $service->postMessage($conversationId, $actor['type'], $actor['id'], $messageBody);

            $this->jsonResponse([
                'ok' => true,
                'message' => $message,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            $this->jsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to send message', 500);
        }
    }

    public function markRead() {
        $actor = $this->actorContext();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $conversationId = $this->readPositiveInt($payload, 'conversation_id');

        if ($conversationId <= 0) {
            $this->jsonError('conversation_id is required', 422);
        }

        try {
            $service = new MessagingService();
            $service->markAsRead($conversationId, $actor['type'], $actor['id']);

            $this->jsonResponse([
                'ok' => true,
            ]);
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            $this->jsonError('Unable to mark messages as read', 500);
        }
    }
}
