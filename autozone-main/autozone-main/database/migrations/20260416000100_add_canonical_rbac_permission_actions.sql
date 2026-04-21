-- Versioned migration
-- Add canonical RBAC actions (view/manage/approve) and map legacy action assignments.

SET NAMES utf8mb4;

-- Ensure canonical permission rows exist for every module.
INSERT INTO rbac_permissions (id, module_id, action, permission_key, description)
SELECT UUID(), m.id, 'view', CONCAT(m.slug, '.view'), CONCAT('Allows view on ', m.name)
FROM rbac_modules m
WHERE NOT EXISTS (
    SELECT 1
    FROM rbac_permissions p
    WHERE p.permission_key = CONCAT(m.slug, '.view')
);

INSERT INTO rbac_permissions (id, module_id, action, permission_key, description)
SELECT UUID(), m.id, 'manage', CONCAT(m.slug, '.manage'), CONCAT('Allows manage on ', m.name)
FROM rbac_modules m
WHERE NOT EXISTS (
    SELECT 1
    FROM rbac_permissions p
    WHERE p.permission_key = CONCAT(m.slug, '.manage')
);

INSERT INTO rbac_permissions (id, module_id, action, permission_key, description)
SELECT UUID(), m.id, 'approve', CONCAT(m.slug, '.approve'), CONCAT('Allows approve on ', m.name)
FROM rbac_modules m
WHERE NOT EXISTS (
    SELECT 1
    FROM rbac_permissions p
    WHERE p.permission_key = CONCAT(m.slug, '.approve')
);

-- Normalize system role templates to canonical keys.
INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT mapped.template_name, mapped.permission_key
FROM (
    SELECT
        tp.template_name,
        CONCAT(
            SUBSTRING_INDEX(tp.permission_key, '.', 1),
            '.',
            CASE
                WHEN SUBSTRING_INDEX(tp.permission_key, '.', -1) IN ('nav', 'view', 'search', 'export', 'print') THEN 'view'
                WHEN SUBSTRING_INDEX(tp.permission_key, '.', -1) IN ('create', 'update', 'delete', 'manage') THEN 'manage'
                WHEN SUBSTRING_INDEX(tp.permission_key, '.', -1) = 'approve' THEN 'approve'
                ELSE NULL
            END
        ) AS permission_key
    FROM rbac_system_role_template_permissions tp
    WHERE tp.permission_key LIKE '%.%'
) mapped
JOIN rbac_permissions p ON p.permission_key = mapped.permission_key
WHERE mapped.permission_key IS NOT NULL;

-- Enforce canonical invariants at template level: manage/approve imply view.
INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT
    tp.template_name,
    CONCAT(SUBSTRING_INDEX(tp.permission_key, '.', 1), '.view') AS implied_view_key
FROM rbac_system_role_template_permissions tp
WHERE SUBSTRING_INDEX(tp.permission_key, '.', -1) IN ('manage', 'approve');

-- Backfill role-permission assignments to canonical keys.
INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT
    rp.role_id,
    canonical.id,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
FROM rbac_role_permissions rp
JOIN rbac_permissions source ON source.id = rp.permission_id
JOIN rbac_permissions canonical
    ON canonical.permission_key = CONCAT(
        SUBSTRING_INDEX(source.permission_key, '.', 1),
        '.',
        CASE
            WHEN SUBSTRING_INDEX(source.permission_key, '.', -1) IN ('nav', 'view', 'search', 'export', 'print') THEN 'view'
            WHEN SUBSTRING_INDEX(source.permission_key, '.', -1) IN ('create', 'update', 'delete', 'manage') THEN 'manage'
            WHEN SUBSTRING_INDEX(source.permission_key, '.', -1) = 'approve' THEN 'approve'
            ELSE ''
        END
    )
WHERE source.permission_key LIKE '%.%'
  AND SUBSTRING_INDEX(source.permission_key, '.', -1) IN ('nav', 'view', 'search', 'export', 'print', 'create', 'update', 'delete', 'manage', 'approve');

-- Enforce canonical invariants at role-permission level: manage/approve imply view.
INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT
    rp.role_id,
    implied_view.id,
    CURRENT_TIMESTAMP,
    CURRENT_TIMESTAMP
FROM rbac_role_permissions rp
JOIN rbac_permissions source ON source.id = rp.permission_id
JOIN rbac_permissions implied_view
    ON implied_view.permission_key = CONCAT(SUBSTRING_INDEX(source.permission_key, '.', 1), '.view')
WHERE SUBSTRING_INDEX(source.permission_key, '.', -1) IN ('manage', 'approve');
