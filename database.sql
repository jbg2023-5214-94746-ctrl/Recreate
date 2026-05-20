-- =============================================
-- CBO Event Manager Database - Full Recreation
-- =============================================

CREATE DATABASE IF NOT EXISTS cbo_event_manager;
USE cbo_event_manager;

-- 1. Users Table
CREATE TABLE users (
    user_id VARCHAR(20) PRIMARY KEY,
    org_name VARCHAR(200) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'cbo') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Academic Years
CREATE TABLE academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    start_year INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- 3. Events Table
CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id VARCHAR(20) NOT NULL,
    academic_year_id INT NOT NULL,

    title VARCHAR(300) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    venue VARCHAR(200) NOT NULL,
    manager VARCHAR(150) NOT NULL,

    proposal_path VARCHAR(500) NOT NULL,
    event_folder VARCHAR(500) NULL,

    liquidation_path VARCHAR(500) NULL,
    photos_path VARCHAR(500) NULL,
    evaluation_path VARCHAR(500) NULL,

    status ENUM('pending', 'approved', 'changes_requested',
                'request_for_change', 'postponed', 'cancelled', 'completed') DEFAULT 'pending',

    admin_comments TEXT NULL,
    change_request_details TEXT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);

-- =============================================
-- INSERT DEFAULT DATA
-- =============================================

INSERT INTO academic_years (start_year, start_date, end_date, is_active)
VALUES (2025, '2025-08-01', '2026-05-31', TRUE);

INSERT INTO users (user_id, org_name, password, role)
VALUES ('ADM-001', 'Main Admin',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'admin');

INSERT INTO users (user_id, org_name, password, role)
VALUES ('ENG-02-16052026', 'BUICpEP',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
        'cbo');

-- =============================================
-- Useful Indexes
-- =============================================
CREATE INDEX idx_events_status ON events(status);
CREATE INDEX idx_events_dates ON events(start_date, end_date);
CREATE INDEX idx_events_venue ON events(venue);
CREATE INDEX idx_events_user ON events(user_id);
