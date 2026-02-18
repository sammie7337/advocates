-- ============================================
-- Additional Tables for API Functionality
-- ============================================

-- API Tokens Table
CREATE TABLE IF NOT EXISTS api_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    expires DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires (expires)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Password Resets Table
CREATE TABLE IF NOT EXISTS password_resets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    token VARCHAR(255) UNIQUE NOT NULL,
    expires DATETIME NOT NULL,
    used BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (token),
    INDEX idx_user_id (user_id),
    INDEX idx_expires (expires)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add status column to reviews table if not exists
ALTER TABLE reviews 
ADD COLUMN IF NOT EXISTS status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending' AFTER comment,
ADD INDEX idx_status (status);

-- Add review_count column to lawyers table if not exists
ALTER TABLE lawyers
ADD COLUMN IF NOT EXISTS review_count INT DEFAULT 0 AFTER rating,
ADD INDEX idx_review_count (review_count);

-- Add updated_at column to cases table if not exists
ALTER TABLE cases
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Add updated_at column to appointments table if not exists
ALTER TABLE appointments
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Create activity_log table if not exists
CREATE TABLE IF NOT EXISTS activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    activity_type VARCHAR(50) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_id (user_id),
    INDEX idx_activity_type (activity_type),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create notifications table if not exists
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create user_activity_stats view
CREATE OR REPLACE VIEW user_activity_stats AS
SELECT 
    u.id as user_id,
    u.full_name,
    u.user_type,
    COUNT(DISTINCT CASE WHEN c.client_id = u.id THEN c.id END) as cases_as_client,
    COUNT(DISTINCT CASE WHEN c.lawyer_id = u.id THEN c.id END) as cases_as_lawyer,
    COUNT(DISTINCT a.id) as appointments,
    COUNT(DISTINCT r.id) as reviews,
    MAX(a.created_at) as last_activity
FROM users u
LEFT JOIN cases c ON u.id = c.client_id OR u.id = c.lawyer_id
LEFT JOIN appointments a ON u.id = a.client_id OR u.id = a.lawyer_id
LEFT JOIN reviews r ON u.id = r.client_id
WHERE u.user_type != 'admin'
GROUP BY u.id, u.full_name, u.user_type;

-- Create lawyer_performance_view
CREATE OR REPLACE VIEW lawyer_performance_view AS
SELECT 
    l.id as lawyer_id,
    u.full_name,
    l.specialization,
    l.experience_years,
    l.hourly_rate,
    l.rating,
    l.review_count,
    COUNT(DISTINCT c.id) as total_cases,
    SUM(CASE WHEN c.status = 'won' THEN 1 ELSE 0 END) as won_cases,
    SUM(CASE WHEN c.status = 'lost' THEN 1 ELSE 0 END) as lost_cases,
    COUNT(DISTINCT a.id) as total_appointments,
    SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed_appointments,
    ROUND(IFNULL(SUM(CASE WHEN c.status = 'won' THEN 1 ELSE 0 END) / NULLIF(COUNT(DISTINCT c.id), 0) * 100, 0), 2) as win_rate
FROM lawyers l
JOIN users u ON l.user_id = u.id
LEFT JOIN cases c ON l.id = c.lawyer_id
LEFT JOIN appointments a ON l.id = a.lawyer_id
WHERE l.is_verified = 1
GROUP BY l.id, u.full_name, l.specialization, l.experience_years, l.hourly_rate, l.rating, l.review_count;

-- Insert default admin user if not exists (password: admin123)
INSERT IGNORE INTO users (username, email, password, full_name, user_type, is_active, created_at) 
VALUES ('admin', 'admin@advocateshub.co.ke', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin', 1, NOW());

-- Insert sample data for testing
INSERT IGNORE INTO users (username, email, password, full_name, phone, user_type, is_active, created_at) VALUES
('john_doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '+254712345678', 'client', 1, NOW()),
('jane_smith', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Smith', '+254723456789', 'client', 1, NOW()),
('lawyer_james', 'james@law.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'James Kariuki', '+254733333333', 'lawyer', 1, NOW()),
('lawyer_sarah', 'sarah@law.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah Mwangi', '+254744444444', 'lawyer', 1, NOW());

-- Insert lawyer profiles
INSERT IGNORE INTO lawyers (user_id, specialization, experience_years, license_number, hourly_rate, bio, practice_type, is_verified, verified_at, rating, review_count) VALUES
((SELECT id FROM users WHERE email = 'james@law.com'), 'company', 15, 'LSC-2023-001', 150.00, 'Experienced corporate lawyer specializing in mergers and acquisitions.', 'private', 1, NOW(), 4.8, 25),
((SELECT id FROM users WHERE email = 'sarah@law.com'), 'family', 10, 'LSC-2023-002', 120.00, 'Dedicated family law attorney focused on child custody and divorce cases.', 'private', 1, NOW(), 4.9, 32);

-- Insert sample cases
INSERT IGNORE INTO cases (case_number, client_id, lawyer_id, title, description, case_type, status, filed_date) VALUES
('CASE-2024-0001', (SELECT id FROM users WHERE email = 'john@example.com'), (SELECT id FROM lawyers WHERE user_id = (SELECT id FROM users WHERE email = 'james@law.com')), 'Corporate Merger Dispute', 'Dispute regarding merger terms between two companies.', 'company', 'active', CURDATE()),
('CASE-2024-0002', (SELECT id FROM users WHERE email = 'jane@example.com'), (SELECT id FROM lawyers WHERE user_id = (SELECT id FROM users WHERE email = 'sarah@law.com')), 'Child Custody Case', 'Representation in child custody proceedings.', 'family', 'pending', CURDATE());

-- Insert sample appointments
INSERT IGNORE INTO appointments (client_id, lawyer_id, case_id, appointment_date, duration_minutes, purpose, status) VALUES
((SELECT id FROM users WHERE email = 'john@example.com'), (SELECT id FROM lawyers WHERE user_id = (SELECT id FROM users WHERE email = 'james@law.com')), (SELECT id FROM cases WHERE case_number = 'CASE-2024-0001'), DATE_ADD(NOW(), INTERVAL 2 DAY), 60, 'Review merger documents', 'pending'),
((SELECT id FROM users WHERE email = 'jane@example.com'), (SELECT id FROM lawyers WHERE user_id = (SELECT id FROM users WHERE email = 'sarah@law.com')), (SELECT id FROM cases WHERE case_number = 'CASE-2024-0002'), DATE_ADD(NOW(), INTERVAL 3 DAY), 90, 'Initial consultation', 'confirmed');

-- Insert sample reviews
INSERT IGNORE INTO reviews (client_id, lawyer_id, case_id, rating, comment, status) VALUES
((SELECT id FROM users WHERE email = 'john@example.com'), (SELECT id FROM lawyers WHERE user_id = (SELECT id FROM users WHERE email = 'james@law.com')), (SELECT id FROM cases WHERE case_number = 'CASE-2024-0001'), 5, 'Excellent legal advice and representation. Very professional.', 'approved'),
((SELECT id FROM users WHERE email = 'jane@example.com'), (SELECT id FROM lawyers WHERE user_id = (SELECT id FROM users WHERE email = 'sarah@law.com')), (SELECT id FROM cases WHERE case_number = 'CASE-2024-0002'), 5, 'Sarah was amazing! She handled my case with care and professionalism.', 'approved');

-- Insert system settings
INSERT IGNORE INTO settings (setting_key, setting_value, setting_type) VALUES
('api_rate_limit', '60', 'number'),
('api_timeout', '30', 'number'),
('max_file_size', '10485760', 'number'),
('allowed_file_types', 'jpg,jpeg,png,pdf,doc,docx', 'text'),
('session_lifetime', '120', 'number'),
('maintenance_mode', 'false', 'boolean'),
('app_version', '1.0.0', 'text'),
('contact_email', 'support@advocateshub.co.ke', 'text'),
('contact_phone', '+254 700 123 456', 'text');