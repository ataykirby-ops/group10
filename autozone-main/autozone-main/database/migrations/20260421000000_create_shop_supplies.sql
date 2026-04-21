-- Migration: Create shop_supplies mapping table
CREATE TABLE IF NOT EXISTS shop_supplies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supply_id INT NOT NULL,
    shop_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_shop_supplies_supply FOREIGN KEY (supply_id) REFERENCES auto_supplies(id) ON DELETE CASCADE,
    CONSTRAINT fk_shop_supplies_shop FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE,
    UNIQUE KEY uq_shop_supply (supply_id, shop_id),
    INDEX idx_shop_id (shop_id),
    INDEX idx_supply_id (supply_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
