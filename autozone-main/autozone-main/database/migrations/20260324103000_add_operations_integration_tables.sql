-- Add operations integration tables for CRM/HR/reporting/DSS lifecycle sync.

CREATE TABLE IF NOT EXISTS app_business_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    module VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id VARCHAR(64) NOT NULL,
    event_type VARCHAR(80) NOT NULL,
    status VARCHAR(50) NULL,
    customer_id INT NULL,
    shop_id INT NULL,
    actor_user_id INT NULL,
    payload_json LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_business_events_module_date (module, created_at),
    INDEX idx_business_events_entity (entity_type, entity_id),
    INDEX idx_business_events_status_date (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS hr_work_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id INT NOT NULL,
    work_type VARCHAR(50) NOT NULL,
    source_type VARCHAR(50) NOT NULL,
    source_id VARCHAR(64) NOT NULL,
    title VARCHAR(160) NOT NULL,
    details TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'queued',
    due_at DATETIME NULL,
    assigned_by INT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_work_source (source_type, source_id, work_type),
    INDEX idx_hr_work_employee_status (employee_id, status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
