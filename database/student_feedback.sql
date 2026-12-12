-- Student Complaints & Suggestions Management System
-- MySQL schema (matches the Phase 1 ER diagram).
-- No users, sample accounts, or sample request records are inserted.
-- Data appears only after a real user performs an action.

CREATE DATABASE IF NOT EXISTS student_feedback
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE student_feedback;

CREATE TABLE IF NOT EXISTS USERS (
    UserID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    Name VARCHAR(120) NOT NULL,
    Email VARCHAR(190) NOT NULL UNIQUE,
    StudentNumber VARCHAR(20) NULL UNIQUE,   -- college student ID (students only), e.g. S20230001
    PasswordHash VARCHAR(255) NOT NULL,
    Role ENUM('student','college_staff','system_admin') NOT NULL DEFAULT 'student',
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS CATEGORIES (
    CategoryID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    CategoryName VARCHAR(100) NOT NULL UNIQUE,
    Description VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS COMPLAINTS (
    ComplaintID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    StudentID INT UNSIGNED NOT NULL,
    CategoryID INT UNSIGNED NOT NULL,
    AssignedStaffID INT UNSIGNED NULL,
    Title VARCHAR(180) NOT NULL,
    Description TEXT NOT NULL,
    Priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    Status ENUM('Submitted','Under Review','Assigned','In Progress','Resolved','Closed') NOT NULL DEFAULT 'Submitted',
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    ResolvedAt TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (StudentID) REFERENCES USERS(UserID) ON DELETE CASCADE,
    FOREIGN KEY (CategoryID) REFERENCES CATEGORIES(CategoryID) ON DELETE RESTRICT,
    FOREIGN KEY (AssignedStaffID) REFERENCES USERS(UserID) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS SUGGESTIONS (
    SuggestionID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    StudentID INT UNSIGNED NOT NULL,
    CategoryID INT UNSIGNED NOT NULL,
    AssignedStaffID INT UNSIGNED NULL,
    Title VARCHAR(180) NOT NULL,
    Description TEXT NOT NULL,
    Status ENUM('Submitted','Under Review','Accepted','Rejected','Implemented') NOT NULL DEFAULT 'Submitted',
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (StudentID) REFERENCES USERS(UserID) ON DELETE CASCADE,
    FOREIGN KEY (CategoryID) REFERENCES CATEGORIES(CategoryID) ON DELETE RESTRICT,
    FOREIGN KEY (AssignedStaffID) REFERENCES USERS(UserID) ON DELETE SET NULL
) ENGINE=InnoDB;

-- A response belongs to exactly one request: ComplaintID or SuggestionID.
-- Response::create() enforces this rule.
CREATE TABLE IF NOT EXISTS RESPONSES (
    ResponseID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ComplaintID INT UNSIGNED NULL,
    SuggestionID INT UNSIGNED NULL,
    StaffID INT UNSIGNED NOT NULL,
    Message TEXT NOT NULL,
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ComplaintID) REFERENCES COMPLAINTS(ComplaintID) ON DELETE CASCADE,
    FOREIGN KEY (SuggestionID) REFERENCES SUGGESTIONS(SuggestionID) ON DELETE CASCADE,
    FOREIGN KEY (StaffID) REFERENCES USERS(UserID) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- One rating per student and complaint; only for Resolved or Closed complaints.
CREATE TABLE IF NOT EXISTS RATINGS (
    RatingID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ComplaintID INT UNSIGNED NOT NULL,
    StudentID INT UNSIGNED NOT NULL,
    Rating TINYINT UNSIGNED NOT NULL,
    Comment VARCHAR(500) NULL,
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_rating_complaint_student (ComplaintID, StudentID),
    FOREIGN KEY (ComplaintID) REFERENCES COMPLAINTS(ComplaintID) ON DELETE CASCADE,
    FOREIGN KEY (StudentID) REFERENCES USERS(UserID) ON DELETE CASCADE
) ENGINE=InnoDB;

-- System settings, edited by the administrator on the System Settings page.
CREATE TABLE IF NOT EXISTS SETTINGS (
    SettingKey VARCHAR(50) PRIMARY KEY,
    SettingValue VARCHAR(255) NOT NULL,
    UpdatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO SETTINGS (SettingKey, SettingValue) VALUES
    ('college_name', 'Yanbu Industrial College'),
    ('allow_registration', '1'),
    ('max_open_requests', '0');

-- Reference data (not user data): default request categories.
-- Administrators can edit, delete or add categories from the Manage Categories page.
INSERT IGNORE INTO CATEGORIES (CategoryName) VALUES
    ('Technical'), ('Service'), ('Staff'), ('Facility'), ('Payment'), ('Other');
