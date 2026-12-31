<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// departments.php - Departments page (logged-in users only)
// Add, update, delete and list departments
// =============================================

// Load the settings, helper functions and check the login + session timeout
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin(); // only the Admin can open this page


// ---------- START VALUES ----------

// Error message shown at the top of the page
$error = '';

// The department being edited (null when adding a new one)
$edit = null;


// ---------- EDIT MODE: load the department when ?edit=ID is in the address ----------
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    // Find the department by id
    $q = $pdo->prepare('SELECT * FROM departments WHERE department_id = ?');
    $q->execute([(int) $_GET['edit']]);

    // Use the row, or null when it does not exist
    $edit = $q->fetch() ?: null;
}


// ---------- RUN ONLY WHEN A FORM IS SUBMITTED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token (stops forged requests)
    verify_csrf();

    if (isset($_POST['delete_id'])) {

        // ---------- DELETE a department ----------
        try {
            $q = $pdo->prepare('DELETE FROM departments WHERE department_id = ?');
            $q->execute([(int) $_POST['delete_id']]);

            // Deleted: go back with a message
            redirect('departments.php?deleted=1');
        } catch (PDOException $e) {
            // The database refuses when employees still belong to the department
            $error = 'Cannot delete a department while employees are assigned to it.';
        }

    } else {

        // ---------- SAVE a department (add or update) ----------

        // Step 1: read the form values (id is 0 when adding a new department)
        $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $name     = trim((string) ($_POST['department_name'] ?? ''));
        $location = trim((string) ($_POST['location'] ?? ''));

        // Step 2: validate the name (2-100 characters, letters, numbers, spaces, & ' -)
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !preg_match("/^[\\p{L}0-9 &'-]+$/u", $name)) {
            $error = 'Department name must be 2–100 valid characters.';
        } else {

            // Step 3: save in the database
            try {
                if ($id) {
                    // Existing department: update it
                    $q = $pdo->prepare('UPDATE departments SET department_name = ?, location = ? WHERE department_id = ?');
                    $q->execute([$name, $location ?: null, $id]);
                } else {
                    // New department: insert it
                    $q = $pdo->prepare('INSERT INTO departments (department_name, location) VALUES (?, ?)');
                    $q->execute([$name, $location ?: null]);
                }

                // Saved: go back with a message
                redirect('departments.php?saved=1');
            } catch (PDOException $e) {
                // The name is already used by another department
                $error = 'This department already exists or is currently assigned to employees.';
            }
        }
    }
}


// ---------- DATA FOR THE PAGE: departments with the number of employees ----------
$rows = $pdo->query('SELECT d.*, COUNT(e.employee_id) employee_count
                     FROM departments d
                     LEFT JOIN employees e ON e.department_id = d.department_id
                     GROUP BY d.department_id
                     ORDER BY d.department_name')->fetchAll();
?>

<?php require 'includes/layout_top.php'; ?>

<!-- ---------- PAGE TITLE ---------- -->
<div class="content-page-head">
  <div>
    <span class="eyebrow">ORGANIZATION</span>
    <h1>Departments</h1>
    <p>Create and maintain company departments.</p>
  </div>
</div>

<!-- ---------- MESSAGES ---------- -->
<?php if ($error): ?>
  <div class="notice-error"><?= e($error) ?></div>
<?php endif; ?>
<?php if (isset($_GET['saved']) || isset($_GET['deleted'])): ?>
  <div class="notice-success">Department list updated.</div>
<?php endif; ?>

<!-- ---------- ADD / EDIT FORM ---------- -->
<section class="form-panel">
  <h2><?= $edit ? 'Edit Department' : 'Add Department' ?></h2>

  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int) ($edit['department_id'] ?? 0) ?>">

    <!-- Department name -->
    <label class="single-field">Department Name
      <input name="department_name" maxlength="100" required value="<?= e($edit['department_name'] ?? '') ?>">
    </label>

    <!-- Location -->
    <label class="single-field">Location
      <input name="location" maxlength="100" value="<?= e($edit['location'] ?? '') ?>">
    </label>

    <button class="btn-primary">Save Department</button>
  </form>
</section>

<!-- ---------- DEPARTMENTS TABLE ---------- -->
<section class="table-panel">
  <div class="table-scroll">
    <table>
      <thead>
        <tr><th>Department</th><th>Location</th><th>Employees</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['department_name']) ?></td>
            <td><?= e($r['location'] ?? '—') ?></td>
            <td><?= (int) $r['employee_count'] ?></td>
            <td>
              <!-- Edit button -->
              <a class="edit-icon" href="departments.php?edit=<?= (int) $r['department_id'] ?>">Edit</a>
              <!-- Delete button (asks for confirmation) -->
              <form class="inline-form" method="post" onsubmit="return confirm('Delete department?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="delete_id" value="<?= (int) $r['department_id'] ?>">
                <button class="delete-icon">×</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require 'includes/layout_bottom.php'; ?>

</body>
</html>
