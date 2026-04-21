-- Seed and normalize the booking service catalog so the customer booking UI
-- always has usable services to display.

UPDATE auto_services
SET status = LOWER(status)
WHERE status <> LOWER(status);

UPDATE auto_services
SET duration_minutes = COALESCE(duration_minutes, estimated_duration, 60),
    estimated_duration = COALESCE(estimated_duration, duration_minutes, 60)
WHERE duration_minutes IS NULL OR estimated_duration IS NULL;

INSERT INTO auto_services (service_type, description, price, status, duration_minutes, estimated_duration)
SELECT 'Preventive Maintenance', 'General preventive maintenance inspection and tune-up.', 1800.00, 'available', 90, 90
WHERE NOT EXISTS (
    SELECT 1 FROM auto_services WHERE service_type = 'Preventive Maintenance'
);

INSERT INTO auto_services (service_type, description, price, status, duration_minutes, estimated_duration)
SELECT 'Wheel Alignment', 'Four-wheel alignment and steering correction.', 1200.00, 'available', 60, 60
WHERE NOT EXISTS (
    SELECT 1 FROM auto_services WHERE service_type = 'Wheel Alignment'
);

INSERT INTO auto_services (service_type, description, price, status, duration_minutes, estimated_duration)
SELECT 'Battery Health Check', 'Battery voltage, charging, and terminal inspection.', 350.00, 'available', 30, 30
WHERE NOT EXISTS (
    SELECT 1 FROM auto_services WHERE service_type = 'Battery Health Check'
);

INSERT INTO auto_services (service_type, description, price, status, duration_minutes, estimated_duration)
SELECT 'Aircon Cleaning', 'Cabin cooling inspection and evaporator cleaning.', 2500.00, 'available', 120, 120
WHERE NOT EXISTS (
    SELECT 1 FROM auto_services WHERE service_type = 'Aircon Cleaning'
);

INSERT INTO auto_services (service_type, description, price, status, duration_minutes, estimated_duration)
SELECT 'Engine Tune-Up', 'Spark plug, idle, and engine performance tuning.', 2200.00, 'available', 120, 120
WHERE NOT EXISTS (
    SELECT 1 FROM auto_services WHERE service_type = 'Engine Tune-Up'
);

INSERT INTO auto_services (service_type, description, price, status, duration_minutes, estimated_duration)
SELECT 'Tire Balancing', 'Wheel balancing for smoother and safer driving.', 600.00, 'available', 45, 45
WHERE NOT EXISTS (
    SELECT 1 FROM auto_services WHERE service_type = 'Tire Balancing'
);
