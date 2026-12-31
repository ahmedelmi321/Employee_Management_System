<?php
// =============================================
// includes/layout_top.php - Left sidebar and top bar of the control panel
// =============================================
$page = basename($_SERVER['PHP_SELF']);
$isAdmin = ($_SESSION['role'] ?? '') === 'Admin';

// Profile picture of the logged-in user (read from the database)
$q = $pdo->prepare('SELECT profile_picture FROM users WHERE user_id = ?');
$q->execute([(int) $_SESSION['user_id']]);
$myPicture = picture_url((string) $q->fetchColumn());

// Sidebar links: file => [icon, label]
$links = ['dashboard.php' => ['⌂', $isAdmin ? 'Dashboard' : 'My Dashboard']];
if ($isAdmin) {
    $links += [
        'employees.php'   => ['♟', 'Employees'],
        'departments.php' => ['▦', 'Departments'],
        'users.php'       => ['⬟', 'Users'],
        'attendance.php'  => ['▣', 'Attendance'],
        'payments.php'    => ['$', 'Payments'],
        'content.php'     => ['✎', 'Website Content'],
    ];
}
?>
<div class="dashboard-shell">
  <aside class="dashboard-sidebar">
    <a class="sidebar-brand" href="dashboard.php"><span class="people-white">♟</span> EMS</a>
    <nav>
      <?php foreach ($links as $file => [$icon, $label]): ?>
        <a class="<?= $page === $file ? 'selected' : '' ?>" href="<?= $file ?>"><?= $icon ?> <span><?= e($label) ?></span></a>
      <?php endforeach; ?>
      <a href="index.php">↗ <span>View Website</span></a>
    </nav>
    <a class="logout-side" href="logout.php">⏻ <span>Logout</span></a>
  </aside>

  <section class="dashboard-main">
    <header class="dashboard-top">
      <button class="menu-toggle" type="button">☰</button>
      <div class="admin-chip">
        <?php if ($myPicture): ?>
          <img class="avatar" src="<?= e($myPicture) ?>" alt="Profile picture">
        <?php else: ?>
          <span class="avatar"><?= e(strtoupper(substr($_SESSION['username'], 0, 1))) ?></span>
        <?php endif; ?>
        <b><?= e($_SESSION['username']) ?> (<?= e($_SESSION['role']) ?>)</b>
      </div>
    </header>
    <div class="dashboard-content">
