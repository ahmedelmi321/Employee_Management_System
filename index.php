<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// index.php - Home page (public visitors)
// Shows statistics read from the database
// =============================================

// Load the settings, database connection ($pdo) and helper functions
require 'config.php';
require 'includes/functions.php';


// ---------- STATISTICS shown on the page ----------

// Count all employees
$totalEmployees = (int) $pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn();

// Count all departments
$totalDepartments = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();

// Attendance rate of today
$active = (int) $pdo->query("SELECT COUNT(*) FROM employees WHERE status = 'Active'")->fetchColumn();
$came = (int) $pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE() AND status IN ('Present', 'Late')")->fetchColumn();
$rate = $active ? (int) round($came / $active * 100) : 0;

// ---------- PAGE CONTENT read from the database, grouped by section ----------
$content = [];
foreach ($pdo->query('SELECT * FROM site_content ORDER BY sort_order, content_id') as $row) {
    $content[$row['section']][] = $row;
}
$hero    = $content['hero'][0] ?? [];
$about   = $content['about'][0] ?? [];
$contact = $content['contact'][0] ?? [];
$heading = explode('|', $hero['title'] ?? '', 2);
?>

<!-- ---------- HEADER with horizontal navigation ---------- -->
<header class="home-nav">
  <a class="ems-brand" href="index.php"><span class="people-logo">●</span><b>EMS</b></a>
  <nav>
    <a class="active" href="index.php">Home</a>
    <a href="#about">About</a>
    <a href="#contact">Contact</a>
    <?php if (!empty($_SESSION['user_id'])): ?>
      <!-- Logged-in user: show the dashboard link -->
      <a class="nav-outline" href="dashboard.php">Dashboard</a>
    <?php else: ?>
      <!-- Visitor: show login and register links -->
      <a class="nav-outline" href="login.php">Login</a>
      <a class="nav-solid" href="register.php">Register</a>
    <?php endif; ?>
  </nav>
</header>

<?php if (!empty($hero['image'])): $img = e($hero['image']); ?>
<style>
.home-hero.hero-photo{background-image:linear-gradient(90deg,rgba(248,248,255,.98),rgba(248,248,255,.92) 33%,rgba(248,248,255,.55) 54%,rgba(20,24,36,.08)),url("<?= $img ?>")}
</style>
<?php endif; ?>

<div class="home-body">

<!-- ---------- LEFT SIDEBAR ---------- -->
<aside class="home-sidebar">
  <h3>Quick Links</h3>
  <?php foreach ($content['sidebar'] ?? [] as $link): ?>
    <a href="<?= e($link['body']) ?>"><?= e($link['title']) ?></a>
  <?php endforeach; ?>
</aside>

<main class="home-frame">

  <!-- ---------- HERO ---------- -->
  <section class="home-hero hero-photo">
    <div class="hero-copy">
      <span class="eyebrow"><?= e($hero['label'] ?? '') ?></span>
      <h1><?= e($heading[0]) ?><br><span><?= e($heading[1] ?? '') ?></span></h1>
      <p><?= e($hero['body'] ?? '') ?></p>
      <div class="hero-buttons">
        <a class="btn-primary" href="register.php">Create an account</a>
        <a class="btn-secondary" href="login.php">Sign in</a>
      </div>
    </div>
  </section>

  <!-- ---------- STATISTICS ---------- -->
  <section class="home-metrics">
    <div><span>♟</span><p><b><?= $totalEmployees ?></b><small>Employees</small></p></div>
    <div><span>▣</span><p><b><?= $totalDepartments ?></b><small>Departments</small></p></div>
    <div><span>✓</span><p><b><?= $rate ?>%</b><small>Attendance Today</small></p></div>
  </section>

  <!-- ---------- ABOUT ---------- -->
  <section class="about-section" id="about">
    <div class="about-heading">
      <span class="eyebrow"><?= e($about['label'] ?? '') ?></span>
      <h2><?= e($about['title'] ?? '') ?></h2>
      <p><?= e($about['body'] ?? '') ?></p>
    </div>
    <div class="about-photo-grid">
      <?php foreach ($content['card'] ?? [] as $card): ?>
        <article class="about-photo-card">
          <?php if ($card['image']): ?><img src="<?= e($card['image']) ?>" alt="<?= e($card['title']) ?>"><?php endif; ?>
          <div><h3><?= e($card['title']) ?></h3><p><?= e($card['body']) ?></p></div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="about-features">
      <?php foreach ($content['feature'] ?? [] as $item): ?><span><?= e($item['title']) ?></span><?php endforeach; ?>
    </div>
  </section>

  <!-- ---------- CONTACT ---------- -->
  <section class="contact-section" id="contact">
    <div>
      <span class="eyebrow"><?= e($contact['label'] ?? '') ?></span>
      <h2><?= e($contact['title'] ?? '') ?></h2>
      <p><?= e($contact['body'] ?? '') ?></p>
    </div>
    <div class="contact-numbers">
      <?php foreach ($content['number'] ?? [] as $n): ?>
        <div class="contact-number-card">
          <span><?= e($n['title']) ?></span>
          <?php foreach (preg_split('/\R/', (string) $n['body']) as $line): ?><strong><?= e($line) ?></strong><?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</main>
</div>

<!-- ---------- FOOTER ---------- -->
<footer class="site-footer">© <?= date('Y') ?> <?= e($content['footer'][0]['title'] ?? '') ?></footer>

</body>
</html>
