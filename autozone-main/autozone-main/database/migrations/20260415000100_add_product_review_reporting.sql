-- Versioned migration
-- Add product review reporting schema, moderation metadata, and product DSS rating cache

-- Extend reviews table for product scope and moderation metadata
ALTER TABLE reviews
    ADD COLUMN IF NOT EXISTS review_scope ENUM('shop','service','product') NOT NULL DEFAULT 'product' AFTER booking_id,
    ADD COLUMN IF NOT EXISTS supply_id INT NULL AFTER review_scope,
    ADD COLUMN IF NOT EXISTS order_item_id INT NULL AFTER order_id,
    ADD COLUMN IF NOT EXISTS sentiment_label ENUM('positive','neutral','negative') NULL AFTER review_text,
    ADD COLUMN IF NOT EXISTS report_count INT NOT NULL DEFAULT 0 AFTER sentiment_label,
    ADD COLUMN IF NOT EXISTS deleted_at DATETIME NULL AFTER report_count,
    ADD COLUMN IF NOT EXISTS deleted_by INT NULL AFTER deleted_at,
    ADD COLUMN IF NOT EXISTS moderation_note TEXT NULL AFTER deleted_by;

-- Backfill scope for existing records so existing shop/service reviews stay correctly classified.
UPDATE reviews
SET review_scope = CASE
    WHEN shop_id IS NOT NULL THEN 'shop'
    WHEN service_id IS NOT NULL OR booking_id IS NOT NULL THEN 'service'
    ELSE 'product'
END
WHERE review_scope IS NULL OR review_scope = '' OR review_scope NOT IN ('shop','service','product');

ALTER TABLE reviews
    ADD INDEX IF NOT EXISTS idx_reviews_supply_status_created (supply_id, status, created_at),
    ADD INDEX IF NOT EXISTS idx_reviews_customer_scope (customer_id, review_scope),
    ADD INDEX IF NOT EXISTS idx_reviews_order_item (order_item_id),
    ADD INDEX IF NOT EXISTS idx_reviews_order_supply (order_id, supply_id),
    ADD UNIQUE KEY IF NOT EXISTS uq_reviews_customer_order_item (customer_id, order_item_id);

-- Add foreign keys only if missing.
SET @fk_reviews_supply_exists = (
    SELECT COUNT(*)
    FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_supply'
);
SET @sql_fk_reviews_supply = IF(
    @fk_reviews_supply_exists = 0,
    'ALTER TABLE reviews ADD CONSTRAINT fk_reviews_supply FOREIGN KEY (supply_id) REFERENCES auto_supplies(id) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql_fk_reviews_supply;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_reviews_order_item_exists = (
    SELECT COUNT(*)
    FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_order_item'
);
SET @sql_fk_reviews_order_item = IF(
    @fk_reviews_order_item_exists = 0,
    'ALTER TABLE reviews ADD CONSTRAINT fk_reviews_order_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql_fk_reviews_order_item;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk_reviews_deleted_by_exists = (
    SELECT COUNT(*)
    FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'reviews'
      AND CONSTRAINT_NAME = 'fk_reviews_deleted_by'
);
SET @sql_fk_reviews_deleted_by = IF(
    @fk_reviews_deleted_by_exists = 0,
    'ALTER TABLE reviews ADD CONSTRAINT fk_reviews_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql_fk_reviews_deleted_by;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Create review reports for customer/staff abuse reporting and moderation lifecycle.
CREATE TABLE IF NOT EXISTS review_reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    reporter_type ENUM('customer','staff') NOT NULL DEFAULT 'customer',
    reporter_id INT NOT NULL,
    reason ENUM('inappropriate','abusive','fake','irrelevant','spam','other') NOT NULL,
    details TEXT NULL,
    status ENUM('open','under_review','valid','invalid','dismissed') NOT NULL DEFAULT 'open',
    resolved_by INT NULL,
    resolved_at DATETIME NULL,
    resolution_note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_reports_reporter (review_id, reporter_type, reporter_id),
    KEY idx_review_reports_status_created (status, created_at),
    KEY idx_review_reports_review (review_id),
    CONSTRAINT fk_review_reports_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
    CONSTRAINT fk_review_reports_resolved_by FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add denormalized product rating and DSS fields for fast listing/dashboard rendering.
ALTER TABLE auto_supplies
    ADD COLUMN IF NOT EXISTS avg_rating DECIMAL(3,2) NOT NULL DEFAULT 0.00 AFTER unit_price,
    ADD COLUMN IF NOT EXISTS total_reviews INT NOT NULL DEFAULT 0 AFTER avg_rating,
    ADD COLUMN IF NOT EXISTS dss_score DECIMAL(5,2) NOT NULL DEFAULT 0.00 AFTER total_reviews,
    ADD COLUMN IF NOT EXISTS dss_band VARCHAR(20) NOT NULL DEFAULT 'neutral' AFTER dss_score,
    ADD COLUMN IF NOT EXISTS low_rating_flag TINYINT(1) NOT NULL DEFAULT 0 AFTER dss_band,
    ADD INDEX IF NOT EXISTS idx_auto_supplies_dss (dss_score, low_rating_flag, status);

-- Optional transparent metrics table for DSS component auditing.
CREATE TABLE IF NOT EXISTS product_dss_metrics (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    supply_id INT NOT NULL,
    weighted_rating DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    sentiment_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    volume_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    trend_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    final_score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    score_band VARCHAR(20) NOT NULL DEFAULT 'neutral',
    computed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_dss_metrics_supply (supply_id),
    KEY idx_product_dss_metrics_score (final_score),
    CONSTRAINT fk_product_dss_metrics_supply FOREIGN KEY (supply_id) REFERENCES auto_supplies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
