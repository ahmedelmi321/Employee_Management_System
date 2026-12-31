<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration | EMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config={theme:{extend:{colors:{ems:'#4828d8',navy:'#21145f',ink:'#11112f',pale:'#f0edff'}}}};</script>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="bg-[#f7f7ff] text-ink antialiased">

<?php
// =============================================
// register.php - User registration page
// Validates the form and saves the new user in the database
// =============================================

// Load the settings, database connection ($pdo) and helper functions
require 'config.php';
require 'includes/functions.php';


// ---------- START VALUES ----------

// Errors shown under the fields
$fieldErrors = [];

// Values typed by the user (kept in the form when there is an error)
$old = $_POST;

// Next auto ID (shown in the read-only "User ID" field)
$nextId = $pdo->query("SHOW TABLE STATUS LIKE 'users'")->fetch()['Auto_increment'] ?? '';


// ---------- RUN ONLY WHEN THE FORM IS SUBMITTED ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Check the CSRF token (stops forged requests)
    verify_csrf();

    // All error messages are collected here
    $errors = [];

    // Step 1: read and validate every field
    $first    = validate_person_name((string) ($_POST['first_name'] ?? ''), 'First name', $errors);
    $last     = validate_person_name((string) ($_POST['last_name'] ?? ''), 'Last name', $errors);
    $username = validate_username((string) ($_POST['username'] ?? ''), $errors);
    $email    = validate_email((string) ($_POST['email'] ?? ''), $errors);
    $phone    = validate_phone((string) ($_POST['phone'] ?? ''), $errors);

    // Password and its confirmation
    $password = (string) ($_POST['password'] ?? '');
    validate_password($password, $errors);
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    // Sex must be Male or Female
    $sex = (string) ($_POST['sex'] ?? '');
    if (!in_array($sex, ['Male', 'Female'], true)) {
        $errors[] = 'Select a valid gender.';
    }

    // User type must be Admin, HR or Employee
    $role = (string) ($_POST['role'] ?? '');
    if (!in_array($role, ['Admin', 'HR', 'Employee'], true)) {
        $errors[] = 'Select a valid user type.';
    }

    // Status must be Active or Not Active
    $status = (string) ($_POST['status'] ?? '');
    if (!in_array($status, ['Active', 'Not Active'], true)) {
        $errors[] = 'Select a valid status.';
    }

    // Profile picture (optional): checked and saved by the helper function
    $picture = null;
    if (isset($_FILES['profile_picture'])) {
        $picture = validate_image_upload($_FILES['profile_picture'], $errors);
    }

    // Step 2: show every error under its own field
    foreach ($errors as $m) {
        if (str_contains($m, 'First name')) {
            $fieldErrors['first_name'][] = $m;
        } elseif (str_contains($m, 'Last name')) {
            $fieldErrors['last_name'][] = $m;
        } elseif (str_contains($m, 'Username')) {
            $fieldErrors['username'][] = $m;
        } elseif (str_contains($m, 'email')) {
            $fieldErrors['email'][] = $m;
        } elseif (str_contains($m, 'phone') || str_contains($m, 'Phone')) {
            $fieldErrors['phone'][] = $m;
        } elseif (str_contains($m, 'Password')) {
            $fieldErrors['password'][] = $m;
            // The confirmation error is also shown under "Confirm Password"
            if (str_contains($m, 'confirmation')) {
                $fieldErrors['confirm_password'][] = $m;
            }
        } elseif (str_contains($m, 'gender')) {
            $fieldErrors['sex'][] = $m;
        } elseif (str_contains($m, 'user type')) {
            $fieldErrors['role'][] = $m;
        } elseif (str_contains($m, 'status')) {
            $fieldErrors['status'][] = $m;
        } else {
            // Picture upload errors (type, size, saving)
            $fieldErrors['profile_picture'][] = $m;
        }
    }

    // Step 3: username, email and phone must not be registered already
    $dupe = $pdo->prepare('SELECT username, email, phone FROM users WHERE username = ? OR email = ? OR phone = ?');
    $dupe->execute([$username, $email, $phone]);
    foreach ($dupe->fetchAll() as $row) {
        if ($row['username'] === $username) {
            $fieldErrors['username'][] = 'This username is already registered.';
        }
        if ($row['email'] === $email) {
            $fieldErrors['email'][] = 'This email is already registered.';
        }
        if ($row['phone'] === $phone) {
            $fieldErrors['phone'][] = 'This phone number is already registered.';
        }
    }

    // Step 4: no errors, save the user
    if (!$errors && !$fieldErrors) {

        // Insert the new user (the password is saved as a hash, never as plain text)
        $q = $pdo->prepare('INSERT INTO users (first_name, last_name, sex, username, password, email, phone, profile_picture, role, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $q->execute([
            $first,
            $last,
            $sex,
            $username,
            password_hash($password, PASSWORD_DEFAULT),
            $email,
            $phone,
            $picture ?: 'default.png',   // default picture when none was uploaded
            $role,
            $status
        ]);

        // Registration succeeded: send the user to the login page
        // A logged-in admin goes back to the users list
        redirect(($_SESSION['role'] ?? '') === 'Admin' ? 'users.php' : 'login.php?registered=1');
    }
}
?>

<main class="register-layout">
  <section class="register-card">

    <!-- ---------- TITLE ---------- -->
    <div class="register-title">
      <span class="user-add">♟<b>+</b></span>
      <div>
        <h1>User Registration</h1>
        <p>Create your account to access the system</p>
      </div>
    </div>

    <!-- ---------- FORM ---------- -->
    <form method="post" enctype="multipart/form-data" novalidate>
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

      <div class="register-grid">

        <!-- Auto ID (cannot be edited) -->
        <label>User ID (Auto)
          <input value="<?= e((string) $nextId) ?>" disabled>
        </label>

        <!-- First name -->
        <label>First Name
          <input name="first_name" placeholder="Enter first name" maxlength="50" value="<?= e($old['first_name'] ?? '') ?>" required>
          <?php field_error($fieldErrors, 'first_name'); ?>
        </label>

        <!-- Last name -->
        <label>Last Name
          <input name="last_name" placeholder="Enter last name" maxlength="50" value="<?= e($old['last_name'] ?? '') ?>" required>
          <?php field_error($fieldErrors, 'last_name'); ?>
        </label>

        <!-- Sex -->
        <label>Sex
          <select name="sex" required>
            <option value="">Select Gender</option>
            <option <?= ($old['sex'] ?? '') === 'Male' ? 'selected' : '' ?>>Male</option>
            <option <?= ($old['sex'] ?? '') === 'Female' ? 'selected' : '' ?>>Female</option>
          </select>
          <?php field_error($fieldErrors, 'sex'); ?>
        </label>

        <!-- Username -->
        <label>Username
          <input name="username" placeholder="Enter username" maxlength="50" value="<?= e($old['username'] ?? '') ?>" required>
          <?php field_error($fieldErrors, 'username'); ?>
        </label>

        <!-- Password -->
        <label>Password
          <input type="password" name="password" placeholder="Enter password" maxlength="72" required>
          <?php field_error($fieldErrors, 'password'); ?>
        </label>

        <!-- Confirm password -->
        <label>Confirm Password
          <input type="password" name="confirm_password" placeholder="Confirm password" maxlength="72" required>
          <?php field_error($fieldErrors, 'confirm_password'); ?>
        </label>

        <!-- Phone -->
        <label>Phone
          <input name="phone" placeholder="Enter phone number" maxlength="20" value="<?= e($old['phone'] ?? '') ?>" required>
          <?php field_error($fieldErrors, 'phone'); ?>
        </label>

        <!-- Email -->
        <label>Email
          <input type="email" name="email" placeholder="Enter email address" maxlength="254" value="<?= e($old['email'] ?? '') ?>" required>
          <?php field_error($fieldErrors, 'email'); ?>
        </label>

        <!-- Profile picture -->
        <label>Profile Picture
          <input type="file" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
          <?php field_error($fieldErrors, 'profile_picture'); ?>
        </label>

        <!-- User type -->
        <label>User Type
          <select name="role" required>
            <option value="">Select Type</option>
            <?php foreach (['Employee', 'HR', 'Admin'] as $r): ?>
              <option value="<?= $r ?>" <?= ($old['role'] ?? '') === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
          </select>
          <?php field_error($fieldErrors, 'role'); ?>
        </label>

        <!-- Status (Active is the default) -->
        <label>Status
          <select name="status" required>
            <?php foreach (['Active', 'Not Active'] as $st): ?>
              <option value="<?= $st ?>" <?= ($old['status'] ?? 'Active') === $st ? 'selected' : '' ?>><?= $st ?></option>
            <?php endforeach; ?>
          </select>
          <?php field_error($fieldErrors, 'status'); ?>
        </label>

      </div>

      <!-- Buttons -->
      <div class="register-actions">
        <button type="reset" class="btn-secondary">Reset</button>
        <button class="btn-primary">♟ &nbsp; Register</button>
      </div>
    </form>
  </section>
</main>

<!-- ---------- FOOTER ---------- -->
<footer class="site-footer">© <?= date('Y') ?> EMS. All rights reserved.</footer>

</body>
</html>
