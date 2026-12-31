<?php
// =============================================
// logout.php - Log the user out
// Destroys the session and removes the cookies
// =============================================

// Load the settings (this also starts the session)
require 'config.php';

// Remove all session data
$_SESSION = [];

// Delete the session cookie
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Delete the "remember me" cookie
setcookie('remember_username', '', time() - 3600, '/');

// Destroy the session on the server
session_destroy();

// Go back to the home page
header('Location: index.php');
exit;
