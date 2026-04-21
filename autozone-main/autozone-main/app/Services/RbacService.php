<?php
namespace App\Services;

use App\Core\Database;
use PDO;

class RbacService {
    private PDO $db;
    private PermissionKeyNormalizer $permissionNormalizer;

    public function __construct() {
        $this->db = Database::getConnection();
        $this->permissionNormalizer = new PermissionKeyNormalizer();
    }

    public function getStaffAccessByUserId(int $userId): ?array {
        $sql = "
            SELECT e.id AS staff_id,
                   COALESCE(e.tenant_id, u.tenant_id) AS tenant_id,
                   u.id AS user_id,
                   LOWER(COALESCE(u.role, '')) AS system_role,
                   CASE WHEN LOWER(COALESCE(u.role, '')) = 'owner' THEN 1 ELSE 0 END AS is_owner
            FROM users u
            LEFT JOIN employees e ON e.user_id = u.id
            WHERE u.id = :user_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'user_id' => (int) $row['user_id'],
            'staff_id' => isset($row['staff_id']) && $row['staff_id'] !== null ? (int) $row['staff_id'] : null,
            'tenant_id' => isset($row['tenant_id']) && $row['tenant_id'] !== null ? (int) $row['tenant_id'] : null,
            'system_role' => (string) $row['system_role'],
            'is_owner' => (int) $row['is_owner'] === 1,
        ];
    }

    public function getStaffAccess(int $staffId): ?array {
        $sql = "
            SELECT e.id AS staff_id,
                   e.tenant_id,
                   e.user_id,
                   LOWER(COALESCE(u.role, '')) AS system_role,
                   CASE WHEN LOWER(COALESCE(u.role, '')) = 'owner' THEN 1 ELSE 0 END AS is_owner
            FROM employees e
            JOIN users u ON u.id = e.user_id
            WHERE e.id = :staff_id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':staff_id' => $staffId]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'user_id' => (int) $row['user_id'],
            'staff_id' => (int) $row['staff_id'],
            'tenant_id' => (int) $row['tenant_id'],
            'system_role' => (string) $row['system_role'],
            'is_owner' => (int) $row['is_owner'] === 1,
        ];
    }

    public function getEffectivePermissionsForUserId(int $userId): array {
        $access = $this->getStaffAccessByUserId($userId);
        if (!$access) {
            return [];
        }

        return $this->resolveEffectivePermissionsForAccess($access);
    }

    public function getEffectivePermissionsForAccessContext(array $access): array {
        return $this->resolveEffectivePermissionsForAccess($access);
    }

    public function userHasPermissionByUserId(int $userId, string $permissionKey): bool {
        $permissionKey = $this->permissionNormalizer->normalizeKey((string) $permissionKey);
        if ($permissionKey === '') {
            return true;
        }

        $permissions = $this->getEffectivePermissionsForUserId($userId);
        return in_array('*', $permissions, true) || in_array($permissionKey, $permissions, true);
    }

    public function resolveLandingRouteForUserId(int $userId): string {
        $defaultRoute = 'dashboard.php';
        $noPermissionsRoute = 'no-permissions';
        $permissions = array_fill_keys($this->getEffectivePermissionsForUserId($userId), true);

        if (isset($permissions['*']) || isset($permissions['dashboard.view'])) {
            return $defaultRoute;
        }

        $priorityMap = [
            [['dashboard_hr.view'], 'admin/hr'],
            [['dashboard_production.view'], 'admin/procurement'],
            [['dashboard_sales.view'], 'admin/crm'],
            [['services.view'], 'admin/bookings'],
            [['orders.view'], 'modules/orders/orders.php'],
            [['inventory.view'], 'modules/supplies/supplies.php'],
            [['customers.view'], 'modules/customers/customers.php'],
            [['service_history.view'], 'modules/service_history/service_history.php'],
            [['reports.view'], 'modules/reports/reports.php'],
            [['crm.view'], 'admin/crm'],
            [['hr.view', 'dashboard_hr.view'], 'admin/hr'],
            [['procurement.view', 'dashboard_production.view'], 'admin/procurement'],
            [['accounting.view'], 'admin/accounting'],
            [['reviews.view'], 'admin/reviews/moderation'],
            [['settings.view'], 'settings/roles'],
        ];

        foreach ($priorityMap as [$requiredAny, $route]) {
            foreach ($requiredAny as $permissionKey) {
                if (isset($permissions[$permissionKey])) {
                    return $route;
                }
            }
        }

        return $noPermissionsRoute;
    }

    public function getUserPermissions(int $staffId): array {
        $access = $this->getStaffAccess($staffId);
        if (!$access) {
            return [];
        }

        return $this->resolveEffectivePermissionsForAccess($access);
    }

    public function getRoleBasedPermissionsForStaffId(int $tenantId, int $staffId): array {
        $sql = "
            SELECT DISTINCT p.permission_key
            FROM rbac_user_roles ur
            JOIN rbac_roles r ON r.id = ur.role_id AND r.tenant_id = ur.tenant_id
            JOIN rbac_role_permissions rp ON rp.role_id = r.id
            JOIN rbac_permissions p ON p.id = rp.permission_id
            WHERE ur.tenant_id = :tenant_id
              AND ur.staff_id = :staff_id
            ORDER BY p.permission_key
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':staff_id' => $staffId,
        ]);

        $rawPermissionKeys = array_values(array_map(static function ($row): string {
            return (string) ($row['permission_key'] ?? '');
        }, $stmt->fetchAll()));

        return $this->normalizeAndExpandPermissionKeys($rawPermissionKeys);
    }

    public function getStaffPermissionOverrides(int $tenantId, int $staffId): array {
        $stmt = $this->db->prepare("
            SELECT
                upo.id AS override_id,
                upo.permission_id,
                upo.effect,
                upo.notes,
                p.permission_key,
                p.action,
                p.description,
                m.slug AS module_slug,
                m.name AS module_name
            FROM rbac_user_permission_overrides upo
            JOIN rbac_permissions p ON p.id = upo.permission_id
            LEFT JOIN rbac_modules m ON m.id = p.module_id
            WHERE upo.tenant_id = :tenant_id
              AND upo.staff_id = :staff_id
            ORDER BY p.permission_key ASC
        ");
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':staff_id' => $staffId,
        ]);

        $allowByKey = [];
        $denyByKey = [];

        foreach ($stmt->fetchAll() as $row) {
            $rawPermissionKey = (string) ($row['permission_key'] ?? '');
            $permissionKey = $this->permissionNormalizer->normalizeKey($rawPermissionKey);
            if ($permissionKey === '' || $permissionKey === '*') {
                continue;
            }

            $effect = strtolower((string) ($row['effect'] ?? 'allow')) === 'deny' ? 'deny' : 'allow';

            $permission = [
                'override_id' => (string) $row['override_id'],
                'permission_id' => (string) $row['permission_id'],
                'permission_key' => $permissionKey,
                'raw_permission_key' => $rawPermissionKey,
                'action' => $this->getPermissionAction($permissionKey),
                'description' => (string) ($row['description'] ?? ''),
                'module_slug' => (string) ($row['module_slug'] ?? ''),
                'module_name' => (string) ($row['module_name'] ?? ''),
                'effect' => $effect,
                'notes' => (string) ($row['notes'] ?? ''),
            ];

            if ($effect === 'deny') {
                $denyByKey[$permissionKey] = $permission;
                unset($allowByKey[$permissionKey]);
                continue;
            }

            if (!isset($denyByKey[$permissionKey])) {
                $allowByKey[$permissionKey] = $permission;
            }
        }

        ksort($allowByKey, SORT_STRING);
        ksort($denyByKey, SORT_STRING);

        $result = [
            'staff_id' => $staffId,
            'allow_permission_keys' => array_values(array_keys($allowByKey)),
            'deny_permission_keys' => array_values(array_keys($denyByKey)),
            'allow_permissions' => array_values($allowByKey),
            'deny_permissions' => array_values($denyByKey),
        ];

        return $result;
    }

    public function getEffectivePermissionsForStaffId(int $tenantId, int $staffId): array {
        $effective = array_fill_keys($this->getRoleBasedPermissionsForStaffId($tenantId, $staffId), true);
        $overrides = $this->getStaffPermissionOverrides($tenantId, $staffId);

        foreach ($overrides['deny_permission_keys'] as $permissionKey) {
            unset($effective[(string) $permissionKey]);
        }

        foreach ($overrides['allow_permission_keys'] as $permissionKey) {
            $effective[(string) $permissionKey] = true;
        }

        $permissions = $this->permissionNormalizer->expandInvariants(array_keys($effective));

        return array_values($permissions);
    }

    public function saveStaffPermissionOverrides(
        int $tenantId,
        int $staffId,
        array $allowPermissionKeys,
        array $denyPermissionKeys,
        ?int $actorId = null,
        string $notes = ''
    ): array {
        $allowPermissionKeys = $this->normalizePermissionKeys($allowPermissionKeys);
        $denyPermissionKeys = $this->normalizePermissionKeys($denyPermissionKeys);

        $allowPermissionKeys = array_values(array_filter($allowPermissionKeys, static function (string $permissionKey): bool {
            return $permissionKey !== '*';
        }));
        $denyPermissionKeys = array_values(array_filter($denyPermissionKeys, static function (string $permissionKey): bool {
            return $permissionKey !== '*';
        }));

        if ($denyPermissionKeys !== []) {
            $allowPermissionKeys = array_values(array_diff($allowPermissionKeys, $denyPermissionKeys));
        }

        $permissionMap = $this->fetchPermissionRecordsByKeys(array_merge($allowPermissionKeys, $denyPermissionKeys));
        $ownTransaction = !$this->db->inTransaction();

        if ($ownTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $deleteStmt = $this->db->prepare('DELETE FROM rbac_user_permission_overrides WHERE tenant_id = :tenant_id AND staff_id = :staff_id');
            $deleteStmt->execute([
                ':tenant_id' => $tenantId,
                ':staff_id' => $staffId,
            ]);

            $insertStmt = $this->db->prepare("
                INSERT INTO rbac_user_permission_overrides (
                    id, tenant_id, staff_id, permission_id, `effect`, assigned_by, notes
                ) VALUES (
                    UUID(), :tenant_id, :staff_id, :permission_id, :effect, :assigned_by, :notes
                )
            ");

            foreach ($allowPermissionKeys as $permissionKey) {
                if (!isset($permissionMap[$permissionKey])) {
                    continue;
                }

                $insertStmt->execute([
                    ':tenant_id' => $tenantId,
                    ':staff_id' => $staffId,
                    ':permission_id' => $permissionMap[$permissionKey]['id'],
                    ':effect' => 'allow',
                    ':assigned_by' => $actorId,
                    ':notes' => $notes !== '' ? $notes : null,
                ]);
            }

            foreach ($denyPermissionKeys as $permissionKey) {
                if (!isset($permissionMap[$permissionKey])) {
                    continue;
                }

                $insertStmt->execute([
                    ':tenant_id' => $tenantId,
                    ':staff_id' => $staffId,
                    ':permission_id' => $permissionMap[$permissionKey]['id'],
                    ':effect' => 'deny',
                    ':assigned_by' => $actorId,
                    ':notes' => $notes !== '' ? $notes : null,
                ]);
            }

            if ($ownTransaction) {
                $this->db->commit();
            }
        } catch (\Throwable $e) {
            if ($ownTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->getStaffPermissionOverrides($tenantId, $staffId);
    }

    public function hasPermission(int $staffId, string $permissionKey): bool {
        $permissionKey = $this->permissionNormalizer->normalizeKey((string) $permissionKey);
        if ($permissionKey === '') {
            return true;
        }

        $permissions = $this->getUserPermissions($staffId);
        return in_array('*', $permissions, true) || in_array($permissionKey, $permissions, true);
    }

    public function checkPermissions(int $staffId, array $keys): array {
        $all = array_flip($this->getUserPermissions($staffId));
        $result = [];

        foreach ($keys as $key) {
            $permissionKey = $this->permissionNormalizer->normalizeKey((string) $key);
            if ($permissionKey === '') {
                continue;
            }
            $result[$permissionKey] = isset($all['*']) || isset($all[$permissionKey]);
        }

        return $result;
    }

    public function userHasAssignedRoles(int $staffId): bool {
        try {
            $stmt = $this->db->prepare('SELECT rbac_user_has_roles(:staff_id) AS has_roles');
            $stmt->execute([':staff_id' => $staffId]);
            $row = $stmt->fetch();
            return isset($row['has_roles']) && (int) $row['has_roles'] === 1;
        } catch (\PDOException $e) {
            $stmt = $this->db->prepare('SELECT COUNT(*) AS cnt FROM rbac_user_roles WHERE staff_id = :staff_id LIMIT 1');
            $stmt->execute([':staff_id' => $staffId]);
            return (int) $stmt->fetchColumn() > 0;
        }
    }

    public function fetchModulesWithPermissions(): array {
        $sql = "
            SELECT m.id AS module_id, m.slug, m.name, m.icon, m.sort_order,
                   p.id AS permission_id, p.action, p.permission_key, p.description
            FROM rbac_modules m
            LEFT JOIN rbac_permissions p ON p.module_id = m.id
            WHERE m.is_active = 1
            ORDER BY m.sort_order ASC, p.action ASC
        ";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $slug = (string) $row['slug'];
            if (!isset($grouped[$slug])) {
                $grouped[$slug] = [
                    'module_id' => (string) $row['module_id'],
                    'slug' => $slug,
                    'name' => (string) $row['name'],
                    'icon' => (string) ($row['icon'] ?? ''),
                    'sort_order' => (int) $row['sort_order'],
                    'permissions' => [],
                ];
            }

            if (!empty($row['permission_id'])) {
                $rawPermissionKey = (string) ($row['permission_key'] ?? '');
                $canonicalPermissionKey = $this->permissionNormalizer->normalizeKey($rawPermissionKey);
                $canonicalAction = $this->getPermissionAction($canonicalPermissionKey);
                if (!in_array($canonicalAction, ['view', 'manage', 'approve'], true)) {
                    continue;
                }

                $candidate = [
                    'id' => (string) $row['permission_id'],
                    'action' => $canonicalAction,
                    'permission_key' => $canonicalPermissionKey,
                    'description' => (string) ($row['description'] ?? ''),
                    'raw_permission_key' => $rawPermissionKey,
                ];

                if (!isset($grouped[$slug]['permissions'][$canonicalAction]) || $this->shouldReplacePermissionRecord($grouped[$slug]['permissions'][$canonicalAction], $candidate)) {
                    $grouped[$slug]['permissions'][$canonicalAction] = $candidate;
                }
            }
        }

        foreach ($grouped as $slug => $module) {
            $permissions = array_values($module['permissions']);
            usort($permissions, static function (array $a, array $b): int {
                $order = ['view' => 10, 'manage' => 20, 'approve' => 30];
                return ($order[$a['action']] ?? 99) <=> ($order[$b['action']] ?? 99);
            });

            $grouped[$slug]['permissions'] = array_map(static function (array $permission): array {
                unset($permission['raw_permission_key']);
                return $permission;
            }, $permissions);
        }

        return array_values($grouped);
    }

    public function getRoleWithPermissions(string $roleId, int $tenantId): ?array {
        $stmt = $this->db->prepare('SELECT id, tenant_id, name, description, is_system FROM rbac_roles WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute([':id' => $roleId, ':tenant_id' => $tenantId]);
        $role = $stmt->fetch();

        if (!$role) {
            return null;
        }

        $permissionsStmt = $this->db->prepare('SELECT p.permission_key FROM rbac_role_permissions rp JOIN rbac_permissions p ON p.id = rp.permission_id WHERE rp.role_id = :role_id ORDER BY p.permission_key');
        $permissionsStmt->execute([':role_id' => $roleId]);

        $rawPermissions = array_map(static function ($row): string {
            return (string) ($row['permission_key'] ?? '');
        }, $permissionsStmt->fetchAll());

        return [
            'id' => (string) $role['id'],
            'tenant_id' => (int) $role['tenant_id'],
            'name' => (string) $role['name'],
            'description' => (string) ($role['description'] ?? ''),
            'is_system' => (int) $role['is_system'] === 1,
            'permissions' => $this->normalizeAndExpandPermissionKeys($rawPermissions),
        ];
    }

    public function resolvePermissionRecordsForKeys(array $permissionKeys): array {
        return $this->fetchPermissionRecordsByKeys($permissionKeys);
    }

    public function resolvePermissionIdsForKeys(array $permissionKeys): array {
        return array_values(array_map(static function (array $record): string {
            return (string) ($record['id'] ?? '');
        }, $this->fetchPermissionRecordsByKeys($permissionKeys)));
    }

    public function getRolesByTenant(int $tenantId): array {
        $stmt = $this->db->prepare('SELECT id, name, description, is_system, created_at FROM rbac_roles WHERE tenant_id = :tenant_id ORDER BY is_system DESC, name ASC');
        $stmt->execute([':tenant_id' => $tenantId]);
        return $stmt->fetchAll();
    }

    public function getStaffDirectoryByTenant(int $tenantId): array {
        $sql = "
            SELECT
                e.id AS staff_id,
                e.user_id,
                e.first_name,
                e.last_name,
                COALESCE(e.profile_image_path, '') AS profile_image_path,
                u.full_name,
                u.email,
                LOWER(COALESCE(u.role, 'staff')) AS system_role,
                COALESCE(e.job_title_id, 0) AS job_title_id,
                COALESCE(jt.title, e.job_title, '') AS job_title,
                COALESCE(e.status, u.status, 'active') AS status,
                GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS assigned_roles,
                GROUP_CONCAT(DISTINCT CASE
                    WHEN COALESCE(ur.assignment_source, 'manual') = 'job_title' THEN r.name
                    ELSE NULL
                END ORDER BY r.name SEPARATOR ', ') AS title_role_names,
                GROUP_CONCAT(DISTINCT CASE
                    WHEN COALESCE(ur.assignment_source, 'manual') = 'manual' THEN r.name
                    ELSE NULL
                END ORDER BY r.name SEPARATOR ', ') AS manual_role_names
            FROM employees e
            JOIN users u ON u.id = e.user_id
            LEFT JOIN rbac_job_titles jt ON jt.id = e.job_title_id AND jt.tenant_id = e.tenant_id
            LEFT JOIN rbac_user_roles ur ON ur.staff_id = e.id AND ur.tenant_id = e.tenant_id
            LEFT JOIN rbac_roles r ON r.id = ur.role_id AND r.tenant_id = e.tenant_id
            WHERE e.tenant_id = :tenant_id
            GROUP BY
                e.id, e.user_id, e.first_name, e.last_name, u.full_name, u.email,
                u.role, e.job_title_id, jt.title, e.job_title, e.status, u.status
            ORDER BY e.created_at DESC, e.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':tenant_id' => $tenantId]);

        return array_map(function (array $row): array {
            $titleRoles = $this->explodeCsv($row['title_role_names'] ?? '');
            $manualRoles = $this->explodeCsv($row['manual_role_names'] ?? '');
            $assignedRoles = $this->explodeCsv($row['assigned_roles'] ?? '');

            return [
                'staff_id' => (int) $row['staff_id'],
                'user_id' => (int) $row['user_id'],
                'first_name' => (string) $row['first_name'],
                'last_name' => (string) $row['last_name'],
                'profile_image_path' => (string) ($row['profile_image_path'] ?? ''),
                'full_name' => (string) $row['full_name'],
                'email' => (string) $row['email'],
                'system_role' => (string) $row['system_role'],
                'job_title_id' => (int) $row['job_title_id'],
                'job_title' => (string) $row['job_title'],
                'status' => (string) $row['status'],
                'assigned_roles' => implode(', ', $assignedRoles),
                'assigned_role_names' => $assignedRoles,
                'title_role_names' => $titleRoles,
                'manual_role_names' => $manualRoles,
            ];
        }, $stmt->fetchAll());
    }

    public function getStaffEffectiveRoles(int $tenantId, int $staffId): array {
        $sql = "
            SELECT
                e.id AS staff_id,
                COALESCE(e.job_title_id, 0) AS job_title_id,
                COALESCE(jt.title, e.job_title, '') AS job_title,
                ur.role_id,
                COALESCE(ur.assignment_source, 'manual') AS assignment_source,
                r.name AS role_name
            FROM employees e
            LEFT JOIN rbac_job_titles jt ON jt.id = e.job_title_id AND jt.tenant_id = e.tenant_id
            LEFT JOIN rbac_user_roles ur ON ur.staff_id = e.id AND ur.tenant_id = e.tenant_id
            LEFT JOIN rbac_roles r ON r.id = ur.role_id AND r.tenant_id = e.tenant_id
            WHERE e.tenant_id = :tenant_id AND e.id = :staff_id
            ORDER BY r.name ASC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':staff_id' => $staffId,
        ]);

        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return [
                'staff_id' => $staffId,
                'job_title_id' => null,
                'job_title' => '',
                'assigned_roles' => [],
                'title_roles' => [],
                'manual_roles' => [],
            ];
        }

        $result = [
            'staff_id' => $staffId,
            'job_title_id' => !empty($rows[0]['job_title_id']) ? (int) $rows[0]['job_title_id'] : null,
            'job_title' => (string) ($rows[0]['job_title'] ?? ''),
            'assigned_roles' => [],
            'title_roles' => [],
            'manual_roles' => [],
        ];

        foreach ($rows as $row) {
            if (empty($row['role_id']) || empty($row['role_name'])) {
                continue;
            }

            $role = [
                'id' => (string) $row['role_id'],
                'name' => (string) $row['role_name'],
                'assignment_source' => (string) $row['assignment_source'],
            ];

            $result['assigned_roles'][] = $role;
            if ($role['assignment_source'] === 'job_title') {
                $result['title_roles'][] = $role;
            } else {
                $result['manual_roles'][] = $role;
            }
        }

        return $result;
    }

    public function audit(int $tenantId, ?int $actorId, string $action, string $targetType, string $targetId, array $details = []): void {
        $stmt = $this->db->prepare('INSERT INTO rbac_audit_log (id, tenant_id, actor_id, action, target_type, target_id, details) VALUES (UUID(), :tenant_id, :actor_id, :action, :target_type, :target_id, :details)');
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':actor_id' => $actorId,
            ':action' => $action,
            ':target_type' => $targetType,
            ':target_id' => $targetId,
            ':details' => json_encode($details, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function getJobTitlesByTenant(int $tenantId): array {
        try {
            $titlesStmt = $this->db->prepare("
                SELECT
                    jt.id,
                    jt.tenant_id,
                    jt.title,
                    jt.description,
                    jt.default_role_id,
                    jt.is_active,
                    jt.sort_order,
                    (
                        SELECT COUNT(*)
                        FROM employees e
                        WHERE e.tenant_id = jt.tenant_id
                          AND e.job_title_id = jt.id
                    ) AS linked_staff_count
                FROM rbac_job_titles jt
                WHERE jt.tenant_id = :tenant_id
                  AND jt.is_active = 1
                ORDER BY jt.sort_order ASC, jt.title ASC
            ");
            $titlesStmt->execute([':tenant_id' => $tenantId]);
            $titles = $titlesStmt->fetchAll();

            if ($titles === []) {
                return [];
            }

            $roleLinksStmt = $this->db->prepare("
                SELECT
                    jtr.job_title_id,
                    r.id AS role_id,
                    r.name AS role_name,
                    r.description AS role_description,
                    r.is_system
                FROM rbac_job_title_roles jtr
                JOIN rbac_roles r ON r.id = jtr.role_id
                WHERE jtr.tenant_id = :tenant_id
                ORDER BY r.name ASC
            ");
            $roleLinksStmt->execute([':tenant_id' => $tenantId]);
            $roleLinks = $roleLinksStmt->fetchAll();

            $rolesByJobTitle = [];
            foreach ($roleLinks as $row) {
                $jobTitleId = (int) $row['job_title_id'];
                $rolesByJobTitle[$jobTitleId][] = [
                    'id' => (string) $row['role_id'],
                    'name' => (string) $row['role_name'],
                    'description' => (string) ($row['role_description'] ?? ''),
                    'is_system' => (int) $row['is_system'] === 1,
                ];
            }

            $fallbackRoleIds = [];
            foreach ($titles as $title) {
                $jobTitleId = (int) $title['id'];
                if (empty($rolesByJobTitle[$jobTitleId]) && !empty($title['default_role_id'])) {
                    $fallbackRoleIds[] = (string) $title['default_role_id'];
                }
            }

            $fallbackRoleMap = [];
            if ($fallbackRoleIds !== []) {
                foreach ($this->fetchRoleSummariesByIds($tenantId, $fallbackRoleIds) as $role) {
                    $fallbackRoleMap[$role['id']] = $role;
                }
            }

            return array_map(function (array $title) use ($rolesByJobTitle, $fallbackRoleMap): array {
                $jobTitleId = (int) $title['id'];
                $roles = $rolesByJobTitle[$jobTitleId] ?? [];
                if ($roles === [] && !empty($title['default_role_id']) && isset($fallbackRoleMap[(string) $title['default_role_id']])) {
                    $roles[] = $fallbackRoleMap[(string) $title['default_role_id']];
                }

                return [
                    'id' => $jobTitleId,
                    'tenant_id' => (int) $title['tenant_id'],
                    'title' => (string) $title['title'],
                    'description' => (string) ($title['description'] ?? ''),
                    'default_role_id' => $roles !== [] ? (string) $roles[0]['id'] : null,
                    'role_ids' => array_values(array_map(static function (array $role): string {
                        return (string) $role['id'];
                    }, $roles)),
                    'role_names' => array_values(array_map(static function (array $role): string {
                        return (string) $role['name'];
                    }, $roles)),
                    'roles' => $roles,
                    'linked_staff_count' => (int) ($title['linked_staff_count'] ?? 0),
                    'is_active' => (int) ($title['is_active'] ?? 0) === 1,
                    'sort_order' => (int) ($title['sort_order'] ?? 0),
                ];
            }, $titles);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function getJobTitleWithRoles(int $tenantId, int $jobTitleId): ?array {
        foreach ($this->getJobTitlesByTenant($tenantId) as $jobTitle) {
            if ((int) $jobTitle['id'] === $jobTitleId) {
                return $jobTitle;
            }
        }

        return null;
    }

    public function createJobTitle(int $tenantId, string $title, string $description = '', array $roleIds = []): array {
        $validRoleIds = $this->getValidRoleIdsForTenant($tenantId, $roleIds);
        $defaultRoleId = $validRoleIds[0] ?? null;

        $stmt = $this->db->prepare('INSERT INTO rbac_job_titles (tenant_id, title, description, default_role_id) VALUES (:tenant_id, :title, :description, :default_role_id)');
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':title' => $title,
            ':description' => $description,
            ':default_role_id' => $defaultRoleId,
        ]);

        $jobTitleId = (int) $this->db->lastInsertId();
        $this->replaceJobTitleRoleLinks($tenantId, $jobTitleId, $validRoleIds);

        return $this->getJobTitleWithRoles($tenantId, $jobTitleId) ?? [
            'id' => $jobTitleId,
            'title' => $title,
            'description' => $description,
            'default_role_id' => $defaultRoleId,
            'role_ids' => $validRoleIds,
            'role_names' => [],
            'roles' => [],
        ];
    }

    public function updateJobTitle(int $tenantId, int $jobTitleId, string $title, string $description = '', array $roleIds = []): ?array {
        $validRoleIds = $this->getValidRoleIdsForTenant($tenantId, $roleIds);
        $defaultRoleId = $validRoleIds[0] ?? null;

        $stmt = $this->db->prepare('UPDATE rbac_job_titles SET title = :title, description = :description, default_role_id = :default_role_id WHERE id = :id AND tenant_id = :tenant_id LIMIT 1');
        $stmt->execute([
            ':title' => $title,
            ':description' => $description,
            ':default_role_id' => $defaultRoleId,
            ':id' => $jobTitleId,
            ':tenant_id' => $tenantId,
        ]);

        if ($stmt->rowCount() === 0 && $this->getJobTitleWithRoles($tenantId, $jobTitleId) === null) {
            return null;
        }

        $this->replaceJobTitleRoleLinks($tenantId, $jobTitleId, $validRoleIds);
        $this->syncEmployeesJobTitleLabel($tenantId, $jobTitleId, $title);

        return $this->getJobTitleWithRoles($tenantId, $jobTitleId);
    }

    public function assignStaffRoles(
        int $tenantId,
        int $staffId,
        array $roleIds,
        ?int $actorId = null,
        string $assignmentSource = 'manual',
        ?int $jobTitleId = null,
        string $notes = ''
    ): array {
        $validRoleIds = $this->getValidRoleIdsForTenant($tenantId, $roleIds);
        $source = $assignmentSource === 'job_title' ? 'job_title' : 'manual';

        $deleteSql = 'DELETE FROM rbac_user_roles WHERE tenant_id = :tenant_id AND staff_id = :staff_id';
        if ($source === 'job_title') {
            $deleteSql .= " AND assignment_source = 'job_title'";
        } else {
            $deleteSql .= " AND COALESCE(assignment_source, 'manual') = 'manual'";
        }

        $deleteStmt = $this->db->prepare($deleteSql);
        $deleteStmt->execute([
            ':tenant_id' => $tenantId,
            ':staff_id' => $staffId,
        ]);

        if ($source === 'job_title' && $validRoleIds !== []) {
            $manualRolesStmt = $this->db->prepare("
                SELECT role_id
                FROM rbac_user_roles
                WHERE tenant_id = :tenant_id
                  AND staff_id = :staff_id
                  AND COALESCE(assignment_source, 'manual') = 'manual'
            ");
            $manualRolesStmt->execute([
                ':tenant_id' => $tenantId,
                ':staff_id' => $staffId,
            ]);
            $manualRoleIds = array_map(static function (array $row): string {
                return (string) $row['role_id'];
            }, $manualRolesStmt->fetchAll());

            if ($manualRoleIds !== []) {
                $validRoleIds = array_values(array_diff($validRoleIds, $manualRoleIds));
            }
        }

        if ($validRoleIds !== []) {
            $insertStmt = $this->db->prepare("
                INSERT INTO rbac_user_roles (
                    id, tenant_id, staff_id, role_id, assignment_source, job_title_id,
                    assigned_by, assigned_at, notes, updated_at
                ) VALUES (
                    UUID(), :tenant_id, :staff_id, :role_id, :assignment_source, :job_title_id,
                    :assigned_by, CURRENT_TIMESTAMP, :notes, CURRENT_TIMESTAMP
                )
            ");
            $removeDerivedStmt = null;
            if ($source === 'manual') {
                $removeDerivedStmt = $this->db->prepare("
                    DELETE FROM rbac_user_roles
                    WHERE tenant_id = :tenant_id
                      AND staff_id = :staff_id
                      AND role_id = :role_id
                      AND assignment_source = 'job_title'
                ");
            }

            foreach ($validRoleIds as $roleId) {
                if ($removeDerivedStmt) {
                    $removeDerivedStmt->execute([
                        ':tenant_id' => $tenantId,
                        ':staff_id' => $staffId,
                        ':role_id' => $roleId,
                    ]);
                }
                $insertStmt->execute([
                    ':tenant_id' => $tenantId,
                    ':staff_id' => $staffId,
                    ':role_id' => $roleId,
                    ':assignment_source' => $source,
                    ':job_title_id' => $source === 'job_title' ? $jobTitleId : null,
                    ':assigned_by' => $actorId,
                    ':notes' => $notes,
                ]);
            }
        }

        return $this->getStaffEffectiveRoles($tenantId, $staffId);
    }

    public function syncJobTitleRolesToStaff(int $tenantId, int $jobTitleId, ?int $actorId = null): array {
        $jobTitle = $this->getJobTitleWithRoles($tenantId, $jobTitleId);
        if (!$jobTitle) {
            return [
                'job_title_id' => $jobTitleId,
                'synced_staff_count' => 0,
                'role_count' => 0,
                'staff_ids' => [],
            ];
        }

        $staffStmt = $this->db->prepare('SELECT id FROM employees WHERE tenant_id = :tenant_id AND job_title_id = :job_title_id ORDER BY id ASC');
        $staffStmt->execute([
            ':tenant_id' => $tenantId,
            ':job_title_id' => $jobTitleId,
        ]);
        $staffIds = array_map(static function ($row): int {
            return (int) $row['id'];
        }, $staffStmt->fetchAll());

        foreach ($staffIds as $staffId) {
            $this->assignStaffRoles(
                $tenantId,
                $staffId,
                $jobTitle['role_ids'] ?? [],
                $actorId,
                'job_title',
                $jobTitleId
            );
        }

        $this->syncEmployeesJobTitleLabel($tenantId, $jobTitleId, (string) $jobTitle['title']);

        return [
            'job_title_id' => $jobTitleId,
            'job_title' => (string) $jobTitle['title'],
            'synced_staff_count' => count($staffIds),
            'role_count' => count($jobTitle['role_ids'] ?? []),
            'staff_ids' => $staffIds,
        ];
    }

    private function syncEmployeesJobTitleLabel(int $tenantId, int $jobTitleId, string $title): void {
        $stmt = $this->db->prepare('UPDATE employees SET job_title = :title WHERE tenant_id = :tenant_id AND job_title_id = :job_title_id');
        $stmt->execute([
            ':title' => $title,
            ':tenant_id' => $tenantId,
            ':job_title_id' => $jobTitleId,
        ]);
    }

    private function replaceJobTitleRoleLinks(int $tenantId, int $jobTitleId, array $roleIds): void {
        $deleteStmt = $this->db->prepare('DELETE FROM rbac_job_title_roles WHERE tenant_id = :tenant_id AND job_title_id = :job_title_id');
        $deleteStmt->execute([
            ':tenant_id' => $tenantId,
            ':job_title_id' => $jobTitleId,
        ]);

        if ($roleIds === []) {
            return;
        }

        $insertStmt = $this->db->prepare('INSERT INTO rbac_job_title_roles (tenant_id, job_title_id, role_id) VALUES (:tenant_id, :job_title_id, :role_id)');
        foreach ($roleIds as $roleId) {
            $insertStmt->execute([
                ':tenant_id' => $tenantId,
                ':job_title_id' => $jobTitleId,
                ':role_id' => $roleId,
            ]);
        }
    }

    private function getValidRoleIdsForTenant(int $tenantId, array $roleIds): array {
        $roleIds = array_values(array_unique(array_filter(array_map(static function ($roleId): string {
            return trim((string) $roleId);
        }, $roleIds))));

        if ($roleIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [':tenant_id' => $tenantId];
        foreach ($roleIds as $index => $roleId) {
            $placeholder = ':role_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $roleId;
        }

        $sql = 'SELECT id FROM rbac_roles WHERE tenant_id = :tenant_id AND id IN (' . implode(', ', $placeholders) . ') ORDER BY name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_values(array_map(static function ($row): string {
            return (string) $row['id'];
        }, $stmt->fetchAll()));
    }

    private function fetchRoleSummariesByIds(int $tenantId, array $roleIds): array {
        $validRoleIds = $this->getValidRoleIdsForTenant($tenantId, $roleIds);
        if ($validRoleIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [':tenant_id' => $tenantId];
        foreach ($validRoleIds as $index => $roleId) {
            $placeholder = ':role_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $roleId;
        }

        $sql = 'SELECT id, name, description, is_system FROM rbac_roles WHERE tenant_id = :tenant_id AND id IN (' . implode(', ', $placeholders) . ') ORDER BY name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map(static function (array $row): array {
            return [
                'id' => (string) $row['id'],
                'name' => (string) $row['name'],
                'description' => (string) ($row['description'] ?? ''),
                'is_system' => (int) ($row['is_system'] ?? 0) === 1,
            ];
        }, $stmt->fetchAll());
    }

    private function resolveEffectivePermissionsForAccess(array $access): array {
        $systemRole = strtolower((string) ($access['system_role'] ?? ''));
        $staffId = isset($access['staff_id']) && $access['staff_id'] !== null ? (int) $access['staff_id'] : null;
        $tenantId = isset($access['tenant_id']) && $access['tenant_id'] !== null ? (int) $access['tenant_id'] : null;

        if (!empty($access['is_owner']) || in_array($systemRole, ['admin', 'owner'], true)) {
            return ['*'];
        }

        if ($staffId === null || $tenantId === null || $tenantId <= 0) {
            return [];
        }

        // Strict guard: staff accounts without an assigned RBAC role receive zero permissions.
        if (!$this->userHasAssignedRoles($staffId)) {
            return [];
        }

        return $this->getEffectivePermissionsForStaffId($tenantId, $staffId);
    }

    private function fetchPermissionRecordsByKeys(array $permissionKeys): array {
        $permissionKeys = $this->normalizePermissionKeys($permissionKeys);
        if ($permissionKeys === []) {
            return [];
        }

        $lookupCandidates = [];
        foreach ($permissionKeys as $permissionKey) {
            foreach ($this->permissionNormalizer->buildFallbackCandidates($permissionKey) as $candidateKey) {
                $lookupCandidates[$candidateKey] = true;
            }
        }

        if ($lookupCandidates === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach (array_keys($lookupCandidates) as $index => $permissionKey) {
            $placeholder = ':permission_' . $index;
            $placeholders[] = $placeholder;
            $params[$placeholder] = $permissionKey;
        }

        $sql = '
            SELECT p.id, p.permission_key, p.action, p.description, m.slug AS module_slug, m.name AS module_name
            FROM rbac_permissions p
            LEFT JOIN rbac_modules m ON m.id = p.module_id
            WHERE p.permission_key IN (' . implode(', ', $placeholders) . ')
            ORDER BY p.permission_key ASC
        ';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $records = [];
        foreach ($stmt->fetchAll() as $row) {
            $rawPermissionKey = strtolower(trim((string) ($row['permission_key'] ?? '')));
            $canonicalPermissionKey = $this->permissionNormalizer->normalizeKey($rawPermissionKey);
            if ($canonicalPermissionKey === '' || !in_array($canonicalPermissionKey, $permissionKeys, true)) {
                continue;
            }

            $candidate = [
                'id' => (string) $row['id'],
                'permission_key' => $canonicalPermissionKey,
                'raw_permission_key' => $rawPermissionKey,
                'action' => $this->getPermissionAction($canonicalPermissionKey),
                'description' => (string) ($row['description'] ?? ''),
                'module_slug' => (string) ($row['module_slug'] ?? ''),
                'module_name' => (string) ($row['module_name'] ?? ''),
            ];

            if (!isset($records[$canonicalPermissionKey]) || $this->shouldReplacePermissionRecord($records[$canonicalPermissionKey], $candidate)) {
                $records[$canonicalPermissionKey] = $candidate;
            }
        }

        return $records;
    }

    private function normalizePermissionKeys(array $permissionKeys): array {
        $normalized = array_values(array_unique(array_filter(array_map(function ($permissionKey): string {
            return $this->permissionNormalizer->normalizeKey((string) $permissionKey);
        }, $permissionKeys), static function (string $permissionKey): bool {
            return $permissionKey !== '';
        })));
        sort($normalized, SORT_STRING);

        return $normalized;
    }

    private function normalizeAndExpandPermissionKeys(array $permissionKeys): array {
        return $this->permissionNormalizer->expandInvariants($this->normalizePermissionKeys($permissionKeys));
    }

    private function getPermissionAction(string $permissionKey): string {
        $permissionKey = trim($permissionKey);
        if ($permissionKey === '' || strpos($permissionKey, '.') === false) {
            return '';
        }

        return (string) substr($permissionKey, strrpos($permissionKey, '.') + 1);
    }

    private function shouldReplacePermissionRecord(array $existing, array $candidate): bool {
        return $this->permissionRecordSelectionRank($candidate) < $this->permissionRecordSelectionRank($existing);
    }

    private function permissionRecordSelectionRank(array $record): int {
        $canonicalPermissionKey = (string) ($record['permission_key'] ?? '');
        $rawPermissionKey = strtolower((string) ($record['raw_permission_key'] ?? $canonicalPermissionKey));

        $candidates = $this->permissionNormalizer->buildFallbackCandidates($canonicalPermissionKey);
        $rank = array_search($rawPermissionKey, $candidates, true);
        if ($rank === false) {
            return 999;
        }

        return (int) $rank;
    }

    private function explodeCsv(string $value): array {
        if (trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map(static function (string $item): string {
            return trim($item);
        }, explode(',', $value))));
    }
}
