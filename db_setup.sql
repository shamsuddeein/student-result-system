-- ==========================================================
-- Student Result Analysis and Visualization System
-- Database Initialization Script (MySQL 8.x)
-- ==========================================================
-- How to use this file:
-- 1. Open phpMyAdmin or your MySQL command line client.
-- 2. Import / Execute this entire SQL file to create the database,
--    tables, relationships, and constraints.
-- 3. To insert the default administrator user, generate a secure
--    bcrypt hash for the password 'Admin@1234' by running:
--      php -r "echo password_hash('Admin@1234', PASSWORD_DEFAULT);"
-- 4. Replace PASTE_HASH_HERE in the INSERT statement at the bottom
--    of this file with the generated hash, then run that query.
-- ==========================================================

CREATE DATABASE IF NOT EXISTS student_results
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_results;

-- ----------------------------------------------------------
-- Table: users
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','lecturer') NOT NULL DEFAULT 'lecturer',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Table: students
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reg_number  VARCHAR(50) NOT NULL UNIQUE,
    full_name   VARCHAR(200) NOT NULL,
    department  VARCHAR(150) NOT NULL,
    level       ENUM('ND1','ND2','HND1','HND2') NOT NULL,
    gender      ENUM('Male','Female') NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Table: courses
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS courses (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_name VARCHAR(200) NOT NULL,
    credit_unit TINYINT UNSIGNED NOT NULL,
    department  VARCHAR(150) NOT NULL,
    semester    ENUM('First','Second') NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Table: results
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS results (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id  INT UNSIGNED NOT NULL,
    course_id   INT UNSIGNED NOT NULL,
    score       DECIMAL(5,2) NOT NULL,
    grade       CHAR(2) NOT NULL,
    grade_point DECIMAL(3,1) NOT NULL,
    semester    ENUM('First','Second') NOT NULL,
    session     VARCHAR(20) NOT NULL,
    entered_by  INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_result_student FOREIGN KEY (student_id)
        REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_result_course FOREIGN KEY (course_id)
        REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT fk_result_user FOREIGN KEY (entered_by)
        REFERENCES users(id),
    UNIQUE KEY unique_result (student_id, course_id, semester, session)
) ENGINE=InnoDB;

-- ----------------------------------------------------------
-- Initial Admin User Seed Instructions:
-- Run: php -r "echo password_hash('Admin@1234', PASSWORD_DEFAULT);"
-- Replace PASTE_HASH_HERE with the output and run:
-- ----------------------------------------------------------
-- INSERT INTO users (name, email, password, role)
-- VALUES ('Administrator', 'admin@school.edu', 'PASTE_HASH_HERE', 'admin');
