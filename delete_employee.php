<?php
// =============================================
// delete_employee.php - Delete one employee (POST only)
// =============================================

// Load the settings, helper functions and check the login
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin(); // only the Admin can open this page

// Only the POST method is allowed (not links typed in the browser)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

// Check the CSRF token
verify_csrf();

// Read the employee id and make sure it is a positive number
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Invalid employee ID.');
}

// Delete the employee from the database
$stmt = $pdo->prepare('DELETE FROM employees WHERE employee_id = ?');
$stmt->execute([$id]);

// Go back to the employees page with a message
redirect('employees.php?deleted=1');
