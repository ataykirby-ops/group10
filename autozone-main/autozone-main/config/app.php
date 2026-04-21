<?php
/**
 * config/app.php — Single source of truth for application configuration.
 *
 * All database credentials, SMTP settings, and application constants
 * are defined here. Values are loaded from .env when available.
 */

// ─── Load .env file ─────────────────────────────────────────────────
(function () {
    $envFile = __DIR__ . '/../.env';
    // Also allow a top-level .env located one directory above the repository folder
    $altEnv = __DIR__ . '/../../.env';
    if (!file_exists($envFile) && file_exists($altEnv)) {
        $envFile = $altEnv;
    }
    if (!file_exists($envFile)) {
        return;
    }
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $eqPos = strpos($line, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $eqPos));
        $value = trim(substr($line, $eqPos + 1));
        if (!defined($key)) {
            define($key, $value);
        }
    }
    // Also load an upper-level .env (if present) but do not override already-defined keys.
    if (isset($altEnv) && file_exists($altEnv)) {
        $altLines = file($altEnv, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($altLines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            $eqPos = strpos($line, '=');
            if ($eqPos === false) continue;
            $key = trim(substr($line, 0, $eqPos));
            $value = trim(substr($line, $eqPos + 1));
            if (!defined($key)) {
                define($key, $value);
            }
        }
    }
})();

// Small local helpers for reading environment variables from hosting platforms
// (e.g. Vercel) while preserving .env constant behavior for local development.
$env = static function (string $key, $default = null) {
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }
    return $value;
};

$envInt = static function (string $key, int $default) use ($env): int {
    $value = $env($key, null);
    if ($value === null || !is_numeric((string) $value)) {
        return $default;
    }
    return (int) $value;
};

$envBool = static function (string $key, bool $default) use ($env): bool {
    $value = $env($key, null);
    if ($value === null) {
        return $default;
    }

    $normalized = strtolower(trim((string) $value));
    if (in_array($normalized, ['1', 'true', 'yes', 'on'], true)) {
        return true;
    }
    if (in_array($normalized, ['0', 'false', 'no', 'off'], true)) {
        return false;
    }

    return $default;
};

// ─── Environment ────────────────────────────────────────────────────
$defaultAppEnv = getenv('VERCEL') !== false ? 'production' : 'development';
if (!defined('APP_ENV')) define('APP_ENV', (string) $env('APP_ENV', $env('VERCEL_ENV', $defaultAppEnv))); // 'development' | 'production'
if (!defined('APP_DEBUG')) define('APP_DEBUG', $envBool('APP_DEBUG', APP_ENV === 'development'));

// ─── Database ───────────────────────────────────────────────────────
if (!defined('DB_HOST'))    define('DB_HOST',    (string) $env('DB_HOST', 'localhost'));
if (!defined('DB_PORT'))    define('DB_PORT',    $envInt('DB_PORT', 3306));
if (!defined('DB_USER'))    define('DB_USER',    (string) $env('DB_USER', 'root'));
if (!defined('DB_PASS'))    define('DB_PASS',    (string) $env('DB_PASS', ''));
if (!defined('DB_NAME'))    define('DB_NAME',    (string) $env('DB_NAME', 'cavite_auto_dss'));
if (!defined('DB_CHARSET')) define('DB_CHARSET', (string) $env('DB_CHARSET', 'utf8mb4'));

// ─── Application URL ───────────────────────────────────────────────
$defaultAppUrl = 'http://localhost/jc';
$vercelUrl = (string) $env('VERCEL_URL', '');
if ($vercelUrl !== '') {
    $defaultAppUrl = 'https://' . ltrim($vercelUrl, '/');
}
if (!defined('APP_URL')) define('APP_URL', (string) $env('APP_URL', $defaultAppUrl));

// ─── SMTP / Mail ────────────────────────────────────────────────────
if (!defined('SMTP_HOST'))      define('SMTP_HOST',      (string) $env('SMTP_HOST', 'smtp.example.com'));
if (!defined('SMTP_PORT'))      define('SMTP_PORT',      $envInt('SMTP_PORT', 587));
if (!defined('SMTP_USER'))      define('SMTP_USER',      (string) $env('SMTP_USER', 'user@example.com'));
if (!defined('SMTP_PASS'))      define('SMTP_PASS',      (string) $env('SMTP_PASS', 'password'));
if (!defined('SMTP_FROM'))      define('SMTP_FROM',      (string) $env('SMTP_FROM', 'noreply@example.com'));
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', (string) $env('SMTP_FROM_NAME', 'Cavite Auto Supplies'));
if (!defined('SMTP_SECURE'))    define('SMTP_SECURE',    (string) $env('SMTP_SECURE', 'tls'));

// ─── Security ───────────────────────────────────────────────────────
if (!defined('MIN_PASSWORD_LENGTH')) define('MIN_PASSWORD_LENGTH', $envInt('MIN_PASSWORD_LENGTH', 8));
if (!defined('SESSION_LIFETIME'))    define('SESSION_LIFETIME',    $envInt('SESSION_LIFETIME', 3600));
if (!defined('SESSION_TIMEOUT'))     define('SESSION_TIMEOUT',     $envInt('SESSION_TIMEOUT', 1800));

// ─── Payments / Gateway ───────────────────────────────────────────
if (!defined('PAYMONGO_SECRET_KEY'))        define('PAYMONGO_SECRET_KEY', (string) $env('PAYMONGO_SECRET_KEY', ''));
if (!defined('PAYMONGO_PUBLIC_KEY'))        define('PAYMONGO_PUBLIC_KEY', (string) $env('PAYMONGO_PUBLIC_KEY', ''));
if (!defined('PAYMONGO_WEBHOOK_SECRET'))    define('PAYMONGO_WEBHOOK_SECRET', (string) $env('PAYMONGO_WEBHOOK_SECRET', ''));
if (!defined('PAYMONGO_WEBHOOK_TOLERANCE')) define('PAYMONGO_WEBHOOK_TOLERANCE', $envInt('PAYMONGO_WEBHOOK_TOLERANCE', 300));
if (!defined('PAYMENT_REQUIRED_FOR_ORDERS')) define('PAYMENT_REQUIRED_FOR_ORDERS', (string) $env('PAYMENT_REQUIRED_FOR_ORDERS', '1'));
if (!defined('PAYMENT_REQUIRED_FOR_BOOKINGS')) define('PAYMENT_REQUIRED_FOR_BOOKINGS', (string) $env('PAYMENT_REQUIRED_FOR_BOOKINGS', '1'));
if (!defined('PAYMENT_CURRENCY')) define('PAYMENT_CURRENCY', (string) $env('PAYMENT_CURRENCY', 'PHP'));

if (!defined('UPLOAD_MAX_IMAGE_MB')) define('UPLOAD_MAX_IMAGE_MB', $envInt('UPLOAD_MAX_IMAGE_MB', 5));
if (!defined('UPLOAD_ALLOWED_IMAGE_TYPES')) define('UPLOAD_ALLOWED_IMAGE_TYPES', (string) $env('UPLOAD_ALLOWED_IMAGE_TYPES', 'image/jpeg,image/png,image/webp'));

// ─── Encoding Defaults ─────────────────────────────────────────────
ini_set('default_charset', 'UTF-8');
if (function_exists('mb_internal_encoding')) {
	mb_internal_encoding('UTF-8');
}

// Vercel's writable filesystem lives in /tmp.
if (getenv('VERCEL') !== false && is_dir('/tmp')) {
    @ini_set('session.save_path', '/tmp');
}
