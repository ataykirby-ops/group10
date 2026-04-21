-- Versioned migration
-- Multi-tenant RBAC foundation for MySQL/PHP stack

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tenants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(100) NOT NULL UNIQUE,
  name VARCHAR(150) NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO tenants (slug, name)
SELECT 'default', 'Default Organization'
WHERE NOT EXISTS (SELECT 1 FROM tenants WHERE slug = 'default');

SET @default_tenant_id = (SELECT id FROM tenants WHERE slug = 'default' LIMIT 1);

SET @users_tenant_col_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'tenant_id'
);
SET @sql_users_tenant_col = IF(
  @users_tenant_col_exists = 0,
  'ALTER TABLE users ADD COLUMN tenant_id INT NULL AFTER id',
  'SELECT 1'
);
PREPARE stmt FROM @sql_users_tenant_col;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE users SET tenant_id = @default_tenant_id WHERE tenant_id IS NULL;

SET @users_tenant_idx_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'idx_users_tenant_id'
);
SET @sql_users_tenant_idx = IF(
  @users_tenant_idx_exists = 0,
  'ALTER TABLE users ADD INDEX idx_users_tenant_id (tenant_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_users_tenant_idx;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @users_tenant_fk_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND CONSTRAINT_NAME = 'fk_users_tenant'
);
SET @sql_users_tenant_fk = IF(
  @users_tenant_fk_exists = 0,
  'ALTER TABLE users ADD CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_users_tenant_fk;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE users MODIFY tenant_id INT NOT NULL;

CREATE TABLE IF NOT EXISTS employees (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  tenant_id INT NULL,
  first_name VARCHAR(100) NOT NULL DEFAULT 'Staff',
  last_name VARCHAR(100) NOT NULL DEFAULT 'Member',
  job_title VARCHAR(100) NULL,
  role VARCHAR(50) NOT NULL DEFAULT 'staff',
  status VARCHAR(20) NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_employees_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_employees_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET @employees_tenant_col_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND COLUMN_NAME = 'tenant_id'
);
SET @sql_employees_tenant_col = IF(
  @employees_tenant_col_exists = 0,
  'ALTER TABLE employees ADD COLUMN tenant_id INT NULL AFTER user_id',
  'SELECT 1'
);
PREPARE stmt FROM @sql_employees_tenant_col;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE employees e
JOIN users u ON u.id = e.user_id
SET e.tenant_id = u.tenant_id
WHERE e.tenant_id IS NULL;

UPDATE employees
SET tenant_id = @default_tenant_id
WHERE tenant_id IS NULL;

SET @employees_tenant_idx_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND INDEX_NAME = 'idx_employees_tenant_id'
);
SET @sql_employees_tenant_idx = IF(
  @employees_tenant_idx_exists = 0,
  'ALTER TABLE employees ADD INDEX idx_employees_tenant_id (tenant_id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_employees_tenant_idx;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @employees_tenant_fk_exists = (
  SELECT COUNT(*)
  FROM INFORMATION_SCHEMA.REFERENTIAL_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'employees' AND CONSTRAINT_NAME = 'fk_employees_tenant'
);
SET @sql_employees_tenant_fk = IF(
  @employees_tenant_fk_exists = 0,
  'ALTER TABLE employees ADD CONSTRAINT fk_employees_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id)',
  'SELECT 1'
);
PREPARE stmt FROM @sql_employees_tenant_fk;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

ALTER TABLE employees MODIFY tenant_id INT NOT NULL;

CREATE TABLE IF NOT EXISTS rbac_modules (
  id CHAR(36) NOT NULL PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  icon VARCHAR(80) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_rbac_modules_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_permissions (
  id CHAR(36) NOT NULL PRIMARY KEY,
  module_id CHAR(36) NOT NULL,
  action VARCHAR(30) NOT NULL,
  permission_key VARCHAR(191) NOT NULL UNIQUE,
  description VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rbac_permissions_module FOREIGN KEY (module_id) REFERENCES rbac_modules(id) ON DELETE CASCADE,
  INDEX idx_rbac_permissions_module_action (module_id, action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_roles (
  id CHAR(36) NOT NULL PRIMARY KEY,
  tenant_id INT NOT NULL,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rbac_roles_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  UNIQUE KEY uq_rbac_roles_tenant_name (tenant_id, name),
  INDEX idx_rbac_roles_tenant_system (tenant_id, is_system)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_role_permissions (
  role_id CHAR(36) NOT NULL,
  permission_id CHAR(36) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_rbac_role_permissions_role FOREIGN KEY (role_id) REFERENCES rbac_roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rbac_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES rbac_permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_user_roles (
  id CHAR(36) NOT NULL PRIMARY KEY,
  tenant_id INT NOT NULL,
  staff_id INT NOT NULL,
  role_id CHAR(36) NOT NULL,
  assigned_by INT NULL,
  assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  notes TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_rbac_user_roles_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_rbac_user_roles_staff FOREIGN KEY (staff_id) REFERENCES employees(id) ON DELETE CASCADE,
  CONSTRAINT fk_rbac_user_roles_role FOREIGN KEY (role_id) REFERENCES rbac_roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_rbac_user_roles_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
  UNIQUE KEY uq_rbac_user_roles_staff_role (staff_id, role_id),
  INDEX idx_rbac_user_roles_tenant_staff (tenant_id, staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_audit_log (
  id CHAR(36) NOT NULL PRIMARY KEY,
  tenant_id INT NOT NULL,
  actor_id INT NULL,
  action VARCHAR(80) NOT NULL,
  target_type VARCHAR(80) NOT NULL,
  target_id VARCHAR(120) NOT NULL,
  details JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rbac_audit_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
  CONSTRAINT fk_rbac_audit_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_rbac_audit_tenant_created (tenant_id, created_at),
  INDEX idx_rbac_audit_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_system_role_templates (
  name VARCHAR(120) NOT NULL PRIMARY KEY,
  is_wildcard TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rbac_system_role_template_permissions (
  template_name VARCHAR(120) NOT NULL,
  permission_key VARCHAR(191) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (template_name, permission_key),
  CONSTRAINT fk_rbac_template_permissions_template FOREIGN KEY (template_name) REFERENCES rbac_system_role_templates(name) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO rbac_modules (id, slug, name, icon, sort_order, is_active)
SELECT UUID(), t.slug, t.name, t.icon, t.sort_order, 1
FROM (
  SELECT 'dashboard' AS slug, 'Dashboard' AS name, 'fas fa-chart-line' AS icon, 10 AS sort_order
  UNION ALL SELECT 'products', 'Products', 'fas fa-box', 20
  UNION ALL SELECT 'inventory', 'Inventory', 'fas fa-boxes', 30
  UNION ALL SELECT 'services', 'Services', 'fas fa-tools', 40
  UNION ALL SELECT 'shops', 'Shops', 'fas fa-store', 50
  UNION ALL SELECT 'suppliers', 'Suppliers', 'fas fa-truck-loading', 60
  UNION ALL SELECT 'customers', 'Customers', 'fas fa-users', 70
  UNION ALL SELECT 'orders', 'Orders', 'fas fa-shopping-cart', 80
  UNION ALL SELECT 'service_history', 'Service History', 'fas fa-wrench', 90
  UNION ALL SELECT 'reports', 'Reports', 'fas fa-file-alt', 100
  UNION ALL SELECT 'procurement', 'Procurement', 'fas fa-file-invoice', 110
  UNION ALL SELECT 'accounting', 'Accounting', 'fas fa-calculator', 120
  UNION ALL SELECT 'hr', 'HR', 'fas fa-user-tie', 130
  UNION ALL SELECT 'crm', 'CRM', 'fas fa-handshake', 140
  UNION ALL SELECT 'settings', 'Settings', 'fas fa-cogs', 150
) t
WHERE NOT EXISTS (SELECT 1 FROM rbac_modules m WHERE m.slug = t.slug);

INSERT INTO rbac_permissions (id, module_id, action, permission_key, description)
SELECT UUID(), m.id, a.action, CONCAT(m.slug, '.', a.action), CONCAT('Allows ', a.action, ' on ', m.name)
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
) a
WHERE NOT EXISTS (
  SELECT 1 FROM rbac_permissions p WHERE p.permission_key = CONCAT(m.slug, '.', a.action)
);

INSERT INTO rbac_system_role_templates (name, is_wildcard, sort_order)
VALUES
  ('Owner', 1, 10),
  ('Manager', 0, 20),
  ('Editor', 0, 30),
  ('Viewer', 0, 40)
ON DUPLICATE KEY UPDATE
  is_wildcard = VALUES(is_wildcard),
  sort_order = VALUES(sort_order);

INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Manager', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key REGEXP '^(dashboard|products|inventory|services|orders|customers|reports|procurement|crm)\\.(view|create|update|search|export|print)$';

INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Editor', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key REGEXP '^(products|inventory|services|orders|customers|crm)\\.(view|create|update|search)$';

INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Editor', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key REGEXP '^(settings|reports|procurement|accounting|hr)\\.view$';

INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT 'Viewer', p.permission_key
FROM rbac_permissions p
WHERE p.permission_key LIKE '%.view';

-- withNavPermissions behavior: every *.view in templates gets *.nav automatically
INSERT IGNORE INTO rbac_system_role_template_permissions (template_name, permission_key)
SELECT tp.template_name, REPLACE(tp.permission_key, '.view', '.nav')
FROM rbac_system_role_template_permissions tp
WHERE tp.permission_key LIKE '%.view';

DROP TRIGGER IF EXISTS trg_rbac_seed_roles;
CREATE TRIGGER trg_rbac_seed_roles
AFTER INSERT ON tenants
FOR EACH ROW
INSERT INTO rbac_roles (id, tenant_id, name, description, is_system, created_at, updated_at)
SELECT UUID(), NEW.id, t.name, CONCAT('System role: ', t.name), 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_system_role_templates t;

DROP TRIGGER IF EXISTS trg_rbac_seed_role_permissions;
CREATE TRIGGER trg_rbac_seed_role_permissions
AFTER INSERT ON rbac_roles
FOR EACH ROW
INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT NEW.id, p.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_permissions p
JOIN rbac_system_role_templates st ON st.name = NEW.name
LEFT JOIN rbac_system_role_template_permissions sp
  ON sp.template_name = st.name AND sp.permission_key = p.permission_key
WHERE NEW.is_system = 1
  AND (st.is_wildcard = 1 OR sp.permission_key IS NOT NULL);

-- Prevent system role rename/toggle and deletion at DB level
DROP TRIGGER IF EXISTS trg_rbac_roles_lock_system_update;
CREATE TRIGGER trg_rbac_roles_lock_system_update
BEFORE UPDATE ON rbac_roles
FOR EACH ROW
SET
  NEW.name = IF(OLD.is_system = 1, OLD.name, NEW.name),
  NEW.is_system = IF(OLD.is_system = 1, OLD.is_system, NEW.is_system);

DROP TRIGGER IF EXISTS trg_rbac_roles_lock_system_delete;
CREATE TRIGGER trg_rbac_roles_lock_system_delete
BEFORE DELETE ON rbac_roles
FOR EACH ROW
SET @rbac_system_delete_guard = IF(OLD.is_system = 1, (1 / 0), 1);

-- Backfill system roles for already-existing tenants
INSERT INTO rbac_roles (id, tenant_id, name, description, is_system, created_at, updated_at)
SELECT UUID(), t.id, s.name, CONCAT('System role: ', s.name), 1, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM tenants t
CROSS JOIN rbac_system_role_templates s
WHERE NOT EXISTS (
  SELECT 1
  FROM rbac_roles r
  WHERE r.tenant_id = t.id AND r.name = s.name
);

-- Backfill role-permission links for all existing system roles
INSERT IGNORE INTO rbac_role_permissions (role_id, permission_id, created_at, updated_at)
SELECT r.id, p.id, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
FROM rbac_roles r
JOIN rbac_system_role_templates st ON st.name = r.name
JOIN rbac_permissions p
LEFT JOIN rbac_system_role_template_permissions sp
  ON sp.template_name = st.name AND sp.permission_key = p.permission_key
WHERE r.is_system = 1
  AND (st.is_wildcard = 1 OR sp.permission_key IS NOT NULL);

-- Assign existing employees to a matching system role in their tenant
INSERT INTO rbac_user_roles (id, tenant_id, staff_id, role_id, assigned_by, assigned_at, notes, updated_at)
SELECT
  UUID(),
  e.tenant_id,
  e.id,
  r.id,
  e.user_id,
  CURRENT_TIMESTAMP,
  'Auto-assigned from legacy role migration',
  CURRENT_TIMESTAMP
FROM employees e
JOIN rbac_roles r
  ON r.tenant_id = e.tenant_id
 AND r.name = CASE
   WHEN LOWER(COALESCE(e.role, '')) IN ('owner', 'admin') THEN 'Owner'
   WHEN LOWER(COALESCE(e.role, '')) = 'manager' THEN 'Manager'
   WHEN LOWER(COALESCE(e.role, '')) IN ('staff', 'editor') THEN 'Editor'
   ELSE 'Viewer'
 END
WHERE NOT EXISTS (
  SELECT 1 FROM rbac_user_roles ur
  WHERE ur.staff_id = e.id AND ur.role_id = r.id
);

DROP FUNCTION IF EXISTS rbac_has_permission;
CREATE FUNCTION rbac_has_permission(p_staff_id INT, p_permission_key VARCHAR(191))
RETURNS TINYINT(1)
SQL SECURITY DEFINER
READS SQL DATA
RETURN EXISTS (
  SELECT 1
  FROM rbac_user_roles ur
  JOIN employees e ON e.id = ur.staff_id
  JOIN rbac_roles r ON r.id = ur.role_id AND r.tenant_id = e.tenant_id
  JOIN rbac_role_permissions rp ON rp.role_id = r.id
  JOIN rbac_permissions p ON p.id = rp.permission_id
  WHERE ur.staff_id = p_staff_id
    AND p.permission_key = p_permission_key
);

DROP FUNCTION IF EXISTS rbac_user_has_roles;
CREATE FUNCTION rbac_user_has_roles(p_staff_id INT)
RETURNS TINYINT(1)
SQL SECURITY DEFINER
READS SQL DATA
RETURN EXISTS (
  SELECT 1
  FROM rbac_user_roles ur
  WHERE ur.staff_id = p_staff_id
);

DROP PROCEDURE IF EXISTS rbac_get_user_permissions;
CREATE PROCEDURE rbac_get_user_permissions(IN p_staff_id INT)
SQL SECURITY DEFINER
SELECT DISTINCT p.permission_key
FROM rbac_user_roles ur
JOIN rbac_roles r ON r.id = ur.role_id
JOIN rbac_role_permissions rp ON rp.role_id = r.id
JOIN rbac_permissions p ON p.id = rp.permission_id
WHERE ur.staff_id = p_staff_id
ORDER BY p.permission_key;

CREATE OR REPLACE VIEW v_rbac_role_permissions AS
SELECT
  r.tenant_id,
  r.id AS role_id,
  r.name AS role_name,
  r.is_system,
  p.id AS permission_id,
  p.permission_key,
  p.action,
  m.slug AS module_slug,
  m.name AS module_name,
  m.sort_order
FROM rbac_roles r
JOIN rbac_role_permissions rp ON rp.role_id = r.id
JOIN rbac_permissions p ON p.id = rp.permission_id
JOIN rbac_modules m ON m.id = p.module_id;
