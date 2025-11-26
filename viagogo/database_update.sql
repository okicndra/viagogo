-- Update transactions table to add payment details
ALTER TABLE transactions ADD COLUMN IF NOT EXISTS payment_details TEXT AFTER payment_method;
ALTER TABLE transactions ADD COLUMN IF NOT EXISTS cash_name VARCHAR(100) AFTER payment_details;
ALTER TABLE transactions ADD COLUMN IF NOT EXISTS cash_phone VARCHAR(20) AFTER cash_name;
ALTER TABLE transactions ADD COLUMN IF NOT EXISTS cash_address TEXT AFTER cash_phone;

