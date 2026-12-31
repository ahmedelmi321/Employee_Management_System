<?php
// =============================================
// config.php - Settings, session and database connection (PDO)
// Every page loads this file first
// =============================================
declare(strict_types=1);


// ---------- SETTINGS ----------
define('DB_HOST', 'localhost');          // Database server
define('DB_NAME', 'employee_management'); // Database name
define('DB_USER', 'root');               // Database user (XAMPP default)
define('DB_PASS', '');                   // Database password (XAMPP default is empty)
define('APP_NAME', 'PeopleDesk');        // Application name
define('SESSION_TIMEOUT', 300);          // Session expires after 300 seconds (5 minutes)


// ---------- SESSION: start it with safe cookie settings ----------
if (session_status() === PHP_SESSION_NONE) {
    // Accept only session ids created by this server
    ini_set('session.use_strict_mode', '1');

    // Cookie settings: not readable by JavaScript, HTTPS only when available
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax'
    ]);

    // Start the session
    session_start();
}


// ---------- DATABASE: connect with PDO ----------
try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,           // Throw errors as exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      // Rows come back as arrays
            PDO::ATTR_EMULATE_PREPARES => false                    // Real prepared statements
        ]
    );
} catch (PDOException $e) {
    // The connection failed: show a short message and stop
    http_response_code(500);
    exit('Database connection failed. Check config.php settings.');
}
