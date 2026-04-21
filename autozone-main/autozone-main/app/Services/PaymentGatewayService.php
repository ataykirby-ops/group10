<?php
namespace App\Services;

class PaymentGatewayService {
    private string $secretKey;
    private string $apiBase;

    public function __construct(?string $secretKey = null, ?string $apiBase = null) {
        $this->secretKey = trim((string) ($secretKey ?? (defined('PAYMONGO_SECRET_KEY') ? PAYMONGO_SECRET_KEY : '')));
        $this->apiBase = rtrim((string) ($apiBase ?? 'https://api.paymongo.com/v1'), '/');
    }

    public function isConfigured(): bool {
        return $this->secretKey !== '';
    }

    /**
     * @param array<string, mixed> $billing
     * @return array<string, mixed>
     */
    public function createCheckoutSource(float $amount, string $description, string $successUrl, string $failedUrl, array $billing = [], string $sourceType = 'gcash', string $currency = 'PHP', string $idempotencyKey = ''): array {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('PayMongo secret key is not configured');
        }

        $amountCents = (int) round($amount * 100);
        if ($amountCents <= 0) {
            throw new \InvalidArgumentException('Payment amount must be greater than zero');
        }

        $attributes = [
            'amount' => $amountCents,
            'currency' => strtoupper(trim($currency)) ?: 'PHP',
            'type' => strtolower(trim($sourceType)) ?: 'gcash',
            'redirect' => [
                'success' => $successUrl,
                'failed' => $failedUrl,
            ],
            'description' => $description,
        ];

        if (!empty($billing)) {
            $attributes['billing'] = $billing;
        }

        $response = $this->request('POST', '/sources', [
            'data' => [
                'attributes' => $attributes,
            ],
        ], $idempotencyKey);

        $data = $response['data'] ?? [];
        $attrs = $data['attributes'] ?? [];

        return [
            'provider_reference' => (string) ($data['id'] ?? ''),
            'checkout_url' => (string) (($attrs['redirect']['checkout_url'] ?? '') ?: ''),
            'status' => (string) ($attrs['status'] ?? 'pending'),
            'expires_at' => (string) ($attrs['created_at'] ?? ''),
            'raw' => $response,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function retrieveSource(string $sourceId): array {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('PayMongo secret key is not configured');
        }

        $sourceId = trim($sourceId);
        if ($sourceId === '') {
            throw new \InvalidArgumentException('sourceId is required');
        }

        return $this->request('GET', '/sources/' . rawurlencode($sourceId));
    }

    public function verifyWebhookSignature(string $rawPayload, string $signatureHeader, ?int $toleranceSeconds = null): bool {
        if (!$this->isConfigured()) {
            return false;
        }

        $secret = trim((string) (defined('PAYMONGO_WEBHOOK_SECRET') ? PAYMONGO_WEBHOOK_SECRET : ''));
        if ($secret === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', (string) $signatureHeader) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '' || strpos($chunk, '=') === false) {
                continue;
            }
            [$key, $value] = array_map('trim', explode('=', $chunk, 2));
            $parts[$key][] = $value;
        }

        $timestamp = isset($parts['t'][0]) ? (int) $parts['t'][0] : 0;
        $provided = $parts['v1'] ?? [];

        if ($timestamp <= 0 || $provided === []) {
            return false;
        }

        $tolerance = $toleranceSeconds ?? (int) (defined('PAYMONGO_WEBHOOK_TOLERANCE') ? PAYMONGO_WEBHOOK_TOLERANCE : 300);
        if ($tolerance > 0 && abs(time() - $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp . '.' . $rawPayload, $secret);
        foreach ($provided as $signature) {
            if (hash_equals((string) $expected, (string) $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function extractWebhookEvent(string $rawPayload): array {
        $decoded = json_decode($rawPayload, true);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('Invalid webhook payload JSON');
        }

        $data = $decoded['data'] ?? [];
        $attributes = $data['attributes'] ?? [];
        $entityData = $attributes['data'] ?? [];

        $eventType = (string) ($attributes['type'] ?? $data['type'] ?? $decoded['type'] ?? 'unknown');
        $eventKey = (string) ($data['id'] ?? $decoded['id'] ?? sha1($rawPayload));

        $providerReference = '';
        $status = '';

        if (is_array($entityData)) {
            $providerReference = (string) ($entityData['id'] ?? '');
            $status = (string) (($entityData['attributes']['status'] ?? $entityData['status'] ?? ''));

            if ($providerReference === '' && isset($entityData['attributes']['source']) && is_array($entityData['attributes']['source'])) {
                $providerReference = (string) ($entityData['attributes']['source']['id'] ?? '');
            }
        }

        if ($providerReference === '' && isset($attributes['data']['id'])) {
            $providerReference = (string) $attributes['data']['id'];
        }

        if ($status === '' && isset($attributes['status'])) {
            $status = (string) $attributes['status'];
        }

        return [
            'event_key' => $eventKey,
            'event_type' => strtolower($eventType),
            'provider_reference' => $providerReference,
            'status' => strtolower($status),
            'payload' => $decoded,
        ];
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $endpoint, ?array $payload = null, string $idempotencyKey = ''): array {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('PayMongo secret key is not configured');
        }

        $method = strtoupper(trim($method));
        $url = $this->apiBase . '/' . ltrim($endpoint, '/');

        $headers = [
            'Authorization: Basic ' . base64_encode($this->secretKey . ':'),
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        if ($idempotencyKey !== '') {
            $headers[] = 'X-Idempotency-Key: ' . $idempotencyKey;
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($payload !== null) {
            $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                throw new \RuntimeException('Failed to encode PayMongo payload');
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        $raw = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($errno !== 0) {
            throw new \RuntimeException('PayMongo request failed: ' . $error);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid PayMongo response payload');
        }

        if ($httpCode >= 400) {
            $message = 'PayMongo error';
            if (isset($decoded['errors'][0]['detail'])) {
                $message = (string) $decoded['errors'][0]['detail'];
            } elseif (isset($decoded['errors'][0]['code'])) {
                $message = (string) $decoded['errors'][0]['code'];
            }
            throw new \RuntimeException($message);
        }

        return $decoded;
    }
}
