-- Создание базы данных
CREATE DATABASE IF NOT EXISTS techstore_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE techstore_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS guestbook;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(120) NOT NULL,
    photo VARCHAR(255) DEFAULT NULL,
    registration_date DATE NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    country VARCHAR(80),
    phone VARCHAR(40),
    website VARCHAR(120)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(160) NOT NULL,
    brand VARCHAR(40) NOT NULL,
    product_type VARCHAR(80) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    release_year YEAR NOT NULL,
    supplier_id INT NOT NULL,
    category_id INT NOT NULL,
    photo VARCHAR(255),
    description TEXT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date DATETIME NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status VARCHAR(60) NOT NULL DEFAULT 'Новый',
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    address VARCHAR(255) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    session_token VARCHAR(128) NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE guestbook (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    author_name VARCHAR(80) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL,
    subject VARCHAR(160) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO suppliers (id, name, country, phone, website) VALUES
    (1, 'Apple', 'США', '+1 800 275 2273', 'apple.com'),
    (2, 'Samsung', 'Корея', '+82 2 2255 0114', 'samsung.com'),
    (3, 'Sony', 'Япония', '+81 3 6748 1111', 'sony.com'),
    (4, 'Xiaomi', 'Китай', '+86 10 6060 6600', 'xiaomi.com'),
    (5, 'Logitech', 'Швейцария', '+41 21 695 1111', 'logitech.com'),
    (6, 'Microsoft', 'США', '+1 800 642 7676', 'microsoft.com');

INSERT INTO categories (id, name, description) VALUES
    (1, 'Смартфоны', 'Мобильные телефоны ведущих брендов'),
    (2, 'Ноутбуки', 'Ультрабуки, игровые и рабочие ноутбуки'),
    (3, 'Планшеты', 'Планшеты для работы и развлечений'),
    (4, 'Наушники', 'Беспроводные и проводные наушники'),
    (5, 'Аксессуары', 'Чехлы, зарядки, мыши, клавиатуры');

INSERT INTO products
    (id, name, brand, product_type, price, release_year, supplier_id, category_id, photo, description)
VALUES
    (1, 'iPhone 15 Pro', 'Apple', 'Смартфон', 99990.00, 2023, 1, 1, 'images/products/iphone15pro.jpg', 'Титан, A17 Pro, 128 ГБ, 48 МП камера'),
    (2, 'Galaxy S24 Ultra', 'Samsung', 'Смартфон', 109990.00, 2024, 2, 1, 'images/products/s24ultra.jpg', 'S Pen, 200 МП камера, Snapdragon 8 Gen 3'),
    (3, 'MacBook Air 13', 'Apple', 'Ноутбук', 119990.00, 2023, 1, 2, 'images/products/macbookair.jpg', 'M2, 8 ГБ RAM, 256 ГБ SSD, Retina'),
    (4, 'Xiaomi Pad 6', 'Xiaomi', 'Планшет', 35990.00, 2023, 4, 3, 'images/products/xiaomipad6.jpg', '11 дюймов, 144 Гц, Snapdragon 870, 6/128 ГБ'),
    (5, 'Sony WH-1000XM5', 'Sony', 'Наушники', 29990.00, 2022, 3, 4, 'images/products/sonyxm5.jpg', 'беспроводные, шумоподавление, 30 часов'),
    (6, 'Logitech MX Master 3S', 'Logitech', 'Мышь', 8990.00, 2022, 5, 5, 'images/products/mxmaster.jpg', 'бесшумная, 8K DPI, USB-C'),
    (7, 'Surface Laptop 5', 'Microsoft', 'Ноутбук', 114990.00, 2022, 6, 2, 'images/products/surface5.jpg', '13.5 дюймов, Intel Core i7, 16/512 ГБ'),
    (8, 'Galaxy Tab S9', 'Samsung', 'Планшет', 79990.00, 2023, 2, 3, 'images/products/tabs9.jpg', 'AMOLED, S Pen, IP68'),
    (9, 'Nothing Ear (2)', 'Xiaomi', 'Наушники', 11990.00, 2023, 4, 4, 'images/products/nothingear.jpg', 'прозрачный дизайн, ANC, LDAC'),
    (10, 'Apple Watch Series 9', 'Apple', 'Аксессуар', 45990.00, 2023, 1, 5, 'images/products/watch9.jpg', 'Always-On Retina, S9 чип');

INSERT INTO users (id, login, password_hash, email, photo, registration_date, is_admin) VALUES
    (1, 'demo', '$2y$12$tkJHHbdMzjC5or0aFxGQG.e2eu7vfLrXmaVKteYQXwC8E88L506.e', 'demo@techstore.local', NULL, CURDATE(), 0),
    (2, 'admin', '$2y$12$BeYGNb.myXAMZfDz5JvpVuPwCtLZB7dZcK/iSRCGQM/qRo9fIwXSG', 'admin@techstore.local', NULL, CURDATE(), 1);