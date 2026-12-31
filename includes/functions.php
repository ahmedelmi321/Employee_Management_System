<?php
// =============================================
// includes/functions.php - Helper functions used by all pages
// Output helpers, CSRF, login check, validation and file upload
// =============================================
declare(strict_types=1);


// ---------- OUTPUT: escape text before printing it (protects against XSS) ----------
function e(?string $value): string {
    // Turn special characters like < and > into safe HTML text
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}


// ---------- OUTPUT: show the error message under a form field ----------
function field_error(array $errors, string $key): void {
    // Do nothing when this field has no error
    if (empty($errors[$key])) {
        return;
    }

    // An error can be one text or a list of texts
    $message = is_array($errors[$key]) ? implode(' ', $errors[$key]) : $errors[$key];

    // Print the error in red under the field
    echo '<small class="field-error">' . e($message) . '</small>';
}


// ---------- FORM: value to show in a field (saved record first, then the posted value) ----------
function form_value(?array $record, string $key, $default = '') {
    return $record[$key] ?? $_POST[$key] ?? $default;
}


// ---------- REDIRECT: go to another page and stop ----------
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}


// ---------- CSRF: create the secret token that protects forms ----------
function csrf_token(): string {
    // Create the token once per session
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}


// ---------- CSRF: check the token sent by a form ----------
function verify_csrf(): void {
    // Token sent by the form
    $token = $_POST['csrf_token'] ?? '';

    // Stop the request when the token is missing or wrong
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid or expired form request. Please go back and try again.');
    }
}


// ---------- SESSION: only logged-in users, and end the session after 5 minutes ----------
function require_login(): void {
    // Not logged in: go to the login page
    if (empty($_SESSION['user_id'])) {
        redirect('login.php');
    }

    // Time of the last page the user opened
    $last = (int) ($_SESSION['last_activity'] ?? time());

    // Inactive for longer than SESSION_TIMEOUT: destroy the session
    if (time() - $last > SESSION_TIMEOUT) {
        // Clear the session data
        $_SESSION = [];

        // Delete the session cookie
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        // Destroy the session and show the "session expired" message on the login page
        session_destroy();
        redirect('login.php?expired=1');
    }

    // Still active: update the last activity time
    $_SESSION['last_activity'] = time();

    // Read the role and status again from the database (a change made by the admin works immediately)
    global $pdo;
    $q = $pdo->prepare('SELECT role, status FROM users WHERE user_id = ?');
    $q->execute([(int) $_SESSION['user_id']]);
    $account = $q->fetch();

    // The account was deleted or disabled: log the user out
    if (!$account || $account['status'] !== 'Active') {
        $_SESSION = [];
        session_destroy();
        redirect('login.php');
    }

    // Keep the newest role in the session
    $_SESSION['role'] = $account['role'];
}


// ---------- ROLE: only the Admin can open the page ----------
function require_admin(): void {
    // Everyone else goes back to his own dashboard
    if (($_SESSION['role'] ?? '') !== 'Admin') {
        redirect('dashboard.php');
    }
}


// ---------- VALIDATION: remove extra spaces from a text ----------
function clean_text(string $value): string {
    return trim(preg_replace('/\s+/', ' ', $value) ?? '');
}


// ---------- VALIDATION: first name / last name ----------
function validate_person_name(string $value, string $label, array &$errors): string {
    // Remove extra spaces
    $value = clean_text($value);

    if ($value === '' || mb_strlen($value) < 2 || mb_strlen($value) > 50) {
        // Length must be 2 to 50 characters
        $errors[] = "$label must be between 2 and 50 characters.";
    } elseif (!preg_match("/^[\p{L}][\p{L} '\-]*$/u", $value)) {
        // Only letters, spaces, apostrophes and hyphens
        $errors[] = "$label may contain letters, spaces, apostrophes and hyphens only.";
    }
    return $value;
}


// ---------- VALIDATION: username ----------
function validate_username(string $value, array &$errors): string {
    $value = trim($value);

    // 4-20 characters, starts with a letter, then letters, numbers, dot or underscore
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_.]{3,19}$/', $value)) {
        $errors[] = 'Username must be 4–20 characters, start with a letter, and contain only letters, numbers, dots or underscores.';
    }
    return $value;
}


// ---------- VALIDATION: phone number ----------
function validate_phone(string $value, array &$errors): string {
    // Remove spaces, hyphens and brackets
    $value = preg_replace('/[\s\-()]/', '', trim($value)) ?? '';

    // Accept common Somali mobile formats: 61xxxxxxx, 061xxxxxxx, +25261xxxxxxx
    if (!preg_match('/^(?:\+252|00252)?0?(?:61|62|65|66|67|68|69|77|90|91)\d{7}$/', $value)) {
        $errors[] = 'Enter a valid Somali phone number (for example 0612345678 or +252612345678).';
    }
    return $value;
}


// ---------- VALIDATION: password ----------
function validate_password(string $password, array &$errors): void {
    // Simple passwords are allowed: only the length is checked (4 to 72 characters)
    if (strlen($password) < 4 || strlen($password) > 72) {
        $errors[] = 'Password must be 4–72 characters long.';
    }
}


// ---------- VALIDATION: email ----------
function validate_email(string $email, array &$errors): string {
    $email = trim($email);

    // Must be a real email address, at most 254 characters
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    return $email;
}


// ---------- UPLOAD: check and save the profile picture ----------
function validate_image_upload(array $file, array &$errors): ?string {
    // No file chosen: the picture is optional
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    // The upload failed
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $errors[] = 'Profile picture upload failed.';
        return null;
    }

    // The file is bigger than 2 MB
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        $errors[] = 'Profile picture must not exceed 2 MB.';
        return null;
    }

    // Find the real file type (not only the file name)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    // Only JPG, PNG and WEBP images are allowed
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        $errors[] = 'Only valid JPG, PNG or WEBP images are allowed.';
        return null;
    }

    // Random file name so pictures never overwrite each other
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    // Move the picture into the uploads folder
    $destination = dirname(__DIR__) . '/uploads/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $errors[] = 'Could not save the profile picture.';
        return null;
    }

    // Return the file name to save it in the database
    return $name;
}


// ---------- PICTURE: web address of an uploaded profile picture ('' when there is none) ----------
function picture_url(?string $name): string {
    $name = basename((string) $name);
    if ($name === '' || $name === 'default.png' || !is_file(dirname(__DIR__) . '/uploads/' . $name)) {
        return '';
    }
    return 'uploads/' . rawurlencode($name);
}


// ---------- VALIDATION: optional date in YYYY-MM-DD format ----------
function valid_date(string $value): bool {
    if ($value === '') {
        return true;
    }
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}
