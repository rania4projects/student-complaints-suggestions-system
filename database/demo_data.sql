-- OPTIONAL demo data for testing and the presentation. Import AFTER student_feedback.sql.
-- Creates the test accounts listed in README.md and a few sample requests.
-- Do not import it on a real system.
USE student_feedback;

INSERT INTO USERS (Name, Email, StudentNumber, PasswordHash, Role) VALUES
    ('Admin', 'admin@yic.edu.sa', NULL, '$2y$10$/bngQXX/5AOiitnjivjtdOFGoCcLQ6wu8xHwrx3ZaRJXdoZPVaduy', 'system_admin'),
    ('Sara Alharbi', 'sara@yic.edu.sa', NULL, '$2y$10$bgblMLHgLPyrzacskEoC3.nyWzxUy/V2TXDjUVuEN9aHjVylLuyf.', 'college_staff'),
    ('Noura Alotaibi', 'noura@yic.edu.sa', NULL, '$2y$10$2SMnVsPQd22eAf9PC7WHNuqY7TLI5jKEzzeJ2XxgZXlGU24HN1J8K', 'college_staff'),
    ('Reem Mohammed', 'reem@yic.edu.sa', 'S20230001', '$2y$10$jn1kQz111OR4CbwwYjWiquUkokUKaWc4II72p2tXbQBneVX4KZq2i', 'student'),
    ('Lama Ahmed', 'lama@yic.edu.sa', 'S20230002', '$2y$10$gEkq6Ij8S4.ynpMa7QDc2.xJqiElxoFhtad18kUrv95W67UgpE2Hy', 'student');

-- Sample requests from Lama, assigned to Noura.
INSERT INTO COMPLAINTS (StudentID, CategoryID, AssignedStaffID, Title, Description, Priority, Status) VALUES
    ((SELECT UserID FROM (SELECT UserID FROM USERS WHERE Email = 'lama@yic.edu.sa') u),
     (SELECT CategoryID FROM CATEGORIES WHERE CategoryName = 'Service'),
     (SELECT UserID FROM (SELECT UserID FROM USERS WHERE Email = 'noura@yic.edu.sa') u), 'Late grade posting', 'Grades for CS382 quiz 2 are not posted yet.', 'Low', 'Assigned');
INSERT INTO SUGGESTIONS (StudentID, CategoryID, AssignedStaffID, Title, Description, Status) VALUES
    ((SELECT UserID FROM (SELECT UserID FROM USERS WHERE Email = 'lama@yic.edu.sa') u),
     (SELECT CategoryID FROM CATEGORIES WHERE CategoryName = 'Service'),
     (SELECT UserID FROM (SELECT UserID FROM USERS WHERE Email = 'noura@yic.edu.sa') u), 'Online appointment booking', 'Allow booking advisor meetings online.', 'Under Review');
