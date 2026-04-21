-- Migration: Per-shop service offers, home service support, job titles in RBAC
-- Date: 2026-04-06

-- ─── 1. Shop-specific service offerings ───
-- Each shop can offer different services at different prices
CREATE TABLE IF NOT EXISTS shop_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    service_id INT NOT NULL,
    custom_price DECIMAL(10,2) NULL COMMENT 'Shop-specific price override, NULL = use default from auto_services',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    supports_home_service TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Whether this shop offers this service as home service',
    home_service_fee DECIMAL(10,2) NULL DEFAULT 0.00 COMMENT 'Additional fee for home service',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES auto_services(id) ON DELETE CASCADE,
    UNIQUE KEY uq_shop_service (shop_id, service_id),
    INDEX idx_shop_available (shop_id, is_available),
    INDEX idx_home_service (supports_home_service)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 2. Add home service fields to bookings ───
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS service_location VARCHAR(20) DEFAULT 'in_shop' COMMENT 'in_shop or home_service',
    ADD COLUMN IF NOT EXISTS home_address TEXT NULL COMMENT 'Customer address for home service',
    ADD COLUMN IF NOT EXISTS home_service_fee DECIMAL(10,2) DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS approved_by INT NULL COMMENT 'User who approved the booking',
    ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL COMMENT 'When the booking was approved';

-- ─── 3. Job titles reference table tied to RBAC ───
CREATE TABLE IF NOT EXISTS rbac_job_titles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tenant_id INT NOT NULL,
    title VARCHAR(120) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    default_role_id CHAR(36) NULL COMMENT 'Default RBAC role to assign when this job title is selected',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tenant_title (tenant_id, title),
    INDEX idx_tenant_active (tenant_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── 4. Add approval tracking to orders ───
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS approved_by INT NULL,
    ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS requires_approval TINYINT(1) DEFAULT 1;

-- ─── 5. Seed shop_services from existing auto_services for all active shops ───
-- This ensures every shop starts with all services available
INSERT IGNORE INTO shop_services (shop_id, service_id, is_available, supports_home_service)
SELECT s.id, a.id, 1, 0
FROM shops s
CROSS JOIN auto_services a
WHERE s.status = 'active' AND a.status IN ('active', 'available');

-- ─── 6. Seed default job titles ───
-- Uses tenant_id = 1 as the default tenant
INSERT IGNORE INTO rbac_job_titles (tenant_id, title, description, sort_order)
SELECT 1, t.title, t.description, t.sort_order
FROM (
    SELECT 'Service Advisor' AS title, 'Handles customer service requests and bookings' AS description, 10 AS sort_order
    UNION ALL SELECT 'Mechanic', 'Performs vehicle repairs and maintenance', 20
    UNION ALL SELECT 'Parts Specialist', 'Manages inventory and parts ordering', 30
    UNION ALL SELECT 'Shop Manager', 'Oversees daily shop operations', 40
    UNION ALL SELECT 'Cashier', 'Handles payments and invoicing', 50
    UNION ALL SELECT 'Procurement Officer', 'Manages supplier orders and purchasing', 60
    UNION ALL SELECT 'HR Coordinator', 'Handles employee records and scheduling', 70
    UNION ALL SELECT 'Accountant', 'Manages financial records and reporting', 80
) t
WHERE EXISTS (SELECT 1 FROM users LIMIT 1);
