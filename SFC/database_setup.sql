-- SFC Database Setup Script (Synced with phpMyAdmin screenshots)
-- Paste this entire file into the "SQL" tab of your phpMyAdmin.

-- 1. Create Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    user_type ENUM('driver', 'admin') DEFAULT 'driver',
    last_seen TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Create Admins Table
CREATE TABLE IF NOT EXISTS admins (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNIQUE NOT NULL,
    full_name VARCHAR(255),
    admin_level ENUM('admin', 'super_admin') DEFAULT 'admin',
    permissions TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 3. Create Drivers Table
CREATE TABLE IF NOT EXISTS drivers (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) UNIQUE NOT NULL,
    full_name VARCHAR(255),
    license_number VARCHAR(100),
    jeepney_route VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 4. Create Driver Locations Table
CREATE TABLE IF NOT EXISTS driver_locations (
    user_id INT(11) PRIMARY KEY,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 5. Create Journeys Table
CREATE TABLE IF NOT EXISTS journeys (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NULL DEFAULT NULL,
    status ENUM('ongoing', 'completed') DEFAULT 'ongoing',
    total_earnings DECIMAL(10, 2) DEFAULT 0.00,
    total_km DECIMAL(10, 2) DEFAULT 0.00,
    total_passengers INT(11) DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 6. Performance Indexes
CREATE INDEX IF NOT EXISTS idx_driver_locations_last_updated ON driver_locations(last_updated);
CREATE INDEX IF NOT EXISTS idx_users_user_type ON users(user_type);
CREATE INDEX IF NOT EXISTS idx_users_last_seen ON users(last_seen);
CREATE INDEX IF NOT EXISTS idx_journeys_user_id ON journeys(user_id);
