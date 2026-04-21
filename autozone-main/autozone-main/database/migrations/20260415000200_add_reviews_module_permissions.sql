-- Versioned migration
-- Add reviews module permissions and map them to system role templates.

INSERT INTO rbac_modules (id, slug, name, icon, sort_order, is_active)
SELECT UUID(), 'reviews', 'Reviews', 'fas fa-star-half-alt', 160, 1
WHERE NOT EXISTS (
    SELECT 1 FROM rbac_modules WHERE slug = 'reviews'
);

INSERT INTO rbac_permissions (id, module_id, action, permission_key, description)
SELECT UUID(), m.id, a.action, CONCAT('reviews.', a.action), CONCAT('Allows ', a.action, ' on Reviews')
FROM rbac_modules m
CROSS JOIN (
    SELECT 'nav' AS action
    UNION ALL SELECT 'view'
    UNION ALL SELECT 'create'
    UNION ALL SELECT 'update'
    UNION ALL SELECT 'delete'
    UNION ALL SELECT 'search'
    UNION ALL SELECT 'export'
    UNION ALL SELECT 'print'
    UNION ALL SELECT 'approve'
) a
WHERE m.slug = 'reviews'
  AND NOT EXISTS (
      SELECT 1 FROM rbac_permissions p WHERE p.permission_key = CONCAT('reviews.', a.action)
  );

-- Viewer: read-only access.
INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Viewer', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key IN ('reviews.nav', 'reviews.view');

-- Editor: can review and manage content but cannot approve moderation outcomes.
INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Editor', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key IN ('reviews.nav', 'reviews.view', 'reviews.update', 'reviews.search');

-- Manager: includes approval/moderation rights.
INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Manager', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key IN ('reviews.nav', 'reviews.view', 'reviews.update', 'reviews.search', 'reviews.approve');

-- Backfill existing system roles with the newly mapped review permissions.
INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT r.id, p.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_roles r
JOIN rbac_system_role_template_permissions tp ON tp.template_name = r.name
JOIN rbac_permissions p ON p.permission_key = tp.permission_key
WHERE r.is_system = 1
  AND tp.permission_key LIKE 'reviews.%';

-- Owner is wildcard by design; ensure existing Owner roles explicitly receive reviews.* too.
INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT r.id, p.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_roles r
JOIN rbac_permissions p ON p.permission_key LIKE 'reviews.%'
WHERE r.is_system = 1
  AND r.name = 'Owner';
