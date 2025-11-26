-- Database: viagogo_ticket_sales
-- Created for online ticket sales platform

CREATE DATABASE IF NOT EXISTS viagogo_ticket_okky1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE viagogo_ticket_okky1;

-- Table: users (untuk pembeli tiket)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: admins (untuk admin panel)
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: events (event/pertunjukan)
CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    category VARCHAR(50),
    venue VARCHAR(200) NOT NULL,
    city VARCHAR(100) NOT NULL,
    event_date DATETIME NOT NULL,
    image VARCHAR(255),
    status ENUM('active', 'inactive', 'sold_out') DEFAULT 'active',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: tickets (tipe tiket untuk setiap event)
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    ticket_type VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    available_quantity INT NOT NULL DEFAULT 0,
    description TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: cart (keranjang belanja)
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    ticket_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    UNIQUE KEY unique_cart_item (user_id, ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: transactions (transaksi pembelian)
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    transaction_code VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('pending', 'paid', 'cancelled', 'completed') DEFAULT 'pending',
    payment_method VARCHAR(50),
    payment_details TEXT,
    payment_proof VARCHAR(255),
    cash_name VARCHAR(100),
    cash_phone VARCHAR(20),
    cash_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: transaction_items (detail item dalam transaksi)
CREATE TABLE IF NOT EXISTS transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    ticket_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table: payment_settings (pengaturan pembayaran dari admin)
CREATE TABLE IF NOT EXISTS payment_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payment_method VARCHAR(50) NOT NULL,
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

-- Insert default admin account
-- Username: admin, Password: admin123 (plain text)
INSERT INTO admins (username, email, password, full_name) VALUES
('admin', 'admin@viagogo.com', 'admin123', 'Administrator');

-- Insert sample data for testing
-- Username: user1, Password: user123 (plain text)
INSERT INTO users (username, email, password, full_name, phone) VALUES
('user1', 'user1@example.com', 'user123', 'User Test', '081234567890');

-- Insert sample events
INSERT INTO events (title, description, category, venue, city, event_date, status, created_by) VALUES
('Konser Musik Rock 2024', 'Konser musik rock terbesar tahun ini dengan berbagai band terkenal', 'Music', 'Gelora Bung Karno', 'Jakarta', '2024-12-25 19:00:00', 'active', 1),
('Konser Jazz Night', 'Malam jazz yang menawan dengan musisi jazz internasional', 'Music', 'Jakarta Convention Center', 'Jakarta', '2024-12-20 20:00:00', 'active', 1),
('Pertandingan Sepak Bola Final', 'Final liga sepak bola dengan tim terbaik', 'Sports', 'Stadion Utama', 'Bandung', '2024-12-30 15:00:00', 'active', 1);

-- Insert sample tickets
INSERT INTO tickets (event_id, ticket_type, price, quantity, available_quantity, description) VALUES
(1, 'VIP', 500000.00, 100, 100, 'Tiket VIP dengan akses backstage'),
(1, 'Regular', 250000.00, 500, 500, 'Tiket regular dengan tempat duduk standar'),
(1, 'Economy', 150000.00, 1000, 1000, 'Tiket ekonomi dengan tempat duduk belakang'),
(2, 'VIP', 400000.00, 50, 50, 'Tiket VIP dengan meet & greet'),
(2, 'Regular', 200000.00, 300, 300, 'Tiket regular'),
(3, 'VIP', 300000.00, 200, 200, 'Tiket VIP dengan akses premium'),
(3, 'Regular', 150000.00, 800, 800, 'Tiket regular');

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
