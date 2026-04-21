-- Adds receipt_url to payment_transactions

ALTER TABLE payment_transactions
    ADD COLUMN IF NOT EXISTS receipt_url TEXT NULL AFTER metadata_json;
