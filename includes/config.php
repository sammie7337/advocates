<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'advocates_hub');

// Application Configuration
define('APP_NAME', 'The Advocate\'s Hub');
define('APP_URL', 'http://localhost/advocates-hub');
define('APP_VERSION', '1.0.0');

// Paths
define('BASE_PATH', dirname(__DIR__) . '/');
define('BASE_URL', 'http://localhost/advocates-hub/');

// Upload Configuration
define('UPLOAD_PATH', BASE_PATH . 'assets/uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

// Email Configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-password');
define('SMTP_FROM', 'noreply@advocateshub.co.ke');
define('SMTP_FROM_NAME', APP_NAME);

// Time Zone
date_default_timezone_set('Africa/Nairobi');

// Error Reporting
if (isset($_SERVER['SERVER_NAME']) && $_SERVER['SERVER_NAME'] == 'localhost') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}

// Create database connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, "utf8mb4");

// Include necessary files
require_once 'functions.php';
require_once 'auth.php';
?>