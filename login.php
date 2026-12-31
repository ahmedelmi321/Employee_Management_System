<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// login.php - Login page
// Validates the form, checks the user and starts the session
// =============================================

// Load the settings, database connection ($pdo) and helper functions
require 'config.php';
require 'includes/functions.php';


// ---------- START VALUES ----------

// Errors shown under the fields
$fieldErrors = [];

// Username shown in the form (taken from the "remember me" cookie if it exists)
$usernameValue = (string) ($_COOKIE['remember_username'] ?? '');


// ---------- RUN ONLY WHEN THE FORM IS SUBMITTED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token (stops forged requests)
    verify_csrf();

    // Step 1: read the form values
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    // Keep the username in the form when there is an error
    $usernameValue = $username;

    // Step 2: validate the username (4-20 characters, starts with a letter)
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_.]{3,19}$/', $username)) {
        $fieldErrors['username'] = 'Enter a valid username (4–20 characters).';
    }

    // Validate the password (must not be empty)
    if ($password === '' || strlen($password) > 72) {
        $fieldErrors['password'] = 'Enter your password.';
    }

    // Step 3: check the user in the database (only when the form is valid)
    if (!$fieldErrors) {

        // Find the user by username
        $q = $pdo->prepare('SELECT user_id, first_name, last_name, username, password, role, status, profile_picture
                            FROM users
                            WHERE username = ?
                            LIMIT 1');
        $q->execute([$username]);
        $u = $q->fetch();

        // Unknown user, wrong password or account not active
        if (!$u || !password_verify($password, $u['password']) || $u['status'] !== 'Active') {
            $fieldErrors['password'] = 'Incorrect login details or inactive account.';
        } else {

            // Step 4: login success, create a new session id (stops session fixation)
            session_regenerate_id(true);

            // Save the user information in the session
            $_SESSION['user_id'] = (int) $u['user_id'];
            $_SESSION['username'] = $u['username'];
            $_SESSION['full_name'] = $u['first_name'] . ' ' . $u['last_name'];
            $_SESSION['profile_picture'] = $u['profile_picture'];
            $_SESSION['role'] = $u['role'];
            $_SESSION['last_activity'] = time(); // used for the 5-minute timeout

            // Step 5: "remember me" cookie (30 days)
            if (!empty($_POST['remember'])) {
                setcookie('remember_username', $u['username'], [
                    'expires' => time() + 2592000,
                    'path' => '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                    'secure' => !empty($_SERVER['HTTPS'])
                ]);
            } else {
                // Not checked: delete the cookie
                setcookie('remember_username', '', time() - 3600, '/');
            }

            // Go to the dashboard
            redirect('dashboard.php');
        }
    }
}
?>

<main class="login-layout">

  <!-- ---------- LEFT PANEL ---------- -->
  <section class="login-art">
    <a class="login-brand" href="index.php"><span class="people-white">♟</span> EMS</a>
    <h2>Login to Your Account</h2>
    <p>Access your dashboard<br>and manage employees.</p>
    <div class="login-illustration"></div>
  </section>

  <!-- ---------- LOGIN FORM ---------- -->
  <section class="login-side">
    <div class="login-card">
      <h1>Login</h1>

      <!-- Message after registration -->
      <?php if (isset($_GET['registered'])): ?>
        <div class="notice-success">Account created successfully. Please login.</div>
      <?php endif; ?>

      <!-- Message when the session expired -->
      <?php if (isset($_GET['expired'])): ?>
        <div class="notice-error">Your session expired. Please login again.</div>
      <?php endif; ?>

      <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <!-- Username -->
        <label class="input-label">
          <span>♟</span>
          <input name="username" placeholder="Username" autocomplete="username" maxlength="20" value="<?= e($usernameValue) ?>" required>
        </label>
        <?php field_error($fieldErrors, 'username'); ?>

        <!-- Password -->
        <label class="input-label">
          <span>🔒</span>
          <input type="password" name="password" placeholder="Password" autocomplete="current-password" maxlength="72" required>
        </label>
        <?php field_error($fieldErrors, 'password'); ?>

        <!-- Remember me and submit -->
        <label class="remember-line"><input type="checkbox" name="remember"> Remember Me</label>
        <button class="btn-primary full">Login</button>
      </form>

      <p class="signup-note">Don't have an account? <a href="register.php">Sign Up</a></p>
      <a class="forgot-note" href="forgot_password.php">Forgot Password?</a>
    </div>
  </section>
</main>

<!-- ---------- FOOTER ---------- -->
<footer class="site-footer">© <?= date('Y') ?> EMS. All rights reserved.</footer>

</body>
</html>
