<?php
namespace App\Controllers\Api;

use App\Middleware\CsrfGuard;

class BaseApiController {
    protected function jsonResponse($data, $statusCode = 200) {
        header('Content-Type: application/json; charset=UTF-8');
        http_response_code($statusCode);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }

    protected function jsonError($message, $statusCode = 400) {
        $this->jsonResponse(['error' => true, 'message' => $message], $statusCode);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getJsonOrPostBody(): array {
        // Enforce CSRF on state-changing requests
        CsrfGuard::validate();

        $raw = (string) file_get_contents('php://input');
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        if (is_array($_POST) && $_POST !== []) {
            return $_POST;
        }

        return [];
    }

    protected function readPositiveInt(array $payload, string $key, int $default = 0): int {
        $value = (int) ($payload[$key] ?? $default);
        return max(0, $value);
    }

    protected function assetUrl(string $path): string {
        $normalizedPath = 'assets/' . ltrim($path, '/');

        if (function_exists('base_url')) {
            return base_url($normalizedPath);
        }

        return '/' . ltrim($normalizedPath, '/');
    }
}
