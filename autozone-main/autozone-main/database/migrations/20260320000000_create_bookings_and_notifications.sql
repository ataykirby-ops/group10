-- Create tables that earlier scripts/services created ad-hoc but later
-- versioned migrations depend on.  Uses IF NOT EXISTS so it is safe to
-- run on databases where these already exist.

CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    shop_id INT NOT NULL,
    service_id INT,
    booking_date DATE NOT NULL,
    booking_time TIME NOT NULL,
    status VARCHAR(20) DEFAULT 'pending',
    estimated_cost DECIMAL(10, 2),
    notes TEXT,
    booking_id VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES auto_services(id) ON DELETE SET NULL,
    INDEX idx_customer_booking (customer_id, booking_date),
    INDEX idx_shop_booking (shop_id, booking_date),
    INDEX idx_status (status),
    INDEX idx_booking_id (booking_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    recipient_user_id INT NULL,
    recipient_customer_id INT NULL,
    recipient_tenant_id INT NULL,
    event_type VARCHAR(64) NOT NULL,
    title VARCHAR(150) NOT NULL,
    message VARCHAR(500) NOT NULL,
    entity_type VARCHAR(64) NULL,
    entity_id VARCHAR(64) NULL,
    payload_json LONGTEXT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME NULL,
    PRIMARY KEY (id),
    INDEX idx_notifications_recipient (recipient_user_id, is_read, id),
    INDEX idx_notifications_customer (recipient_customer_id, is_read, id),
    INDEX idx_notifications_tenant (recipient_tenant_id, is_read, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columns that the repeatable migration adds but later versioned migrations
-- reference.  ADD COLUMN IF NOT EXISTS keeps it safe on existing databases.
ALTER TABLE shops
    ADD COLUMN IF NOT EXISTS avg_service_price DECIMAL(10, 2) DEFAULT 0.00;

ALTER TABLE auto_services
    ADD COLUMN IF NOT EXISTS estimated_duration INT DEFAULT 60;
