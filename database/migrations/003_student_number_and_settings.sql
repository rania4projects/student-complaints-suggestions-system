-- Run this ONLY on a database imported before the Student ID and System Settings
-- features were added. A fresh import of student_feedback.sql already has them.
USE student_feedback;

-- 1. College student ID for student accounts.
ALTER TABLE USERS
    ADD COLUMN StudentNumber VARCHAR(20) NULL UNIQUE AFTER Email;

-- 2. System settings.
CREATE TABLE IF NOT EXISTS SETTINGS (
    SettingKey VARCHAR(50) PRIMARY KEY,
    SettingValue VARCHAR(255) NOT NULL,
    UpdatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO SETTINGS (SettingKey, SettingValue) VALUES
    ('college_name', 'Yanbu Industrial College'),
    ('allow_registration', '1'),
    ('max_open_requests', '0');
