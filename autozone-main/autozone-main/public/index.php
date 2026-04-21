<?php
// public/index.php

// 1. Kickstart application dependencies
require_once __DIR__ . '/../app/Core/Autoloader.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../config/app.php';

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

// Start Session (guarded to prevent double-start with legacy modules)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session-hijacking protection: validate client IP for all authenticated sessions.
// This guard must run here (front controller) so it covers both MVC and legacy routes.
if (isset($_SESSION['user_id']) || isset($_SESSION['customer_id'])) {
    if (!isset($_SESSION['ip_address'])) {
        $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'];
    } elseif ($_SESSION['ip_address'] !== $_SERVER['REMOTE_ADDR']) {
        session_destroy();
        header('Location: ' . (defined('APP_URL') ? APP_URL : '/'));
        exit();
    }

    // Session inactivity timeout: 30 minutes
    $sessionTimeout = defined('SESSION_TIMEOUT') ? SESSION_TIMEOUT : 1800;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $sessionTimeout) {
        session_destroy();
        header('Location: ' . (defined('APP_URL') ? APP_URL : '/') . '?error=' . urlencode('Session expired due to inactivity. Please log in again.'));
        exit();
    }
    $_SESSION['last_activity'] = time();
}

// 2. Load the Router & registered routes
$router = require_once __DIR__ . '/../routes/web.php';

// 3. Dispatch the incoming Request
$router->dispatch();