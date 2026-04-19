-- E-Commerce Platform Database Setup
-- Run this in phpMyAdmin to create the database and tables

CREATE DATABASE IF NOT EXISTS ecommerce_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ecommerce_db;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'deactivated') DEFAULT 'pending',
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin table (separate admin accounts)
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Products/Services table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) DEFAULT 'General',
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'completed', 'cancelled') DEFAULT 'pending',
    payment_proof VARCHAR(255) DEFAULT NULL,
    customer_name VARCHAR(100),
    customer_phone VARCHAR(20),
    customer_address TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Activity log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin account
-- Username: admin, Password: admin123
INSERT INTO admin (username, password, name, email) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@example.com');

-- Insert sample products
INSERT INTO products (name, description, price, image, category, status) VALUES
('Web Design Service', 'Professional responsive website design with modern UI/UX. Includes 5 pages, mobile optimization, and SEO setup.', 15000.00, 'assets/images/web-design.jpg', 'Services', 'active'),
('Logo Design', 'Custom logo design with 3 revisions. High-resolution files in PNG, JPG, and vector formats.', 5000.00, 'assets/images/logo-design.jpg', 'Services', 'active'),
('Social Media Management', 'Complete social media management for 30 days. Includes content creation, scheduling, and analytics.', 12000.00, 'assets/images/social-media.jpg', 'Services', 'active'),
('SEO Optimization', 'Search engine optimization to improve your website ranking. Keyword research, on-page SEO, and backlinks.', 20000.00, 'assets/images/seo.jpg', 'Services', 'active'),
('Mobile App Development', 'Native mobile app development for iOS and Android. Includes UI design, development, and app store submission.', 50000.00, 'assets/images/mobile-app.jpg', 'Services', 'active'),
('E-Commerce Setup', 'Complete e-commerce website setup with payment integration, product management, and order tracking.', 25000.00, 'assets/images/ecommerce.jpg', 'Services', 'active'),
('Content Writing', 'Professional content writing services. Blog posts, product descriptions, and website copy.', 3000.00, 'assets/images/content-writing.jpg', 'Services', 'active'),
('Graphic Design Package', 'Complete graphic design package including banners, flyers, brochures, and social media graphics.', 8000.00, 'assets/images/graphic-design.jpg', 'Services', 'active');

-- Insert sample users (for testing)
-- Password for all sample users: password
INSERT INTO users (name, email, phone, password, status, role) VALUES
('John Doe', 'john@example.com', '09171234567', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'approved', 'user'),
('Jane Smith', 'jane@example.com', '09189876543', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'approved', 'user'),
('Bob Wilson', 'bob@example.com', '09175551234', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pending', 'user'),
('Alice Brown', 'alice@example.com', '09176662345', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pending', 'user');

-- Insert sample orders
INSERT INTO orders (user_id, product_id, quantity, total_amount, status, customer_name, customer_phone, customer_address, notes) VALUES
(1, 1, 1, 15000.00, 'completed', 'John Doe', '09171234567', '123 Main St, Manila', 'Please include contact form'),
(1, 3, 1, 12000.00, 'paid', 'John Doe', '09171234567', '123 Main St, Manila', 'Start on Monday'),
(2, 2, 2, 10000.00, 'pending', 'Jane Smith', '09189876543', '456 Oak Ave, Quezon City', 'Rush order please'),
(2, 5, 1, 50000.00, 'pending', 'Jane Smith', '09189876543', '456 Oak Ave, Quezon City', 'Need both iOS and Android');
