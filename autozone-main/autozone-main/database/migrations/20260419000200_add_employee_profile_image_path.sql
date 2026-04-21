-- Migration: add optional profile image path for staff accounts
-- Date: 2026-04-19

SET NAMES utf8mb4;

SET @employees_profile_image_exists = (
    SELECT COUNT(*)
    FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'employees'
      AND COLUMN_NAME = 'profile_image_path'
);

SET @sql_add_employees_profile_image = IF(
    @employees_profile_image_exists = 0,
    'ALTER TABLE employees ADD COLUMN profile_image_path VARCHAR(255) NULL AFTER last_name',
    'SELECT 1'
);

PREPARE stmt FROM @sql_add_employees_profile_image;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
