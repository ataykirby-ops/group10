<?php
namespace App\Middleware;

class RateLimiter {
    private string $storageDir;

    public function __construct() {
        $this->storageDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'jc_rate_limit';
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0700, true);
        }
    }

    /**
     * Check if the action is rate-limited.
     *
     * @param string $key   Unique key (e.g. "login_" + IP)
     * @param int    $maxAttempts  Max attempts allowed in the window
     * @param int    $windowSeconds  Time window in seconds
     * @return bool True if the request should be BLOCKED
     */
    public function tooManyAttempts(string $key, int $maxAttempts = 5, int $windowSeconds = 300): bool {
        $file = $this->storageDir . DIRECTORY_SEPARATOR . md5($key) . '.json';

        $attempts = $this->loadAttempts($file, $windowSeconds);

        return count($attempts) >= $maxAttempts;
    }

    /**
     * Record an attempt.
     */
    public function hit(string $key, int $windowSeconds = 300): void {
        $file = $this->storageDir . DIRECTORY_SEPARATOR . md5($key) . '.json';

        $attempts = $this->loadAttempts($file, $windowSeconds);
        $attempts[] = time();

        @file_put_contents($file, json_encode($attempts), LOCK_EX);
    }

    /**
     * Clear attempts for a key (call on successful login).
     */
    public function clear(string $key): void {
        $file = $this->storageDir . DIRECTORY_SEPARATOR . md5($key) . '.json';
        if (file_exists($file)) {
            @unlink($file);
        }
    }

    /**
     * @return int[]
     */
    private function loadAttempts(string $file, int $windowSeconds): array {
        if (!file_exists($file)) {
            return [];
        }

        $data = @file_get_contents($file);
        $attempts = json_decode($data ?: '[]', true);
        if (!is_array($attempts)) {
            return [];
        }

        $cutoff = time() - $windowSeconds;
        return array_values(array_filter($attempts, fn(int $ts) => $ts > $cutoff));
    }
}
