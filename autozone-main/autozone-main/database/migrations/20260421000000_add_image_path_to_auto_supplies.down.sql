-- Rollback for 20260421000000_add_image_path_to_auto_supplies.sql

ALTER TABLE auto_supplies
    DROP COLUMN IF EXISTS image_path;
