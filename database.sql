CREATE DATABASE IF NOT EXISTS cosmetics_inventory;
USE cosmetics_inventory;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    brand VARCHAR(100) NOT NULL,
    category VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    cost DECIMAL(10,2) NOT NULL,
    quantity INT DEFAULT 0,
    sku VARCHAR(50) UNIQUE,
    description TEXT,
    expiry_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    quantity_sold INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    customer_name VARCHAR(255),
    payment_method VARCHAR(50),
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    quantity INT NOT NULL,
    movement_type ENUM('IN', 'OUT') NOT NULL,
    reason VARCHAR(255),
    movement_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insert sample data
INSERT INTO products (name, brand, category, price, cost, quantity, sku, description, expiry_date) VALUES
('Matte Lipstick - Red', 'Maybelline', 'Lipstick', 12.99, 6.50, 23, 'MAY-LIP-RED-001', 'Long-lasting matte lipstick in classic red', '2025-12-31'),
('Foundation - Light', 'L\'Oreal', 'Foundation', 18.99, 9.50, 8, 'LOR-FOU-LIG-001', 'Full coverage liquid foundation', '2025-06-30'),
('Mascara - Black', 'Revlon', 'Mascara', 14.99, 7.25, 29, 'REV-MAS-BLA-001', 'Volumizing mascara for dramatic lashes', '2025-09-15'),
('Eyeshadow Palette', 'Urban Decay', 'Eyeshadow', 54.99, 27.50, 6, 'URB-EYE-PAL-001', '12-shade neutral eyeshadow palette', '2026-03-20');

-- Insert sample sales (for testing reports)
INSERT INTO sales (product_id, quantity_sold, unit_price, total_amount, customer_name, payment_method) VALUES
(1, 2, 12.99, 25.98, 'Sarah Johnson', 'Credit Card'),
(3, 1, 14.99, 14.99, 'Emily Davis', 'Cash'),
(2, 1, 18.99, 18.99, 'Maria Garcia', 'Debit Card');