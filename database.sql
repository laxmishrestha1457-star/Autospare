-- Auto Spare Parts Database Schema
-- This file contains all the necessary SQL statements to create the database and tables

-- Create database
CREATE DATABASE IF NOT EXISTS auto_spare_parts;
USE auto_spare_parts;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'seller', 'customer') NOT NULL DEFAULT 'customer',
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(20),
    seller_license VARCHAR(255),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    postal_code VARCHAR(20),
    country VARCHAR(50) DEFAULT 'Nepal',
    is_active BOOLEAN DEFAULT TRUE,
    email_verified BOOLEAN DEFAULT FALSE,
    reset_token VARCHAR(255),
    reset_token_expiry DATETIME,
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT NOT NULL,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT NOT NULL DEFAULT 0,
    min_stock_alert INT DEFAULT 5,
    brand VARCHAR(100),
    model VARCHAR(100),
    year_from INT,
    year_to INT,
    compatibility TEXT,
    specifications JSON,
    images JSON,
    is_approved BOOLEAN DEFAULT FALSE,
    status ENUM('active', 'inactive', 'deleted') DEFAULT 'active',
    featured BOOLEAN DEFAULT FALSE,
    views_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_seller_id (seller_id),
    INDEX idx_category_id (category_id),
    INDEX idx_status (status),
    INDEX idx_is_approved (is_approved)
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    seller_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    shipping_fee DECIMAL(10,2) DEFAULT 0.00,
    tax_amount DECIMAL(10,2) DEFAULT 0.00,
    discount_amount DECIMAL(10,2) DEFAULT 0.00,
    final_amount DECIMAL(10,2) NOT NULL,
    shipping_address TEXT NOT NULL,
    shipping_city VARCHAR(50),
    shipping_state VARCHAR(50),
    shipping_postal_code VARCHAR(20),
    shipping_country VARCHAR(50) DEFAULT 'Nepal',
    shipping_method ENUM('standard', 'express', 'pickup') DEFAULT 'standard',
    payment_method ENUM('esewa', 'wallet', 'cod') DEFAULT 'esewa',
    payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
    order_status ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    tracking_number VARCHAR(100),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_customer_id (customer_id),
    INDEX idx_seller_id (seller_id),
    INDEX idx_order_status (order_status),
    INDEX idx_payment_status (payment_status),
    INDEX idx_created_at (created_at)
);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    product_price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    total_price DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_order_id (order_id),
    INDEX idx_product_id (product_id)
);

-- Wallets table
CREATE TABLE IF NOT EXISTS wallets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    balance DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Wallet transactions table
CREATE TABLE IF NOT EXISTS wallet_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    wallet_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    type ENUM('credit', 'debit') NOT NULL,
    description VARCHAR(255),
    reference_id INT,
    reference_type ENUM('order', 'refund', 'deposit', 'withdrawal') DEFAULT 'order',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wallet_id) REFERENCES wallets(id) ON DELETE CASCADE,
    INDEX idx_wallet_id (wallet_id),
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
);

-- Reviews table
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    customer_id INT NOT NULL,
    order_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    is_approved BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (product_id, customer_id, order_id),
    INDEX idx_product_id (product_id),
    INDEX idx_customer_id (customer_id),
    INDEX idx_rating (rating)
);

-- Messages table
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    subject VARCHAR(200),
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sender_id (sender_id),
    INDEX idx_receiver_id (receiver_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
);

-- Search history table (for recommendation system)
CREATE TABLE IF NOT EXISTS search_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    search_term VARCHAR(255) NOT NULL,
    category_id INT,
    results_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_search_term (search_term),
    INDEX idx_category_id (category_id),
    INDEX idx_created_at (created_at)
);

-- User preferences table (for recommendation system)
CREATE TABLE IF NOT EXISTS user_preferences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    preference_score DECIMAL(3,2) DEFAULT 0.00,
    interaction_count INT DEFAULT 0,
    last_interaction TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    UNIQUE KEY unique_preference (user_id, category_id),
    INDEX idx_user_id (user_id),
    INDEX idx_category_id (category_id),
    INDEX idx_preference_score (preference_score)
);

-- Product views table (for analytics)
CREATE TABLE IF NOT EXISTS product_views (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_product_id (product_id),
    INDEX idx_user_id (user_id),
    INDEX idx_viewed_at (viewed_at)
);

-- Wishlist table
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist_item (user_id, product_id),
    INDEX idx_user_id (user_id),
    INDEX idx_product_id (product_id)
);

-- Insert default admin user
INSERT INTO users (username, email, password, role, first_name, last_name, is_active, email_verified) 
VALUES ('admin', 'admin@autospareparts.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Admin', 'User', TRUE, TRUE)
ON DUPLICATE KEY UPDATE id=id;

-- Insert default categories
INSERT INTO categories (name, description, is_active) VALUES
('Engine Parts', 'Engine components including pistons, crankshafts, camshafts, valves, and engine blocks', TRUE),
('Transmission', 'Transmission parts including gears, clutches, driveshafts, and differentials', TRUE),
('Brake System', 'Brake components including brake pads, rotors, calipers, and brake lines', TRUE),
('Suspension', 'Suspension parts including shocks, struts, springs, and control arms', TRUE),
('Electrical', 'Electrical components including batteries, alternators, starters, and wiring', TRUE),
('Cooling System', 'Cooling system parts including radiators, water pumps, thermostats, and hoses', TRUE),
('Fuel System', 'Fuel system components including fuel pumps, injectors, filters, and tanks', TRUE),
('Exhaust System', 'Exhaust components including mufflers, catalytic converters, and exhaust pipes', TRUE),
('Body Parts', 'Body components including bumpers, fenders, doors, and mirrors', TRUE),
('Interior Parts', 'Interior components including seats, dashboards, steering wheels, and carpets', TRUE),
('Tires & Wheels', 'Tires, wheels, rims, and related accessories', TRUE),
('Accessories', 'Aftermarket accessories and performance parts', TRUE)
ON DUPLICATE KEY UPDATE id=id;

-- Create indexes for better performance
CREATE INDEX idx_products_name ON products(name);
CREATE INDEX idx_products_status_approved ON products(status, is_approved);
CREATE INDEX idx_orders_date_range ON orders(created_at, order_status);
CREATE INDEX idx_wallet_transactions_date ON wallet_transactions(created_at, type);
CREATE INDEX idx_search_history_recent ON search_history(user_id, created_at);
CREATE INDEX idx_user_preferences_score ON user_preferences(user_id, preference_score DESC);

-- Create views for common queries
CREATE VIEW product_summary AS
SELECT 
    p.id,
    p.name,
    p.price,
    p.stock_quantity,
    p.is_approved,
    p.status,
    p.views_count,
    c.name as category_name,
    u.first_name,
    u.last_name,
    p.created_at
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN users u ON p.seller_id = u.id
WHERE p.status != 'deleted';

CREATE VIEW order_summary AS
SELECT 
    o.id,
    o.order_number,
    o.total_amount,
    o.order_status,
    o.payment_status,
    o.created_at,
    c.first_name as customer_first_name,
    c.last_name as customer_last_name,
    s.first_name as seller_first_name,
    s.last_name as seller_last_name
FROM orders o
JOIN users c ON o.customer_id = c.id
JOIN users s ON o.seller_id = s.id;

CREATE VIEW wallet_summary AS
SELECT 
    w.id,
    w.balance,
    u.username,
    u.first_name,
    u.last_name,
    u.role,
    w.created_at
FROM wallets w
JOIN users u ON w.user_id = u.id;

-- Insert sample data for testing (optional)
-- Sample sellers
INSERT INTO users (username, email, password, role, first_name, last_name, phone, address, city, is_active, email_verified) VALUES
('seller1', 'seller1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller', 'John', 'Smith', '9841234567', '123 Main St', 'Kathmandu', TRUE, TRUE),
('seller2', 'seller2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'seller', 'Jane', 'Doe', '9841234568', '456 Oak Ave', 'Pokhara', TRUE, TRUE)
ON DUPLICATE KEY UPDATE id=id;

-- Sample customers
INSERT INTO users (username, email, password, role, first_name, last_name, phone, address, city, is_active, email_verified) VALUES
('customer1', 'customer1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Bob', 'Johnson', '9841234569', '789 Pine St', 'Lalitpur', TRUE, TRUE),
('customer2', 'customer2@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer', 'Alice', 'Brown', '9841234570', '321 Elm St', 'Bhaktapur', TRUE, TRUE)
ON DUPLICATE KEY UPDATE id=id;

-- Create wallets for all users
INSERT INTO wallets (user_id, balance)
SELECT id, 0.00 FROM users WHERE id NOT IN (SELECT user_id FROM wallets);

-- Sample products
INSERT INTO products (seller_id, category_id, name, description, price, stock_quantity, brand, model, is_approved, status) VALUES
(2, 1, 'High Performance Piston Set', 'Premium forged pistons for enhanced engine performance', 25000.00, 10, 'Performance Parts', 'PST-001', TRUE, 'active'),
(2, 2, 'Heavy Duty Clutch Kit', 'Complete clutch kit for heavy vehicles', 15000.00, 15, 'DuraClutch', 'CLT-002', TRUE, 'active'),
(3, 3, 'Ceramic Brake Pads', 'High-quality ceramic brake pads for better stopping power', 8000.00, 25, 'StopTech', 'BRK-003', TRUE, 'active'),
(3, 4, 'Adjustable Coilovers', 'Performance coilovers with adjustable damping', 45000.00, 5, 'SuspensionPro', 'SUS-004', TRUE, 'active'),
(2, 5, 'High Output Alternator', 'High-capacity alternator for electrical upgrades', 12000.00, 8, 'ElectroMax', 'ALT-005', TRUE, 'active')
ON DUPLICATE KEY UPDATE id=id;

-- Sample orders
INSERT INTO orders (order_number, customer_id, seller_id, total_amount, final_amount, shipping_address, shipping_city, order_status, payment_status) VALUES
('ORD-2024-001', 4, 2, 25000.00, 25500.00, '789 Pine St', 'Lalitpur', 'delivered', 'paid'),
('ORD-2024-002', 5, 3, 8000.00, 8200.00, '321 Elm St', 'Bhaktapur', 'shipped', 'paid'),
('ORD-2024-003', 4, 3, 45000.00, 46000.00, '789 Pine St', 'Lalitpur', 'pending', 'pending')
ON DUPLICATE KEY UPDATE id=id;

-- Sample order items
INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, total_price) VALUES
(1, 1, 'High Performance Piston Set', 25000.00, 1, 25000.00),
(2, 3, 'Ceramic Brake Pads', 8000.00, 1, 8000.00),
(3, 4, 'Adjustable Coilovers', 45000.00, 1, 45000.00)
ON DUPLICATE KEY UPDATE id=id;

-- Sample reviews
INSERT INTO reviews (product_id, customer_id, order_id, rating, comment, is_approved) VALUES
(1, 4, 1, 5, 'Excellent quality and performance!', TRUE),
(3, 5, 2, 4, 'Good brake pads, better stopping power', TRUE)
ON DUPLICATE KEY UPDATE id=id;

-- Sample search history
INSERT INTO search_history (user_id, search_term, category_id, results_count) VALUES
(4, 'piston', 1, 5),
(5, 'brake pads', 3, 8),
(4, 'coilovers', 4, 3)
ON DUPLICATE KEY UPDATE id=id;

-- Sample user preferences
INSERT INTO user_preferences (user_id, category_id, preference_score, interaction_count) VALUES
(4, 1, 0.8, 3),
(4, 4, 0.6, 2),
(5, 3, 0.9, 4)
ON DUPLICATE KEY UPDATE id=id;

-- Sample wishlist items
INSERT INTO wishlist (user_id, product_id) VALUES
(4, 2),
(5, 4)
ON DUPLICATE KEY UPDATE id=id;

-- Update product views count
UPDATE products SET views_count = FLOOR(RAND() * 100) + 1 WHERE id > 0;

-- Create stored procedures for common operations

DELIMITER //

-- Procedure to get product recommendations for a user
CREATE PROCEDURE GetProductRecommendations(IN user_id INT, IN limit_count INT)
BEGIN
    SELECT DISTINCT p.*, c.name as category_name, u.first_name, u.last_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    JOIN users u ON p.seller_id = u.id
    LEFT JOIN user_preferences up ON p.category_id = up.category_id AND up.user_id = user_id
    WHERE p.is_approved = 1 AND p.status = 'active'
    ORDER BY COALESCE(up.preference_score, 0) DESC, p.views_count DESC
    LIMIT limit_count;
END //

-- Procedure to get order statistics for dashboard
CREATE PROCEDURE GetOrderStats(IN user_id INT, IN user_role VARCHAR(20))
BEGIN
    IF user_role = 'admin' THEN
        SELECT 
            COUNT(*) as total_orders,
            SUM(final_amount) as total_revenue,
            COUNT(CASE WHEN order_status = 'pending' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN order_status = 'delivered' THEN 1 END) as delivered_orders
        FROM orders;
    ELSEIF user_role = 'seller' THEN
        SELECT 
            COUNT(*) as total_orders,
            SUM(final_amount) as total_revenue,
            COUNT(CASE WHEN order_status = 'pending' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN order_status = 'delivered' THEN 1 END) as delivered_orders
        FROM orders WHERE seller_id = user_id;
    ELSE
        SELECT 
            COUNT(*) as total_orders,
            SUM(final_amount) as total_spent,
            COUNT(CASE WHEN order_status = 'pending' THEN 1 END) as pending_orders,
            COUNT(CASE WHEN order_status = 'delivered' THEN 1 END) as delivered_orders
        FROM orders WHERE customer_id = user_id;
    END IF;
END //

-- Procedure to update user preferences based on interaction
CREATE PROCEDURE UpdateUserPreference(IN user_id INT, IN category_id INT, IN interaction_type VARCHAR(20))
BEGIN
    DECLARE current_score DECIMAL(3,2);
    DECLARE new_score DECIMAL(3,2);
    DECLARE interaction_weight DECIMAL(3,2);
    
    -- Set weight based on interaction type
    CASE interaction_type
        WHEN 'view' THEN SET interaction_weight = 0.1;
        WHEN 'search' THEN SET interaction_weight = 0.2;
        WHEN 'purchase' THEN SET interaction_weight = 0.5;
        WHEN 'review' THEN SET interaction_weight = 0.3;
        ELSE SET interaction_weight = 0.1;
    END CASE;
    
    -- Get current preference score
    SELECT COALESCE(preference_score, 0) INTO current_score
    FROM user_preferences 
    WHERE user_id = user_id AND category_id = category_id;
    
    -- Calculate new score (weighted average)
    SET new_score = (current_score + interaction_weight) / 2;
    
    -- Insert or update preference
    INSERT INTO user_preferences (user_id, category_id, preference_score, interaction_count)
    VALUES (user_id, category_id, new_score, 1)
    ON DUPLICATE KEY UPDATE 
        preference_score = new_score,
        interaction_count = interaction_count + 1,
        last_interaction = NOW();
END //

DELIMITER ;

-- Create triggers for automatic operations

-- Trigger to create wallet for new users
DELIMITER //
CREATE TRIGGER create_user_wallet
AFTER INSERT ON users
FOR EACH ROW
BEGIN
    INSERT INTO wallets (user_id, balance) VALUES (NEW.id, 0.00);
END //
DELIMITER ;

-- Trigger to update product views count
DELIMITER //
CREATE TRIGGER update_product_views
AFTER INSERT ON product_views
FOR EACH ROW
BEGIN
    UPDATE products SET views_count = views_count + 1 WHERE id = NEW.product_id;
END //
DELIMITER ;

-- Trigger to generate order number
DELIMITER //
CREATE TRIGGER generate_order_number
BEFORE INSERT ON orders
FOR EACH ROW
BEGIN
    IF NEW.order_number IS NULL OR NEW.order_number = '' THEN
        SET NEW.order_number = CONCAT('ORD-', YEAR(NOW()), '-', LPAD(NEW.id, 6, '0'));
    END IF;
END //
DELIMITER ;

-- Grant permissions (adjust as needed for your setup)
-- GRANT ALL PRIVILEGES ON auto_spare_parts.* TO 'your_username'@'localhost';
-- FLUSH PRIVILEGES;

-- Final verification queries
SELECT 'Database setup completed successfully!' as status;
SELECT COUNT(*) as total_users FROM users;
SELECT COUNT(*) as total_categories FROM categories;
SELECT COUNT(*) as total_products FROM products;
SELECT COUNT(*) as total_orders FROM orders;
SELECT COUNT(*) as total_wallets FROM wallets; 