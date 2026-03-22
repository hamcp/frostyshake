CREATE DATABASE IF NOT EXISTS milkshake_db;
USE milkshake_db;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(15),
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admin table
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);

-- Categories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    icon VARCHAR(10)
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category_id INT,
    image_emoji VARCHAR(10) DEFAULT '🥤',
    color VARCHAR(20) DEFAULT '#ff6b9d',
    available TINYINT(1) DEFAULT 1,
    is_bestseller TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Orders table
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pending','confirmed','preparing','ready','delivered','cancelled') DEFAULT 'pending',
    payment_status ENUM('pending','paid','failed') DEFAULT 'pending',
    payment_id VARCHAR(100),
    razorpay_order_id VARCHAR(100),
    address TEXT,
    phone VARCHAR(15),
    whatsapp_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Order items
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT DEFAULT 1,
    price DECIMAL(10,2),
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Cart table
CREATE TABLE cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    product_id INT,
    quantity INT DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Insert Categories
INSERT INTO categories (name, icon) VALUES
('Classic Shakes', '🥛'),
('Fruit Shakes', '🍓'),
('Chocolate', '🍫'),
('Special', '⭐'),
('Oreo & Cookie', '🍪');

-- Insert 20 Products
INSERT INTO products (name, description, price, category_id, image_emoji, color, available, is_bestseller) VALUES
('Vanilla Dream', 'Creamy pure vanilla milkshake with fresh milk', 80.00, 1, '🥛', '#f5e6c8', 1, 0),
('Classic Chocolate', 'Rich chocolate shake with cocoa powder', 90.00, 3, '🍫', '#6b3a2a', 1, 1),
('Strawberry Blast', 'Fresh strawberry shake with real fruit', 100.00, 2, '🍓', '#ff6b9d', 1, 1),
('Mango Magic', 'Thick Alphonso mango milkshake', 110.00, 2, '🥭', '#ffa500', 1, 1),
('Oreo Crunch', 'Oreo cookies blended with vanilla ice cream', 120.00, 5, '🍪', '#2d2d2d', 1, 1),
('Butterscotch Bliss', 'Sweet butterscotch flavored creamy shake', 95.00, 1, '🍮', '#d4a017', 1, 0),
('Banana Boost', 'Fresh banana shake with honey', 85.00, 2, '🍌', '#ffe135', 1, 0),
('Kitkat Shake', 'Kitkat chocolate wafer blended shake', 130.00, 5, '🍫', '#c0392b', 1, 0),
('Pineapple Punch', 'Tangy sweet pineapple milkshake', 95.00, 2, '🍍', '#f4d03f', 1, 0),
('Dark Choco Delight', 'Premium dark chocolate 70% cocoa shake', 140.00, 3, '🖤', '#1a1a1a', 1, 0),
('Rose Milk Shake', 'Traditional rose flavored cold shake', 80.00, 1, '🌹', '#ff9eb5', 1, 0),
('Dry Fruit Special', 'Almonds, cashews & pista blended shake', 160.00, 4, '✨', '#c8a96e', 1, 1),
('Choco Chip Cookie', 'Chocolate chip cookies blended with milk', 125.00, 5, '🍪', '#8b6914', 1, 0),
('Watermelon Chill', 'Fresh watermelon summer shake', 90.00, 2, '🍉', '#fc6c85', 1, 0),
('Chikoo Shake', 'Sapota/Chikoo flavored rich milkshake', 100.00, 1, '🟤', '#8b5e3c', 1, 0),
('Cold Coffee Shake', 'Strong cold coffee blended milkshake', 110.00, 4, '☕', '#4a2c2a', 1, 1),
('Coconut Cream', 'Fresh coconut milk shake with jaggery', 95.00, 4, '🥥', '#f0e6d3', 1, 0),
('Blueberry Burst', 'Imported blueberry creamy milkshake', 150.00, 2, '🫐', '#4a235a', 1, 0),
('Caramel Heaven', 'Caramel sauce swirled vanilla shake', 120.00, 4, '🍯', '#d4890a', 1, 0),
('Triple Chocolate', 'Dark, milk & white chocolate blended', 155.00, 3, '🍫', '#3d1c02', 1, 1);

-- Insert Default Admin (password: admin123)
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
