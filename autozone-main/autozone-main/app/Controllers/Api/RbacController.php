<?php
namespace App\Controllers\Api;

use App\Core\Database;
use App\Services\PermissionKeyNormalizer;
use App\Services\RbacService;

class RbacController extends BaseApiController {
    private ?PermissionKeyNormalizer $permissionNormalizer = null;

    private function permissionNormalizer(): PermissionKeyNormalizer {
        if ($this->permissionNormalizer === null) {
            $this->permissionNormalizer = new PermissionKeyNormalizer();
        }

        return $this->permissionNormalizer;
    }

    private function getAccessContextOrFail(): array {
        if (!isset($_SESSION['user_id'])) {
            $this->jsonError('Unauthorized', 401);
        }

        $rbac = new RbacService();
        $access = $rbac->getStaffAccessByUserId((int) $_SESSION['user_id']);
        if (!$access) {
            $this->jsonError('Access context not found', 403);
        }

        return [$rbac, $access];
    }

    private function isTenantOwnerLike(array $access): bool {
        $systemRole = strtolower(trim((string) ($access['system_role'] ?? '')));
        return !empty($access['is_owner']) || in_array($systemRole, ['admin', 'owner', 'manager'], true);
    }

    private function requireSettingsManage(RbacService $rbac): void {
        $actorId = (int) ($_SESSION['user_id'] ?? 0);
        if ($actorId <= 0 || !$rbac->userHasPermissionByUserId($actorId, 'settings.manage')) {
            $this->jsonError('Forbidden', 403);
        }
    }

    private function markSessionRbacRevisionIfImpacted(int $targetUserId): bool {
        $actorId = (int) ($_SESSION['user_id'] ?? 0);
        if ($actorId <= 0 || $targetUserId !== $actorId) {
            return false;
        }

        $_SESSION['rbac_permission_revision'] = (string) microtime(true);
        return true;
    }

    private function normalizeRoleIds($value): array {
        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(static function ($roleId): string {
            return trim((string) $roleId);
        }, $value))));
    }

    private function normalizePermissionKeys($value): array {
        if (!is_array($value)) {
            return [];
        }

        return $this->permissionNormalizer()->normalizeKeys($value);
    }

    private function normalizeViewNav(array $permissionKeys): array {
        return $this->normalizePermissionKeys($permissionKeys);
    }

    private function boolFromMixed($value): bool {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }

        $normalized = strtolower(trim((string) $value));
        if ($normalized === '') {
            return false;
        }

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }

    private function normalizeModuleAccess($value): array {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                $value = $decoded;
            }
        }

        if (!is_array($value)) {
            return [];
        }

        $normalized = [];
        foreach ($value as $slug => $settings) {
            if (!is_array($settings)) {
                continue;
            }

            $moduleSlug = strtolower(trim((string) ($settings['slug'] ?? $slug)));
            if ($moduleSlug === '') {
                continue;
            }

            $enabled = $this->boolFromMixed($settings['enabled'] ?? false);
            $canRead = $this->boolFromMixed($settings['read'] ?? false);
            $canCreate = $this->boolFromMixed($settings['create'] ?? false);
            $canUpdate = $this->boolFromMixed($settings['update'] ?? false);
            $canDelete = $this->boolFromMixed($settings['delete'] ?? false);
            $canApprove = $this->boolFromMixed($settings['approve'] ?? false);

            if (($canCreate || $canUpdate || $canDelete) && !$canRead) {
                $canRead = true;
            }

            if (!$enabled) {
                $canRead = false;
                $canCreate = false;
                $canUpdate = false;
                $canDelete = false;
                $canApprove = false;
            }

            $normalized[$moduleSlug] = [
                'enabled' => $enabled,
                'read' => $canRead,
                'create' => $canCreate,
                'update' => $canUpdate,
                'delete' => $canDelete,
                'approve' => $canApprove,
            ];
        }

        ksort($normalized, SORT_STRING);
        return $normalized;
    }

    private function buildModulePermissionIndex(array $modules): array {
        $index = [];

        foreach ($modules as $module) {
            $slug = strtolower(trim((string) ($module['slug'] ?? '')));
            if ($slug === '') {
                continue;
            }

            $index[$slug] = [
                'view' => $slug . '.view',
                'manage' => $slug . '.manage',
                'approve' => $slug . '.approve',
            ];

            foreach (($module['permissions'] ?? []) as $permission) {
                $action = strtolower(trim((string) ($permission['action'] ?? '')));
                $permissionKey = trim((string) ($permission['permission_key'] ?? ''));
                if ($permissionKey === '' || !in_array($action, ['view', 'manage', 'approve'], true)) {
                    continue;
                }

                $index[$slug][$action] = $permissionKey;
            }
        }

        ksort($index, SORT_STRING);
        return $index;
    }

    private function buildPermissionOverrideKeysFromModuleAccess(array $moduleAccess, array $modulePermissionIndex): array {
        $allowPermissionKeys = [];
        $denyPermissionKeys = [];
        $enabledModuleCount = 0;

        foreach ($modulePermissionIndex as $slug => $permissionKeys) {
            $settings = $moduleAccess[$slug] ?? null;

            $enabled = is_array($settings) ? !empty($settings['enabled']) : false;
            $canRead = is_array($settings) ? !empty($settings['read']) : false;
            $canCreate = is_array($settings) ? !empty($settings['create']) : false;
            $canUpdate = is_array($settings) ? !empty($settings['update']) : false;
            $canDelete = is_array($settings) ? !empty($settings['delete']) : false;
            $canApprove = is_array($settings) ? !empty($settings['approve']) : false;
            $canManage = $canCreate || $canUpdate || $canDelete;

            if ($canManage && !$canRead) {
                $canRead = true;
            }

            if ($enabled) {
                $enabledModuleCount++;
            } else {
                $canRead = false;
                $canManage = false;
                $canApprove = false;
            }

            $viewKey = (string) ($permissionKeys['view'] ?? ($slug . '.view'));
            $manageKey = (string) ($permissionKeys['manage'] ?? ($slug . '.manage'));
            $approveKey = (string) ($permissionKeys['approve'] ?? ($slug . '.approve'));

            if ($canRead) {
                $allowPermissionKeys[] = $viewKey;
            } else {
                $denyPermissionKeys[] = $viewKey;
            }

            if ($canManage) {
                $allowPermissionKeys[] = $manageKey;
            } else {
                $denyPermissionKeys[] = $manageKey;
            }

            if ($canApprove) {
                $allowPermissionKeys[] = $approveKey;
            } else {
                $denyPermissionKeys[] = $approveKey;
            }
        }

        $allowPermissionKeys = array_values(array_unique(array_filter(array_map('strval', $allowPermissionKeys))));
        $denyPermissionKeys = array_values(array_unique(array_filter(array_map('strval', $denyPermissionKeys))));

        if ($denyPermissionKeys !== []) {
            $allowPermissionKeys = array_values(array_diff($allowPermissionKeys, $denyPermissionKeys));
        }

        sort($allowPermissionKeys, SORT_STRING);
        sort($denyPermissionKeys, SORT_STRING);

        return [
            'allow_permission_keys' => $allowPermissionKeys,
            'deny_permission_keys' => $denyPermissionKeys,
            'enabled_module_count' => $enabledModuleCount,
        ];
    }

    private function prepareProfilePictureUpload(?array $file): ?array {
        if ($file === null || !isset($file['error'])) {
            return null;
        }

        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Profile picture upload failed. Please try again.');
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            throw new \RuntimeException('Invalid profile picture upload payload.');
        }

        $sizeBytes = (int) ($file['size'] ?? 0);
        $maxImageMegabytes = defined('UPLOAD_MAX_IMAGE_MB') ? max(1, (int) UPLOAD_MAX_IMAGE_MB) : 5;
        $maxImageBytes = $maxImageMegabytes * 1024 * 1024;
        if ($sizeBytes <= 0 || $sizeBytes > $maxImageBytes) {
            throw new \RuntimeException('Profile picture must be ' . $maxImageMegabytes . 'MB or less.');
        }

        $detectedMimeType = '';
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detectedMimeType = (string) finfo_file($finfo, $temporaryPath);
            finfo_close($finfo);
        }
        $detectedMimeType = strtolower(trim($detectedMimeType));

        $allowedMimeTypes = defined('UPLOAD_ALLOWED_IMAGE_TYPES')
            ? (string) UPLOAD_ALLOWED_IMAGE_TYPES
            : 'image/jpeg,image/png,image/webp';
        $allowedMimeTypeList = array_values(array_filter(array_map(static function ($mimeType): string {
            return strtolower(trim((string) $mimeType));
        }, explode(',', $allowedMimeTypes))));

        if ($detectedMimeType === '' || !in_array($detectedMimeType, $allowedMimeTypeList, true)) {
            throw new \RuntimeException('Profile picture must be JPG, PNG, or WEBP.');
        }

        $extensionMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $extension = $extensionMap[$detectedMimeType] ?? '';
        if ($extension === '') {
            throw new \RuntimeException('Unsupported profile picture format.');
        }

        return [
            'tmp_name' => $temporaryPath,
            'extension' => $extension,
        ];
    }

    private function storeProfilePictureUpload(int $tenantId, int $staffId, array $uploadMetadata): array {
        $relativeDirectory = 'assets/images/staff_profiles/tenant_' . max(1, $tenantId);
        $absoluteDirectory = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);

        if (!is_dir($absoluteDirectory) && !mkdir($absoluteDirectory, 0775, true) && !is_dir($absoluteDirectory)) {
            throw new \RuntimeException('Could not initialize profile image storage.');
        }

        $extension = preg_replace('/[^a-z0-9]/i', '', (string) ($uploadMetadata['extension'] ?? 'jpg'));
        if ($extension === '') {
            $extension = 'jpg';
        }

        $filename = 'staff_' . $staffId . '_' . bin2hex(random_bytes(8)) . '.' . strtolower($extension);
        $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file((string) ($uploadMetadata['tmp_name'] ?? ''), $absolutePath)) {
            throw new \RuntimeException('Failed to store profile picture.');
        }

        return [
            'relative_path' => $relativeDirectory . '/' . $filename,
            'absolute_path' => $absolutePath,
        ];
    }

    private function publicUrlForPath(string $path): string {
        $normalizedPath = trim($path);
        if ($normalizedPath === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $normalizedPath)) {
            return $normalizedPath;
        }

        if (function_exists('base_url')) {
            return base_url(ltrim($normalizedPath, '/'));
        }

        return '/' . ltrim($normalizedPath, '/');
    }

    private function hasDashboardFamilyConflict(array $permissionKeys): bool {
        $families = [];
        foreach ($permissionKeys as $permissionKey) {
            if (strpos((string) $permissionKey, 'dashboard_hr.') === 0) {
                $families['dashboard_hr'] = true;
                continue;
            }
            if (strpos((string) $permissionKey, 'dashboard_production.') === 0) {
                $families['dashboard_production'] = true;
                continue;
            }
            if (strpos((string) $permissionKey, 'dashboard_sales.') === 0) {
                $families['dashboard_sales'] = true;
            }
        }

        return count($families) > 1;
    }

    private function extractHighRiskModules(array $permissionKeys): array {
        $highRisk = ['messages' => true, 'users' => true, 'workforce' => true];
        $affected = [];

        foreach ($permissionKeys as $permissionKey) {
            $key = (string) $permissionKey;
            $dot = strpos($key, '.');
            if ($dot === false) {
                continue;
            }

            $module = substr($key, 0, $dot);
            if (isset($highRisk[$module])) {
                $affected[$module] = true;
            }
        }

        $modules = array_keys($affected);
        sort($modules, SORT_STRING);

        return $modules;
    }

    private function getStaffRoleNames($db, int $tenantId, int $staffId): array {
        $stmt = $db->prepare('SELECT DISTINCT r.name FROM rbac_user_roles ur JOIN rbac_roles r ON r.id = ur.role_id WHERE ur.tenant_id = :user_roles_tenant_id AND ur.staff_id = :staff_id AND r.tenant_id = :roles_tenant_id ORDER BY r.name ASC');
        $stmt->execute([
            ':user_roles_tenant_id' => $tenantId,
            ':roles_tenant_id' => $tenantId,
            ':staff_id' => $staffId,
        ]);

        return array_values(array_filter(array_map(static function ($row): string {
            return trim((string) ($row['name'] ?? ''));
        }, $stmt->fetchAll())));
    }

    private function formatEffectiveRolePayload(array $effectiveRoles): array {
        $assignedRoles = array_values(array_map(static function (array $role): string {
            return (string) ($role['name'] ?? '');
        }, $effectiveRoles['assigned_roles'] ?? []));
        $titleRoles = array_values(array_map(static function (array $role): string {
            return (string) ($role['name'] ?? '');
        }, $effectiveRoles['title_roles'] ?? []));
        $manualRoles = array_values(array_map(static function (array $role): string {
            return (string) ($role['name'] ?? '');
        }, $effectiveRoles['manual_roles'] ?? []));

        return [
            'assigned_roles' => $assignedRoles,
            'assigned_roles_text' => implode(', ', $assignedRoles),
            'title_role_names' => $titleRoles,
            'manual_role_names' => $manualRoles,
        ];
    }

    private function ensureStaffExistsOrFail($db, int $tenantId, int $staffId): array {
        $staffCheck = $db->prepare('SELECT id, user_id, first_name, last_name, job_title_id FROM employees WHERE id = :staff_id AND tenant_id = :tenant_id LIMIT 1');
        $staffCheck->execute([
            ':staff_id' => $staffId,
            ':tenant_id' => $tenantId,
        ]);

        $staff = $staffCheck->fetch();
        if (!$staff) {
            $this->jsonError('Staff not found in tenant', 404);
        }

        return $staff;
    }

    private function formatStaffPermissionOverridePayload(RbacService $rbac, int $tenantId, int $staffId): array {
        $overrides = $rbac->getStaffPermissionOverrides($tenantId, $staffId);

        return [
            'staff_id' => $staffId,
            'role_based_permissions' => $rbac->getRoleBasedPermissionsForStaffId($tenantId, $staffId),
            'direct_allow_permission_keys' => $overrides['allow_permission_keys'] ?? [],
            'direct_deny_permission_keys' => $overrides['deny_permission_keys'] ?? [],
            'direct_allow_permissions' => $overrides['allow_permissions'] ?? [],
            'direct_deny_permissions' => $overrides['deny_permissions'] ?? [],
            'effective_permissions' => $rbac->getEffectivePermissionsForStaffId($tenantId, $staffId),
        ];
    }

    private function buildStatePayload(RbacService $rbac, array $access, bool $includeSessionRevision = true): array {
        $permissions = $rbac->getEffectivePermissionsForAccessContext($access);
        $isOwner = in_array('*', $permissions, true);
        $hasAssignedRoles = $access['staff_id'] !== null && $rbac->userHasAssignedRoles((int) $access['staff_id']);
        $isRbacActive = $isOwner || $hasAssignedRoles;

        $normalizedPermissions = array_values(array_unique(array_map(static function ($permission): string {
            return (string) $permission;
        }, $permissions)));
        sort($normalizedPermissions, SORT_STRING);

        $revisionPayload = [
            'permissions' => $normalizedPermissions,
            'hasAssignedRoles' => $hasAssignedRoles,
            'staffId' => $access['staff_id'],
            'tenantId' => $access['tenant_id'],
            'systemRole' => (string) ($access['system_role'] ?? ''),
        ];
        if ($includeSessionRevision) {
            $revisionPayload['sessionRevision'] = (string) ($_SESSION['rbac_permission_revision'] ?? '');
        }

        $permissionRevision = sha1(json_encode($revisionPayload, JSON_UNESCAPED_UNICODE));

        return [
            'permissions' => $normalizedPermissions,
            'hasAssignedRoles' => $hasAssignedRoles,
            'isOwner' => $isOwner,
            'isRbacActive' => $isRbacActive,
            'isRbacEnforced' => !$isOwner && $isRbacActive,
            'staffId' => $access['staff_id'],
            'tenantId' => $access['tenant_id'],
            'systemRole' => (string) ($access['system_role'] ?? ''),
            'permissionRevision' => $permissionRevision,
        ];
    }

    public function state() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->jsonResponse($this->buildStatePayload($rbac, $access, true));
    }

    public function stateRevision() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        $state = $this->buildStatePayload($rbac, $access, false);
        $since = trim((string) ($_GET['since'] ?? ''));

        $this->jsonResponse([
            'permissionRevision' => (string) ($state['permissionRevision'] ?? ''),
            'changed' => $since === '' || $since !== (string) ($state['permissionRevision'] ?? ''),
            'isRbacActive' => (bool) ($state['isRbacActive'] ?? false),
            'staffId' => $state['staffId'] ?? null,
            'tenantId' => $state['tenantId'] ?? null,
        ]);
    }

    public function stateStream() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        $since = trim((string) ($_GET['since'] ?? ''));
        $maxRuntimeSeconds = 25;
        $pollIntervalMicroseconds = 250000;

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        ignore_user_abort(true);
        @set_time_limit($maxRuntimeSeconds + 5);

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache, no-transform');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @ob_implicit_flush(true);

        $startedAt = microtime(true);
        $lastSentRevision = $since;
        $heartbeatCounter = 0;

        while ((microtime(true) - $startedAt) < $maxRuntimeSeconds) {
            if (connection_aborted()) {
                return;
            }

            $state = $this->buildStatePayload($rbac, $access, false);
            $revision = (string) ($state['permissionRevision'] ?? '');

            if ($revision !== '' && $revision !== $lastSentRevision) {
                $payload = ['ok' => true, 'changed' => true] + $state;
                echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
                @flush();
                $lastSentRevision = $revision;
                $heartbeatCounter = 0;
            } else {
                $heartbeatCounter++;
                if ($heartbeatCounter >= 12) {
                    echo ": ping\n\n";
                    @flush();
                    $heartbeatCounter = 0;
                }
            }

            usleep($pollIntervalMicroseconds);
        }
    }

    public function modules() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        if (!$this->isTenantOwnerLike($access)) {
            $this->jsonError('Forbidden', 403);
        }

        $this->jsonResponse([
            'modules' => $rbac->fetchModulesWithPermissions(),
        ]);
    }

    public function roles() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        if (!$this->isTenantOwnerLike($access)) {
            $this->jsonError('Forbidden', 403);
        }

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        if ($tenantId <= 0) {
            $this->jsonError('Tenant not found', 400);
        }

        $this->jsonResponse([
            'roles' => $rbac->getRolesByTenant($tenantId),
        ]);
    }

    public function createRole() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];
        $name = trim((string) ($payload['name'] ?? ''));
        $description = trim((string) ($payload['description'] ?? ''));
        $copyFromRoleId = trim((string) ($payload['copy_from_role_id'] ?? ''));

        if ($tenantId <= 0) {
            $this->jsonError('Tenant not found', 400);
        }

        if ($name === '') {
            $this->jsonError('Role name is required', 422);
        }

        if (mb_strlen($name) > 120) {
            $this->jsonError('Role name must be 120 characters or fewer', 422);
        }

        if ($description !== '' && mb_strlen($description) > 255) {
            $this->jsonError('Description must be 255 characters or fewer', 422);
        }

        $db = Database::getConnection();

        $existingStmt = $db->prepare('SELECT id FROM rbac_roles WHERE tenant_id = :tenant_id AND LOWER(name) = LOWER(:name) LIMIT 1');
        $existingStmt->execute([
            ':tenant_id' => $tenantId,
            ':name' => $name,
        ]);
        if ($existingStmt->fetch()) {
            $this->jsonError('A role with that name already exists', 409);
        }

        $newRoleId = (string) ($db->query('SELECT UUID() AS id')->fetch()['id'] ?? '');
        if ($newRoleId === '') {
            $this->jsonError('Failed to allocate role id', 500);
        }

        $copyFromRoleName = '';

        $db->beginTransaction();
        try {
            $insertRoleStmt = $db->prepare('INSERT INTO rbac_roles (id, tenant_id, name, description, is_system) VALUES (:id, :tenant_id, :name, :description, 0)');
            $insertRoleStmt->execute([
                ':id' => $newRoleId,
                ':tenant_id' => $tenantId,
                ':name' => $name,
                ':description' => $description !== '' ? $description : null,
            ]);

            if ($copyFromRoleId !== '') {
                $sourceRoleStmt = $db->prepare('SELECT id, name FROM rbac_roles WHERE id = :role_id AND tenant_id = :tenant_id LIMIT 1');
                $sourceRoleStmt->execute([
                    ':role_id' => $copyFromRoleId,
                    ':tenant_id' => $tenantId,
                ]);
                $sourceRole = $sourceRoleStmt->fetch();
                if (!$sourceRole) {
                    throw new \RuntimeException('Source role not found');
                }

                $copyFromRoleName = (string) $sourceRole['name'];

                $copyPermissionsStmt = $db->prepare('INSERT INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at) SELECT :new_role_id, permission_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP FROM rbac_role_permissions WHERE role_id = :source_role_id');
                $copyPermissionsStmt->execute([
                    ':new_role_id' => $newRoleId,
                    ':source_role_id' => $copyFromRoleId,
                ]);
            }

            $rbac->audit($tenantId, $actorId, 'role.created', 'rbac_role', $newRoleId, [
                'name' => $name,
                'description' => $description,
                'copied_from_role_id' => $copyFromRoleId,
            ]);

            $db->commit();
        } catch (\RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->jsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->jsonError('Failed to create role', 500);
        }

        $this->jsonResponse([
            'ok' => true,
            'role' => [
                'id' => $newRoleId,
                'name' => $name,
                'description' => $description,
                'copied_from_role_name' => $copyFromRoleName,
            ],
        ], 201);
    }

    public function rolePermissions() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        if (!$this->isTenantOwnerLike($access)) {
            $this->jsonError('Forbidden', 403);
        }

        $roleId = (string) ($_GET['role_id'] ?? '');
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        if ($roleId === '' || $tenantId <= 0) {
            $this->jsonError('role_id is required', 422);
        }

        $role = $rbac->getRoleWithPermissions($roleId, $tenantId);
        if (!$role) {
            $this->jsonError('Role not found', 404);
        }

        $this->jsonResponse(['role' => $role]);
    }

    public function updateRolePermissions() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $roleId = (string) ($payload['role_id'] ?? '');
        $keys = $payload['permissions'] ?? [];
        if (!is_array($keys)) {
            $this->jsonError('permissions must be an array', 422);
        }

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        $role = $rbac->getRoleWithPermissions($roleId, $tenantId);
        if (!$role) {
            $this->jsonError('Role not found', 404);
        }

        $keys = $this->normalizeViewNav($keys);
        if ($this->hasDashboardFamilyConflict($keys)) {
            $this->jsonError('A role cannot include multiple dashboard families at once', 422);
        }

        $permissionRecords = $rbac->resolvePermissionRecordsForKeys($keys);
        $resolvedKeys = array_values(array_map(static function (array $record): string {
            return (string) ($record['permission_key'] ?? '');
        }, $permissionRecords));
        $resolvedKeys = array_values(array_unique(array_filter($resolvedKeys)));

        $ids = array_values(array_map(static function (array $record): string {
            return (string) ($record['id'] ?? '');
        }, $permissionRecords));
        $ids = array_values(array_unique(array_filter($ids)));

        $missingPermissionKeys = array_values(array_diff($keys, $resolvedKeys));
        if ($missingPermissionKeys !== []) {
            $this->jsonError('Unknown permissions: ' . implode(', ', $missingPermissionKeys), 422);
        }

        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $deleteStmt = $db->prepare('DELETE FROM rbac_role_permissions WHERE role_id = :role_id');
            $deleteStmt->execute([':role_id' => $roleId]);

            if (!empty($ids)) {
                $insertStmt = $db->prepare('INSERT INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at) VALUES (:role_id, :permission_id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');
                foreach ($ids as $permissionId) {
                    $insertStmt->execute([
                        ':role_id' => $roleId,
                        ':permission_id' => $permissionId,
                    ]);
                }
            }

            $rbac->audit($tenantId, $actorId, 'role_permissions.updated', 'rbac_role', $roleId, [
                'permission_keys' => $resolvedKeys,
                'count' => count($ids),
                'high_risk_modules' => $this->extractHighRiskModules($resolvedKeys),
            ]);

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->jsonError('Failed to update role permissions', 500);
        }

        $this->jsonResponse(['ok' => true]);
    }

    public function assignRole() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $staffId = (int) ($payload['staff_id'] ?? 0);
        $roleId = (string) ($payload['role_id'] ?? '');
        $notes = (string) ($payload['notes'] ?? '');
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        if ($staffId <= 0 || $roleId === '' || $tenantId <= 0) {
            $this->jsonError('staff_id and role_id are required', 422);
        }

        $db = Database::getConnection();

        $staffCheck = $db->prepare('SELECT id, user_id FROM employees WHERE id = :staff_id AND tenant_id = :tenant_id LIMIT 1');
        $staffCheck->execute([':staff_id' => $staffId, ':tenant_id' => $tenantId]);
        $staff = $staffCheck->fetch();
        if (!$staff) {
            $this->jsonError('Staff not found in tenant', 404);
        }
        $staffUserId = (int) ($staff['user_id'] ?? 0);

        $roleCheck = $db->prepare('SELECT id FROM rbac_roles WHERE id = :role_id AND tenant_id = :tenant_id LIMIT 1');
        $roleCheck->execute([':role_id' => $roleId, ':tenant_id' => $tenantId]);
        if (!$roleCheck->fetch()) {
            $this->jsonError('Role not found in tenant', 404);
        }

        $stmt = $db->prepare("
            INSERT IGNORE INTO rbac_user_roles (
                id, tenant_id, staff_id, role_id, assignment_source, job_title_id,
                assigned_by, assigned_at, notes, updated_at
            ) VALUES (
                UUID(), :tenant_id, :staff_id, :role_id, 'manual', NULL,
                :assigned_by, CURRENT_TIMESTAMP, :notes, CURRENT_TIMESTAMP
            )
        ");
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':staff_id' => $staffId,
            ':role_id' => $roleId,
            ':assigned_by' => $actorId,
            ':notes' => $notes,
        ]);

        $isNewAssignment = $stmt->rowCount() > 0;

        if ($isNewAssignment) {
            $rbac->audit($tenantId, $actorId, 'user_role.assigned', 'staff', (string) $staffId, [
                'role_id' => $roleId,
                'notes' => $notes,
                'assignment_source' => 'manual',
            ]);
        }

        $effectiveRoles = $rbac->getStaffEffectiveRoles($tenantId, $staffId);
        $currentSessionImpacted = $this->markSessionRbacRevisionIfImpacted($staffUserId);
        $sessionRbacState = $currentSessionImpacted ? $this->buildStatePayload($rbac, $access, true) : null;

        $this->jsonResponse([
            'ok' => true,
            'staff_id' => $staffId,
            'created_assignment' => $isNewAssignment,
            'affected_user_id' => $staffUserId,
            'current_session_impacted' => $currentSessionImpacted,
            'session_rbac_state' => $sessionRbacState,
        ] + $this->formatEffectiveRolePayload($effectiveRoles));
    }

    public function createStaff() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $firstName = trim((string) ($payload['first_name'] ?? ''));
        $lastName = trim((string) ($payload['last_name'] ?? ''));
        $email = filter_var(trim((string) ($payload['email'] ?? '')), FILTER_SANITIZE_EMAIL);
        $password = (string) ($payload['password'] ?? '');
        $systemRole = strtolower(trim((string) ($payload['system_role'] ?? 'staff')));
        $jobTitleId = (int) ($payload['job_title_id'] ?? 0);
        $jobTitle = trim((string) ($payload['job_title'] ?? ''));
        $titleRoleIds = $this->normalizeRoleIds($payload['title_role_ids'] ?? []);
        $manualRoleIds = $this->normalizeRoleIds($payload['manual_role_ids'] ?? []);
        $moduleAccess = $this->normalizeModuleAccess($payload['module_access'] ?? []);
        $allowPermissionKeys = $this->normalizeViewNav($this->normalizePermissionKeys($payload['allow_permission_keys'] ?? $payload['direct_allow_permission_keys'] ?? []));
        $denyPermissionKeys = $this->normalizeViewNav($this->normalizePermissionKeys($payload['deny_permission_keys'] ?? $payload['direct_deny_permission_keys'] ?? []));
        $legacyAssignedRoleId = trim((string) ($payload['assigned_role_id'] ?? ''));
        $notes = trim((string) ($payload['notes'] ?? ''));

        $profilePictureUpload = null;
        try {
            $profilePictureUpload = $this->prepareProfilePictureUpload(
                isset($_FILES['profile_picture']) && is_array($_FILES['profile_picture'])
                    ? $_FILES['profile_picture']
                    : null
            );
        } catch (\RuntimeException $e) {
            $this->jsonError($e->getMessage(), 422);
        }

        if ($legacyAssignedRoleId !== '') {
            $manualRoleIds[] = $legacyAssignedRoleId;
            $manualRoleIds = array_values(array_unique($manualRoleIds));
        }

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        if ($tenantId <= 0) {
            $this->jsonError('Tenant not found', 400);
        }

        if ($firstName === '' || $lastName === '') {
            $this->jsonError('First name and last name are required', 422);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->jsonError('A valid email address is required', 422);
        }

        if (strlen($password) < 8) {
            $this->jsonError('Password must be at least 8 characters', 422);
        }

        if (!in_array($systemRole, ['staff', 'manager'], true)) {
            $this->jsonError('Invalid system access level', 422);
        }

        $db = Database::getConnection();

        $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $emailCheck->execute([':email' => $email]);
        if ($emailCheck->fetch()) {
            $this->jsonError('Email address is already in use', 409);
        }

        $fullName = trim($firstName . ' ' . $lastName);
        $effectiveRoles = [
            'assigned_roles' => [],
            'title_roles' => [],
            'manual_roles' => [],
        ];
        $permissionOverridePayload = [
            'role_based_permissions' => [],
            'direct_allow_permission_keys' => [],
            'direct_deny_permission_keys' => [],
            'direct_allow_permissions' => [],
            'direct_deny_permissions' => [],
            'effective_permissions' => [],
        ];
        $profileImagePath = '';
        $storedProfileImageAbsolutePath = '';

        $selectedJobTitle = null;
        if ($jobTitleId > 0) {
            $selectedJobTitle = $rbac->getJobTitleWithRoles($tenantId, $jobTitleId);
            if (!$selectedJobTitle) {
                $this->jsonError('Selected job title was not found for this tenant', 404);
            }
            if ($jobTitle === '') {
                $jobTitle = (string) ($selectedJobTitle['title'] ?? '');
            }
            if ($titleRoleIds === []) {
                $titleRoleIds = $this->normalizeRoleIds($selectedJobTitle['role_ids'] ?? []);
            }
        }

        if ($jobTitleId <= 0 && $titleRoleIds === [] && $manualRoleIds === []) {
            $this->jsonError('Assign a job title or at least one role before creating staff.', 422);
        }

        $modulePermissionIndex = $this->buildModulePermissionIndex($rbac->fetchModulesWithPermissions());
        $modulePermissionOverrides = $this->buildPermissionOverrideKeysFromModuleAccess($moduleAccess, $modulePermissionIndex);
        if ((int) ($modulePermissionOverrides['enabled_module_count'] ?? 0) <= 0) {
            $this->jsonError('Select at least one module access before creating staff.', 422);
        }

        $allowPermissionKeys = array_values(array_unique(array_merge(
            $allowPermissionKeys,
            $modulePermissionOverrides['allow_permission_keys'] ?? []
        )));
        $denyPermissionKeys = array_values(array_unique(array_merge(
            $denyPermissionKeys,
            $modulePermissionOverrides['deny_permission_keys'] ?? []
        )));
        if ($denyPermissionKeys !== []) {
            $allowPermissionKeys = array_values(array_diff($allowPermissionKeys, $denyPermissionKeys));
        }
        sort($allowPermissionKeys, SORT_STRING);
        sort($denyPermissionKeys, SORT_STRING);

        $db->beginTransaction();
        try {
            $userStmt = $db->prepare('INSERT INTO users (tenant_id, email, password, full_name, role, status) VALUES (:tenant_id, :email, :password, :full_name, :role, :status)');
            $userStmt->execute([
                ':tenant_id' => $tenantId,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_BCRYPT),
                ':full_name' => $fullName,
                ':role' => $systemRole,
                ':status' => 'active',
            ]);

            $userId = (int) $db->lastInsertId();

            $employeeStmt = $db->prepare('INSERT INTO employees (user_id, tenant_id, first_name, last_name, profile_image_path, job_title, job_title_id, role, status) VALUES (:user_id, :tenant_id, :first_name, :last_name, :profile_image_path, :job_title, :job_title_id, :role, :status)');
            $employeeStmt->execute([
                ':user_id' => $userId,
                ':tenant_id' => $tenantId,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':profile_image_path' => null,
                ':job_title' => $jobTitle,
                ':job_title_id' => $jobTitleId > 0 ? $jobTitleId : null,
                ':role' => $systemRole,
                ':status' => 'active',
            ]);

            $staffId = (int) $db->lastInsertId();

            if ($profilePictureUpload !== null) {
                $storedProfileImage = $this->storeProfilePictureUpload($tenantId, $staffId, $profilePictureUpload);
                $profileImagePath = (string) ($storedProfileImage['relative_path'] ?? '');
                $storedProfileImageAbsolutePath = (string) ($storedProfileImage['absolute_path'] ?? '');

                if ($profileImagePath !== '') {
                    $profileUpdateStmt = $db->prepare('UPDATE employees SET profile_image_path = :profile_image_path WHERE id = :staff_id AND tenant_id = :tenant_id LIMIT 1');
                    $profileUpdateStmt->execute([
                        ':profile_image_path' => $profileImagePath,
                        ':staff_id' => $staffId,
                        ':tenant_id' => $tenantId,
                    ]);
                }
            }

            if ($jobTitleId > 0) {
                $rbac->assignStaffRoles($tenantId, $staffId, $titleRoleIds, $actorId, 'job_title', $jobTitleId, $notes);
            }

            if ($manualRoleIds !== []) {
                $rbac->assignStaffRoles($tenantId, $staffId, $manualRoleIds, $actorId, 'manual', null, $notes);
            }

            if ($allowPermissionKeys !== [] || $denyPermissionKeys !== []) {
                $rbac->saveStaffPermissionOverrides($tenantId, $staffId, $allowPermissionKeys, $denyPermissionKeys, $actorId, $notes);
            }

            $effectiveRoles = $rbac->getStaffEffectiveRoles($tenantId, $staffId);
            $permissionOverridePayload = $this->formatStaffPermissionOverridePayload($rbac, $tenantId, $staffId);

            $rbac->audit($tenantId, $actorId, 'staff.created', 'staff', (string) $staffId, [
                'user_id' => $userId,
                'email' => $email,
                'system_role' => $systemRole,
                'job_title_id' => $jobTitleId > 0 ? $jobTitleId : null,
                'title_role_ids' => $titleRoleIds,
                'manual_role_ids' => $manualRoleIds,
                'module_access' => $moduleAccess,
                'allow_permission_keys' => $allowPermissionKeys,
                'deny_permission_keys' => $denyPermissionKeys,
                'profile_image_uploaded' => $profileImagePath !== '',
            ]);

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($storedProfileImageAbsolutePath !== '' && is_file($storedProfileImageAbsolutePath)) {
                @unlink($storedProfileImageAbsolutePath);
            }
            $this->jsonError('Failed to create staff account', 500);
        }

        $allAssignedRoleNames = array_values(array_map(static function (array $role): string {
            return (string) $role['name'];
        }, $effectiveRoles['assigned_roles'] ?? []));

        $this->jsonResponse([
            'ok' => true,
            'staff' => [
                'staff_id' => $staffId,
                'full_name' => $fullName,
                'email' => $email,
                'job_title' => $jobTitle,
                'job_title_id' => $jobTitleId > 0 ? $jobTitleId : null,
                'system_role' => $systemRole,
                'status' => 'active',
                'profile_image_path' => $profileImagePath,
                'profile_image_url' => $this->publicUrlForPath($profileImagePath),
                'assigned_roles' => implode(', ', $allAssignedRoleNames),
                'title_role_names' => array_values(array_map(static function (array $role): string {
                    return (string) $role['name'];
                }, $effectiveRoles['title_roles'] ?? [])),
                'manual_role_names' => array_values(array_map(static function (array $role): string {
                    return (string) $role['name'];
                }, $effectiveRoles['manual_roles'] ?? [])),
            ],
        ] + $permissionOverridePayload, 201);
    }

    public function staffPermissionOverrides() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        if (!$this->isTenantOwnerLike($access)) {
            $this->jsonError('Forbidden', 403);
        }

        $staffId = (int) ($_GET['staff_id'] ?? 0);
        $tenantId = (int) ($access['tenant_id'] ?? 0);

        if ($staffId <= 0 || $tenantId <= 0) {
            $this->jsonError('staff_id is required', 422);
        }

        $db = Database::getConnection();
        $this->ensureStaffExistsOrFail($db, $tenantId, $staffId);

        $this->jsonResponse([
            'ok' => true,
        ] + $this->formatStaffPermissionOverridePayload($rbac, $tenantId, $staffId));
    }

    public function updateStaffPermissionOverrides() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $staffId = (int) ($payload['staff_id'] ?? 0);
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];
        $notes = trim((string) ($payload['notes'] ?? ''));
        $allowPermissionKeys = $this->normalizeViewNav($this->normalizePermissionKeys($payload['allow_permission_keys'] ?? $payload['direct_allow_permission_keys'] ?? []));
        $denyPermissionKeys = $this->normalizeViewNav($this->normalizePermissionKeys($payload['deny_permission_keys'] ?? $payload['direct_deny_permission_keys'] ?? []));

        if ($staffId <= 0 || $tenantId <= 0) {
            $this->jsonError('staff_id is required', 422);
        }

        $db = Database::getConnection();
        $staff = $this->ensureStaffExistsOrFail($db, $tenantId, $staffId);
        $beforeOverrides = $rbac->getStaffPermissionOverrides($tenantId, $staffId);

        $db->beginTransaction();
        try {
            $savedOverrides = $rbac->saveStaffPermissionOverrides($tenantId, $staffId, $allowPermissionKeys, $denyPermissionKeys, $actorId, $notes);
            $payloadData = $this->formatStaffPermissionOverridePayload($rbac, $tenantId, $staffId);

            $rbac->audit($tenantId, $actorId, 'staff.permission_overrides.updated', 'staff', (string) $staffId, [
                'previous_allow_permission_keys' => $beforeOverrides['allow_permission_keys'] ?? [],
                'previous_deny_permission_keys' => $beforeOverrides['deny_permission_keys'] ?? [],
                'allow_permission_keys' => $savedOverrides['allow_permission_keys'] ?? [],
                'deny_permission_keys' => $savedOverrides['deny_permission_keys'] ?? [],
                'notes' => $notes,
            ]);

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->jsonError('Failed to update staff permission overrides', 500);
        }

        $currentSessionImpacted = $this->markSessionRbacRevisionIfImpacted((int) ($staff['user_id'] ?? 0));
        $sessionRbacState = $currentSessionImpacted ? $this->buildStatePayload($rbac, $access, true) : null;

        $this->jsonResponse([
            'ok' => true,
            'current_session_impacted' => $currentSessionImpacted,
            'session_rbac_state' => $sessionRbacState,
        ] + $payloadData);
    }

    public function removeRole() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $staffId = (int) ($payload['staff_id'] ?? 0);
        $roleId = (string) ($payload['role_id'] ?? '');
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        if ($staffId <= 0 || $roleId === '' || $tenantId <= 0) {
            $this->jsonError('staff_id and role_id are required', 422);
        }

        $db = Database::getConnection();

        $staffCheck = $db->prepare('SELECT id, user_id FROM employees WHERE id = :staff_id AND tenant_id = :tenant_id LIMIT 1');
        $staffCheck->execute([':staff_id' => $staffId, ':tenant_id' => $tenantId]);
        $staff = $staffCheck->fetch();
        if (!$staff) {
            $this->jsonError('Staff not found in tenant', 404);
        }
        $staffUserId = (int) ($staff['user_id'] ?? 0);

        $roleCheck = $db->prepare('SELECT id FROM rbac_roles WHERE id = :role_id AND tenant_id = :tenant_id LIMIT 1');
        $roleCheck->execute([':role_id' => $roleId, ':tenant_id' => $tenantId]);
        if (!$roleCheck->fetch()) {
            $this->jsonError('Role not found in tenant', 404);
        }

        $stmt = $db->prepare('DELETE FROM rbac_user_roles WHERE staff_id = :staff_id AND role_id = :role_id AND tenant_id = :tenant_id');
        $stmt->execute([
            ':staff_id' => $staffId,
            ':role_id' => $roleId,
            ':tenant_id' => $tenantId,
        ]);

        if ($stmt->rowCount() === 0) {
            $this->jsonError('Role is not currently assigned to this staff member', 409);
        }

        $effectiveRoles = $rbac->getStaffEffectiveRoles($tenantId, $staffId);
        $currentSessionImpacted = $this->markSessionRbacRevisionIfImpacted($staffUserId);
        $effectivePermissions = $rbac->getEffectivePermissionsForStaffId($tenantId, $staffId);
        $sessionRbacState = $currentSessionImpacted ? $this->buildStatePayload($rbac, $access, true) : null;

        $rbac->audit($tenantId, $actorId, 'user_role.removed', 'staff', (string) $staffId, [
            'role_id' => $roleId,
        ]);

        $this->jsonResponse([
            'ok' => true,
            'staff_id' => $staffId,
            'affected_user_id' => $staffUserId,
            'current_session_impacted' => $currentSessionImpacted,
            'session_rbac_state' => $sessionRbacState,
            'effective_permissions' => $effectivePermissions,
        ] + $this->formatEffectiveRolePayload($effectiveRoles));
    }

    public function deleteStaff() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();

        $staffId = (int) ($payload['staff_id'] ?? 0);
        $adminPassword = (string) ($payload['admin_password'] ?? '');
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        if ($staffId <= 0 || $tenantId <= 0) {
            $this->jsonError('staff_id is required', 422);
        }

        if ($adminPassword === '') {
            $this->jsonError('Admin password is required', 422);
        }

        $db = Database::getConnection();

        $actorStmt = $db->prepare('SELECT id, password FROM users WHERE id = :user_id LIMIT 1');
        $actorStmt->execute([':user_id' => $actorId]);
        $actor = $actorStmt->fetch();
        if (!$actor || empty($actor['password']) || !password_verify($adminPassword, (string) $actor['password'])) {
            $this->jsonError('Invalid admin password', 403);
        }

        $targetStmt = $db->prepare('SELECT e.id AS staff_id, e.user_id, CONCAT(e.first_name, " ", e.last_name) AS full_name FROM employees e WHERE e.id = :staff_id AND e.tenant_id = :tenant_id LIMIT 1');
        $targetStmt->execute([
            ':staff_id' => $staffId,
            ':tenant_id' => $tenantId,
        ]);
        $target = $targetStmt->fetch();
        if (!$target) {
            $this->jsonError('Staff not found in tenant', 404);
        }

        $targetUserId = (int) ($target['user_id'] ?? 0);
        if ($targetUserId === $actorId) {
            $this->jsonError('You cannot delete your own staff account', 422);
        }

        $db->beginTransaction();
        try {
            $deleteRolesStmt = $db->prepare('DELETE FROM rbac_user_roles WHERE staff_id = :staff_id AND tenant_id = :tenant_id');
            $deleteRolesStmt->execute([
                ':staff_id' => $staffId,
                ':tenant_id' => $tenantId,
            ]);

            $deleteEmployeeStmt = $db->prepare('DELETE FROM employees WHERE id = :staff_id AND tenant_id = :tenant_id');
            $deleteEmployeeStmt->execute([
                ':staff_id' => $staffId,
                ':tenant_id' => $tenantId,
            ]);

            $deleteUserStmt = $db->prepare('DELETE FROM users WHERE id = :user_id AND tenant_id = :tenant_id');
            $deleteUserStmt->execute([
                ':user_id' => $targetUserId,
                ':tenant_id' => $tenantId,
            ]);

            $rbac->audit($tenantId, $actorId, 'staff.deleted', 'staff', (string) $staffId, [
                'user_id' => $targetUserId,
                'full_name' => trim((string) ($target['full_name'] ?? '')),
            ]);

            $db->commit();
        } catch (\PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if ((string) $e->getCode() === '23000') {
                $this->jsonError('Cannot delete this staff account because it is linked to existing records.', 409);
            }

            $this->jsonError('Failed to delete staff account', 500);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $this->jsonError('Failed to delete staff account', 500);
        }

        $this->jsonResponse([
            'ok' => true,
            'staff_id' => $staffId,
        ]);
    }

    public function jobTitles() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        if (!$this->isTenantOwnerLike($access)) {
            $this->jsonError('Forbidden', 403);
        }

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $titles = $rbac->getJobTitlesByTenant($tenantId);

        $this->jsonResponse(['items' => $titles]);
    }

    public function createJobTitle() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $title = trim((string) ($payload['title'] ?? ''));
        $description = trim((string) ($payload['description'] ?? ''));
        $roleIds = $this->normalizeRoleIds($payload['role_ids'] ?? []);
        $defaultRoleId = trim((string) ($payload['default_role_id'] ?? ''));
        if ($defaultRoleId !== '') {
            $roleIds[] = $defaultRoleId;
            $roleIds = array_values(array_unique($roleIds));
        }
        $tenantId = (int) ($access['tenant_id'] ?? 0);

        if ($title === '') {
            $this->jsonError('Job title is required', 422);
        }

        try {
            $result = $rbac->createJobTitle($tenantId, $title, $description, $roleIds);
            $rbac->audit($tenantId, (int) $_SESSION['user_id'], 'job_title.created', 'rbac_job_title', (string) $result['id'], [
                'title' => $title,
                'role_ids' => $result['role_ids'] ?? [],
            ]);
            $this->jsonResponse(['ok' => true, 'job_title' => $result]);
        } catch (\Throwable $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                $this->jsonError('A job title with that name already exists', 409);
            }
            $this->jsonError('Failed to create job title', 500);
        }
    }

    public function updateJobTitle() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $jobTitleId = (int) ($payload['job_title_id'] ?? 0);
        $title = trim((string) ($payload['title'] ?? ''));
        $description = trim((string) ($payload['description'] ?? ''));
        $roleIds = $this->normalizeRoleIds($payload['role_ids'] ?? []);
        $applyToExistingStaff = !empty($payload['apply_to_existing_staff']);
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        if ($jobTitleId <= 0 || $title === '') {
            $this->jsonError('job_title_id and title are required', 422);
        }

        try {
            $result = $rbac->updateJobTitle($tenantId, $jobTitleId, $title, $description, $roleIds);
            if (!$result) {
                $this->jsonError('Job title not found', 404);
            }

            $syncSummary = null;
            if ($applyToExistingStaff) {
                $syncSummary = $rbac->syncJobTitleRolesToStaff($tenantId, $jobTitleId, $actorId);
            }

            $rbac->audit($tenantId, $actorId, 'job_title.updated', 'rbac_job_title', (string) $jobTitleId, [
                'title' => $title,
                'role_ids' => $result['role_ids'] ?? [],
                'apply_to_existing_staff' => $applyToExistingStaff,
            ]);

            $this->jsonResponse([
                'ok' => true,
                'job_title' => $result,
                'sync' => $syncSummary,
            ]);
        } catch (\Throwable $e) {
            $this->jsonError('Failed to update job title', 500);
        }
    }

    public function syncJobTitle() {
        [$rbac, $access] = $this->getAccessContextOrFail();
        $this->requireSettingsManage($rbac);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonError('Method not allowed', 405);
        }

        $payload = $this->getJsonOrPostBody();
        $jobTitleId = (int) ($payload['job_title_id'] ?? 0);
        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $actorId = (int) $_SESSION['user_id'];

        if ($jobTitleId <= 0) {
            $this->jsonError('job_title_id is required', 422);
        }

        $jobTitle = $rbac->getJobTitleWithRoles($tenantId, $jobTitleId);
        if (!$jobTitle) {
            $this->jsonError('Job title not found', 404);
        }

        $syncSummary = $rbac->syncJobTitleRolesToStaff($tenantId, $jobTitleId, $actorId);
        $rbac->audit($tenantId, $actorId, 'job_title.synced', 'rbac_job_title', (string) $jobTitleId, $syncSummary);

        $this->jsonResponse([
            'ok' => true,
            'job_title' => $jobTitle,
            'sync' => $syncSummary,
        ]);
    }

    public function auditLog() {
        [$rbac, $access] = $this->getAccessContextOrFail();

        if (!$this->isTenantOwnerLike($access)) {
            $this->jsonError('Forbidden', 403);
        }

        $tenantId = (int) ($access['tenant_id'] ?? 0);
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 20)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));

        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT id, action, target_type, target_id, details, actor_id, created_at FROM rbac_audit_log WHERE tenant_id = :tenant_id ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':tenant_id', $tenantId, \PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['details'] = !empty($row['details']) ? json_decode((string) $row['details'], true) : null;
        }

        $countStmt = $db->prepare('SELECT COUNT(*) FROM rbac_audit_log WHERE tenant_id = :tenant_id');
        $countStmt->bindValue(':tenant_id', $tenantId, \PDO::PARAM_INT);
        $countStmt->execute();
        $total = (int) $countStmt->fetchColumn();

        $this->jsonResponse([
            'items' => $rows,
            'limit' => $limit,
            'offset' => $offset,
            'total' => $total,
        ]);
    }
}
