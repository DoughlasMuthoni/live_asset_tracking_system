-- Create database
CREATE DATABASE IF NOT EXISTS vehicle_tracking;
USE vehicle_tracking;

-- Vehicles table
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_name VARCHAR(100) NOT NULL,
    registration_number VARCHAR(50) UNIQUE NOT NULL,
    imei_number VARCHAR(20) UNIQUE NOT NULL, -- GSM tracker IMEI
    vehicle_type ENUM('drilling_rig', 'support_vehicle', 'solar_installation', 'other') DEFAULT 'other',
    driver_name VARCHAR(100),
    driver_phone VARCHAR(20),
    status ENUM('active', 'inactive', 'maintenance') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- GPS positions table
CREATE TABLE gps_positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT,
    imei VARCHAR(20),
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    speed DECIMAL(5, 2) DEFAULT 0.00,
    direction DECIMAL(5, 2) DEFAULT 0.00,
    ignition_status BOOLEAN DEFAULT FALSE,
    battery_voltage DECIMAL(4, 2),
    gps_time DATETIME NOT NULL,
    received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    INDEX idx_imei (imei),
    INDEX idx_vehicle_id (vehicle_id),
    INDEX idx_gps_time (gps_time)
);

-- Vehicle status history
CREATE TABLE vehicle_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT,
    status ENUM('moving', 'stopped', 'idle', 'offline') DEFAULT 'stopped',
    duration_minutes INT DEFAULT 0,
    start_time DATETIME,
    end_time DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)
);

-- Geofences table (for defining operational areas)
CREATE TABLE geofences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    coordinates POLYGON NOT NULL, -- For storing polygon coordinates
    type ENUM('worksite', 'office', 'warehouse', 'restricted') DEFAULT 'worksite',
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    SPATIAL INDEX (coordinates)
);

-- Create a view for latest vehicle positions
CREATE VIEW latest_vehicle_positions AS
SELECT 
    v.*,
    p.latitude,
    p.longitude,
    p.speed,
    p.direction,
    p.ignition_status,
    p.gps_time,
    p.received_at
FROM vehicles v
LEFT JOIN gps_positions p ON v.id = p.vehicle_id
WHERE p.gps_time = (
    SELECT MAX(gps_time) 
    FROM gps_positions 
    WHERE vehicle_id = v.id
);
-- Alerts table
CREATE TABLE IF NOT EXISTS alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT,
    alert_type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    speed DECIMAL(5, 2) DEFAULT 0.00,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_vehicle_id (vehicle_id),
    INDEX idx_alert_type (alert_type),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Alert rules table (for configurable alerts)
CREATE TABLE IF NOT EXISTS alert_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    rule_name VARCHAR(100) NOT NULL,
    rule_type ENUM('speed', 'geofence', 'ignition', 'battery', 'idle', 'other') NOT NULL,
    condition JSON NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    notification_methods JSON COMMENT 'Email, SMS, Web, etc.',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default alert rules
INSERT INTO alert_rules (rule_name, rule_type, condition, notification_methods) VALUES
('Overspeed Alert', 'speed', '{"operator": ">", "value": 80, "unit": "km/h"}', '["web", "email"]'),
('Geofence Entry Alert', 'geofence', '{"action": "entry", "notification": true}', '["web", "sms"]'),
('Geofence Exit Alert', 'geofence', '{"action": "exit", "notification": true}', '["web", "sms"]'),
('Ignition On Alert', 'ignition', '{"state": "on", "notification": true}', '["web"]'),
('Low Battery Alert', 'battery', '{"operator": "<", "value": 12.0, "unit": "volts"}', '["web", "email"]'),
('Excessive Idle Alert', 'idle', '{"duration": 30, "unit": "minutes"}', '["web"]');