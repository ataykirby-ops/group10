<?php
namespace App\Controllers;

use App\Core\Database;
use App\Services\AttendanceService;
use App\Services\OperationsIntegrationService;
use App\Services\PayrollService;

class HrController {

    private function guard() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_manager_or_above('hr.view');
    }

    private function tenantIdForCurrentUser(): int {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return 0;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT tenant_id FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);

        return (int) ($stmt->fetchColumn() ?: 0);
    }

    public function index() {
        $this->guard();
        $integration = new OperationsIntegrationService();
        $hr_snapshot = $integration->getHrWorkloadSnapshot();
        $page_title = 'HR Dashboard';
        require __DIR__ . '/../../views/admin/hr_dashboard.php';
    }

    public function employees() {
        $this->guard();
        $stmt = execute_query(
            'SELECT e.id, e.user_id, e.first_name, e.last_name, e.job_title, e.role, e.status,
                    e.contact_number, e.base_salary, u.email
             FROM employees e JOIN users u ON e.user_id = u.id
             ORDER BY e.created_at DESC'
        );
        $employees = $stmt->get_result();
        $page_title = 'HR - Employees';
        require __DIR__ . '/../../views/admin/hr_employees.php';
    }

    public function leaves() {
        $this->guard();
        $stmt = execute_query(
            'SELECT l.*, e.first_name, e.last_name
             FROM employee_leaves l JOIN employees e ON l.employee_id = e.id
             ORDER BY l.created_at DESC'
        );
        $leaves = $stmt->get_result();
        $page_title = 'HR - Leave Requests';
        require __DIR__ . '/../../views/admin/hr_leaves.php';
    }

    public function attendance() {
        $this->guard();

        $records = [];
        $settings = [];
        $error = '';

        try {
            $tenantId = $this->tenantIdForCurrentUser();
            $service = new AttendanceService();
            $settings = $service->getSettings($tenantId, null);
            $records = $service->listRecords([
                'employee_id' => (int) ($_GET['employee_id'] ?? 0),
                'date_from' => trim((string) ($_GET['date_from'] ?? '')),
                'date_to' => trim((string) ($_GET['date_to'] ?? '')),
            ], 120);
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $page_title = 'HR - Attendance';
        require __DIR__ . '/../../views/admin/hr_attendance.php';
    }

    public function payroll() {
        $this->guard();

        $periods = [];
        $entries = [];
        $selectedPeriodId = (int) ($_GET['period_id'] ?? 0);
        $error = '';

        try {
            $tenantId = $this->tenantIdForCurrentUser();
            $service = new PayrollService();
            $periods = $service->listPeriods($tenantId, 80);

            if ($selectedPeriodId <= 0 && !empty($periods)) {
                $selectedPeriodId = (int) ($periods[0]['id'] ?? 0);
            }

            if ($selectedPeriodId > 0) {
                $entries = $service->listEntries($selectedPeriodId);
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        $page_title = 'HR - Payroll';
        require __DIR__ . '/../../views/admin/hr_payroll.php';
    }

    public function products() {
        $this->guard();
        $productModel = new \App\Models\Product();
        $products = $productModel->allOrderedByNewest();
        $page_title = 'HR - Products';
        require __DIR__ . '/../../views/admin/hr_products.php';
    }

    public function addProduct() {
        $this->guard();
        require_manager_or_above('hr.manage');
        $page_title = 'HR - Add Product';
        require __DIR__ . '/../../views/admin/hr_add_product.php';
    }

    public function createProduct() {
        $this->guard();
        require_manager_or_above('hr.manage');

        validate_csrf_token();

        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = trim((string) ($_POST['price'] ?? '0'));
        $error = '';

        if ($name === '') {
            $error = 'Product name is required.';
        }

        if (!is_numeric($price)) {
            $error = 'Price must be a valid number.';
        }

        $imagePath = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Error uploading image.';
            } else {
                $maxBytes = (defined('UPLOAD_MAX_IMAGE_MB') ? UPLOAD_MAX_IMAGE_MB : 5) * 1024 * 1024;
                if ($file['size'] > $maxBytes) {
                    $error = 'Image exceeds maximum allowed size.';
                } else {
                    $allowed = explode(',', (defined('UPLOAD_ALLOWED_IMAGE_TYPES') ? UPLOAD_ALLOWED_IMAGE_TYPES : 'image/jpeg,image/png,image/webp'));
                    $finfo = new \finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    if (!in_array($mime, $allowed, true)) {
                        $error = 'Invalid image type. Allowed: JPEG, PNG, WEBP.';
                    } else {
                        $ext = 'jpg';
                        if ($mime === 'image/png') $ext = 'png';
                        if ($mime === 'image/webp') $ext = 'webp';

                        $uploadsDir = dirname(__DIR__, 2) . '/public/uploads/products';
                        if (!is_dir($uploadsDir)) {
                            @mkdir($uploadsDir, 0755, true);
                        }

                        $basename = bin2hex(random_bytes(8));
                        $filename = time() . '_' . $basename . '.' . $ext;
                        $target = $uploadsDir . '/' . $filename;
                        if (!move_uploaded_file($file['tmp_name'], $target)) {
                            $error = 'Failed to save uploaded image.';
                        } else {
                            $imagePath = 'uploads/products/' . $filename;
                        }
                    }
                }
            }
        }

        if ($error !== '') {
            $page_title = 'HR - Add Product';
            require __DIR__ . '/../../views/admin/hr_add_product.php';
            return;
        }

        $product = new \App\Models\Product();
        $id = $product->create([
            'name' => $name,
            'description' => $description,
            'price' => number_format((float) $price, 2, '.', ''),
            'image_path' => $imagePath,
        ]);

        if ($id > 0) {
            header('Location: ' . base_url('admin/hr/products'));
            exit();
        }

        $error = 'Failed to create product.';
        $page_title = 'HR - Add Product';
        require __DIR__ . '/../../views/admin/hr_add_product.php';
    }

    public function editProduct() {
        $this->guard();
        require_manager_or_above('hr.manage');

        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . base_url('admin/hr/products'));
            exit();
        }

        $productModel = new \App\Models\Product();
        $product = $productModel->find($id);
        if (!$product) {
            header('Location: ' . base_url('admin/hr/products'));
            exit();
        }

        $page_title = 'HR - Edit Product';
        require __DIR__ . '/../../views/admin/hr_edit_product.php';
    }

    public function updateProduct() {
        $this->guard();
        require_manager_or_above('hr.manage');

        validate_csrf_token();

        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = trim((string) ($_POST['price'] ?? '0'));
        $error = '';

        if ($id <= 0) {
            $error = 'Invalid product ID.';
        }
        if ($name === '') {
            $error = 'Product name is required.';
        }
        if (!is_numeric($price)) {
            $error = 'Price must be a valid number.';
        }

        $productModel = new \App\Models\Product();
        $existing = $productModel->find($id);
        if (!$existing) {
            $error = 'Product not found.';
        }

        $imagePath = $existing['image_path'] ?? null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['image'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Error uploading image.';
            } else {
                $maxBytes = (defined('UPLOAD_MAX_IMAGE_MB') ? UPLOAD_MAX_IMAGE_MB : 5) * 1024 * 1024;
                if ($file['size'] > $maxBytes) {
                    $error = 'Image exceeds maximum allowed size.';
                } else {
                    $allowed = explode(',', (defined('UPLOAD_ALLOWED_IMAGE_TYPES') ? UPLOAD_ALLOWED_IMAGE_TYPES : 'image/jpeg,image/png,image/webp'));
                    $finfo = new \finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($file['tmp_name']);
                    if (!in_array($mime, $allowed, true)) {
                        $error = 'Invalid image type. Allowed: JPEG, PNG, WEBP.';
                    } else {
                        $ext = 'jpg';
                        if ($mime === 'image/png') $ext = 'png';
                        if ($mime === 'image/webp') $ext = 'webp';

                        $uploadsDir = dirname(__DIR__, 2) . '/public/uploads/products';
                        if (!is_dir($uploadsDir)) {
                            @mkdir($uploadsDir, 0755, true);
                        }

                        $basename = bin2hex(random_bytes(8));
                        $filename = time() . '_' . $basename . '.' . $ext;
                        $target = $uploadsDir . '/' . $filename;
                        if (!move_uploaded_file($file['tmp_name'], $target)) {
                            $error = 'Failed to save uploaded image.';
                        } else {
                            // remove old image if present
                            if (!empty($imagePath)) {
                                $oldFull = dirname(__DIR__, 2) . '/public/' . ltrim($imagePath, '/');
                                if (is_file($oldFull)) @unlink($oldFull);
                            }
                            $imagePath = 'uploads/products/' . $filename;
                        }
                    }
                }
            }
        }

        if ($error !== '') {
            $page_title = 'HR - Edit Product';
            $product = $existing;
            require __DIR__ . '/../../views/admin/hr_edit_product.php';
            return;
        }

        $updated = $productModel->update($id, [
            'name' => $name,
            'description' => $description,
            'price' => number_format((float) $price, 2, '.', ''),
            'image_path' => $imagePath,
        ]);

        header('Location: ' . base_url('admin/hr/products'));
        exit();
    }

    public function deleteProduct() {
        $this->guard();
        require_manager_or_above('hr.manage');

        validate_csrf_token();

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            header('Location: ' . base_url('admin/hr/products'));
            exit();
        }

        $productModel = new \App\Models\Product();
        $existing = $productModel->find($id);
        if ($existing) {
            $deleted = $productModel->delete($id);
            if ($deleted && !empty($existing['image_path'])) {
                $oldFull = dirname(__DIR__, 2) . '/public/' . ltrim($existing['image_path'], '/');
                if (is_file($oldFull)) @unlink($oldFull);
            }
        }

        header('Location: ' . base_url('admin/hr/products'));
        exit();
    }
}
