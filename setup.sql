-- =============================================
-- DTR System - Database Setup
-- Run this SQL file once to set up the database
-- =============================================

CREATE DATABASE IF NOT EXISTS dtr_system CHARACTER SET utf8 COLLATE utf8_general_ci;
USE dtr_system;

-- Employees Table
CREATE TABLE IF NOT EXISTS employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    position VARCHAR(100),
    department VARCHAR(100),
    regular_hours_start TIME DEFAULT '08:00:00',
    regular_hours_end TIME DEFAULT '17:00:00',
    saturday_hours_start TIME DEFAULT '08:00:00',
    saturday_hours_end TIME DEFAULT '12:00:00',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Time Records Table
CREATE TABLE IF NOT EXISTS time_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    record_date DATE NOT NULL,
    am_arrival TIME,
    am_departure TIME,
    pm_arrival TIME,
    pm_departure TIME,
    undertime_hours INT DEFAULT 0,
    undertime_minutes INT DEFAULT 0,
    remarks VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_record (employee_id, record_date)
);

-- Sample Employees
INSERT INTO employees (employee_id, full_name, position, department) VALUES
('EMP-001', 'Juan dela Cruz', 'Programmer', 'IT Department'),
('EMP-002', 'Maria Santos', 'Analyst', 'IT Department'),
('EMP-003', 'Pedro Reyes', 'Coordinator', 'Admin Department');
