<?php
namespace App\Controllers;

use App\Services\RbacService;

class RbacController {
    public function settingsRoles() {
        require_once __DIR__ . '/../../includes/admin_auth.php';
        require_manager_or_above('settings.view');

        $rbac = new RbacService();
        $access = $rbac->getStaffAccessByUserId((int) $_SESSION['user_id']);

        if (!$access) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Forbidden']);
            exit();
        }

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $page_title = 'Access Control';

        $roles = $tenantId > 0 ? $rbac->getRolesByTenant($tenantId) : [];
        $modules = $rbac->fetchModulesWithPermissions();
        $staffDirectory = $tenantId > 0 ? $rbac->getStaffDirectoryByTenant($tenantId) : [];
        $jobTitles = $tenantId > 0 ? $rbac->getJobTitlesByTenant($tenantId) : [];

        $staffCount = count($staffDirectory);
        $roleCount = count($roles);
        $moduleCount = count($modules);
        $jobTitleCount = count($jobTitles);

        $roleMap = [];
        foreach ($roles as $r) {
            $roleMap[$r['id']] = $r;
        }

        require __DIR__ . '/../../views/admin/settings_roles.php';
    }
}
