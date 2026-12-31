<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// dashboard.php - Control panel (logged-in users only)
// Admin: the full dashboard (statistics, recent employees, quick actions)
// Other users (HR, Employee): only their own account information
// =============================================

// Load the settings, helper functions and check the login + session timeout
require 'config.php';
require 'includes/functions.php';
require_login();

// Is the logged-in user the Admin?
$isAdmin = ($_SESSION['role'] ?? '') === 'Admin';


if ($isAdmin) {

    // ---------- ADMIN: statistics read from the database ----------

    // Count all employees
    $totalEmployees = (int) $pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn();

    // Count all departments
    $totalDepartments = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();

    // Count all users
    $totalUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();

    // Count the active employees
    $activeEmployees = (int) $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'Active'")->fetchColumn();

    // Count the employees who came today (Present or Late)
    $todayCount = (int) $pdo->query("SELECT COUNT(*) FROM attendance
                                     WHERE attendance_date = CURDATE() AND status IN ('Present', 'Late')")->fetchColumn();

    // Attendance rate = employees who came today / active employees (in percent)
    $attendanceRate = $activeEmployees ? round($todayCount / $activeEmployees * 100) : 0;

    // The 5 newest employees with their department
    $recent = $pdo->query('SELECT e.employee_id, e.first_name, e.last_name, e.status, d.department_name
                           FROM employees e
                           LEFT JOIN departments d ON d.department_id = e.department_id
                           ORDER BY e.employee_id DESC
                           LIMIT 5')->fetchAll();

} else {

    // ---------- OTHER USERS: only the logged-in user's own information ----------
    $q = $pdo->prepare('SELECT first_name, last_name, sex, username, email, phone, role, status, profile_picture, created_at
                        FROM users
                        WHERE user_id = ?');
    $q->execute([(int) $_SESSION['user_id']]);
    $me = $q->fetch();

    // Does the user have an uploaded profile picture?
    $picture = basename((string) ($me['profile_picture'] ?? ''));
    $hasPicture = $picture !== '' && $picture !== 'default.png' && is_file(__DIR__ . '/uploads/' . $picture);
}
?>

<?php require 'includes/layout_top.php'; ?>

<?php if ($isAdmin): ?>
      <!-- =============== ADMIN DASHBOARD =============== -->
      <h1>Dashboard</h1>
      <p class="welcome-text">Welcome back, <?= e($_SESSION['full_name']) ?>!</p>

      <!-- ---------- STATISTIC CARDS ---------- -->
      <div class="dashboard-stats">
        <article><span class="dash-icon purple">♟</span><strong><?= $totalEmployees ?></strong><small>Total Employees</small></article>
        <article><span class="dash-icon green">▣</span><strong><?= $attendanceRate ?>%</strong><small>Attendance Rate</small></article>
        <article><span class="dash-icon blue">▦</span><strong><?= $totalDepartments ?></strong><small>Departments</small></article>
        <article><span class="dash-icon orange">♟</span><strong><?= $totalUsers ?></strong><small>Users</small></article>
      </div>

      <div class="dashboard-lower">

        <!-- ---------- RECENT EMPLOYEES ---------- -->
        <section class="recent-panel">
          <div class="panel-title">
            <h2>Recent Employees</h2>
            <a href="employees.php">View All →</a>
          </div>
          <div class="table-scroll">
            <table>
              <thead>
                <tr><th>#</th><th>Name</th><th>Department</th><th>Status</th><th>Action</th></tr>
              </thead>
              <tbody>
                <?php foreach ($recent as $i => $person): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($person['first_name'] . ' ' . $person['last_name']) ?></td>
                    <td><?= e($person['department_name'] ?? '—') ?></td>
                    <td><span class="status-pill"><?= e($person['status']) ?></span></td>
                    <td><a class="edit-icon" href="employees.php?edit=<?= (int) $person['employee_id'] ?>">✎</a></td>
                  </tr>
                <?php endforeach; ?>

                <!-- No employees yet -->
                <?php if (!$recent): ?>
                  <tr><td colspan="5">No employee records yet.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>

        <!-- ---------- QUICK ACTIONS ---------- -->
        <aside class="quick-panel">
          <h2>Quick Actions</h2>
          <a class="quick purple-q" href="employees.php">＋ Add Employee</a>
          <a class="quick blue-q" href="attendance.php">▣ View Attendance</a>
          <a class="quick green-q" href="users.php">♟ Manage Users</a>
        </aside>
      </div>

<?php else: ?>
      <!-- =============== USER DASHBOARD (own information only) =============== -->
      <h1>My Dashboard</h1>
      <p class="welcome-text">Welcome back, <?= e($me['first_name'] . ' ' . $me['last_name']) ?>!</p>

      <!-- ---------- ACCOUNT CARDS ---------- -->
      <div class="dashboard-stats three">
        <article><span class="dash-icon purple">♟</span><strong><?= e($me['role']) ?></strong><small>Account Type</small></article>
        <article><span class="dash-icon green">✓</span><strong><?= e($me['status']) ?></strong><small>Account Status</small></article>
        <article><span class="dash-icon blue">▣</span><strong><?= e(date('d M Y', strtotime((string) $me['created_at']))) ?></strong><small>Member Since</small></article>
      </div>

      <!-- ---------- MY PROFILE ---------- -->
      <section class="table-panel">
        <div class="panel-title">
          <h2>My Profile</h2>
        </div>
        <div class="profile-card">

          <!-- Profile picture (or the first letters of the name) -->
          <?php if ($hasPicture): ?>
            <img class="profile-photo" src="uploads/<?= e(rawurlencode($picture)) ?>" alt="My profile picture">
          <?php else: ?>
            <div class="profile-photo"><?= e(strtoupper(substr($me['first_name'], 0, 1) . substr($me['last_name'], 0, 1))) ?></div>
          <?php endif; ?>

          <!-- Account information -->
          <div class="profile-details">
            <div><small>Full name</small><b><?= e($me['first_name'] . ' ' . $me['last_name']) ?></b></div>
            <div><small>Username</small><b><?= e($me['username']) ?></b></div>
            <div><small>Email</small><b><?= e($me['email']) ?></b></div>
            <div><small>Phone</small><b><?= e($me['phone']) ?></b></div>
            <div><small>Sex</small><b><?= e($me['sex']) ?></b></div>
            <div><small>Account type</small><b><?= e($me['role']) ?></b></div>
          </div>
        </div>
      </section>
<?php endif; ?>

<?php require 'includes/layout_bottom.php'; ?>

<!-- ---------- FOOTER ---------- -->
<footer class="site-footer">© <?= date('Y') ?> EMS. All rights reserved.</footer>

</body>
</html>
