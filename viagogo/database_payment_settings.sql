-- Create payment settings table
CREATE TABLE IF NOT EXISTS payment_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_method VARCHAR(50) NOT NULL UNIQUE,
    ewallet_type VARCHAR(50),
    ewallet_number VARCHAR(50),
    bank_name VARCHAR(100),
    bank_number VARCHAR(50),
    bank_account_name VARCHAR(100),
    card_number VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default payment settings
INSERT INTO payment_settings (payment_method, ewallet_type, ewallet_number, is_active) VALUES
('E-Wallet', 'GoPay', '081234567890', TRUE),
('E-Wallet', 'DANA', '081234567891', TRUE),
('E-Wallet', 'OVO', '081234567892', TRUE);

INSERT INTO payment_settings (payment_method, bank_name, bank_number, bank_account_name, is_active) VALUES
('Bank Transfer', 'BCA', '1234567890', 'PT Viagogo Indonesia', TRUE),
('Bank Transfer', 'Mandiri', '9876543210', 'PT Viagogo Indonesia', TRUE),
('Bank Transfer', 'BNI', '1122334455', 'PT Viagogo Indonesia', TRUE);

INSERT INTO payment_settings (payment_method, card_number, is_active) VALUES
('Credit Card', '1234-5678-9012-3456', TRUE);

