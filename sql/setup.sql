-- API Key Manager CMS Database Setup
-- This file creates the necessary database structure for the API Key Manager

-- Create database
CREATE DATABASE IF NOT EXISTS api_key_manager;
USE api_key_manager;

-- Users table for administrator authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- API Keys table
CREATE TABLE api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    key_name VARCHAR(100) NOT NULL,
    api_key VARCHAR(64) UNIQUE NOT NULL,
    api_key_hash VARCHAR(255) NOT NULL,
    user_id INT NOT NULL,
    status ENUM('active', 'revoked', 'expired') DEFAULT 'active',
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    revoked_at TIMESTAMP NULL,
    revoked_by INT NULL,
    last_used TIMESTAMP NULL,
    usage_count INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (revoked_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Scopes/Permissions table
CREATE TABLE scopes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- API Key Scopes junction table (many-to-many relationship)
CREATE TABLE api_key_scopes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key_id INT NOT NULL,
    scope_id INT NOT NULL,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    granted_by INT NOT NULL,
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE,
    FOREIGN KEY (scope_id) REFERENCES scopes(id) ON DELETE CASCADE,
    FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_key_scope (api_key_id, scope_id)
);

-- Access Logs table for tracking API key usage
CREATE TABLE access_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key_id INT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    endpoint VARCHAR(255),
    method VARCHAR(10),
    status_code INT,
    response_time_ms INT,
    request_size INT,
    response_size INT,
    error_message TEXT,
    accessed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (api_key_id) REFERENCES api_keys(id) ON DELETE CASCADE,
    INDEX idx_api_key_accessed (api_key_id, accessed_at),
    INDEX idx_accessed_at (accessed_at)
);

-- Sessions table for user session management
CREATE TABLE user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(128) UNIQUE NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_token (session_token),
    INDEX idx_expires_at (expires_at)
);

-- Insert default scopes
INSERT INTO scopes (name, description) VALUES
('read', 'Read access to resources'),
('write', 'Write access to resources'),
('delete', 'Delete access to resources'),
('admin', 'Administrative access to all resources'),
('analytics', 'Access to analytics and reporting data'),
('user_management', 'Manage user accounts and permissions');

-- Insert default users for testing (passwords should be changed in production)
-- Admin user (password: admin123)
INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES
('admin', 'admin@example.com', '$2y$10$2DnKhX/rlioAC0Zq5skVBuFirZlFoKsibTn2Yj4y0jZTlsJVEXgkG', 'System', 'Administrator');

-- Test user (password: user123)
INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES
('user', 'user@example.com', '$2y$10$8nF5LDFn2yGLJBItH6ajl.PiCkXgVQuYiSE1ESf2H7ey2qEDMeFRm', 'Test', 'User');

-- Demo user (password: test123)
INSERT INTO users (username, email, password_hash, first_name, last_name) VALUES
('demo', 'demo@example.com', '$2y$10$SwWouAZErK4cssWSyR0x1ewtt.8jxfvmpj.cDw/BCWUE/qgxQY4o6', 'Demo', 'User');

-- Create indexes for better performance
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_api_keys_status ON api_keys(status);
CREATE INDEX idx_api_keys_user_id ON api_keys(user_id);
CREATE INDEX idx_api_keys_created_at ON api_keys(created_at);

-- Create a view for API key details with user information
CREATE VIEW api_key_details AS
SELECT 
    ak.id,
    ak.key_name,
    ak.api_key,
    ak.status,
    ak.expires_at,
    ak.created_at,
    ak.updated_at,
    ak.last_used,
    ak.usage_count,
    u.username as created_by,
    u.email as creator_email,
    GROUP_CONCAT(s.name) as scopes
FROM api_keys ak
JOIN users u ON ak.user_id = u.id
LEFT JOIN api_key_scopes aks ON ak.id = aks.api_key_id
LEFT JOIN scopes s ON aks.scope_id = s.id
GROUP BY ak.id, ak.key_name, ak.api_key, ak.status, ak.expires_at, ak.created_at, ak.updated_at, ak.last_used, ak.usage_count, u.username, u.email;

-- Create a view for access log summary
CREATE VIEW access_log_summary AS
SELECT 
    al.api_key_id,
    ak.key_name,
    COUNT(*) as total_requests,
    COUNT(CASE WHEN al.status_code >= 200 AND al.status_code < 300 THEN 1 END) as successful_requests,
    COUNT(CASE WHEN al.status_code >= 400 THEN 1 END) as failed_requests,
    AVG(al.response_time_ms) as avg_response_time,
    MAX(al.accessed_at) as last_access,
    MIN(al.accessed_at) as first_access
FROM access_logs al
JOIN api_keys ak ON al.api_key_id = ak.id
GROUP BY al.api_key_id, ak.key_name;

-- Clean up expired sessions procedure
DELIMITER //
CREATE PROCEDURE CleanExpiredSessions()
BEGIN
    DELETE FROM user_sessions WHERE expires_at < NOW();
END //
DELIMITER ;

-- Clean up old access logs procedure (keeps last 90 days)
DELIMITER //
CREATE PROCEDURE CleanOldAccessLogs()
BEGIN
    DELETE FROM access_logs WHERE accessed_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
END //
DELIMITER ;

-- Grant privileges (adjust as needed for your environment)
-- GRANT ALL PRIVILEGES ON api_key_manager.* TO 'api_manager'@'localhost' IDENTIFIED BY 'secure_password';
-- FLUSH PRIVILEGES;

