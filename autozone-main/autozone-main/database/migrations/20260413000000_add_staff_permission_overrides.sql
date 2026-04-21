-- Migration: Direct staff permission overrides for flexible RBAC
-- Date: 2026-04-13

CREATE TABLE IF NOT EXISTS rbac_user_permission_overrides (
    id CHAR(36) NOT NULL PRIMARY KEY,
    tenant_id INT NOT NULL,
    staff_id INT NOT NULL,
    permission_id CHAR(36) NOT NULL,
    `effect` ENUM('allow', 'deny') NOT NULL,
    assigned_by INT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rbac_user_permission_overrides_staff_permission (staff_id, permission_id),
    KEY idx_rbac_user_permission_overrides_tenant_staff (tenant_id, staff_id),
    KEY idx_rbac_user_permission_overrides_permission (permission_id),
    KEY idx_rbac_user_permission_overrides_assigned_by (assigned_by),
    CONSTRAINT fk_rbac_user_permission_overrides_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_rbac_user_permission_overrides_staff FOREIGN KEY (staff_id) REFERENCES employees(id) ON DELETE CASCADE,
    CONSTRAINT fk_rbac_user_permission_overrides_permission FOREIGN KEY (permission_id) REFERENCES rbac_permissions(id) ON DELETE CASCADE,
    CONSTRAINT fk_rbac_user_permission_overrides_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
