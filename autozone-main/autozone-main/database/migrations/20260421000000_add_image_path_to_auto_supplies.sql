-- Migration: add image_path to auto_supplies
-- Adds a nullable varchar column to store relative image paths for supply items

ALTER TABLE auto_supplies
    ADD COLUMN image_path VARCHAR(255) NULL AFTER supplier_id;

-- Optional: create an index if you plan to query by path
-- CREATE INDEX idx_auto_supplies_image_path ON auto_supplies(image_path);
