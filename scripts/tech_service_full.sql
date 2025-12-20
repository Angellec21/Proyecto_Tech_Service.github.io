-- Schema completo para servicios técnicos + ventas de productos
-- Crea base de datos y tablas compatibles con la app actual (service_orders) y agrega ventas retail (sales_orders)
-- ADVERTENCIA: elimina BD si existe. Respáldala antes de ejecutar.

DROP DATABASE IF EXISTS tech_service;
CREATE DATABASE tech_service CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE tech_service;

-- Usuarios (staff)
CREATE TABLE users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  role ENUM('admin','technician','frontdesk') NOT NULL DEFAULT 'technician',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Clientes
CREATE TABLE customers (
  customer_id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  phone VARCHAR(30),
  email VARCHAR(120) NOT NULL UNIQUE,
  address VARCHAR(200),
  city VARCHAR(80),
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Sucursales
CREATE TABLE branches (
  branch_id INT AUTO_INCREMENT PRIMARY KEY,
  branch_name VARCHAR(120) NOT NULL,
  address VARCHAR(200),
  phone VARCHAR(30)
);

-- Dispositivos de clientes
CREATE TABLE devices (
  device_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  device_type VARCHAR(60) NOT NULL,
  brand VARCHAR(60),
  model VARCHAR(120),
  serial_number VARCHAR(120),
  notes TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_devices_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id) ON DELETE CASCADE
);

-- Catálogo de servicios (mano de obra)
CREATE TABLE service_catalog (
  service_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  base_price DECIMAL(10,2) NOT NULL,
  estimated_hours DECIMAL(5,2)
);

-- Órdenes de servicio (reparaciones)
CREATE TABLE service_orders (
  order_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  device_id INT NOT NULL,
  branch_id INT,
  assigned_user_id INT,
  status ENUM('received','diagnosing','in_repair','waiting_parts','ready','delivered','cancelled') NOT NULL DEFAULT 'received',
  priority ENUM('normal','high','urgent') NOT NULL DEFAULT 'normal',
  issue_description TEXT NOT NULL,
  labor_rate DECIMAL(10,2) DEFAULT 0,
  estimated_total DECIMAL(10,2) DEFAULT 0,
  approved TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_so_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id),
  CONSTRAINT fk_so_device FOREIGN KEY (device_id) REFERENCES devices(device_id),
  CONSTRAINT fk_so_branch FOREIGN KEY (branch_id) REFERENCES branches(branch_id),
  CONSTRAINT fk_so_user FOREIGN KEY (assigned_user_id) REFERENCES users(user_id)
);

-- Categorías de productos
CREATE TABLE categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  description TEXT
);

-- Productos / repuestos / equipos completos
CREATE TABLE products (
  product_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  description TEXT,
  model VARCHAR(120),
  price DECIMAL(10,2) NOT NULL,
  stock_quantity INT NOT NULL DEFAULT 0,
  category_id INT NOT NULL,
  image_url VARCHAR(255),
  is_bundle TINYINT(1) NOT NULL DEFAULT 0, -- para PCs armadas
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_prod_cat FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

-- Ítems de órdenes de servicio (servicios y productos usados en la reparación)
CREATE TABLE service_order_items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  item_type ENUM('service','product') NOT NULL,
  service_id INT,
  product_id INT,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) AS (quantity * unit_price) STORED,
  CONSTRAINT fk_soi_order FOREIGN KEY (order_id) REFERENCES service_orders(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_soi_service FOREIGN KEY (service_id) REFERENCES service_catalog(service_id),
  CONSTRAINT fk_soi_product FOREIGN KEY (product_id) REFERENCES products(product_id)
);

-- Órdenes de venta (retail de productos)
CREATE TABLE sales_orders (
  sale_id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT,
  status ENUM('pending','paid','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  payment_method ENUM('cash','card','transfer','yape','plin') DEFAULT 'cash',
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sale_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
);

-- Ítems de las órdenes de venta
CREATE TABLE sales_order_items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  sale_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  subtotal DECIMAL(10,2) AS (quantity * unit_price) STORED,
  CONSTRAINT fk_soi_sale FOREIGN KEY (sale_id) REFERENCES sales_orders(sale_id) ON DELETE CASCADE,
  CONSTRAINT fk_soi_prod FOREIGN KEY (product_id) REFERENCES products(product_id)
);

-- Pagos asociados a órdenes de servicio (opcional)
CREATE TABLE payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method ENUM('cash','card','transfer','yape','plin') NOT NULL,
  payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES service_orders(order_id)
);

-- SEED básico
INSERT INTO users (username, password, email, role) VALUES
('admin', 'admin123', 'admin@techservice.com', 'admin'),
('tecnico1', 'tech123', 'tecnico1@techservice.com', 'technician'),
('recepcion', 'recep123', 'recepcion@techservice.com', 'frontdesk');

INSERT INTO customers (first_name, last_name, email, phone, city) VALUES
('María', 'Gonzales', 'maria@example.com', '987654321', 'Lima'),
('Carlos', 'Rodríguez', 'carlos@example.com', '999888777', 'Lima'),
('Lucía', 'Fernández', 'lucia@example.com', '988777666', 'Lima');

INSERT INTO branches (branch_name, address, phone) VALUES
('Sucursal Central', 'Av. Principal 123', '016001122'),
('Sucursal Norte', 'Av. Norte 456', '016003344');

INSERT INTO categories (name, description) VALUES
('Servicio Técnico', 'Mano de obra y diagnósticos'),
('Componentes PC', 'Discos, RAM, GPUs, placas, PSUs'),
('Periféricos', 'Teclados, mouse, monitores'),
('Laptops', 'Equipos portátiles'),
('PC Armada', 'Equipos completos listos para usar');

INSERT INTO products (name, description, model, price, stock_quantity, category_id, is_bundle) VALUES
('SSD Kingston 480GB', 'Unidad SATA 2.5" A400', 'A400', 120.00, 15, 2, 0),
('Memoria RAM 8GB DDR4', '2666MHz HyperX', 'HX426C16FB3/8', 150.00, 20, 2, 0),
('Teclado Mecánico', 'Redragon switch rojo', 'K552', 180.00, 8, 3, 0),
('Monitor 24" IPS', '1080p 75Hz', 'IPS24FHD', 550.00, 6, 3, 0),
('PC Armada Ryzen 5 + 16GB + 512GB NVMe + RTX 3060', 'Lista para producción y gaming', 'R5-3060', 4200.00, 3, 5, 1);

INSERT INTO service_catalog (name, description, base_price, estimated_hours) VALUES
('Diagnóstico', 'Revisión inicial', 30.00, 0.5),
('Limpieza preventiva', 'Limpieza + pasta térmica', 40.00, 1.0),
('Formateo e instalación SO', 'Windows/Linux + drivers básicos', 50.00, 1.5),
('Cambio de pantalla laptop', 'Solo mano de obra', 80.00, 2.0);

-- Ejemplo de orden de servicio
INSERT INTO devices (customer_id, device_type, brand, model, serial_number, notes)
VALUES (1, 'Laptop', 'Lenovo', 'ThinkPad E14', 'SN12345', 'No enciende');

INSERT INTO service_orders (customer_id, device_id, branch_id, assigned_user_id, status, priority, issue_description, labor_rate, estimated_total)
VALUES (1, 1, 1, 2, 'diagnosing', 'high', 'No enciende, posible board', 120.00, 0);

INSERT INTO service_order_items (order_id, item_type, service_id, quantity, unit_price)
VALUES (1, 'service', 1, 1, 30.00);

-- Ejemplo de orden de venta
INSERT INTO sales_orders (customer_id, status, payment_method, total_amount)
VALUES (2, 'paid', 'card', 270.00);

INSERT INTO sales_order_items (sale_id, product_id, quantity, unit_price)
VALUES (1, 1, 1, 120.00),
       (1, 2, 1, 150.00);

-- Ajustar stock tras venta
UPDATE products SET stock_quantity = stock_quantity - 1 WHERE product_id IN (1,2);
