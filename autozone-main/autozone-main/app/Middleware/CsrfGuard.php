<?php
namespace App\Middleware;

class CsrfGuard {
    /**
     * Validate CSRF token for state-changing requests (POST, PUT, DELETE, PATCH).
     * Token is read from the X-CSRF-Token header.
     * Throws RuntimeException on failure so API controllers can catch and return JSON errors.
     */
    public static function validate(): void {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $token = $_SERVER['HTTP_X_CSRF_TOKEN']
              ?? $_SERVER['HTTP_X_CSRF_TOKEN']
              ?? '';

        if ($token === '' || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => true, 'message' => 'CSRF token mismatch. Please refresh the page and try again.']);
            exit();
        }
    }
}
