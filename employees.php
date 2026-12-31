<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// employees.php - Employees page (logged-in users only)
// Add, update and list employees (delete is done in delete_employee.php)
// =============================================

// Load the settings, helper functions and check the login + session timeout
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin(); // only the Admin can open this page


// ---------- START VALUES ----------

// All error messages, and the errors shown under each field
$errors = [];
$fieldErrors = [];

// The employee being edited (null when adding a new one)
$editing = null;


// ---------- EDIT MODE: load the employee when ?edit=ID is in the address ----------
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    // Find the employee by id
    $q = $pdo->prepare('SELECT * FROM employees WHERE employee_id = ?');
    $q->execute([(int) $_GET['edit']]);

    // Use the row, or null when it does not exist
    $editing = $q->fetch() ?: null;
}


// ---------- RUN ONLY WHEN THE FORM IS SUBMITTED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token (stops forged requests)
    verify_csrf();

    // Step 1: read the form values (id is 0 when adding a new employee)
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;

    // Names, email and phone are checked by the helper functions
    $first = validate_person_name((string) ($_POST['first_name'] ?? ''), 'First name', $errors);
    $last  = validate_person_name((string) ($_POST['last_name'] ?? ''), 'Last name', $errors);
    $email = validate_email((string) ($_POST['email'] ?? ''), $errors);
    $phone = validate_phone((string) ($_POST['phone'] ?? ''), $errors);

    // Department must be chosen
    $dept = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT);
    if (!$dept || $dept < 1) {
        $errors[] = 'Select a valid department.';
    }

    // Status must be Active or Inactive
    $status = (string) ($_POST['status'] ?? 'Active');
    if (!in_array($status, ['Active', 'Inactive'], true)) {
        $errors[] = 'Select a valid status.';
    }

    // Gender must be Male or Female
    $gender = (string) ($_POST['gender'] ?? 'Male');
    if (!in_array($gender, ['Male', 'Female'], true)) {
        $errors[] = 'Select a valid gender.';
    }

    // Dates (optional)
    $dob  = (string) ($_POST['date_of_birth'] ?? '');
    $hire = (string) ($_POST['hire_date'] ?? '');

    if (!valid_date($dob) || !valid_date($hire)) {
        $errors[] = 'Enter a valid date.';
    }

    // Salary (optional) must be a number that is not negative
    $salary = trim((string) ($_POST['salary'] ?? ''));
    if ($salary !== '' && (!is_numeric($salary) || (float) $salary < 0)) {
        $errors[] = 'Salary must be a valid non-negative amount.';
    }

    // Step 2: email and phone must not belong to another employee
    $q = $pdo->prepare('SELECT COUNT(*) FROM employees WHERE (email = ? OR phone = ?) AND employee_id <> ?');
    $q->execute([$email, $phone, $id]);
    if ((int) $q->fetchColumn()) {
        $errors[] = 'Email or phone is already assigned to another employee.';
    }

    // Step 3: show every error under its own field
    foreach ($errors as $m) {
        if (str_contains($m, 'First name')) {
            $fieldErrors['first_name'][] = $m;
        } elseif (str_contains($m, 'Last name')) {
            $fieldErrors['last_name'][] = $m;
        } elseif (str_contains($m, 'email') || str_contains($m, 'Email')) {
            $fieldErrors['email'][] = $m;
        } elseif (str_contains($m, 'phone') || str_contains($m, 'Phone')) {
            $fieldErrors['phone'][] = $m;
        } elseif (str_contains($m, 'department')) {
            $fieldErrors['department_id'][] = $m;
        } elseif (str_contains($m, 'status')) {
            $fieldErrors['status'][] = $m;
        } elseif (str_contains($m, 'gender')) {
            $fieldErrors['gender'][] = $m;
        } elseif (str_contains($m, 'date')) {
            $fieldErrors['date'][] = $m;
        } elseif (str_contains($m, 'Salary')) {
            $fieldErrors['salary'][] = $m;
        }
    }

    // Step 4: no errors, save the employee
    if (!$errors) {

        // Same values are used for both UPDATE and INSERT (empty values are saved as NULL)
        $values = [
            $first,
            $last,
            $email ?: null,
            $phone ?: null,
            $gender,
            $dob ?: null,
            $hire ?: null,
            $salary === '' ? null : (float) $salary,
            $dept,
            $status
        ];

        if ($id) {
            // Existing employee: update the record
            $q = $pdo->prepare('UPDATE employees
                                SET first_name = ?, last_name = ?, email = ?, phone = ?, gender = ?,
                                    date_of_birth = ?, hire_date = ?, salary = ?, department_id = ?, status = ?
                                WHERE employee_id = ?');
            $q->execute([...$values, $id]);
        } else {
            // New employee: insert a record
            $q = $pdo->prepare('INSERT INTO employees (first_name, last_name, email, phone, gender, date_of_birth, hire_date, salary, department_id, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $q->execute($values);
        }

        // Go back to the page with a success message
        redirect('employees.php?saved=1');
    }
}


// ---------- DATA FOR THE PAGE ----------

// All departments (for the dropdown)
$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();

// All employees with their department name (for the table)
$employees = $pdo->query('SELECT e.*, d.department_name
                          FROM employees e
                          LEFT JOIN departments d ON d.department_id = e.department_id
                          ORDER BY e.employee_id DESC')->fetchAll();
?>

<?php require 'includes/layout_top.php'; ?>

<!-- ---------- PAGE TITLE ---------- -->
<div class="content-page-head">
  <div>
    <span class="eyebrow">TEAM MANAGEMENT</span>
    <h1>Employees</h1>
    <p>Manage employee records and department assignments.</p>
  </div>
  <a class="btn-primary" href="#employee-form">＋ Add Employee</a>
</div>

<!-- ---------- MESSAGES ---------- -->
<?php if (isset($_GET['saved'])): ?>
  <div class="notice-success">Employee record saved successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
  <div class="notice-success">Employee record deleted.</div>
<?php endif; ?>

<!-- ---------- ADD / UPDATE FORM ---------- -->
<section class="form-panel" id="employee-form">
  <h2><?= $editing ? 'Update Employee' : 'Add Employee' ?></h2>

  <form method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($editing['employee_id'] ?? 0) ?>">

    <div class="register-grid">

      <!-- First name -->
      <label>First Name
        <input name="first_name" value="<?= e(form_value($editing, 'first_name')) ?>" required>
        <?php field_error($fieldErrors, 'first_name'); ?>
      </label>

      <!-- Last name -->
      <label>Last Name
        <input name="last_name" value="<?= e(form_value($editing, 'last_name')) ?>" required>
        <?php field_error($fieldErrors, 'last_name'); ?>
      </label>

      <!-- Email -->
      <label>Email
        <input type="email" name="email" value="<?= e(form_value($editing, 'email')) ?>" required>
        <?php field_error($fieldErrors, 'email'); ?>
      </label>

      <!-- Phone -->
      <label>Phone
        <input name="phone" value="<?= e(form_value($editing, 'phone')) ?>" placeholder="0612345678" required>
        <?php field_error($fieldErrors, 'phone'); ?>
      </label>

      <!-- Gender -->
      <label>Gender
        <select name="gender">
          <option value="Male" <?= form_value($editing, 'gender', 'Male') === 'Male' ? 'selected' : '' ?>>Male</option>
          <option value="Female" <?= form_value($editing, 'gender', '') === 'Female' ? 'selected' : '' ?>>Female</option>
        </select>
        <?php field_error($fieldErrors, 'gender'); ?>
      </label>

      <!-- Date of birth -->
      <label>Date of Birth
        <input type="date" name="date_of_birth" value="<?= e(form_value($editing, 'date_of_birth')) ?>">
      </label>

      <!-- Hire date -->
      <label>Hire Date
        <input type="date" name="hire_date" value="<?= e(form_value($editing, 'hire_date')) ?>">
        <?php field_error($fieldErrors, 'date'); ?>
      </label>

      <!-- Salary -->
      <label>Salary
        <input type="number" name="salary" min="0" step="0.01" value="<?= e((string) form_value($editing, 'salary')) ?>">
        <?php field_error($fieldErrors, 'salary'); ?>
      </label>

      <!-- Department -->
      <label>Department
        <select name="department_id" required>
          <option value="">Select Department</option>
          <?php foreach ($departments as $d): ?>
            <option value="<?= (int) $d['department_id'] ?>" <?= (int) form_value($editing, 'department_id', 0) === (int) $d['department_id'] ? 'selected' : '' ?>>
              <?= e($d['department_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php field_error($fieldErrors, 'department_id'); ?>
      </label>

      <!-- Status -->
      <label>Status
        <select name="status">
          <option <?= ($editing['status'] ?? 'Active') === 'Active' ? 'selected' : '' ?>>Active</option>
          <option <?= ($editing['status'] ?? '') === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <?php field_error($fieldErrors, 'status'); ?>
      </label>

    </div>

    <!-- Buttons -->
    <button class="btn-primary">Save Employee</button>
    <a class="btn-secondary" href="employees.php">Reset</a>
  </form>
</section>

<!-- ---------- EMPLOYEE TABLE ---------- -->
<section class="table-panel">
  <div class="panel-title">
    <h2>Employee Directory</h2>
    <span><?= count($employees) ?> records</span>
  </div>

  <div class="table-scroll">
    <table>
      <thead>
        <tr><th>#</th><th>Name</th><th>Email</th><th>Phone</th><th>Department</th><th>Status</th><th>Action</th></tr>
      </thead>
      <tbody>
        <?php foreach ($employees as $i => $emp): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></td>
            <td><?= e($emp['email']) ?></td>
            <td><?= e($emp['phone']) ?></td>
            <td><?= e($emp['department_name']) ?></td>
            <td><span class="status-pill"><?= e($emp['status']) ?></span></td>
            <td>
              <!-- Edit button -->
              <a class="edit-icon" href="employees.php?edit=<?= (int) $emp['employee_id'] ?>">✎</a>
              <!-- Delete button (asks for confirmation, sends a POST request) -->
              <form class="inline-form" action="delete_employee.php" method="post" onsubmit="return confirm('Delete this employee?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $emp['employee_id'] ?>">
                <button class="delete-icon">×</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>

        <!-- No employees yet -->
        <?php if (!$employees): ?>
          <tr><td colspan="7">No employee records found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require 'includes/layout_bottom.php'; ?>

</body>
</html>
