-- ============================================================================
-- ACAMMS Database Schema - Dubai Shipbuilding & Engineering LLC
-- Access Control & Asset Movement Management System
-- ============================================================================

-- Create database
CREATE DATABASE IF NOT EXISTS acamms;
USE acamms;

-- ============================================================================
-- USERS TABLE - System authentication and role management
-- ============================================================================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE,
    phone VARCHAR(20),
    role ENUM('security_officer', 'supervisor', 'operations_manager', 'administrator', 'managing_director') NOT NULL DEFAULT 'security_officer',
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    last_login DATETIME,
    login_attempts INT DEFAULT 0,
    locked_until DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT,
    updated_by INT,
    INDEX idx_username (username),
    INDEX idx_role (role),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- ============================================================================
-- VISITORS TABLE - Core visitor registration data
-- ============================================================================
CREATE TABLE visitors (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reference_number VARCHAR(50) UNIQUE NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(255),
    nationality VARCHAR(100),
    company VARCHAR(255),
    purpose ENUM('meeting', 'inspection', 'delivery', 'collection', 'workshop', 'slipway_up', 'slipway_down', 'jetty', 'dry_dock', 'emergency', 'maintenance', 'training', 'other') NOT NULL,
    destination VARCHAR(255),
    arrival_mode VARCHAR(100),
    expected_duration INT,
    host_employee VARCHAR(255),
    visit_date DATE NOT NULL,
    arrival_time DATETIME NOT NULL,
    departure_time DATETIME,
    visitor_status ENUM('pending', 'approved', 'active', 'exited', 'rejected') NOT NULL DEFAULT 'active',
    security_officer_exit INT,
    exit_remarks TEXT,
    ip_address VARCHAR(45),
    qr_code_data LONGTEXT,
    correction_window_expires DATETIME,
    corrected_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reference (reference_number),
    INDEX idx_reference_number (reference_number),
    INDEX idx_visit_date (visit_date),
    INDEX idx_full_name (full_name),
    INDEX idx_phone (phone),
    INDEX idx_company (company),
    INDEX idx_status (visitor_status),
    INDEX idx_arrival_time (arrival_time),
    FOREIGN KEY (security_officer_exit) REFERENCES users(id)
);

-- ============================================================================
-- VEHICLES TABLE - Vehicle registration and tracking
-- ============================================================================
CREATE TABLE vehicles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    visitor_id INT NOT NULL,
    vehicle_type ENUM('car', 'suv', 'pickup', 'truck', 'bus', 'motorcycle', 'forklift', 'crane', 'trailer', 'other') NOT NULL,
    registration_plate VARCHAR(50),
    driver_name VARCHAR(255),
    driver_license VARCHAR(100),
    visitor_category ENUM('employee', 'contractor', 'supplier', 'visitor') NOT NULL,
    expected_duration INT,
    host_employee VARCHAR(255),
    gps_latitude DECIMAL(10, 8),
    gps_longitude DECIMAL(11, 8),
    entry_time DATETIME NOT NULL,
    exit_time DATETIME,
    vehicle_status ENUM('entered', 'exited', 'flagged') NOT NULL DEFAULT 'entered',
    remarks TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_visitor_id (visitor_id),
    INDEX idx_registration_plate (registration_plate),
    INDEX idx_vehicle_status (vehicle_status),
    INDEX idx_entry_time (entry_time),
    FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE
);

-- ============================================================================
-- DELIVERIES TABLE - Delivery and collection tracking
-- ============================================================================
CREATE TABLE deliveries (
    id INT PRIMARY KEY AUTO_INCREMENT,
    visitor_id INT NOT NULL,
    item_category VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    quantity INT NOT NULL,
    unit VARCHAR(50),
    delivery_status ENUM('received', 'pending', 'collected', 'rejected') NOT NULL DEFAULT 'received',
    received_by INT,
    received_at DATETIME,
    notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_visitor_id (visitor_id),
    INDEX idx_delivery_status (delivery_status),
    FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE,
    FOREIGN KEY (received_by) REFERENCES users(id)
);

-- ============================================================================
-- VESSELS TABLE - Marine asset tracking
-- ============================================================================
CREATE TABLE vessels (
    id INT PRIMARY KEY AUTO_INCREMENT,
    visitor_id INT NOT NULL,
    vessel_name VARCHAR(255) NOT NULL,
    imo_number VARCHAR(50),
    registration_number VARCHAR(50),
    vessel_owner VARCHAR(255),
    length_meters DECIMAL(8, 2),
    service_type ENUM('slipway_up', 'slipway_down', 'dry_dock', 'jetty', 'repair', 'other') NOT NULL,
    service_status ENUM('pending', 'in_progress', 'completed', 'on_hold') NOT NULL DEFAULT 'pending',
    remarks TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_visitor_id (visitor_id),
    INDEX idx_vessel_name (vessel_name),
    INDEX idx_service_type (service_type),
    FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE
);

-- ============================================================================
-- REVIEWS TABLE - Visitor feedback system
-- ============================================================================
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reference_number VARCHAR(50),
    visitor_email VARCHAR(255),
    overall_rating INT CHECK (overall_rating >= 1 AND overall_rating <= 5),
    facilities_rating INT CHECK (facilities_rating >= 1 AND facilities_rating <= 5),
    safety_rating INT CHECK (safety_rating >= 1 AND safety_rating <= 5),
    staff_rating INT CHECK (staff_rating >= 1 AND staff_rating <= 5),
    process_rating INT CHECK (process_rating >= 1 AND process_rating <= 5),
    communication_rating INT CHECK (communication_rating >= 1 AND communication_rating <= 5),
    comments LONGTEXT,
    review_status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT,
    reviewed_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reference_number (reference_number),
    INDEX idx_review_status (review_status),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
);

-- ============================================================================
-- AUDIT_LOGS TABLE - Comprehensive activity tracking
-- ============================================================================
CREATE TABLE audit_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    entity_type VARCHAR(100),
    entity_id INT,
    description TEXT,
    old_value LONGTEXT,
    new_value LONGTEXT,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    status ENUM('success', 'failure', 'warning') NOT NULL DEFAULT 'success',
    error_message TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_entity_type (entity_type),
    INDEX idx_created_at (created_at),
    INDEX idx_status (status),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================================
-- SESSIONS TABLE - User session management
-- ============================================================================
CREATE TABLE sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    ip_address VARCHAR(45),
    user_agent VARCHAR(500),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    last_activity DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session_token (session_token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires_at (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================================
-- SETTINGS TABLE - System configuration
-- ============================================================================
CREATE TABLE settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value LONGTEXT,
    setting_type VARCHAR(50),
    description TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_setting_key (setting_key)
);

-- ============================================================================
-- CSRF_TOKENS TABLE - CSRF protection
-- ============================================================================
CREATE TABLE csrf_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    token VARCHAR(255) UNIQUE NOT NULL,
    expires_at DATETIME NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (token),
    INDEX idx_expires_at (expires_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================================================
-- VISITOR_CORRECTIONS TABLE - Track visitor data corrections
-- ============================================================================
CREATE TABLE visitor_corrections (
    id INT PRIMARY KEY AUTO_INCREMENT,
    visitor_id INT NOT NULL,
    field_name VARCHAR(100),
    old_value TEXT,
    new_value TEXT,
    corrected_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_visitor_id (visitor_id),
    FOREIGN KEY (visitor_id) REFERENCES visitors(id) ON DELETE CASCADE
);

-- ============================================================================
-- NOTIFICATION_QUEUE TABLE - Email and system notifications
-- ============================================================================
CREATE TABLE notification_queue (
    id INT PRIMARY KEY AUTO_INCREMENT,
    recipient_email VARCHAR(255),
    recipient_phone VARCHAR(20),
    notification_type ENUM('email', 'sms', 'in_app') NOT NULL DEFAULT 'email',
    subject VARCHAR(255),
    message LONGTEXT,
    reference_number VARCHAR(50),
    status ENUM('pending', 'sent', 'failed', 'rejected') NOT NULL DEFAULT 'pending',
    attempts INT DEFAULT 0,
    max_attempts INT DEFAULT 3,
    sent_at DATETIME,
    error_message TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- ============================================================================
-- DEFAULT DATA & INITIAL SETUP
-- ============================================================================

-- Insert default system settings
INSERT INTO settings (setting_key, setting_value, setting_type, description) VALUES
('site_name', 'ACAMMS - Dubai Shipbuilding & Engineering', 'string', 'Application name'),
('site_url', 'https://acamms.dubaishipbuilding.ae', 'string', 'Application URL'),
('company_name', 'Dubai Shipbuilding & Engineering LLC', 'string', 'Company legal name'),
('company_phone', '+971 4 586 5200', 'string', 'Main company phone'),
('company_email_support', 'pro@dubaisb.ae', 'string', 'Support email'),
('company_email_security', 'security@dubaisb.ae', 'string', 'Security email'),
('company_address', 'Al Jadaf, Dubai, United Arab Emirates', 'string', 'Company address'),
('company_landmark', 'Near Mohammed Bin Rashid Library', 'string', 'Location landmark'),
('company_website', 'https://www.dubaishipbuilding.ae', 'string', 'Official website'),
('session_timeout', '1800', 'integer', 'Session timeout in seconds'),
('login_attempts_limit', '5', 'integer', 'Login attempts before lockout'),
('lockout_duration', '900', 'integer', 'Lockout duration in seconds'),
('correction_window_minutes', '1', 'integer', 'Minutes to correct visitor info'),
('qr_code_enabled', '1', 'boolean', 'Enable QR code generation'),
('email_notifications_enabled', '1', 'boolean', 'Enable email notifications'),
('smtp_host', 'smtp.gmail.com', 'string', 'SMTP server'),
('smtp_port', '587', 'string', 'SMTP port'),
('smtp_encryption', 'tls', 'string', 'SMTP encryption type'),
('security_motto', 'Committed to Your Safety and the Security of Your Assets.', 'string', 'Security commitment message'),
('currency', 'AED', 'string', 'Currency code'),
('timezone', 'Asia/Dubai', 'string', 'Application timezone');

-- Insert default administrator user (password: admin123 - MUST BE CHANGED ON FIRST LOGIN)
INSERT INTO users (username, password_hash, full_name, email, phone, role, status) VALUES
('admin', '$2y$12$JDd2vHZ7Vx5Y7kL8tG9hZeN5q3Q1r4S0p5T9u2V3w4X5y6Z7a8B9c0', 'System Administrator', 'admin@dubaishipbuilding.ae', '+971 4 586 5200', 'administrator', 'active');

-- ============================================================================
-- INDEXES FOR PERFORMANCE OPTIMIZATION
-- ============================================================================

-- Additional indexes for common queries
CREATE INDEX idx_visitors_date_status ON visitors(visit_date, visitor_status);
CREATE INDEX idx_vehicles_visitor_status ON vehicles(visitor_id, vehicle_status);
CREATE INDEX idx_deliveries_visitor_status ON deliveries(visitor_id, delivery_status);
CREATE INDEX idx_audit_logs_datetime_user ON audit_logs(created_at, user_id);
CREATE INDEX idx_sessions_active ON sessions(expires_at, user_id);

-- ============================================================================
-- STORED PROCEDURES (Optional for common operations)
-- ============================================================================

DELIMITER $$

-- Get current occupancy count
CREATE PROCEDURE sp_get_current_occupancy()
BEGIN
    SELECT 
        COUNT(*) as total_visitors,
        COUNT(DISTINCT IF(arrival_mode = 'vehicle', id, NULL)) as total_vehicles,
        COUNT(DISTINCT company) as total_companies
    FROM visitors
    WHERE visitor_status = 'active' AND departure_time IS NULL;
END$$

-- Generate reference number (can be called from PHP alternatively)
CREATE PROCEDURE sp_generate_reference_number(OUT out_reference VARCHAR(50))
BEGIN
    DECLARE counter INT;
    DECLARE date_str VARCHAR(8);
    DECLARE time_str VARCHAR(6);
    DECLARE new_ref VARCHAR(50);
    DECLARE ref_exists INT;
    
    SET date_str = DATE_FORMAT(NOW(), '%Y%m%d');
    SET time_str = DATE_FORMAT(NOW(), '%H%i%S');
    SET counter = 1;
    
    REPEAT
        SET new_ref = CONCAT('DSBE-', date_str, '-', time_str, '-', LPAD(counter, 4, '0'));
        SELECT COUNT(*) INTO ref_exists FROM visitors WHERE reference_number = new_ref;
        IF ref_exists = 0 THEN
            SET out_reference = new_ref;
            LEAVE;
        END IF;
        SET counter = counter + 1;
    UNTIL counter > 9999
    END REPEAT;
END$$

-- Get visitor duration (in minutes)
CREATE FUNCTION fn_get_visitor_duration(visitor_id INT) RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
    DECLARE duration INT;
    SELECT IFNULL(TIMESTAMPDIFF(MINUTE, arrival_time, departure_time), 
                   TIMESTAMPDIFF(MINUTE, arrival_time, NOW())) INTO duration
    FROM visitors WHERE id = visitor_id;
    RETURN duration;
END$$

DELIMITER ;

-- ============================================================================
-- END OF SCHEMA
-- ============================================================================