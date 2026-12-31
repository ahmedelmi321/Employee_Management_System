<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// users.php - System users page (logged-in users only)
// Change a user's role or status and delete users
// =============================================

// Load the settings, helper functions and check the login + session timeout
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin(); // only the Admin can open this page


// ---------- RUN ONLY WHEN A FORM IS SUBMITTED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token (stops forged requests)
    verify_csrf();

    // What to do: "status", "role" or "delete"
    $action = $_POST['action'] ?? '';

    // The user the action is for
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;

    // A user cannot change or delete his own account
    if ($id > 0 && $id !== (int) $_SESSION['user_id']) {

        if ($action === 'status' && in_array($_POST['status'] ?? '', ['Active', 'Not Active'], true)) {
            // ---------- ACTION: enable or disable the account ----------
            $q = $pdo->prepare('UPDATE users SET status = ? WHERE user_id = ?');
            $q->execute([$_POST['status'], $id]);

        } elseif ($action === 'role' && in_array($_POST['role'] ?? '', ['Admin', 'HR', 'Employee'], true)) {
            // ---------- ACTION: change the role ----------
            $q = $pdo->prepare('UPDATE users SET role = ? WHERE user_id = ?');
            $q->execute([$_POST['role'], $id]);

        } elseif ($action === 'delete') {
            // ---------- ACTION: delete the account ----------
            $q = $pdo->prepare('DELETE FROM users WHERE user_id = ?');
            $q->execute([$id]);
        }
    }

    // Reload the page so the form is not submitted twice
    redirect('users.php');
}


// ---------- DATA FOR THE PAGE: all users, newest first ----------
$users = $pdo->query('SELECT user_id, profile_picture, first_name, last_name, username, email, phone, role, status, created_at
                      FROM users
                      ORDER BY user_id DESC')->fetchAll();
?>

<?php require 'includes/layout_top.php'; ?>

<!-- ---------- PAGE TITLE ---------- -->
<div class="content-page-head">
  <div>
    <span class="eyebrow">ACCESS CONTROL</span>
    <h1>System Users</h1>
    <p>Manage registered accounts and account status.</p>
  </div>
  <a class="btn-primary" href="register.php">＋ Register User</a>
</div>

<!-- ---------- USERS TABLE ---------- -->
<section class="table-panel">
  <div class="table-scroll">
    <table>
      <thead>
        <tr><th>Photo</th><th>Name</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <?php $isMe = (int) $u['user_id'] === (int) $_SESSION['user_id']; // true for the logged-in user ?>
          <tr>
            <td>
              <?php if ($url = picture_url($u['profile_picture'])): ?>
                <img class="avatar" src="<?= e($url) ?>" alt="Profile picture">
              <?php else: ?>
                <span class="avatar"><?= e(strtoupper(substr($u['first_name'], 0, 1))) ?></span>
              <?php endif; ?>
            </td>
            <td><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
            <td><?= e($u['username']) ?></td>
            <td><?= e($u['email']) ?></td>

            <!-- Role: changes automatically when a new value is selected -->
            <td>
              <form class="inline-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $u['user_id'] ?>">
                <input type="hidden" name="action" value="role">
                <select name="role" onchange="this.form.submit()" <?= $isMe ? 'disabled' : '' ?>>
                  <?php foreach (['Admin', 'HR', 'Employee'] as $role): ?>
                    <option <?= $u['role'] === $role ? 'selected' : '' ?>><?= $role ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>

            <!-- Status -->
            <td><?= e($u['status']) ?></td>

            <!-- Actions -->
            <td>
              <a class="edit-icon" href="edit_user.php?id=<?= (int) $u['user_id'] ?>">Edit</a>
              <?php if (!$isMe): ?>
                <!-- Enable / disable button -->
                <form class="inline-form" method="post">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $u['user_id'] ?>">
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="status" value="<?= $u['status'] === 'Active' ? 'Not Active' : 'Active' ?>">
                  <button class="edit-icon"><?= $u['status'] === 'Active' ? 'Disable' : 'Enable' ?></button>
                </form>
                <!-- Delete button (asks for confirmation) -->
                <form class="inline-form" method="post" onsubmit="return confirm('Delete this account?')">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $u['user_id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="delete-icon">×</button>
                </form>
              <?php else: ?>
                <small>Current account</small>
              <?php endif; ?>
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
