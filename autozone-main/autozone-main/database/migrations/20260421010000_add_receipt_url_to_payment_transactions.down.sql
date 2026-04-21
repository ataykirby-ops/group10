-- Rollback for receipt_url addition

ALTER TABLE payment_transactions
    DROP COLUMN IF EXISTS receipt_url;
