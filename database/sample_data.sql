-- =========================
-- SAMPLE DATA FOR CCDI SPMS
-- =========================

USE ccdi_spms;

-- Insert Program Types
INSERT INTO ProgramTypes (programType) VALUES 
('Certificate'),
('Diploma'),
('Associate Degree');

-- Insert Programs
INSERT INTO Programs (code, title, description, program_type, total_units, total_years) VALUES 
('CCNA', 'Cisco Certified Network Associate', 'Network Administration Program', 1, 36, 1),
('CCNP', 'Cisco Certified Network Professional', 'Advanced Network Administration', 2, 48, 2),
('WEBDEV', 'Web Development', 'Full Stack Web Development Program', 2, 42, 2);


-- Insert Courses
INSERT INTO Courses (code, title, description, units, lab_units, lec_units) VALUES 
('CS101', 'Introduction to Computing', 'Fundamentals of Computer Science', 3, 1, 2),
('CS102', 'Programming Fundamentals', 'Basic Programming Concepts', 3, 1, 2),
('CS201', 'Database Management', 'SQL and Database Design', 3, 1, 2),
('CS202', 'Web Development I', 'HTML, CSS, JavaScript Basics', 3, 1, 2),
('CS203', 'Web Development II', 'Advanced Web Technologies', 3, 1, 2),
('CS204', 'Network Administration', 'Network Setup and Management', 3, 1, 2);

-- Insert Employee Departments
INSERT INTO EmployeeDepartments (name) VALUES 
('IT Department'),
('Academic Affairs'),
('Administration');

-- Insert Employees (Faculty)
INSERT INTO Employee (idnumber, last, first, middle, address, city, municipality, postal_code, email, contact_number, position) VALUES 
('EMP001', 'Santos', 'Maria', 'Cruz', '123 Main St', 'Sorsogon', 'Sorsogon City', '4700', 'maria.santos@ccdi.edu.ph', '09171234567', 'Instructor'),
('EMP002', 'Reyes', 'Juan', 'Dela', '456 Oak Ave', 'Sorsogon', 'Sorsogon City', '4700', 'juan.reyes@ccdi.edu.ph', '09171234568', 'Instructor'),
('EMP003', 'Garcia', 'Ana', 'Lopez', '789 Pine Rd', 'Sorsogon', 'Sorsogon City', '4700', 'ana.garcia@ccdi.edu.ph', '09171234569', 'Registrar');

-- Insert Teachers
INSERT INTO Teachers (employee_id, department_id) VALUES 
(1, 1),
(2, 1);

-- Insert Students
INSERT INTO Students (idnumber, last, first, middle, address, city, municipality, postal_code, email, contact_number, guardian, guardian_contact_number) VALUES 
('STU001', 'Aquino', 'Carlos', 'Mendoza', '321 Elm St', 'Sorsogon', 'Sorsogon City', '4700', 'carlos.aquino@student.ccdi.edu.ph', '09181234567', 'Maria Aquino', '09181234567'),
('STU002', 'Bautista', 'Rosa', 'Santos', '654 Maple Dr', 'Sorsogon', 'Sorsogon City', '4700', 'rosa.bautista@student.ccdi.edu.ph', '09181234568', 'Juan Bautista', '09181234568'),
('STU003', 'Castillo', 'Miguel', 'Torres', '987 Cedar Ln', 'Sorsogon', 'Sorsogon City', '4700', 'miguel.castillo@student.ccdi.edu.ph', '09181234569', 'Pedro Castillo', '09181234569'),
('STU004', 'Diaz', 'Sofia', 'Fernandez', '147 Birch Way', 'Sorsogon', 'Sorsogon City', '4700', 'sofia.diaz@student.ccdi.edu.ph', '09181234570', 'Carmen Diaz', '09181234570'),
('STU005', 'Espinoza', 'Luis', 'Morales', '258 Spruce St', 'Sorsogon', 'Sorsogon City', '4700', 'luis.espinoza@student.ccdi.edu.ph', '09181234571', 'Antonio Espinoza', '09181234571');

-- Insert Curriculum
INSERT INTO Curriculum (program, year, semester, effective_year) VALUES 
('CCNA', 1, '1st', 2024),
('CCNA', 1, '2nd', 2024),
('WEBDEV', 1, '1st', 2024),
('WEBDEV', 1, '2nd', 2024);

-- Insert Curriculum Courses
INSERT INTO Curriculum_Courses (curriculum_id, courseid, teacher_id) VALUES 
(1, 1, 1),
(1, 2, 2),
(1, 3, 1),
(2, 4, 2),
(2, 5, 1),
(3, 1, 1),
(3, 2, 2),
(4, 4, 1),
(4, 5, 2);

-- Insert Rooms
INSERT INTO Rooms (name) VALUES 
('Room 101'),
('Room 102'),
('Lab 201'),
('Lab 202');

-- Insert Admissions
INSERT INTO Admissions (admission_type, date, semester, academic_year, student_id, program, year, total_units) VALUES 
('new', '2024-06-01 10:00:00', '1st', '2024-2025', 1, 'CCNA', 1, 12),
('new', '2024-06-01 10:30:00', '1st', '2024-2025', 2, 'CCNA', 1, 12),
('new', '2024-06-01 11:00:00', '1st', '2024-2025', 3, 'WEBDEV', 1, 12),
('new', '2024-06-01 11:30:00', '1st', '2024-2025', 4, 'WEBDEV', 1, 12),
('new', '2024-06-01 12:00:00', '1st', '2024-2025', 5, 'CCNA', 1, 12);

-- Insert Admission Subjects (Grades)
INSERT INTO AdmissionSubjects (admissions_id, course_id, day, time_from, time_to, room_id, block, teacher_id, midterm_grade, final_grade, sem_grade, remarks, submission_status, approval_status) VALUES 
(1, 1, 'MWF', '08:00', '09:00', 1, 'A', 1, 85.5, 88.0, 86.75, 'Passed', 'submitted', 'approved'),
(1, 2, 'TTh', '09:00', '10:30', 2, 'A', 2, 82.0, 85.5, 83.75, 'Passed', 'submitted', 'approved'),
(1, 3, 'MWF', '10:00', '11:00', 3, 'A', 1, 78.5, 81.0, 79.75, 'Passed', 'submitted', 'approved'),
(2, 1, 'MWF', '08:00', '09:00', 1, 'A', 1, 90.0, 92.5, 91.25, 'Passed', 'submitted', 'approved'),
(2, 2, 'TTh', '09:00', '10:30', 2, 'A', 2, 88.5, 90.0, 89.25, 'Passed', 'submitted', 'approved'),
(2, 3, 'MWF', '10:00', '11:00', 3, 'A', 1, 85.0, 87.5, 86.25, 'Passed', 'submitted', 'approved'),
(3, 1, 'MWF', '08:00', '09:00', 1, 'B', 1, 75.0, 78.0, 76.5, 'Passed', 'submitted', 'approved'),
(3, 2, 'TTh', '09:00', '10:30', 2, 'B', 2, 80.5, 83.0, 81.75, 'Passed', 'submitted', 'approved'),
(4, 1, 'MWF', '08:00', '09:00', 1, 'B', 1, 88.0, 90.5, 89.25, 'Passed', 'submitted', 'approved'),
(4, 2, 'TTh', '09:00', '10:30', 2, 'B', 2, 85.5, 88.0, 86.75, 'Passed', 'submitted', 'approved'),
(5, 1, 'MWF', '08:00', '09:00', 1, 'A', 1, 72.0, 75.5, 73.75, 'Passed', 'submitted', 'pending'),
(5, 2, 'TTh', '09:00', '10:30', 2, 'A', 2, 76.5, 79.0, 77.75, 'Passed', 'pending', 'pending');

-- Insert User Accounts
INSERT INTO UserAccounts (username, password, email, user_type, student_id, status) VALUES 
('carlos.aquino', '$2y$10$YourHashedPasswordHere1', 'carlos.aquino@student.ccdi.edu.ph', 'student', 1, TRUE),
('rosa.bautista', '$2y$10$YourHashedPasswordHere2', 'rosa.bautista@student.ccdi.edu.ph', 'student', 2, TRUE),
('miguel.castillo', '$2y$10$YourHashedPasswordHere3', 'miguel.castillo@student.ccdi.edu.ph', 'student', 3, TRUE),
('sofia.diaz', '$2y$10$YourHashedPasswordHere4', 'sofia.diaz@student.ccdi.edu.ph', 'student', 4, TRUE),
('luis.espinoza', '$2y$10$YourHashedPasswordHere5', 'luis.espinoza@student.ccdi.edu.ph', 'student', 5, TRUE);

INSERT INTO UserAccounts (username, password, email, user_type, teacher_id, status) VALUES 
('maria.santos', '$2y$10$YourHashedPasswordHere6', 'maria.santos@ccdi.edu.ph', 'faculty', 1, TRUE),
('juan.reyes', '$2y$10$YourHashedPasswordHere7', 'juan.reyes@ccdi.edu.ph', 'faculty', 2, TRUE);

INSERT INTO UserAccounts (username, password, email, user_type, employee_id, status) VALUES 
('ana.garcia', '$2y$10$YourHashedPasswordHere8', 'ana.garcia@ccdi.edu.ph', 'registrar', 3, TRUE),
('admin', '$2y$10$YourHashedPasswordHere9', 'admin@ccdi.edu.ph', 'admin', NULL, TRUE);

-- Note: Passwords are hashed with bcrypt. For testing:
-- Username: carlos.aquino, Password: password123
-- Username: maria.santos, Password: password123
-- Username: ana.garcia, Password: password123
-- Username: admin, Password: admin123
