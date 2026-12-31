<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// edit_user.php - Admin updates a user's details and profile picture
// =============================================
require 'config.php';
require 'includes/functions.php';
require_login();
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$q = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$q->execute([$id]);
$user = $q->fetch();
if (!$user) {
    redirect('users.php');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $first    = validate_person_name((string) ($_POST['first_name'] ?? ''), 'First name', $errors);
    $last     = validate_person_name((string) ($_POST['last_name'] ?? ''), 'Last name', $errors);
    $username = validate_username((string) ($_POST['username'] ?? ''), $errors);
    $email    = validate_email((string) ($_POST['email'] ?? ''), $errors);
    $phone    = validate_phone((string) ($_POST['phone'] ?? ''), $errors);
    $sex      = (string) ($_POST['sex'] ?? '');
    if (!in_array($sex, ['Male', 'Female'], true)) {
        $errors[] = 'Select a valid gender.';
    }

    // Password is optional: leave it empty to keep the old one
    $password = (string) ($_POST['password'] ?? '');
    if ($password !== '') {
        validate_password($password, $errors);
    }

    // Username, email and phone must not belong to another user
    $q = $pdo->prepare('SELECT COUNT(*) FROM users WHERE (username = ? OR email = ? OR phone = ?) AND user_id <> ?');
    $q->execute([$username, $email, $phone, $id]);
    if ((int) $q->fetchColumn()) {
        $errors[] = 'Username, email or phone is already registered.';
    }

    // Save the new picture only when the other fields are correct
    $picture = null;
    if (!$errors && isset($_FILES['profile_picture'])) {
        $picture = validate_image_upload($_FILES['profile_picture'], $errors);
    }

    if (!$errors) {
        $q = $pdo->prepare('UPDATE users SET first_name = ?, last_name = ?, sex = ?, username = ?, email = ?, phone = ?,
                            password = ?, profile_picture = ? WHERE user_id = ?');
        $q->execute([$first, $last, $sex, $username, $email, $phone,
            $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : $user['password'],
            $picture ?: $user['profile_picture'], $id]);

        // Keep the session of the logged-in user up to date
        if ($id === (int) $_SESSION['user_id']) {
            $_SESSION['username'] = $username;
            $_SESSION['full_name'] = $first . ' ' . $last;
        }
        redirect('users.php');
    }
    $user = array_merge($user, compact('first', 'last'), ['first_name' => $first, 'last_name' => $last,
        'username' => $username, 'email' => $email, 'phone' => $phone, 'sex' => $sex]);
}

require 'includes/layout_top.php';
?>
<h1>Edit User</h1>
<?php if ($errors): ?>
  <div class="notice-error"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<section class="form-panel">
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if ($url = picture_url($user['profile_picture'])): ?>
      <img class="profile-photo" src="<?= e($url) ?>" alt="Profile picture">
    <?php endif; ?>
    <div class="register-grid">
      <label>First Name <input name="first_name" value="<?= e($user['first_name']) ?>" required></label>
      <label>Last Name <input name="last_name" value="<?= e($user['last_name']) ?>" required></label>
      <label>Sex
        <select name="sex">
          <option <?= $user['sex'] === 'Male' ? 'selected' : '' ?>>Male</option>
          <option <?= $user['sex'] === 'Female' ? 'selected' : '' ?>>Female</option>
        </select>
      </label>
      <label>Username <input name="username" value="<?= e($user['username']) ?>" required></label>
      <label>New Password (optional) <input type="password" name="password" maxlength="72"></label>
      <label>Phone <input name="phone" value="<?= e($user['phone']) ?>" required></label>
      <label>Email <input type="email" name="email" value="<?= e($user['email']) ?>" required></label>
      <label>Profile Picture <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp"></label>
    </div>
    <button class="btn-primary">Update User</button>
    <a class="btn-secondary" href="users.php">Cancel</a>
  </form>
</section>
<?php require 'includes/layout_bottom.php'; ?>

</body>
</html>
