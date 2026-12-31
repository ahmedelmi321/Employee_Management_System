<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">
<?php
// =============================================
// payments.php - Salary payments (insert, update, delete)
// =============================================
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin();

$methods = ['Cash', 'Bank', 'EVC Plus'];
$errors = [];

// Payment being edited
$q = $pdo->prepare('SELECT * FROM payments WHERE payment_id = ?');
$q->execute([filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0]);
$editing = $q->fetch() ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['delete_id'])) {
        $q = $pdo->prepare('DELETE FROM payments WHERE payment_id = ?');
        $q->execute([(int) $_POST['delete_id']]);
        redirect('payments.php?done=1');
    }

    $employee = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT) ?: 0;
    $month    = (string) ($_POST['pay_month'] ?? '');
    $amount   = (string) ($_POST['amount'] ?? '');
    $method   = (string) ($_POST['method'] ?? '');
    $date     = (string) ($_POST['paid_date'] ?? '');

    // Validate every field
    if (!$employee) {
        $errors[] = 'Select an employee.';
    }
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        $errors[] = 'Enter a valid month (YYYY-MM).';
    }
    if (!is_numeric($amount) || (float) $amount <= 0 || (float) $amount > 99999999) {
        $errors[] = 'Enter a valid amount.';
    }
    if (!in_array($method, $methods, true)) {
        $errors[] = 'Select a valid payment method.';
    }
    if ($date === '' || !valid_date($date)) {
        $errors[] = 'Enter a valid payment date.';
    }

    if (!$errors) {
        $values = [$employee, $month, (float) $amount, $method, $date];
        if ($editing) {
            $q = $pdo->prepare('UPDATE payments SET employee_id = ?, pay_month = ?, amount = ?, method = ?, paid_date = ? WHERE payment_id = ?');
            $values[] = $editing['payment_id'];
        } else {
            $q = $pdo->prepare('INSERT INTO payments (employee_id, pay_month, amount, method, paid_date) VALUES (?, ?, ?, ?, ?)');
        }
        try {
            $q->execute($values);
            redirect('payments.php?done=1');
        } catch (PDOException $ex) {
            $errors[] = 'This employee is already paid for that month.';
        }
    }
}

$people = $pdo->query('SELECT employee_id, first_name, last_name, salary FROM employees ORDER BY first_name')->fetchAll();
$rows = $pdo->query('SELECT p.*, e.first_name, e.last_name FROM payments p
                     JOIN employees e ON e.employee_id = p.employee_id
                     ORDER BY p.paid_date DESC, p.payment_id DESC')->fetchAll();
require 'includes/layout_top.php';
?>
<h1>Salary Payments</h1>
<?php if (isset($_GET['done'])): ?><div class="notice-success">Payments updated.</div><?php endif; ?>
<?php if ($errors): ?><div class="notice-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<section class="form-panel">
  <h2><?= $editing ? 'Update Payment' : 'Add Payment' ?></h2>
  <form method="post">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="register-grid">
      <label>Employee
        <select name="employee_id" required>
          <option value="">Select Employee</option>
          <?php foreach ($people as $p): ?>
            <option value="<?= (int) $p['employee_id'] ?>" <?= (int) ($_POST['employee_id'] ?? $editing['employee_id'] ?? 0) === (int) $p['employee_id'] ? 'selected' : '' ?>>
              <?= e($p['first_name'] . ' ' . $p['last_name']) ?> (salary: <?= e((string) ($p['salary'] ?? '-')) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Month <input type="month" name="pay_month" value="<?= e($_POST['pay_month'] ?? $editing['pay_month'] ?? date('Y-m')) ?>" required></label>
      <label>Amount ($) <input type="number" name="amount" min="0.01" step="0.01" value="<?= e((string) ($_POST['amount'] ?? $editing['amount'] ?? '')) ?>" required></label>
      <label>Method
        <select name="method">
          <?php foreach ($methods as $m): ?>
            <option <?= ($_POST['method'] ?? $editing['method'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Payment Date <input type="date" name="paid_date" value="<?= e($_POST['paid_date'] ?? $editing['paid_date'] ?? date('Y-m-d')) ?>" required></label>
    </div>
    <button class="btn-primary">Save Payment</button>
    <a class="btn-secondary" href="payments.php">Reset</a>
  </form>
</section>

<section class="table-panel">
  <div class="table-scroll">
    <table>
      <thead><tr><th>Employee</th><th>Month</th><th>Amount</th><th>Method</th><th>Date</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
            <td><?= e($r['pay_month']) ?></td>
            <td>$<?= number_format((float) $r['amount'], 2) ?></td>
            <td><?= e($r['method']) ?></td>
            <td><?= e($r['paid_date']) ?></td>
            <td>
              <a class="edit-icon" href="payments.php?edit=<?= (int) $r['payment_id'] ?>">Edit</a>
              <form class="inline-form" method="post" onsubmit="return confirm('Delete this payment?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="delete_id" value="<?= (int) $r['payment_id'] ?>">
                <button class="delete-icon">×</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6">No payments yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require 'includes/layout_bottom.php'; ?>

</body>
</html>
