-- Update Course_Teachers table to add missing columns if they don't exist
-- This migration adds semester, academic_year, units, program, and block columns

ALTER TABLE Course_Teachers ADD COLUMN semester VARCHAR(7) DEFAULT '1st' AFTER teacher_id;
ALTER TABLE Course_Teachers ADD COLUMN academic_year VARCHAR(12) DEFAULT '' AFTER semester;
ALTER TABLE Course_Teachers ADD COLUMN units INT DEFAULT 0 AFTER academic_year;
ALTER TABLE Course_Teachers ADD COLUMN program VARCHAR(10) DEFAULT '' AFTER units;
ALTER TABLE Course_Teachers ADD COLUMN block VARCHAR(5) DEFAULT '' AFTER program;

-- Update the primary key to include semester and academic_year to avoid duplicates
-- First, drop the old primary key
ALTER TABLE Course_Teachers DROP PRIMARY KEY;

-- Add the new composite primary key with semester and academic_year
ALTER TABLE Course_Teachers ADD PRIMARY KEY (course_id, teacher_id, semester, academic_year);

-- Re-add the foreign key constraints that were lost
ALTER TABLE Course_Teachers ADD CONSTRAINT fk_ct_course FOREIGN KEY (course_id) REFERENCES Courses(id);
ALTER TABLE Course_Teachers ADD CONSTRAINT fk_ct_teacher FOREIGN KEY (teacher_id) REFERENCES Teachers(id);
