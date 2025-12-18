-- Driver, Referral, Trip, and Commission Management System
-- Database Schema

CREATE DATABASE IF NOT EXISTS ayodharefferal_db;
USE ayodharefferal_db;

-- Users table (supports Admin, Driver, and Referrer roles)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'driver', 'referrer') NOT NULL DEFAULT 'referrer',
    referrer_id INT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_role (role),
    INDEX idx_referrer (referrer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Drivers table (extends users with vehicle information)
CREATE TABLE IF NOT EXISTS drivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    vehicle_type VARCHAR(50),
    vehicle_model VARCHAR(100),
    vehicle_number VARCHAR(50),
    license_number VARCHAR(50),
    profile_photo MEDIUMBLOB,
    vehicle_photo MEDIUMBLOB,
    rc_photo MEDIUMBLOB,
    license_photo MEDIUMBLOB,
    license_expiry DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_driver (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Trips table
CREATE TABLE IF NOT EXISTS trips (
    id INT AUTO_INCREMENT PRIMARY KEY,
    driver_id INT NOT NULL,
    pickup_location VARCHAR(255) NOT NULL,
    destination VARCHAR(255) NOT NULL,
    trip_date DATE NOT NULL,
    status ENUM('assigned', 'in_progress', 'completed', 'approved') DEFAULT 'assigned',
    fare_amount DECIMAL(10, 2) DEFAULT 0.00,
    admin_commission DECIMAL(10, 2) DEFAULT 0.00,
    referral_commission DECIMAL(10, 2) DEFAULT 0.00,
    driver_payout DECIMAL(10, 2) DEFAULT 0.00,
    assigned_by INT,
    fare_entered_by INT,
    fare_approved_by INT,
    fare_approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (driver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (fare_entered_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (fare_approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_driver (driver_id),
    INDEX idx_status (status),
    INDEX idx_trip_date (trip_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Commissions table (tracks all commission transactions)
CREATE TABLE IF NOT EXISTS commissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    recipient_id INT NOT NULL,
    commission_type ENUM('admin', 'referral') NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    percentage DECIMAL(5, 2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_recipient (recipient_id),
    INDEX idx_trip (trip_id),
    INDEX idx_type (commission_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Referrals table (tracks referral relationships)
CREATE TABLE IF NOT EXISTS referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    referrer_id INT NOT NULL,
    referred_driver_id INT NOT NULL,
    total_commission_earned DECIMAL(10, 2) DEFAULT 0.00,
    total_trips_referred INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (referrer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (referred_driver_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_referral (referrer_id, referred_driver_id),
    INDEX idx_referrer (referrer_id),
    INDEX idx_referred (referred_driver_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Audit log for fare changes
CREATE TABLE IF NOT EXISTS fare_audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    trip_id INT NOT NULL,
    old_fare DECIMAL(10, 2),
    new_fare DECIMAL(10, 2),
    changed_by INT NOT NULL,
    change_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (trip_id) REFERENCES trips(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_trip (trip_id),
    INDEX idx_changed_by (changed_by)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin user (password: admin123)
-- Password hash for 'admin123' using password_hash()
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@ayodharefferal.com', '$2y$10$TdOuD5FYAOF8JTOrzw4/qeFoIY9thP2oIMyTq0/pfFo7RA1hXwT4W', 'System Administrator', 'admin')
ON DUPLICATE KEY UPDATE username=username;

