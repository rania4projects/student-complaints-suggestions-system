-- Run this ONLY if student_feedback was imported before IsActive existed.
-- A fresh import of student_feedback.sql already contains this column.
USE student_feedback;
ALTER TABLE USERS
    ADD COLUMN IsActive TINYINT(1) NOT NULL DEFAULT 1 AFTER Role;
