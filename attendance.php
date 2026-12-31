<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// attendance.php - Attendance page (logged-in users only)
// Record attendance and list the latest records
// =============================================

// Load the settings, helper functions and check the login + session timeout
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin(); // only the Admin can open this page


// ---------- START VALUES ----------

// Errors shown under the fields
$errors = [];
$fieldErrors = [];


// ---------- RUN ONLY WHEN THE FORM IS SUBMITTED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token (stops forged requests)
    verify_csrf();

    // ---------- DELETE a record ----------
    if (isset($_POST['delete_id'])) {
        $q = $pdo->prepare('DELETE FROM attendance WHERE attendance_id = ?');
        $q->execute([(int) $_POST['delete_id']]);
        redirect('attendance.php?deleted=1');
    }

    // Step 1: read the form values
    $id       = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
    $employee = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);
    $date     = (string) ($_POST['attendance_date'] ?? '');
    $in       = (string) (substr((string) ($editing['check_in'] ?? $_POST['check_in'] ?? ''), 0, 5));
    $out      = (string) (substr((string) ($editing['check_out'] ?? $_POST['check_out'] ?? ''), 0, 5));
    $status   = (string) ($_POST['status'] ?? 'Present');

    // Step 2: validate the employee
    if (!$employee || $employee < 1) {
        $fieldErrors['employee'] = 'Select an employee.';
    }

    // Validate the date (format YYYY-MM-DD and a real date)
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        $fieldErrors['date'] = 'Enter a valid date.';
    }

    // Validate the check-in and check-out times (HH:MM, optional)
    foreach (['in' => $in, 'out' => $out] as $k => $v) {
        if ($v !== '' && !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $v)) {
            $fieldErrors[$k] = 'Enter a valid time.';
        }
    }

    // Check-out must not be before check-in
    if ($in !== '' && $out !== '' && $out < $in) {
        $fieldErrors['out'] = 'Check-out must be after check-in.';
    }

    // Status must be one of the allowed values
    if (!in_array($status, ['Present', 'Absent', 'Late', 'Leave'], true)) {
        $fieldErrors['status'] = 'Select a valid status.';
    }

    // Step 3: no errors, save the attendance
    if (!$fieldErrors) {

        // Insert the record; when the employee already has a record for that day, update it
        $q = $pdo->prepare('INSERT INTO attendance (employee_id, attendance_date, check_in, check_out, status)
                            VALUES (?, ?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE check_in = VALUES(check_in), check_out = VALUES(check_out), status = VALUES(status)');
        $values = [$employee, $date, $in ?: null, $out ?: null, $status];

        // Editing: update that record instead of inserting
        if ($id) {
            $q = $pdo->prepare('UPDATE attendance SET employee_id = ?, attendance_date = ?, check_in = ?, check_out = ?, status = ? WHERE attendance_id = ?');
            $values[] = $id;
        }

        try {
            $q->execute($values);
        } catch (PDOException $ex) {
            $fieldErrors['date'] = 'This employee already has a record for that date.';
        }

        // Go back to the page with a success message
        if (!$fieldErrors) {
            redirect('attendance.php?saved=1');
        }
    }
}


// ---------- EDIT MODE ----------
$editing = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM attendance WHERE attendance_id = ?');
    $q->execute([(int) $_GET['edit']]);
    $editing = $q->fetch() ?: null;
}

// ---------- DATA FOR THE PAGE ----------

// Active employees (for the dropdown)
$people = $pdo->query("SELECT employee_id, first_name, last_name FROM employees WHERE status = 'Active' ORDER BY first_name")->fetchAll();

// The latest 100 attendance records with the employee name
$rows = $pdo->query('SELECT a.*, e.first_name, e.last_name
                     FROM attendance a
                     JOIN employees e ON e.employee_id = a.employee_id
                     ORDER BY a.attendance_date DESC, a.attendance_id DESC
                     LIMIT 100')->fetchAll();
?>

<?php require 'includes/layout_top.php'; ?>

<!-- ---------- PAGE TITLE ---------- -->
<div class="content-page-head">
  <div>
    <span class="eyebrow">TIME & PRESENCE</span>
    <h1>Attendance</h1>
    <p>Record and review employee attendance.</p>
  </div>
</div>

<!-- ---------- MESSAGE ---------- -->
<?php if (isset($_GET['saved'])): ?>
  <div class="notice-success">Attendance saved successfully.</div>
<?php endif; ?>

<?php if (isset($_GET['deleted'])): ?>
  <div class="notice-success">Attendance record deleted.</div>
<?php endif; ?>

<!-- ---------- RECORD ATTENDANCE FORM ---------- -->
<section class="form-panel">
  <h2><?= $editing ? 'Update Attendance' : 'Record Attendance' ?></h2>

  <form method="post" novalidate>
    <input type="hidden" name="id" value="<?= (int) ($editing['attendance_id'] ?? 0) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

    <div class="register-grid">

      <!-- Employee -->
      <label>Employee
        <select name="employee_id" required>
          <option value="">Select Employee</option>
          <?php foreach ($people as $p): ?>
            <option value="<?= (int) $p['employee_id'] ?>" <?= (int) ($editing['employee_id'] ?? 0) === (int) $p['employee_id'] ? 'selected' : '' ?>><?= e($p['first_name'] . ' ' . $p['last_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <?php field_error($fieldErrors, 'employee'); ?>
      </label>

      <!-- Date (today by default) -->
      <label>Attendance Date
        <input type="date" name="attendance_date" value="<?= e($editing['attendance_date'] ?? $_POST['attendance_date'] ?? date('Y-m-d')) ?>" required>
        <?php field_error($fieldErrors, 'date'); ?>
      </label>

      <!-- Check in -->
      <label>Check In
        <input type="time" name="check_in" value="<?= e($_POST['check_in'] ?? '') ?>">
        <?php field_error($fieldErrors, 'in'); ?>
      </label>

      <!-- Check out -->
      <label>Check Out
        <input type="time" name="check_out" value="<?= e($_POST['check_out'] ?? '') ?>">
        <?php field_error($fieldErrors, 'out'); ?>
      </label>

      <!-- Status -->
      <label>Status
        <select name="status">
          <?php foreach (['Present', 'Absent', 'Late', 'Leave'] as $st): ?>
            <option <?= ($editing['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
          <?php endforeach; ?>
        </select>
        <?php field_error($fieldErrors, 'status'); ?>
      </label>

    </div>

    <button class="btn-primary">Save Attendance</button>
  </form>
</section>

<!-- ---------- ATTENDANCE TABLE ---------- -->
<section class="table-panel">
  <div class="panel-title">
    <h2>Attendance Records</h2>
    <span><?= count($rows) ?> recent records</span>
  </div>

  <div class="table-scroll">
    <table>
      <thead>
        <tr><th>Employee</th><th>Date</th><th>Check In</th><th>Check Out</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
            <td><?= e($r['attendance_date']) ?></td>
            <td><?= e($r['check_in'] ?? '—') ?></td>
            <td><?= e($r['check_out'] ?? '—') ?></td>
            <td><?= e($r['status']) ?></td>
            <td>
              <a class="edit-icon" href="attendance.php?edit=<?= (int) $r['attendance_id'] ?>">Edit</a>
              <form class="inline-form" method="post" onsubmit="return confirm('Delete this record?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="delete_id" value="<?= (int) $r['attendance_id'] ?>">
                <button class="delete-icon">×</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>

        <!-- No records yet -->
        <?php if (!$rows): ?>
          <tr><td colspan="6">No attendance records.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require 'includes/layout_bottom.php'; ?>

</body>
</html>
