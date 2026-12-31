<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// forgot_password.php - Reset a forgotten password
// The user proves identity with username, email and phone
// =============================================
require 'config.php';
require 'includes/functions.php';

$errors = [];
$done = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $email    = trim((string) ($_POST['email'] ?? ''));
    $phone    = trim((string) ($_POST['phone'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm_password'] ?? '');

    // Validate the form
    if ($username === '' || $phone === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter your username, email and phone.';
    }
    validate_password($password, $errors);
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    // All three details must belong to the same active account
    if (!$errors) {
        $q = $pdo->prepare("SELECT user_id FROM users WHERE username = ? AND email = ? AND phone = ? AND status = 'Active'");
        $q->execute([$username, $email, $phone]);
        $id = $q->fetchColumn();

        if (!$id) {
            $errors[] = 'These details do not match any active account.';
        } else {
            $q = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $q->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
            $done = true;
        }
    }
}
?>

<main class="login-side">
  <div class="login-card">
    <h1>Reset Password</h1>

    <?php if ($done): ?>
      <div class="notice-success">Password changed. You can login now.</div>
    <?php else: ?>
      <?php if ($errors): ?><div class="notice-error"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

      <form method="post">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label class="input-label"><input name="username" placeholder="Username" maxlength="20" value="<?= e($_POST['username'] ?? '') ?>" required></label>
        <label class="input-label"><input type="email" name="email" placeholder="Email" value="<?= e($_POST['email'] ?? '') ?>" required></label>
        <label class="input-label"><input name="phone" placeholder="Phone" maxlength="20" value="<?= e($_POST['phone'] ?? '') ?>" required></label>
        <label class="input-label"><input type="password" name="password" placeholder="New password" maxlength="72" required></label>
        <label class="input-label"><input type="password" name="confirm_password" placeholder="Confirm password" maxlength="72" required></label>
        <button class="btn-primary full">Reset Password</button>
      </form>
    <?php endif; ?>

    <p class="signup-note"><a href="login.php">Back to Login</a></p>
  </div>
</main>

<!-- ---------- FOOTER ---------- -->
<footer class="site-footer">© <?= date('Y') ?> EMS. All rights reserved.</footer>

</body>
</html>
