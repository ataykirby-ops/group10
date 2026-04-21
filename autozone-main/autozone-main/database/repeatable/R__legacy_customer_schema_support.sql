-- Ensure legacy customer modules have required schema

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
);

ALTER TABLE shops
    ADD COLUMN IF NOT EXISTS avg_service_price DECIMAL(10, 2) DEFAULT 0.00;

ALTER TABLE auto_services
    ADD COLUMN IF NOT EXISTS estimated_duration INT DEFAULT 60;
