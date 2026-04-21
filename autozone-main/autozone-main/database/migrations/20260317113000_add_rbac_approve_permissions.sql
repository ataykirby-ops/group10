-- Versioned migration
-- Add explicit approve permissions to RBAC modules

INSERT INTO rbac_permissions (id, module_id, action, permission_key, description)
SELECT UUID(), m.id, 'approve', CONCAT(m.slug, '.approve'), CONCAT('Allows approve on ', m.name)
FROM rbac_modules m
WHERE NOT EXISTS (
  SELECT 1
  FROM rbac_permissions p
  WHERE p.permission_key = CONCAT(m.slug, '.approve')
);

INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Manager', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key REGEXP '^(inventory|orders|procurement|hr)\\.approve$';
