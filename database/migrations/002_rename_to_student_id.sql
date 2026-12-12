-- Run this ONLY on a database imported from an older version of the project
-- (one that still has CustomerID columns). A fresh import of
-- student_feedback.sql already has these changes.
USE student_feedback;

-- 1. CustomerID -> StudentID, to match the Phase 1 ER diagram.
ALTER TABLE COMPLAINTS  RENAME COLUMN CustomerID TO StudentID;
ALTER TABLE SUGGESTIONS RENAME COLUMN CustomerID TO StudentID;
ALTER TABLE RATINGS     RENAME COLUMN CustomerID TO StudentID;

-- 2. Priority values Low / Medium / High, as in the Phase 1 design.
UPDATE COMPLAINTS SET Priority = 'High' WHERE Priority = 'Critical';
ALTER TABLE COMPLAINTS
    MODIFY Priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium';
