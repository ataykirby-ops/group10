<?php
namespace App\Services;

class PermissionKeyNormalizer {
    private const ACTION_ALIASES = [
        'view' => ['view', 'nav', 'search', 'export', 'print'],
        'manage' => ['manage', 'update', 'create', 'delete'],
        'approve' => ['approve'],
    ];

    private const ACTION_BY_ALIAS = [
        'view' => 'view',
        'nav' => 'view',
        'search' => 'view',
        'export' => 'view',
        'print' => 'view',
        'manage' => 'manage',
        'update' => 'manage',
        'create' => 'manage',
        'delete' => 'manage',
        'approve' => 'approve',
    ];

    public function normalizeKey(string $permissionKey): string {
        $permissionKey = strtolower(trim($permissionKey));
        if ($permissionKey === '') {
            return '';
        }

        if ($permissionKey === '*') {
            return '*';
        }

        $dotPosition = strrpos($permissionKey, '.');
        if ($dotPosition === false) {
            return $permissionKey;
        }

        $module = trim((string) substr($permissionKey, 0, $dotPosition));
        $action = trim((string) substr($permissionKey, $dotPosition + 1));
        if ($module === '' || $action === '') {
            return '';
        }

        $canonicalAction = self::ACTION_BY_ALIAS[$action] ?? $action;
        return $module . '.' . $canonicalAction;
    }

    public function normalizeKeys(array $permissionKeys): array {
        $normalized = [];
        foreach ($permissionKeys as $permissionKey) {
            $normalizedKey = $this->normalizeKey((string) $permissionKey);
            if ($normalizedKey === '') {
                continue;
            }
            $normalized[$normalizedKey] = true;
        }

        $keys = array_keys($normalized);
        sort($keys, SORT_STRING);

        return $keys;
    }

    public function expandInvariants(array $permissionKeys): array {
        $normalized = [];
        foreach ($this->normalizeKeys($permissionKeys) as $permissionKey) {
            $normalized[$permissionKey] = true;
            if ($permissionKey === '*') {
                continue;
            }

            $dotPosition = strrpos($permissionKey, '.');
            if ($dotPosition === false) {
                continue;
            }

            $module = (string) substr($permissionKey, 0, $dotPosition);
            $action = (string) substr($permissionKey, $dotPosition + 1);
            if (in_array($action, ['manage', 'approve'], true)) {
                $normalized[$module . '.view'] = true;
            }
        }

        $keys = array_keys($normalized);
        sort($keys, SORT_STRING);

        return $keys;
    }

    public function buildFallbackCandidates(string $canonicalPermissionKey): array {
        $canonicalPermissionKey = $this->normalizeKey($canonicalPermissionKey);
        if ($canonicalPermissionKey === '' || $canonicalPermissionKey === '*') {
            return $canonicalPermissionKey === '*' ? ['*'] : [];
        }

        $dotPosition = strrpos($canonicalPermissionKey, '.');
        if ($dotPosition === false) {
            return [$canonicalPermissionKey];
        }

        $module = (string) substr($canonicalPermissionKey, 0, $dotPosition);
        $action = (string) substr($canonicalPermissionKey, $dotPosition + 1);

        $aliases = self::ACTION_ALIASES[$action] ?? [$action];
        $candidates = [];
        foreach ($aliases as $alias) {
            $candidates[] = $module . '.' . $alias;
        }

        return array_values(array_unique($candidates));
    }
}
