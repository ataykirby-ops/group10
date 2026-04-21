<?php

namespace App\Core;

class Router {
    protected $routes = [];

    private function addRoute($route, $method, $controller, $action) {
        $this->routes[$method][$route] = ['controller' => $controller, 'action' => $action];
    }

    public function get($route, $controller, $action) {
        $this->addRoute($route, 'GET', $controller, $action);
    }

    public function post($route, $controller, $action) {
        $this->addRoute($route, 'POST', $controller, $action);
    }

    public function dispatch() {
        $uri = strtok($_SERVER['REQUEST_URI'], '?');
        $method = $_SERVER['REQUEST_METHOD'];

        // Normalize the basepath for XAMPP users. E.g., /jc/public/index.php or /jc/test-mvc
        $basepath = implode('/', array_slice(explode('/', $_SERVER['SCRIPT_NAME']), 0, -1));
        
        // Remove 'public' from basepath when routing through .htaccess
        $basepath = str_replace('/public', '', $basepath);

        // Vercel routes everything through /api/index.php. Treat /api as runtime plumbing,
        // not as an application subdirectory.
        if ($basepath === '/api' && getenv('VERCEL') !== false) {
            $basepath = '';
        }
        
        if (strpos($uri, $basepath) === 0) {
            $uri = substr($uri, strlen($basepath));
        }
        
        if (empty($uri) || $uri == '/') {
            $uri = '/';
        }

        if (array_key_exists($uri, $this->routes[$method] ?? [])) {
            $controller = $this->routes[$method][$uri]['controller'];
            $action = $this->routes[$method][$uri]['action'];

            $controller = "App\\Controllers\\$controller";
            $controllerInstance = new $controller();
            $controllerInstance->$action();
        } else {
            // Fall back to old existing files if route not found
            // This is crucial for migrating incrementally without breaking the whole site
            // Try legacy_modules first to keep root clean
            $fileStr = ltrim($uri, '/');
            $legacyChecks = [
                $_SERVER['DOCUMENT_ROOT'] . $basepath . '/' . $fileStr,
                $_SERVER['DOCUMENT_ROOT'] . $basepath . '/legacy_modules/' . $fileStr
            ];

            $allowedBase = realpath($_SERVER['DOCUMENT_ROOT'] . $basepath);
            $foundLegacy = false;
            foreach ($legacyChecks as $file) {
                if (!file_exists($file) || !is_file($file)) {
                    continue;
                }
                if (pathinfo($file, PATHINFO_EXTENSION) !== 'php') {
                    continue;
                }
                // Prevent path traversal: ensure the resolved path stays within the allowed base directory
                $realFile = realpath($file);
                if ($realFile === false || $allowedBase === false || strpos($realFile, $allowedBase . DIRECTORY_SEPARATOR) !== 0) {
                    continue;
                }
                require $realFile;
                $foundLegacy = true;
                exit;
            }

            if (!$foundLegacy) {
                http_response_code(404);
                echo "404 Not Found. Route mapped to URI: " . htmlspecialchars($uri) . " could not be resolved.";
            }
        }
    }
}