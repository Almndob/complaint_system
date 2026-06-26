-- Complaint Management System Database Schema
-- Version 1.0
-- May 09, 2025

-- SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
-- START TRANSACTION;
-- SET time_zone = "+00:00";

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--
DROP TABLE IF EXISTS roles;
CREATE TABLE roles (
  role_id int NOT NULL AUTO_INCREMENT,
  role_name varchar(50) NOT NULL,
  PRIMARY KEY (role_id),
  UNIQUE KEY role_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO roles (role_id, role_name) VALUES
(5, 'admin'),
(3, 'employee'),
(4, 'guardian'),
(1, 'student'),
(2, 'teacher');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--
DROP TABLE IF EXISTS departments;
CREATE TABLE departments (
  department_id int NOT NULL AUTO_INCREMENT,
  department_name varchar(255) NOT NULL,
  description text,
  PRIMARY KEY (department_id),
  UNIQUE KEY department_name (department_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO departments (department_id, department_name, description) VALUES
(1, 'Ministry of Finance', 'Handles all financial matters, including salary loans and budget inquiries.'),
(2, 'Ministry of Education', 'Manages educational policies, curriculum, grade appeals, and school-related issues.'),
(3, 'Human Resources', 'Handles employee-related matters, recruitment, and internal services.'),
(4, 'Student Affairs', 'Dedicated to student support, services, and activities.'),
(5, 'Facilities Management', 'Responsible for building maintenance, infrastructure, and campus services.');

-- --------------------------------------------------------

--
-- Table structure for table `request_types`
--
DROP TABLE IF EXISTS request_types;
CREATE TABLE request_types (
  request_type_id int NOT NULL AUTO_INCREMENT,
  request_type_name varchar(255) NOT NULL,
  department_id int NOT NULL,
  description text,
  PRIMARY KEY (request_type_id),
  KEY department_id (department_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `request_types`
--

INSERT INTO request_types (request_type_id, request_type_name, department_id, description) VALUES
(1, 'Salary Loan Application', 1, 'Request for a salary loan.'),
(2, 'Budget Inquiry', 1, 'Inquiry about budget allocations or expenditures.'),
(3, 'Grade Appeal', 2, 'Appeal for a review of an academic grade.'),
(4, 'Curriculum Feedback', 2, 'Feedback or suggestions regarding the curriculum.'),
(5, 'Service Termination Request', 3, 'Request to terminate a service or contract.'),
(6, 'Building Maintenance Issue', 5, 'Report an issue related to building maintenance or facilities.'),
(7, 'IT Support Request', 3, 'Request for IT assistance or support.'),
(8, 'Enrollment Query', 4, 'Questions regarding student enrollment procedures.');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--
DROP TABLE IF EXISTS users;
CREATE TABLE users(
  user_id int NOT NULL AUTO_INCREMENT,
  full_name varchar(255) NOT NULL,
  id_number varchar(50) NOT NULL,
  email varchar(255) NOT NULL,
  mobile varchar(20) DEFAULT NULL,
  username varchar(100) NOT NULL,
  password_hash varchar(255) NOT NULL,
  role_id int NOT NULL,
  registration_date timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  last_login_date timestamp NULL DEFAULT NULL,
  is_active tinyint(1) DEFAULT '1',
  PRIMARY KEY (user_id),
  UNIQUE KEY id_number (id_number),
  UNIQUE KEY email (email),
  UNIQUE KEY username (username),
  KEY role_id (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--
-- Example Admin User (password: adminpassword)
INSERT INTO users (full_name, id_number, email, mobile, username, password_hash, role_id, is_active) VALUES
('Admin User', 'ADMIN001', 'admin@cms.com', '1234567890', 'admin', '$2y$12$J8yP9gL1kI2nO3pQ4rS5t.Ur0zL.rN6fX.YgC8wB7jK6sE9tD0uG.', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--
DROP TABLE IF EXISTS requests;
CREATE TABLE requests (
  request_id int NOT NULL AUTO_INCREMENT,
  user_id int NOT NULL,
  request_code varchar(50) NOT NULL,
  department_id int NOT NULL,
  request_type_id int NOT NULL,
  title varchar(255) NOT NULL,
  description text NOT NULL,
  submission_date timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  status enum('Submitted','In Process','Completed','Rejected') NOT NULL DEFAULT 'Submitted',
  last_update_date timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  assigned_to_user_id int DEFAULT NULL,
  PRIMARY KEY (request_id),
  KEY user_id (user_id),
  KEY department_id (department_id),
  KEY request_type_id (request_type_id),
  KEY assigned_to_user_id (assigned_to_user_id),
  KEY request_code (request_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `request_updates`
--
DROP TABLE IF EXISTS request_updates;
CREATE TABLE request_updates (
  update_id int NOT NULL AUTO_INCREMENT,
  request_id int NOT NULL,
  updated_by_user_id int NOT NULL,
  update_time timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  previous_status enum('Submitted','In Process','Completed','Rejected') DEFAULT NULL,
  new_status enum('Submitted','In Process','Completed','Rejected') NOT NULL,
  notes text,
  PRIMARY KEY (update_id),
  KEY request_id (request_id),
  KEY updated_by_user_id (updated_by_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attachments`
--
DROP TABLE IF EXISTS attachments;
CREATE TABLE attachments (
  attachment_id int NOT NULL AUTO_INCREMENT,
  request_id int NOT NULL,
  file_name_original varchar(255) NOT NULL,
  file_path_on_server varchar(255) NOT NULL,
  file_mime_type varchar(100) DEFAULT NULL,
  file_size_bytes int DEFAULT NULL,
  upload_date timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (attachment_id),
  KEY request_id (request_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `request_types`
--
ALTER TABLE request_types
  ADD CONSTRAINT request_types_ibfk_1 FOREIGN KEY (department_id) REFERENCES departments (department_id);

--
-- Constraints for table `users`
--
ALTER TABLE users
  ADD CONSTRAINT users_ibfk_1 FOREIGN KEY (role_id) REFERENCES roles (role_id);

--
-- Constraints for table `requests`
--
ALTER TABLE requests
  ADD CONSTRAINT requests_ibfk_1 FOREIGN KEY (user_id) REFERENCES users (user_id),
  ADD CONSTRAINT requests_ibfk_2 FOREIGN KEY (department_id) REFERENCES departments(department_id),
  ADD CONSTRAINT requests_ibfk_3 FOREIGN KEY (request_type_id) REFERENCES request_types (request_type_id),
  ADD CONSTRAINT requests_ibfk_4 FOREIGN KEY (assigned_to_user_id) REFERENCES users (user_id);

--
-- Constraints for table `request_updates`
--
ALTER TABLE request_updates
  ADD CONSTRAINT request_updates_ibfk_1 FOREIGN KEY (request_id) REFERENCES requests (request_id),
  ADD CONSTRAINT request_updates_ibfk_2 FOREIGN KEY (updated_by_user_id) REFERENCES users (user_id);

--
-- Constraints for table `attachments`
--
ALTER TABLE attachments
  ADD CONSTRAINT attachments_ibfk_1 FOREIGN KEY (request_id) REFERENCES requests (request_id);

COMMIT;

