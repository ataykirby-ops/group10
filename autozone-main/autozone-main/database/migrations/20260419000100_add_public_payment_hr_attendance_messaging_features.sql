-- Versioned migration
-- Public browsing, payment orchestration, messaging, attendance, payroll, and employee profile expansion

SET NAMES utf8mb4;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS requires_online_payment TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_method,
    ADD COLUMN IF NOT EXISTS payment_due_at DATETIME NULL AFTER payment_status,
    ADD COLUMN IF NOT EXISTS payment_verified_at DATETIME NULL AFTER payment_due_at,
    ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(191) NULL AFTER payment_verified_at,
    ADD COLUMN IF NOT EXISTS payment_url TEXT NULL AFTER payment_reference,
    ADD COLUMN IF NOT EXISTS customer_cancelled_at DATETIME NULL AFTER cancelled_at,
    ADD COLUMN IF NOT EXISTS customer_cancel_reason TEXT NULL AFTER cancel_reason;

ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(50) NULL DEFAULT 'on_site' AFTER status,
    ADD COLUMN IF NOT EXISTS payment_status VARCHAR(30) NOT NULL DEFAULT 'pending' AFTER payment_method,
    ADD COLUMN IF NOT EXISTS requires_online_payment TINYINT(1) NOT NULL DEFAULT 0 AFTER payment_status,
    ADD COLUMN IF NOT EXISTS payment_due_at DATETIME NULL AFTER requires_online_payment,
    ADD COLUMN IF NOT EXISTS payment_verified_at DATETIME NULL AFTER payment_due_at,
    ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(191) NULL AFTER payment_verified_at,
    ADD COLUMN IF NOT EXISTS payment_url TEXT NULL AFTER payment_reference,
    ADD COLUMN IF NOT EXISTS contact_name VARCHAR(120) NULL AFTER home_address,
    ADD COLUMN IF NOT EXISTS contact_email VARCHAR(120) NULL AFTER contact_name,
    ADD COLUMN IF NOT EXISTS contact_phone VARCHAR(40) NULL AFTER contact_email;

ALTER TABLE auto_supplies
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(255) NULL AFTER sku;

ALTER TABLE auto_services
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(255) NULL AFTER description;

ALTER TABLE shops
    ADD COLUMN IF NOT EXISTS image_url VARCHAR(255) NULL AFTER email;

CREATE TABLE IF NOT EXISTS item_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    item_type ENUM('supply', 'service', 'shop') NOT NULL,
    item_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    image_name VARCHAR(255) DEFAULT NULL,
    mime_type VARCHAR(80) DEFAULT NULL,
    file_size_kb INT DEFAULT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    uploaded_by INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_item_images_lookup (item_type, item_id),
    KEY idx_item_images_primary (item_type, item_id, is_primary),
    KEY idx_item_images_uploaded_by (uploaded_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id INT DEFAULT NULL,
    order_id INT DEFAULT NULL,
    booking_id INT DEFAULT NULL,
    customer_id INT DEFAULT NULL,
    provider VARCHAR(50) NOT NULL DEFAULT 'paymongo',
    provider_reference VARCHAR(191) DEFAULT NULL,
    idempotency_key VARCHAR(120) DEFAULT NULL,
    currency VARCHAR(10) NOT NULL DEFAULT 'PHP',
    amount DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT NULL,
    checkout_url TEXT DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    failure_reason TEXT DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    metadata_json LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_transactions_reference (provider, provider_reference),
    UNIQUE KEY uq_payment_transactions_idempotency (provider, idempotency_key),
    KEY idx_payment_transactions_order (order_id),
    KEY idx_payment_transactions_booking (booking_id),
    KEY idx_payment_transactions_customer (customer_id),
    KEY idx_payment_transactions_status (status),
    KEY idx_payment_transactions_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payment_webhook_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    provider VARCHAR(50) NOT NULL DEFAULT 'paymongo',
    event_key VARCHAR(191) NOT NULL,
    event_type VARCHAR(120) DEFAULT NULL,
    signature VARCHAR(255) DEFAULT NULL,
    payload LONGTEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    processing_notes TEXT DEFAULT NULL,
    processed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payment_webhook_events_key (provider, event_key),
    KEY idx_payment_webhook_events_status (status),
    KEY idx_payment_webhook_events_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT NOT NULL,
    shop_id INT DEFAULT NULL,
    order_id INT DEFAULT NULL,
    booking_id INT DEFAULT NULL,
    subject VARCHAR(191) DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'open',
    last_message_at DATETIME DEFAULT NULL,
    created_by_type ENUM('customer', 'staff', 'system') NOT NULL DEFAULT 'customer',
    created_by_id INT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_conversations_customer (customer_id),
    KEY idx_conversations_shop (shop_id),
    KEY idx_conversations_order (order_id),
    KEY idx_conversations_booking (booking_id),
    KEY idx_conversations_status (status),
    KEY idx_conversations_last_message (last_message_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversation_messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id BIGINT UNSIGNED NOT NULL,
    sender_type ENUM('customer', 'staff', 'system') NOT NULL,
    sender_id INT DEFAULT NULL,
    body TEXT NOT NULL,
    attachment_path VARCHAR(255) DEFAULT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    read_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_conversation_messages_conversation (conversation_id),
    KEY idx_conversation_messages_sender (sender_type, sender_id),
    KEY idx_conversation_messages_read (is_read),
    CONSTRAINT fk_conversation_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE attendance_records
    ADD COLUMN IF NOT EXISTS check_in_photo_path VARCHAR(255) NULL AFTER check_in,
    ADD COLUMN IF NOT EXISTS check_out_photo_path VARCHAR(255) NULL AFTER check_out,
    ADD COLUMN IF NOT EXISTS check_in_lat DECIMAL(10,7) NULL AFTER check_in_photo_path,
    ADD COLUMN IF NOT EXISTS check_in_lng DECIMAL(10,7) NULL AFTER check_in_lat,
    ADD COLUMN IF NOT EXISTS check_out_lat DECIMAL(10,7) NULL AFTER check_out_photo_path,
    ADD COLUMN IF NOT EXISTS check_out_lng DECIMAL(10,7) NULL AFTER check_out_lat,
    ADD COLUMN IF NOT EXISTS check_in_distance_m DECIMAL(10,2) NULL AFTER check_in_lng,
    ADD COLUMN IF NOT EXISTS check_out_distance_m DECIMAL(10,2) NULL AFTER check_out_lng,
    ADD COLUMN IF NOT EXISTS check_in_status VARCHAR(30) NOT NULL DEFAULT 'on_time' AFTER check_in_distance_m,
    ADD COLUMN IF NOT EXISTS check_out_status VARCHAR(30) NOT NULL DEFAULT 'pending' AFTER check_in_status,
    ADD COLUMN IF NOT EXISTS grace_minutes INT NOT NULL DEFAULT 0 AFTER check_out_status,
    ADD COLUMN IF NOT EXISTS source VARCHAR(30) NOT NULL DEFAULT 'web' AFTER grace_minutes,
    ADD COLUMN IF NOT EXISTS device_info VARCHAR(255) NULL AFTER source,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

CREATE TABLE IF NOT EXISTS attendance_settings (
    id INT NOT NULL AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    shop_id INT DEFAULT NULL,
    center_lat DECIMAL(10,7) DEFAULT NULL,
    center_lng DECIMAL(10,7) DEFAULT NULL,
    radius_m DECIMAL(10,2) NOT NULL DEFAULT 300.00,
    grace_minutes INT NOT NULL DEFAULT 15,
    require_photo TINYINT(1) NOT NULL DEFAULT 1,
    require_location TINYINT(1) NOT NULL DEFAULT 1,
    check_in_start TIME NOT NULL DEFAULT '07:00:00',
    check_in_end TIME NOT NULL DEFAULT '10:00:00',
    check_out_start TIME NOT NULL DEFAULT '16:00:00',
    check_out_end TIME NOT NULL DEFAULT '22:00:00',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_settings_tenant_shop (tenant_id, shop_id),
    KEY idx_attendance_settings_tenant (tenant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payroll_periods (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id INT NOT NULL,
    period_code VARCHAR(40) NOT NULL,
    period_start DATE NOT NULL,
    period_end DATE NOT NULL,
    payroll_date DATE DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    notes TEXT DEFAULT NULL,
    created_by INT DEFAULT NULL,
    approved_by_hr INT DEFAULT NULL,
    approved_by_finance INT DEFAULT NULL,
    approved_at_hr DATETIME DEFAULT NULL,
    approved_at_finance DATETIME DEFAULT NULL,
    released_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payroll_periods_code (tenant_id, period_code),
    KEY idx_payroll_periods_status (status),
    KEY idx_payroll_periods_dates (period_start, period_end)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payroll_entries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payroll_period_id BIGINT UNSIGNED NOT NULL,
    employee_id INT NOT NULL,
    base_salary DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    days_present DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    overtime_hours DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    overtime_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    allowance_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    bonus_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_deductions DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    net_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    hr_note TEXT DEFAULT NULL,
    finance_note TEXT DEFAULT NULL,
    released_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payroll_entries_period_employee (payroll_period_id, employee_id),
    KEY idx_payroll_entries_employee (employee_id),
    KEY idx_payroll_entries_status (status),
    CONSTRAINT fk_payroll_entries_period FOREIGN KEY (payroll_period_id) REFERENCES payroll_periods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payroll_entry_deductions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payroll_entry_id BIGINT UNSIGNED NOT NULL,
    deduction_type VARCHAR(60) NOT NULL,
    deduction_label VARCHAR(120) NOT NULL,
    deduction_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payroll_entry_deductions_entry (payroll_entry_id),
    CONSTRAINT fk_payroll_entry_deductions_entry FOREIGN KEY (payroll_entry_id) REFERENCES payroll_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payroll_audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payroll_period_id BIGINT UNSIGNED DEFAULT NULL,
    payroll_entry_id BIGINT UNSIGNED DEFAULT NULL,
    actor_user_id INT DEFAULT NULL,
    action VARCHAR(80) NOT NULL,
    details_json LONGTEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payroll_audit_logs_period (payroll_period_id),
    KEY idx_payroll_audit_logs_entry (payroll_entry_id),
    KEY idx_payroll_audit_logs_actor (actor_user_id),
    KEY idx_payroll_audit_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS contact_number VARCHAR(40) NULL AFTER role,
    ADD COLUMN IF NOT EXISTS personal_email VARCHAR(120) NULL AFTER contact_number,
    ADD COLUMN IF NOT EXISTS emergency_contact_name VARCHAR(120) NULL AFTER personal_email,
    ADD COLUMN IF NOT EXISTS emergency_contact_number VARCHAR(40) NULL AFTER emergency_contact_name,
    ADD COLUMN IF NOT EXISTS address TEXT NULL AFTER emergency_contact_number,
    ADD COLUMN IF NOT EXISTS employment_type VARCHAR(40) NULL AFTER status,
    ADD COLUMN IF NOT EXISTS government_id_sss VARCHAR(40) NULL AFTER employment_type,
    ADD COLUMN IF NOT EXISTS government_id_philhealth VARCHAR(40) NULL AFTER government_id_sss,
    ADD COLUMN IF NOT EXISTS government_id_pagibig VARCHAR(40) NULL AFTER government_id_philhealth,
    ADD COLUMN IF NOT EXISTS tax_id_tin VARCHAR(40) NULL AFTER government_id_pagibig,
    ADD COLUMN IF NOT EXISTS base_salary DECIMAL(12,2) NULL AFTER tax_id_tin,
    ADD COLUMN IF NOT EXISTS hourly_rate DECIMAL(12,2) NULL AFTER base_salary,
    ADD COLUMN IF NOT EXISTS default_shift_start TIME NULL AFTER hourly_rate,
    ADD COLUMN IF NOT EXISTS default_shift_end TIME NULL AFTER default_shift_start,
    ADD COLUMN IF NOT EXISTS attendance_geofence_override_m DECIMAL(10,2) NULL AFTER default_shift_end;

INSERT INTO attendance_settings (
    tenant_id,
    shop_id,
    center_lat,
    center_lng,
    radius_m,
    grace_minutes,
    require_photo,
    require_location
)
SELECT t.id, NULL, NULL, NULL, 300.00, 15, 1, 1
FROM tenants t
WHERE NOT EXISTS (
    SELECT 1
    FROM attendance_settings a
    WHERE a.tenant_id = t.id
      AND a.shop_id IS NULL
);
