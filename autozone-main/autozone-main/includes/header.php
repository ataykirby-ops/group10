<?php
/**
 * includes/header.php — Shared HTML head and opening body tag.
 *
 * Expects $page_title to be set before including this file.
 * Uses base_url() / asset_url() helpers from app/Core/helpers.php.
 */

// Ensure helpers are available (for legacy modules that don't go through public/index.php)
if (!function_exists('base_url')) {
    require_once __DIR__ . '/../app/Core/helpers.php';
}
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) : 'Cavite Auto Supplies & Services'; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Oswald:wght@300;400;500;700&family=Roboto:wght@300;400;500;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="<?php echo asset_url('css/style.css'); ?>?v=<?php echo time(); ?>">
    <script>
        window.APP_BASE_URL = <?php echo json_encode(base_url()); ?>;
        window.APP_SESSION_ROLE = <?php echo json_encode(strtolower((string) ($_SESSION['role'] ?? ($_SESSION['user_role'] ?? '')))); ?>;
        <?php
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        ?>
        window.APP_CSRF_TOKEN = <?php echo json_encode($_SESSION['csrf_token']); ?>;

        // Auto-attach CSRF token to all fetch POST/PUT/DELETE/PATCH requests
        (function() {
            const originalFetch = window.fetch;
            window.fetch = function(url, options) {
                options = options || {};
                var method = (options.method || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD') {
                    options.headers = options.headers || {};
                    if (options.headers instanceof Headers) {
                        if (!options.headers.has('X-CSRF-Token')) {
                            options.headers.set('X-CSRF-Token', window.APP_CSRF_TOKEN);
                        }
                    } else {
                        if (!options.headers['X-CSRF-Token']) {
                            options.headers['X-CSRF-Token'] = window.APP_CSRF_TOKEN;
                        }
                    }
                }
                return originalFetch.call(this, url, options);
            };
        })();
    </script>
    <?php
    $viteHeadTags = function_exists('vite_tags') ? vite_tags('assets/js/app.js') : '';
    echo $viteHeadTags;
    ?>
</head>

<body>
