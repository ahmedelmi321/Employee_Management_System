-- =============================================
-- database.sql - Employee Management System
-- Safe to import into an existing database: nothing is dropped or overwritten
-- =============================================
CREATE DATABASE IF NOT EXISTS employee_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE employee_management;

CREATE TABLE IF NOT EXISTS departments (
  department_id INT AUTO_INCREMENT PRIMARY KEY,
  department_name VARCHAR(100) NOT NULL UNIQUE,
  location VARCHAR(100) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS employees (
  employee_id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  email VARCHAR(254) UNIQUE,
  phone VARCHAR(20) UNIQUE,
  gender ENUM('Male','Female') NOT NULL,
  date_of_birth DATE NULL,
  hire_date DATE NULL,
  salary DECIMAL(10,2) NULL,
  department_id INT NULL,
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  FOREIGN KEY (department_id) REFERENCES departments(department_id)
);

CREATE TABLE IF NOT EXISTS attendance (
  attendance_id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  attendance_date DATE NOT NULL,
  check_in TIME NULL,
  check_out TIME NULL,
  status ENUM('Present','Absent','Late','Leave') NOT NULL DEFAULT 'Present',
  UNIQUE KEY one_per_day (employee_id, attendance_date),
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NULL,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  sex ENUM('Male','Female') NOT NULL,
  phone VARCHAR(20) NOT NULL UNIQUE,
  email VARCHAR(254) NOT NULL UNIQUE,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('Admin','HR','Employee') NOT NULL DEFAULT 'Employee',
  profile_picture VARCHAR(255) NOT NULL DEFAULT 'default.png',
  status ENUM('Active','Not Active') NOT NULL DEFAULT 'Active',
  remember_token VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS site_content (
  content_id INT AUTO_INCREMENT PRIMARY KEY,
  section VARCHAR(20) NOT NULL,
  label VARCHAR(80) NOT NULL DEFAULT '',
  title VARCHAR(150) NOT NULL,
  body TEXT,
  image VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 1
);

-- Default admin account (username: admin, password: Admin@123)
INSERT IGNORE INTO users (first_name, last_name, sex, phone, email, username, password, role)
VALUES ('System','Admin','Male','0610000000','admin@example.com','admin',
        '$2y$12$ra8eCKKA49QsC/DhI6zyfu.x.X66iOKx7u9dz0LgnDkTukGHJRLkm','Admin');

-- Home page content (import this part once only)
INSERT INTO site_content (section, label, title, body, image, sort_order) VALUES
('sidebar','','About EMS','#about',NULL,1),
('sidebar','','Contact Us','#contact',NULL,2),
('sidebar','','Register','register.php',NULL,3),
('sidebar','','Login','login.php',NULL,4),
('hero','SMART PEOPLE MANAGEMENT','Manage your team.|Move work forward.','A simple, secure workspace to organize employee records and keep your team information in one place.','assets/images/team-meeting.jpg',1),
('about','ABOUT EMS','People are the strength of every organization.','EMS brings your employee information, departments and daily attendance together in one organized workspace. Our goal is to make people management clearer, faster and more reliable.',NULL,1),
('card','','Better teamwork','Keep your team connected and make important information easy to find.','assets/images/team-planning.jpg',1),
('card','','Organized management','Manage employee records and departments from one secure place.','assets/images/team-collaboration.jpg',2),
('feature','','Employee Records','',NULL,1),
('feature','','Department Management','',NULL,2),
('feature','','Attendance Tracking','',NULL,3),
('feature','','Secure User Access','',NULL,4),
('contact','CONTACT US','Need help with EMS?','Contact our team by phone or WhatsApp. We are ready to help.',NULL,1),
('number','','Phone','+252 611 494 736',NULL,1),
('number','','WhatsApp','+252 610 993 322\n+252 614 565 678',NULL,2),
('footer','','EMS. All rights reserved.','',NULL,1);

-- ---------- Salary payments ----------
CREATE TABLE IF NOT EXISTS payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  employee_id INT NOT NULL,
  pay_month CHAR(7) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  method VARCHAR(20) NOT NULL,
  paid_date DATE NOT NULL,
  UNIQUE KEY one_per_month (employee_id, pay_month),
  FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE
);
