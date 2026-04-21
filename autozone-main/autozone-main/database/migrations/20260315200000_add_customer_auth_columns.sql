-- Add authentication and profile columns to customers table
-- Required by the customer registration flow

ALTER TABLE customers
    ADD COLUMN IF NOT EXISTS password    VARCHAR(255) NULL    AFTER email,
    ADD COLUMN IF NOT EXISTS province    VARCHAR(100) NULL    AFTER city,
    ADD COLUMN IF NOT EXISTS vehicle_info TEXT         NULL    AFTER province;
