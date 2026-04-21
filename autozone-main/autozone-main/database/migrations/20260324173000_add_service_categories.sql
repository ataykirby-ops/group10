-- Add a real category column for booking-service grouping.

ALTER TABLE auto_services
    ADD COLUMN IF NOT EXISTS category VARCHAR(100) NULL AFTER service_type;

UPDATE auto_services
SET category = CASE
    WHEN service_type IN ('Change Oil Package', 'Preventive Maintenance', 'Engine Tune-Up', 'Underchassis Check') THEN 'Maintenance'
    WHEN service_type IN ('Brake Cleaning') THEN 'Brake Service'
    WHEN service_type IN ('Wheel Alignment', 'Tire Rotation', 'Tire Balancing') THEN 'Tire Service'
    WHEN service_type IN ('Battery Health Check') THEN 'Electrical'
    WHEN service_type IN ('Aircon Cleaning') THEN 'Air Conditioning'
    ELSE COALESCE(NULLIF(category, ''), 'General Service')
END
WHERE category IS NULL OR category = '';

CREATE INDEX idx_auto_services_category ON auto_services (category);
