<?php
namespace App\Controllers;

use App\Core\Database;
use App\Models\User;
use App\Models\Customer;
use App\Services\RbacService;
use App\Middleware\RateLimiter;

class AuthController {

    private function normalizeNextPath($nextPath) {
        $nextPath = trim((string) $nextPath);
        if ($nextPath === '' || !function_exists('is_safe_internal_path') || !is_safe_internal_path($nextPath)) {
            return '';
        }

        return '/' . ltrim($nextPath, '/');
    }

    private function appendNextToPath($path, $nextPath) {
        $normalizedNext = $this->normalizeNextPath($nextPath);
        if ($normalizedNext === '') {
            return $path;
        }

        $separator = strpos((string) $path, '?') !== false ? '&' : '?';
        return (string) $path . $separator . 'next=' . urlencode($normalizedNext);
    }

    private function isPrivilegedRole($role) {
        if ($role === null) {
            return false;
        }

        return in_array(strtolower((string) $role), ['admin', 'owner', 'manager', 'staff'], true);
    }

    private function redirectAuthenticatedUser() {
        $role = $_SESSION['role'] ?? ($_SESSION['user_role'] ?? null);
        $nextPath = $this->normalizeNextPath($_GET['next'] ?? '');

        if (isset($_SESSION['customer_id'])) {
            $target = $nextPath !== '' ? ltrim($nextPath, '/') : 'customer_dashboard.php';
            header('Location: ' . base_url($target));
            exit();
        }

        if (!isset($_SESSION['user_id'])) {
            return;
        }

        if ($nextPath !== '') {
            header('Location: ' . base_url(ltrim($nextPath, '/')));
            exit();
        }

        if ($this->isPrivilegedRole($role)) {
            header('Location: ' . base_url($this->resolveRbacLandingRoute((int) $_SESSION['user_id'])));
            exit();
        }

        header('Location: ' . base_url('dashboard.php'));
        exit();
    }

    private function resolveRbacLandingRoute($userId) {
        $defaultRoute = 'dashboard.php';

        try {
            $rbac = new RbacService();
            return $rbac->resolveLandingRouteForUserId((int) $userId);
        } catch (\Throwable $e) {
            return $defaultRoute;
        }

        return $defaultRoute;
    }

    // --- Unified Login ---
    public function showUnifiedLogin() {
        $this->redirectAuthenticatedUser();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $page_title = "Cavite Auto Supplies & Services";
        $login_type = isset($_GET['type']) ? $_GET['type'] : 'admin';
        $next_path = $this->normalizeNextPath($_GET['next'] ?? '');

        require __DIR__ . '/../../views/auth/unified_login.php';
    }

    // --- Admin Authentication ---

    public function showAdminLogin() {
        $this->redirectAuthenticatedUser();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $next_path = $this->normalizeNextPath($_GET['next'] ?? '');

        require __DIR__ . '/../../views/auth/admin_login.php';
    }

    public function processAdminLogin() {
        $nextPath = $this->normalizeNextPath($_POST['next'] ?? ($_GET['next'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url($this->appendNextToPath('admin/login', $nextPath)));
            exit();
        }

        $fromUnified = (($_POST['form_origin'] ?? '') === 'unified');

        if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $dest = $fromUnified ? 'index.php?type=admin&error=' : 'admin/login?error=';
            $dest = $this->appendNextToPath($dest . urlencode('Invalid request (CSRF). Please try again.'), $nextPath);
            header('Location: ' . base_url($dest));
            exit();
        }

        $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
            $dest = $fromUnified ? 'index.php?type=admin&error=' . urlencode('Valid email and password are required') : 'admin/login?error=invalid';
            $dest = $this->appendNextToPath($dest, $nextPath);
            header('Location: ' . base_url($dest));
            exit();
        }

        // Rate limiting: 5 attempts per 5 minutes per IP
        $rateLimiter = new RateLimiter();
        $rateKey = 'admin_login_' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        if ($rateLimiter->tooManyAttempts($rateKey)) {
            $dest = $fromUnified ? 'index.php?type=admin&error=' : 'admin/login?error=';
            $dest = $this->appendNextToPath($dest . urlencode('Too many login attempts. Please try again in a few minutes.'), $nextPath);
            header('Location: ' . base_url($dest));
            exit();
        }

        try {
            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                $rateLimiter->clear($rateKey);
                session_regenerate_id(true);

                $normalizedRole = strtolower((string) ($user['role'] ?? ''));

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $normalizedRole;
                $_SESSION['user_role'] = $normalizedRole;
                $_SESSION['user_type'] = $normalizedRole === 'staff' ? 'staff' : 'admin';
                $_SESSION['login_time'] = time();

                // Update last login
                $userModel->updateLastLogin($user['id']);

                if ($nextPath !== '') {
                    header('Location: ' . base_url(ltrim($nextPath, '/')));
                    exit();
                }

                if ($this->isPrivilegedRole($normalizedRole)) {
                    header('Location: ' . base_url($this->resolveRbacLandingRoute((int) $user['id'])));
                    exit();
                }

                header('Location: ' . base_url('dashboard.php'));
                exit();
            }
        } catch (\PDOException $e) {
            // Log error
        }

        $rateLimiter->hit($rateKey);
        $errMsg = urlencode('Invalid email or password');
        $dest = $fromUnified ? 'index.php?type=admin&error=' . $errMsg : 'admin/login?error=' . $errMsg;
        $dest = $this->appendNextToPath($dest, $nextPath);
        header('Location: ' . base_url($dest));
        exit();
    }


    // --- Customer Authentication ---

    public function showCustomerLogin() {
        $this->redirectAuthenticatedUser();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $next_path = $this->normalizeNextPath($_GET['next'] ?? '');

        require __DIR__ . '/../../views/auth/customer_login.php';
    }

    public function processCustomerLogin() {
        $nextPath = $this->normalizeNextPath($_POST['next'] ?? ($_GET['next'] ?? ''));

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url($this->appendNextToPath('customer/login', $nextPath)));
            exit();
        }

        $fromUnified = (($_POST['form_origin'] ?? '') === 'unified');

        if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            $dest = $fromUnified ? 'index.php?type=customer&error=' : 'customer/login?error=';
            $dest = $this->appendNextToPath($dest . urlencode('Invalid request (CSRF). Please try again.'), $nextPath);
            header('Location: ' . base_url($dest));
            exit();
        }

        $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $remember_me = isset($_POST['remember_me']) ? 1 : 0;

        if (empty($email) || empty($password) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errMsg = urlencode('Valid email and password are required');
            $dest = $fromUnified ? 'index.php?type=customer&error=' . $errMsg : 'customer/login?error=' . $errMsg;
            $dest = $this->appendNextToPath($dest, $nextPath);
            header('Location: ' . base_url($dest));
            exit();
        }

        // Rate limiting: 5 attempts per 5 minutes per IP
        $rateLimiter = new RateLimiter();
        $rateKey = 'customer_login_' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        if ($rateLimiter->tooManyAttempts($rateKey)) {
            $dest = $fromUnified ? 'index.php?type=customer&error=' : 'customer/login?error=';
            $dest = $this->appendNextToPath($dest . urlencode('Too many login attempts. Please try again in a few minutes.'), $nextPath);
            header('Location: ' . base_url($dest));
            exit();
        }

        try {
            $customerModel = new Customer();
            $customer = $customerModel->findActiveByEmail($email);

            if ($customer && password_verify($password, $customer['password'])) {
                $rateLimiter->clear($rateKey);
                session_regenerate_id(true);

                $_SESSION['customer_id'] = $customer['id'];
                $_SESSION['customer_name'] = $customer['customer_name'];
                $_SESSION['customer_email'] = $customer['email'];
                $_SESSION['customer_phone'] = $customer['phone'];
                $_SESSION['customer_city'] = $customer['city'];
                $_SESSION['customer_vehicle_info'] = $customer['vehicle_info'] ?? null;
                $_SESSION['user_type'] = 'customer';
                $_SESSION['login_time'] = time();

                // Remember me
                if ($remember_me) {
                    setcookie('customer_email', $email, time() + (30 * 24 * 60 * 60), '/', '', false, true);
                }

                $customerModel->updateLastLogin($customer['id']);

                $target = $nextPath !== '' ? ltrim($nextPath, '/') : 'customer_dashboard.php';
                header('Location: ' . base_url($target));
                exit();
            }
        } catch (\PDOException $e) {
            // Log error
        }

        $rateLimiter->hit($rateKey);
        $errMsg = urlencode('Invalid email or password');
        $dest = $fromUnified ? 'index.php?type=customer&error=' . $errMsg : 'customer/login?error=' . $errMsg;
        $dest = $this->appendNextToPath($dest, $nextPath);
        header('Location: ' . base_url($dest));
        exit();
    }

    public function logout() {
        if (isset($_SESSION['user_id'])) {
            try {
                $db = Database::getConnection();
                $stmt = $db->prepare("INSERT INTO audit_logs (user_id, action, table_name, ip_address, user_agent) VALUES (:user_id, 'LOGOUT', 'users', :ip, :user_agent)");
                $stmt->execute([
                    ':user_id' => $_SESSION['user_id'],
                    ':ip' => $_SERVER['REMOTE_ADDR'] ?? '',
                    ':user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)
                ]);
            } catch (\Exception $e) {
                // Ignore audit log failure on logout
            }
        }

        // Clean cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, 
                $params["path"], $params["domain"], 
                $params["secure"], $params["httponly"]
            );
        }

        session_unset();
        session_destroy();
        header('Location: ' . base_url('index.php'));
        exit();
    }
}
