<?php
// app/Core/helpers.php

if (!function_exists('base_url')) {
    function base_url($path = '') {
        $basepath = implode('/', array_slice(explode('/', $_SERVER['SCRIPT_NAME']), 0, -1));
        $basepath = str_replace('/public', '', $basepath);
        if ($basepath === '/api' && getenv('VERCEL') !== false) {
            $basepath = '';
        }
        // Some Apache rewrite/path-info modes can leak "index.php" into SCRIPT_NAME.
        $basepath = preg_replace('#/index\.php$#', '', (string) $basepath);
        $basepath = preg_replace('#/index\.php/.*$#', '', (string) $basepath);
        if ($basepath === null) {
            $basepath = '';
        }
        
        $url = $basepath;
        if (!empty($path)) {
            $url .= '/' . ltrim($path, '/');
        }
        if ($url === '') {
            return '/';
        }
        return $url;
    }
}

if (!function_exists('app_url')) {
    function app_url($path = '') {
        $base = defined('APP_URL') ? rtrim((string) APP_URL, '/') : '';
        if ($base === '') {
            return base_url($path);
        }

        if ($path === '' || $path === '/') {
            return $base;
        }

        return $base . '/' . ltrim((string) $path, '/');
    }
}

if (!function_exists('is_safe_internal_path')) {
    function is_safe_internal_path($path) {
        $path = trim((string) $path);
        if ($path === '') {
            return false;
        }

        if (preg_match('#^[a-z]+://#i', $path)) {
            return false;
        }

        if (strpos($path, '//') === 0 || strpos($path, '\\') === 0) {
            return false;
        }

        if (strpos($path, "\n") !== false || strpos($path, "\r") !== false) {
            return false;
        }

        $normalized = '/' . ltrim($path, '/');
        $parsedPath = (string) parse_url($normalized, PHP_URL_PATH);
        if ($parsedPath === '' || strpos($parsedPath, '..') !== false) {
            return false;
        }

        return true;
    }
}

if (!function_exists('resolve_post_auth_redirect')) {
    function resolve_post_auth_redirect($nextPath, $fallbackPath = 'customer_dashboard.php') {
        if (is_safe_internal_path($nextPath)) {
            return ltrim((string) $nextPath, '/');
        }

        return ltrim((string) $fallbackPath, '/');
    }
}

if (!function_exists('build_auth_url')) {
    function build_auth_url($type = 'customer', $nextPath = '') {
        $type = strtolower(trim((string) $type));
        if (!in_array($type, ['customer', 'admin'], true)) {
            $type = 'customer';
        }

        $query = ['type' => $type];
        if (is_safe_internal_path($nextPath)) {
            $query['next'] = '/' . ltrim((string) $nextPath, '/');
        }

        return base_url('index.php?' . http_build_query($query));
    }
}

if (!function_exists('asset_url')) {
    function asset_url($path = '') {
        return base_url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('vite_dev_server_url')) {
    function vite_dev_server_url() {
        $url = getenv('VITE_DEV_SERVER_URL');
        if ($url === false || $url === '') {
            $url = 'http://localhost:5173';
        }
        return rtrim($url, '/');
    }
}

if (!function_exists('is_vite_dev_server_running')) {
    function is_vite_dev_server_running() {
        static $isRunning = null;

        if ($isRunning !== null) {
            return $isRunning;
        }

        $devUrl = vite_dev_server_url();
        $parts = parse_url($devUrl);
        if (!$parts || !isset($parts['host'])) {
            $isRunning = false;
            return $isRunning;
        }

        $host = $parts['host'];
        $scheme = isset($parts['scheme']) ? $parts['scheme'] : 'http';
        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);

        $socket = @fsockopen($host, $port, $errno, $errstr, 0.15);
        if ($socket) {
            fclose($socket);
            $isRunning = true;
            return $isRunning;
        }

        $isRunning = false;
        return $isRunning;
    }
}

if (!function_exists('vite_manifest_path')) {
    function vite_manifest_path() {
        return dirname(__DIR__, 2) . '/public/build/.vite/manifest.json';
    }
}

if (!function_exists('vite_tags')) {
    function vite_tags($entry = 'assets/js/app.js') {
        $entry = ltrim($entry, '/');

        if (defined('APP_ENV') && APP_ENV === 'development' && is_vite_dev_server_running()) {
            $devUrl = vite_dev_server_url();
            $client = $devUrl . '/@vite/client';
            $entryUrl = $devUrl . '/' . $entry;

            return '<script type="module" src="' . htmlspecialchars($client, ENT_QUOTES, 'UTF-8') . '"></script>'
                . "\n"
                . '<script type="module" src="' . htmlspecialchars($entryUrl, ENT_QUOTES, 'UTF-8') . '"></script>';
        }

        static $manifestCache = null;
        if ($manifestCache === null) {
            $manifestPath = vite_manifest_path();
            if (!file_exists($manifestPath)) {
                $manifestCache = [];
            } else {
                $decoded = json_decode((string) file_get_contents($manifestPath), true);
                $manifestCache = is_array($decoded) ? $decoded : [];
            }
        }

        if (!isset($manifestCache[$entry]['file'])) {
            return '';
        }

        $tags = [];
        if (!empty($manifestCache[$entry]['css']) && is_array($manifestCache[$entry]['css'])) {
            foreach ($manifestCache[$entry]['css'] as $cssFile) {
                $href = base_url('public/build/' . ltrim((string) $cssFile, '/'));
                $tags[] = '<link rel="stylesheet" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">';
            }
        }

        $jsSrc = base_url('public/build/' . ltrim((string) $manifestCache[$entry]['file'], '/'));
        $tags[] = '<script type="module" src="' . htmlspecialchars($jsSrc, ENT_QUOTES, 'UTF-8') . '"></script>';

        return implode("\n", $tags);
    }
}