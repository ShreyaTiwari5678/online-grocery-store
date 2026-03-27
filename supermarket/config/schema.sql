-- Supermart Database Schema
-- Database: supermart_db

CREATE DATABASE IF NOT EXISTS supermart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE supermart_db;

-- ------------------------------------------------
-- USERS (Customers)
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- ADMINS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- DELIVERY PARTNERS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS delivery_partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    vehicle VARCHAR(100),
    is_available TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- CATEGORIES
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    icon VARCHAR(20) DEFAULT '🛒',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- PRODUCTS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    mrp DECIMAL(10,2),
    image VARCHAR(255) DEFAULT 'images/default-product.png',
    stock INT DEFAULT 0,
    unit VARCHAR(50) DEFAULT '1 pc',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
);

-- ------------------------------------------------
-- ORDERS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) UNIQUE NOT NULL,
    user_id INT NOT NULL,
    delivery_partner_id INT DEFAULT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('cod','upi','card') DEFAULT 'cod',
    status ENUM('placed','accepted','picked','out_for_delivery','delivered','rejected') DEFAULT 'placed',
    delivery_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (delivery_partner_id) REFERENCES delivery_partners(id) ON DELETE SET NULL
);

-- ------------------------------------------------
-- ORDER ITEMS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ------------------------------------------------
-- PAYMENTS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    method ENUM('cod','upi','card') NOT NULL,
    status ENUM('pending','completed','failed') DEFAULT 'pending',
    transaction_ref VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ------------------------------------------------
-- OFFERS
-- ------------------------------------------------
CREATE TABLE IF NOT EXISTS offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    discount_percent INT DEFAULT 0,
    code VARCHAR(50),
    color VARCHAR(7) DEFAULT '#f7c948',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ------------------------------------------------
-- SEED DATA
-- ------------------------------------------------

-- Default Admin
-- IMPORTANT: After importing this SQL, visit http://localhost/supermarket/setup.php
-- to set the correct password hash for admin123. The hash below is a placeholder.
INSERT INTO admins (name, email, password) VALUES
('Super Admin', 'admin@supermart.com', 'SETUP_REQUIRED');

-- Categories
INSERT INTO categories (name, icon) VALUES
('Fruits & Vegetables', '🥦'),
('Dairy & Eggs', '🥛'),
('Snacks', '🍟'),
('Beverages', '🧃'),
('Ice Cream', '🍦'),
('Bakery', '🍞'),
('Personal Care', '🧴'),
('Cleaning', '🧹');

-- Products
INSERT INTO products (category_id, name, description, price, mrp, stock, unit) VALUES
(1, 'Fresh Tomatoes', 'Farm fresh red tomatoes', 30.00, 40.00, 100, '500g'),
(1, 'Baby Spinach', 'Tender baby spinach leaves', 45.00, 55.00, 80, '200g'),
(1, 'Bananas', 'Sweet ripe bananas', 35.00, 45.00, 150, '6 pcs'),
(1, 'Red Onions', 'Fresh red onions', 28.00, 35.00, 120, '500g'),
(2, 'Amul Full Cream Milk', 'Fresh full cream milk', 27.00, 27.00, 200, '500ml'),
(2, 'Paneer', 'Fresh cottage cheese', 75.00, 85.00, 60, '200g'),
(2, 'Curd', 'Fresh dahi', 32.00, 35.00, 90, '400g'),
(2, 'Eggs', 'Farm eggs', 80.00, 90.00, 100, '12 pcs'),
(3, 'Lay\'s Classic Salted', 'Classic potato chips', 20.00, 20.00, 150, '26g'),
(3, 'Kurkure Masala', 'Spicy puffed snack', 20.00, 20.00, 140, '90g'),
(3, 'Bingo Mad Angles', 'Triangular chips', 20.00, 20.00, 130, '90g'),
(4, 'Tropicana Orange', 'Fresh orange juice', 85.00, 99.00, 70, '1L'),
(4, 'Coca Cola', 'Ice cold cola', 40.00, 45.00, 200, '750ml'),
(4, 'Red Bull', 'Energy drink', 115.00, 125.00, 50, '250ml'),
(5, 'Kwality Walls Mango', 'Mango ice cream', 55.00, 65.00, 40, '500ml'),
(5, 'Mother Dairy Vanilla', 'Vanilla ice cream', 75.00, 85.00, 35, '750ml'),
(6, 'Harvest Gold Bread', 'Soft sliced bread', 42.00, 45.00, 80, '400g'),
(6, 'Britannia Cake', 'Chocolate cake rusk', 38.00, 42.00, 60, '250g'),
(7, 'Dove Soap', 'Moisturising beauty soap', 55.00, 65.00, 100, '3x75g'),
(7, 'Head & Shoulders Shampoo', 'Anti-dandruff shampoo', 175.00, 199.00, 60, '340ml'),
(8, 'Vim Dishwash Liquid', 'Grease cutting liquid', 85.00, 98.00, 80, '500ml'),
(8, 'Lizol Floor Cleaner', 'Floral floor cleaner', 130.00, 150.00, 50, '975ml');

-- Offers
INSERT INTO offers (title, description, discount_percent, code, color) VALUES
('50% OFF on Fruits!', 'Get 50% off on all fresh fruits and vegetables. Limited time offer.', 50, 'FRESH50', '#4caf50'),
('Free Delivery Today!', 'Enjoy free delivery on orders above ₹199. Use code below.', 0, 'FREEDEL', '#2196f3'),
('20% OFF Ice Creams', 'Cool down with 20% off on all ice cream products.', 20, 'COOL20', '#9c27b0'),
('Buy 2 Get 1 Free', 'Buy any 2 snacks and get 1 absolutely free!', 33, 'BUY2GET1', '#ff5722'),
('Weekend Special 30% OFF', 'Special weekend discount on dairy products.', 30, 'WEEKEND30', '#f44336');
