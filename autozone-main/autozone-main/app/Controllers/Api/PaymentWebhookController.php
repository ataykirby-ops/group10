<?php
namespace App\Controllers\Api;

use App\Services\PaymentService;

class PaymentWebhookController {
    private function json(array $payload, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function payMongo(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->json(['ok' => false, 'message' => 'Method not allowed'], 405);
        }

        $rawPayload = (string) file_get_contents('php://input');
        if ($rawPayload === '') {
            $this->json(['ok' => false, 'message' => 'Empty payload'], 422);
        }

        $signature = (string) ($_SERVER['HTTP_PAYMONGO_SIGNATURE'] ?? $_SERVER['HTTP_X_PAYMONGO_SIGNATURE'] ?? '');

        try {
            $service = new PaymentService();
            $result = $service->handleWebhook($rawPayload, $signature);
            $this->json(['ok' => true, 'result' => $result], 200);
        } catch (\RuntimeException $e) {
            $this->json(['ok' => false, 'message' => $e->getMessage()], 401);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'message' => 'Webhook processing failed'], 500);
        }
    }
}
