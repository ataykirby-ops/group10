-- End-to-End System Integration Migration
-- Adds missing tables, columns, foreign keys, and indexes for full lifecycle support

-- 1. Add reviews table (referenced by routes but missing)
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    shop_id INT NULL,
    service_id INT NULL,
    order_id INT NULL,
    booking_id INT NULL,
    rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
    review_text TEXT NULL,
    status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_reviews_shop (shop_id),
    INDEX idx_reviews_status (status),
    INDEX idx_reviews_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Add booking_id to service_history for traceability
ALTER TABLE service_history
    ADD COLUMN IF NOT EXISTS booking_id INT NULL AFTER id,
    ADD COLUMN IF NOT EXISTS cost DECIMAL(10,2) NULL DEFAULT 0.00 AFTER notes,
    ADD COLUMN IF NOT EXISTS description TEXT NULL AFTER service_date,
    ADD INDEX IF NOT EXISTS idx_service_history_booking (booking_id);

-- 3. Add notes column to bookings if missing
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS notes TEXT NULL AFTER status;

-- 4. Add staff assignment columns for orders
ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS assigned_staff_id INT NULL AFTER created_by,
    ADD COLUMN IF NOT EXISTS payment_method VARCHAR(30) NULL DEFAULT 'cash' AFTER total_amount,
    ADD COLUMN IF NOT EXISTS payment_status VARCHAR(20) NULL DEFAULT 'pending' AFTER payment_method,
    ADD COLUMN IF NOT EXISTS delivery_address TEXT NULL AFTER delivery_date,
    ADD COLUMN IF NOT EXISTS cancelled_at DATETIME NULL AFTER shipped_at,
    ADD COLUMN IF NOT EXISTS cancel_reason TEXT NULL AFTER cancelled_at,
    ADD INDEX IF NOT EXISTS idx_orders_assigned_staff (assigned_staff_id);

-- 5. Add staff assignment to bookings
ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS assigned_staff_id INT NULL AFTER status,
    ADD COLUMN IF NOT EXISTS cancel_reason TEXT NULL AFTER notes,
    ADD INDEX IF NOT EXISTS idx_bookings_assigned_staff (assigned_staff_id);

-- 6. Create supply_usage table for tracking materials used per service
CREATE TABLE IF NOT EXISTS service_supply_usage (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_history_id INT NOT NULL,
    booking_id INT NULL,
    supply_id INT NOT NULL,
    quantity_used INT NOT NULL DEFAULT 1,
    unit_cost DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_cost DECIMAL(10,2) GENERATED ALWAYS AS (quantity_used * unit_cost) STORED,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_ssu_service_history FOREIGN KEY (service_history_id) REFERENCES service_history(id) ON DELETE CASCADE,
    CONSTRAINT fk_ssu_supply FOREIGN KEY (supply_id) REFERENCES auto_supplies(id),
    INDEX idx_ssu_booking (booking_id),
    INDEX idx_ssu_supply (supply_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Add customer activity tracking for CRM
ALTER TABLE crm_leads
    ADD COLUMN IF NOT EXISTS customer_id INT NULL AFTER id,
    ADD INDEX IF NOT EXISTS idx_crm_leads_customer (customer_id);

-- 8. Create system_health_log for monitoring
CREATE TABLE IF NOT EXISTS system_health_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    metric_name VARCHAR(100) NOT NULL,
    metric_value DECIMAL(15,4) NOT NULL DEFAULT 0,
    context_json LONGTEXT NULL,
    recorded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_health_metric_date (metric_name, recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Create activity_timeline for customer activity tracking
CREATE TABLE IF NOT EXISTS customer_activity_timeline (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    activity_type VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NULL,
    entity_id INT NULL,
    description VARCHAR(500) NOT NULL,
    metadata_json LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cat_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    INDEX idx_cat_customer_date (customer_id, created_at),
    INDEX idx_cat_type (activity_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Add shop ratings cache
ALTER TABLE shops
    ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) NULL DEFAULT 0.00 AFTER status,
    ADD COLUMN IF NOT EXISTS total_reviews INT NULL DEFAULT 0 AFTER avg_rating;
