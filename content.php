<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Content | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// content.php - Insert, update and delete the home page content
// =============================================
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin();

$sections = [
    'sidebar' => 'Left sidebar link', 'hero' => 'Hero banner', 'about' => 'About heading',
    'card' => 'About photo card', 'feature' => 'Feature tag', 'contact' => 'Contact heading',
    'number' => 'Contact number', 'footer' => 'Footer text',
];
$errors = [];

// Record being edited
$q = $pdo->prepare('SELECT * FROM site_content WHERE content_id = ?');
$q->execute([filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0]);
$editing = $q->fetch() ?: null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (isset($_POST['delete_id'])) {
        $q = $pdo->prepare('DELETE FROM site_content WHERE content_id = ?');
        $q->execute([(int) $_POST['delete_id']]);
        redirect('content.php?done=1');
    }

    $section = (string) ($_POST['section'] ?? '');
    $label   = clean_text((string) ($_POST['label'] ?? ''));
    $title   = clean_text((string) ($_POST['title'] ?? ''));
    $body    = trim((string) ($_POST['body'] ?? ''));
    $order   = filter_input(INPUT_POST, 'sort_order', FILTER_VALIDATE_INT) ?: 0;

    if (!isset($sections[$section])) {
        $errors[] = 'Select a valid section.';
    }
    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Title is required (maximum 150 characters).';
    }
    if (mb_strlen($label) > 80 || mb_strlen($body) > 1000) {
        $errors[] = 'Label or text is too long.';
    }
    // Sidebar links may only point to a page section, a PHP page or a web address
    if ($section === 'sidebar' && !preg_match('~^(#[\w-]*|[\w-]+\.php|https?://\S+)$~', $body)) {
        $errors[] = 'For a sidebar link, the text must be like #about, login.php or https://...';
    }

    $image = null;
    if (!$errors && isset($_FILES['image'])) {
        $name = validate_image_upload($_FILES['image'], $errors);
        $image = $name ? 'uploads/' . $name : null;
    }

    if (!$errors) {
        $values = [$section, $label, $title, $body, $image ?: ($editing['image'] ?? null), $order];
        if ($editing) {
            $q = $pdo->prepare('UPDATE site_content SET section = ?, label = ?, title = ?, body = ?, image = ?, sort_order = ? WHERE content_id = ?');
            $values[] = $editing['content_id'];
        } else {
            $q = $pdo->prepare('INSERT INTO site_content (section, label, title, body, image, sort_order) VALUES (?, ?, ?, ?, ?, ?)');
        }
        $q->execute($values);
        redirect('content.php?done=1');
    }
}

$rows = $pdo->query('SELECT * FROM site_content ORDER BY section, sort_order')->fetchAll();
require 'includes/layout_top.php';
?>
<h1>Website Content</h1>
<?php if (isset($_GET['done'])): ?><div class="notice-success">Website content updated.</div><?php endif; ?>
<?php if ($errors): ?><div class="notice-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<section class="form-panel">
  <h2><?= $editing ? 'Update Content' : 'Add Content' ?></h2>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <div class="register-grid">
      <label>Section
        <select name="section" required>
          <?php foreach ($sections as $key => $text): ?>
            <option value="<?= $key ?>" <?= form_value($editing, 'section') === $key ? 'selected' : '' ?>><?= $text ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Small Label <input name="label" maxlength="80" value="<?= e(form_value($editing, 'label')) ?>"></label>
      <label>Title <input name="title" maxlength="150" value="<?= e(form_value($editing, 'title')) ?>" required></label>
      <label>Text / Link <textarea name="body" rows="3" maxlength="1000"><?= e(form_value($editing, 'body')) ?></textarea></label>
      <label>Order <input type="number" name="sort_order" value="<?= e((string) form_value($editing, 'sort_order', 1)) ?>"></label>
      <label>Image (hero and cards) <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp"></label>
    </div>
    <button class="btn-primary">Save Content</button>
    <a class="btn-secondary" href="content.php">Reset</a>
  </form>
</section>

<section class="table-panel">
  <div class="table-scroll">
    <table>
      <thead><tr><th>Section</th><th>Title</th><th>Order</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td><?= e($sections[$r['section']] ?? $r['section']) ?></td>
            <td><?= e($r['title']) ?></td>
            <td><?= (int) $r['sort_order'] ?></td>
            <td>
              <a class="edit-icon" href="content.php?edit=<?= (int) $r['content_id'] ?>">Edit</a>
              <form class="inline-form" method="post" onsubmit="return confirm('Delete this content?')">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="delete_id" value="<?= (int) $r['content_id'] ?>">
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
