<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'arms_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP password is empty

// Application configuration
define('SITE_URL', 'http://localhost/arms'); // Change this to your actual URL
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 2097152); // 2MB in bytes

// Security
define('SESSION_NAME', 'arms_session');

// Pagination
define('ITEMS_PER_PAGE', 10);

// Database connection function
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch(PDOException $e) {
        die("Database connection failed: " . $e->getMessage());
    }
}

// Start session
session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: index.php');
        exit;
    }
}

function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function validateId($id) {
    return filter_var($id, FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
}

function createSlug($string) {
    // Convert to lowercase and replace spaces with dashes
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $string)));
    return trim($slug, '-');
}

function generateCaptcha() {
    $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $captcha = '';
    for ($i = 0; $i < 5; $i++) {
        $captcha .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $captcha;
}
?>