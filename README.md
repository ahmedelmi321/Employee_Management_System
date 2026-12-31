# Employee Management System (EMS)

PHP 8+, MySQL and Tailwind CSS project using the user's existing `employee_management` database.

## Exact database tables used
- `departments`: `department_id`, `department_name`, `location`, `created_at`.
- `employees`: `employee_id`, first/last name, email, phone, gender, date of birth, hire date, salary, department_id, status.
- `attendance`: `attendance_id`, employee_id, attendance_date, check_in, check_out, status.
- `users`: `user_id`, employee_id, first/last name, sex, phone, email, username, password, role, profile_picture, status, remember_token.

## Features
Home, login, registration, dashboard, employee CRUD, department CRUD, attendance records, user management, field-level validation, PDO prepared statements, password hashing, CSRF tokens, Remember Me username cookie and five-minute session timeout.

## Group Seven
1. Name:Ahmed Elmi Qasim       ID:C1230307
2. Name:Safio Mohamed Ibrahim  ID:C1231019
3. Name:Anab Mukhtar Abdulle   ID:C1230338

## Setup
1. Copy this folder to `C:/xampp/htdocs/Employee_Management_System`.
2. Start Apache and MySQL in XAMPP.
3. In phpMyAdmin, import `database.sql` (once). Existing tables and data are kept; it adds the `site_content` table used by the home page.
4. Check `config.php` database credentials (XAMPP default: root, empty password).
5. Open `http://localhost/Employee_Management_System/`.
6. Admin login: `admin` / `Admin@123` (if you already had an admin account, its password is unchanged).

Sessions expire after 5 minutes of inactivity. Tailwind CDN needs internet access.
