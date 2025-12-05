-- Delivery Service Reservation System Database Schema
-- Create Database
CREATE DATABASE IF NOT EXISTS delivery_service CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE delivery_service;

-- 1. Users Table
CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(100) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  role ENUM('user','admin') DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Delivery Services Table
CREATE TABLE delivery_services (
  id INT PRIMARY KEY AUTO_INCREMENT,
  service_name VARCHAR(100) NOT NULL,
  service_type VARCHAR(50) NOT NULL,
  price_per_window DECIMAL(10,2) NOT NULL,
  description TEXT,
  image VARCHAR(255),
  status ENUM('available','unavailable') DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_service_type (service_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Deliveries Table
CREATE TABLE deliveries (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT NOT NULL,
  service_id INT NOT NULL,
  delivery_type VARCHAR(100) NOT NULL,
  delivery_date DATE NOT NULL,
  delivery_time TIME NOT NULL,
  window VARCHAR(50) NOT NULL,
  pickup_address VARCHAR(255) NOT NULL,
  dropoff_address VARCHAR(255) NOT NULL,
  package_details TEXT,
  special_instructions TEXT,
  total_cost DECIMAL(10,2) NOT NULL,
  status ENUM('pending','approved','rejected','paid','cancelled') DEFAULT 'pending',
  payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',
  admin_notes TEXT,
  courier_name VARCHAR(100),
  courier_phone VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES delivery_services(id) ON DELETE RESTRICT,
  INDEX idx_user_id (user_id),
  INDEX idx_service_id (service_id),
  INDEX idx_status (status),
  INDEX idx_payment_status (payment_status),
  INDEX idx_delivery_date (delivery_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Payments Table
CREATE TABLE payments (
  id INT PRIMARY KEY AUTO_INCREMENT,
  delivery_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_method ENUM('cash','online') DEFAULT 'cash',
  payment_status ENUM('pending','completed','failed') DEFAULT 'pending',
  transaction_id VARCHAR(100),
  payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
  INDEX idx_delivery_id (delivery_id),
  INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Notifications Table
CREATE TABLE notifications (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  admin_id INT,
  type VARCHAR(50) NOT NULL,
  message TEXT NOT NULL,
  delivery_id INT,
  is_read BOOLEAN DEFAULT FALSE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
  INDEX idx_user_id (user_id),
  INDEX idx_admin_id (admin_id),
  INDEX idx_is_read (is_read),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Feedback Table
CREATE TABLE feedback (
  id INT PRIMARY KEY AUTO_INCREMENT,
  delivery_id INT NOT NULL,
  user_id INT NOT NULL,
  rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_delivery_id (delivery_id),
  INDEX idx_user_id (user_id),
  INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert Default Admin User (password: admin123)
INSERT INTO users (name, email, password, phone, role) VALUES
('Admin User', 'admin@delivery.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '1234567890', 'admin');

-- Insert Sample Delivery Services
INSERT INTO delivery_services (service_name, service_type, price_per_window, description, status) VALUES
('Express Delivery', 'Express', 25.00, 'Fast delivery within 2 hours', 'available'),
('Same Day Delivery', 'Standard', 15.00, 'Delivery on the same day', 'available'),
('Next Day Delivery', 'Standard', 10.00, 'Delivery by next business day', 'available'),
('Scheduled Delivery', 'Scheduled', 12.00, 'Delivery at your preferred time slot', 'available'),
('Heavy Package', 'Special', 35.00, 'For heavy items up to 50kg', 'available'),
('Fragile Items', 'Special', 30.00, 'Special handling for fragile items', 'available'),
('Document Delivery', 'Express', 8.00, 'Quick document delivery service', 'available'),
('Bulk Delivery', 'Bulk', 50.00, 'Multiple packages in one trip', 'available');

-- Insert Sample Regular User (password: user123)
INSERT INTO users (name, email, password, phone, role) VALUES
('John Doe', 'user@delivery.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9876543210', 'user');
