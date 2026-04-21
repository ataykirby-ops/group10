-- Add lifecycle support for orders and bookings, plus customer-targeted notifications.

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ADD COLUMN IF NOT EXISTS approved_at TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS shipped_at TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS delivery_status VARCHAR(50) NULL,
    ADD INDEX IF NOT EXISTS idx_orders_status_date (status, order_date),
    ADD INDEX IF NOT EXISTS idx_orders_delivery_status (delivery_status);

ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS confirmed_at TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS completed_at TIMESTAMP NULL,
    ADD INDEX IF NOT EXISTS idx_bookings_status_date (status, booking_date);

ALTER TABLE app_notifications
    ADD COLUMN IF NOT EXISTS recipient_customer_id INT NULL AFTER recipient_user_id,
    ADD INDEX IF NOT EXISTS idx_notifications_customer (recipient_customer_id, is_read, id);

ALTER TABLE orders
    MODIFY COLUMN status VARCHAR(50) NOT NULL DEFAULT 'pending';

ALTER TABLE bookings
    MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'pending';
