-- =========================
-- DATABASE SCHEMA: CCDI Student Performance Management System
-- =========================

CREATE DATABASE IF NOT EXISTS ccdi_spms;
USE ccdi_spms;

-- Program Types Table
CREATE TABLE ProgramTypes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  programType VARCHAR(45) NOT NULL,
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status BOOLEAN DEFAULT TRUE
);

CREATE TABLE Programs (
  code VARCHAR(10) PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  description TEXT,
  program_type INT,
  total_units INT,
  total_years INT,  -- 
  status BOOLEAN DEFAULT TRUE,
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_program_type 
  FOREIGN KEY (program_type) REFERENCES ProgramTypes(id)
);


-- Courses Table
CREATE TABLE Courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL UNIQUE,
  title VARCHAR(100) NOT NULL,
  description TEXT,
  units INT,
  lab_units INT,
  lec_units INT,
  status BOOLEAN DEFAULT TRUE
);

-- Employee Departments Table
CREATE TABLE EmployeeDepartments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(45) NOT NULL
);

-- Employee Table
CREATE TABLE Employee (
  id INT AUTO_INCREMENT PRIMARY KEY,
  idnumber VARCHAR(10) NOT NULL UNIQUE,
  last VARCHAR(45),
  first VARCHAR(45),
  middle VARCHAR(45),
  address VARCHAR(100),
  city VARCHAR(65),
  municipality VARCHAR(65),
  postal_code VARCHAR(6),
  email VARCHAR(100) UNIQUE,
  contact_number VARCHAR(100),
  position VARCHAR(45),
  photo VARCHAR(100),
  status BOOLEAN DEFAULT TRUE,
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Teachers Table
CREATE TABLE Teachers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT,
  department_id INT,
  department_head INT,
  CONSTRAINT fk_teacher_employee FOREIGN KEY (employee_id) REFERENCES Employee(id),
  CONSTRAINT fk_teacher_department FOREIGN KEY (department_id) REFERENCES EmployeeDepartments(id),
  CONSTRAINT fk_department_head FOREIGN KEY (department_head) REFERENCES Employee(id)
);

-- Course Teachers Table
CREATE TABLE Course_Teachers (
  course_id INT,
  teacher_id INT,
  semester VARCHAR(7) DEFAULT '1st',
  academic_year VARCHAR(12) DEFAULT '',
  units INT DEFAULT 0,
  program VARCHAR(10) DEFAULT '',
  block VARCHAR(5) DEFAULT '',
  PRIMARY KEY (course_id, teacher_id, semester, academic_year),
  CONSTRAINT fk_ct_course FOREIGN KEY (course_id) REFERENCES Courses(id),
  CONSTRAINT fk_ct_teacher FOREIGN KEY (teacher_id) REFERENCES Teachers(id)
);

-- Curriculum Table
CREATE TABLE Curriculum (
  id INT AUTO_INCREMENT PRIMARY KEY,
  program VARCHAR(10),
  year INT,
  semester VARCHAR(7) DEFAULT '1st',
  effective_year INT,
  status BOOLEAN DEFAULT TRUE,
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_curriculum_program FOREIGN KEY (program) REFERENCES Programs(code)
);

-- Curriculum Courses Table
CREATE TABLE Curriculum_Courses (
  curriculum_id INT,
  courseid INT,
  teacher_id INT,
  PRIMARY KEY (curriculum_id, courseid, teacher_id),
  CONSTRAINT fk_cc_curriculum FOREIGN KEY (curriculum_id) REFERENCES Curriculum(id),
  CONSTRAINT fk_cc_course FOREIGN KEY (courseid) REFERENCES Courses(id),
  CONSTRAINT fk_cc_teacher FOREIGN KEY (teacher_id) REFERENCES Teachers(id)
);

-- Students Table
CREATE TABLE Students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  idnumber VARCHAR(15) NOT NULL UNIQUE,
  last VARCHAR(45),
  first VARCHAR(45),
  middle VARCHAR(45),
  address VARCHAR(100),
  city VARCHAR(65),
  municipality VARCHAR(65),
  postal_code VARCHAR(6),
  email VARCHAR(100) UNIQUE,
  contact_number VARCHAR(50),
  guardian VARCHAR(45),
  guardian_contact_number VARCHAR(50),
  photo VARCHAR(100),
  status BOOLEAN DEFAULT TRUE,
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admissions Table
CREATE TABLE Admissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admission_type VARCHAR(10) DEFAULT 'old',
  date DATETIME,
  semester VARCHAR(7) DEFAULT '1st',
  academic_year VARCHAR(12),
  student_id INT,
  program VARCHAR(10),
  year INT,
  total_units INT,
  isscholar BOOLEAN DEFAULT FALSE,
  scholarship_grant VARCHAR(100),
  discount FLOAT,
  discount_amount DECIMAL(10,2),
  total_assessment DECIMAL(10,2),
  balance DECIMAL(10,2),
  school_last_attended VARCHAR(100),
  school_last_addr VARCHAR(100),
  CONSTRAINT fk_admission_student FOREIGN KEY (student_id) REFERENCES Students(id),
  CONSTRAINT fk_admission_program FOREIGN KEY (program) REFERENCES Programs(code)
);

-- Rooms Table
CREATE TABLE Rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(15) NOT NULL
);

-- Admission Subjects Table
CREATE TABLE AdmissionSubjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admissions_id INT,
  course_id INT,
  day VARCHAR(10),
  time_from VARCHAR(8),
  time_to VARCHAR(8),
  room_id INT,
  block VARCHAR(5),
  teacher_id INT,
  midterm_grade FLOAT,
  final_grade FLOAT,
  sem_grade FLOAT,
  remarks VARCHAR(10),
  submission_status VARCHAR(20) DEFAULT 'pending',
  approval_status VARCHAR(20) DEFAULT 'pending',
  submitted_date TIMESTAMP NULL,
  approved_date TIMESTAMP NULL,
  UNIQUE KEY unique_admission_course_teacher (admissions_id, course_id, teacher_id),
  CONSTRAINT fk_as_admission FOREIGN KEY (admissions_id) REFERENCES Admissions(id),
  CONSTRAINT fk_as_course FOREIGN KEY (course_id) REFERENCES Courses(id),
  CONSTRAINT fk_as_room FOREIGN KEY (room_id) REFERENCES Rooms(id),
  CONSTRAINT fk_as_teacher FOREIGN KEY (teacher_id) REFERENCES Teachers(id)
);

-- Payments Table
CREATE TABLE Payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT,
  admissions_id INT,
  date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  reciept_number VARCHAR(10),
  amount_paid DECIMAL(10,2),
  description VARCHAR(100),
  CONSTRAINT fk_payment_student FOREIGN KEY (student_id) REFERENCES Students(id),
  CONSTRAINT fk_payment_admission FOREIGN KEY (admissions_id) REFERENCES Admissions(id)
);

-- User Accounts Table (for authentication)
CREATE TABLE UserAccounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  email VARCHAR(100) UNIQUE,
  user_type ENUM('student', 'faculty', 'registrar', 'admin') NOT NULL,
  student_id INT,
  teacher_id INT,
  employee_id INT,
  status BOOLEAN DEFAULT TRUE,
  created_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_user_student FOREIGN KEY (student_id) REFERENCES Students(id),
  CONSTRAINT fk_user_teacher FOREIGN KEY (teacher_id) REFERENCES Teachers(id),
  CONSTRAINT fk_user_employee FOREIGN KEY (employee_id) REFERENCES Employee(id)
);

-- Grade Submissions Table (for tracking submissions)
CREATE TABLE GradeSubmissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  teacher_id INT,
  admission_id INT,
  course_id INT,
  submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status VARCHAR(20) DEFAULT 'pending',
  comments TEXT,
  CONSTRAINT fk_gs_teacher FOREIGN KEY (teacher_id) REFERENCES Teachers(id),
  CONSTRAINT fk_gs_admission FOREIGN KEY (admission_id) REFERENCES Admissions(id),
  CONSTRAINT fk_gs_course FOREIGN KEY (course_id) REFERENCES Courses(id)
);
