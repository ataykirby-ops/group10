-- Migration: Flexible RBAC role bundles for job titles and staff role provenance
-- Date: 2026-04-12

ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS job_title_id INT NULL AFTER job_title,
    ADD INDEX IF NOT EXISTS idx_employees_job_title_id (job_title_id);

ALTER TABLE rbac_user_roles
    ADD COLUMN IF NOT EXISTS assignment_source VARCHAR(20) NOT NULL DEFAULT 'manual' AFTER role_id,
    ADD COLUMN IF NOT EXISTS job_title_id INT NULL AFTER assignment_source,
    ADD INDEX IF NOT EXISTS idx_rbac_user_roles_source (tenant_id, staff_id, assignment_source),
    ADD INDEX IF NOT EXISTS idx_rbac_user_roles_job_title (job_title_id);

CREATE TABLE IF NOT EXISTS rbac_job_title_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    job_title_id INT NOT NULL,
    role_id CHAR(36) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rbac_job_title_roles_title_role (job_title_id, role_id),
    KEY idx_rbac_job_title_roles_tenant_title (tenant_id, job_title_id),
    KEY idx_rbac_job_title_roles_role (role_id),
    CONSTRAINT fk_rbac_job_title_roles_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    CONSTRAINT fk_rbac_job_title_roles_job_title FOREIGN KEY (job_title_id) REFERENCES rbac_job_titles(id) ON DELETE CASCADE,
    CONSTRAINT fk_rbac_job_title_roles_role FOREIGN KEY (role_id) REFERENCES rbac_roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO rbac_job_title_roles (tenant_id, job_title_id, role_id)
SELECT tenant_id, id, default_role_id
FROM rbac_job_titles
WHERE default_role_id IS NOT NULL
  AND default_role_id <> '';

UPDATE employees e
JOIN rbac_job_titles jt
  ON jt.tenant_id = e.tenant_id
 AND jt.title COLLATE utf8mb4_general_ci = e.job_title COLLATE utf8mb4_general_ci
SET e.job_title_id = jt.id
WHERE e.job_title_id IS NULL
  AND e.job_title IS NOT NULL
  AND e.job_title <> '';
