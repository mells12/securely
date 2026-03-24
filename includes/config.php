<?php

// Load environment variables
require_once __DIR__ . '/../vendor/autoload.php';

// Load the .env file from the root directory
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// Include functions.php
require_once __DIR__ . '/functions.php';

// Session handling with enhanced security
if (session_status() === PHP_SESSION_NONE) {
    // Configure session settings BEFORE starting the session
    ini_set('session.cookie_httponly', 1); // Prevent JavaScript access to session cookie
    ini_set('session.cookie_secure', 0);   // Set to 1 in production (requires HTTPS)
    ini_set('session.use_strict_mode', 1); // Prevent session fixation
    ini_set('session.cookie_samesite', 'Strict'); // Prevent CSRF attacks

    session_start(); // Start the session
    session_regenerate_id(true); // Regenerate session ID to prevent fixation
}

// Database configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'securely');

// Create PDO connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS,
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        )
    );
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Site configuration
define('SITE_NAME', 'SECURELY');
define('SITE_URL', $_ENV['SITE_URL'] ?? 'http://localhost/securely');

// Email configuration (for later use)
define('SMTP_HOST', $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com');
define('SMTP_PORT', $_ENV['SMTP_PORT'] ?? 587);
define('SMTP_USER', $_ENV['SMTP_USER'] ?? 'your-email@gmail.com');
define('SMTP_PASS', $_ENV['SMTP_PASS'] ?? 'your-app-specific-password');

// Security configuration
define('ENCRYPTION_KEY', $_ENV['ENCRYPTION_KEY'] ?? bin2hex(random_bytes(16))); // 32-character key

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}



function redirect($path) {
    header("Location: " . SITE_URL . "/" . $path);
    exit();
}

// Error and success message handling
function setError($message) {
    $_SESSION['error'] = $message;
}

function setSuccess($message) {
    $_SESSION['success'] = $message;
}

function getMessages() {
    $messages = [];

    if (isset($_SESSION['error'])) {
        $messages['error'] = $_SESSION['error'];
        unset($_SESSION['error']);
    }

    if (isset($_SESSION['success'])) {
        $messages['success'] = $_SESSION['success'];
        unset($_SESSION['success']);
    }

    return $messages;
}
?>