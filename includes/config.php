<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'barangay_san_roque');

// App configuration
define('APP_NAME', 'Barangay San Roque');
define('APP_URL', 'http://localhost/Barangay_SAN_ROQUE');
define('APP_EMAIL', 'noreply@barangaysanroque.gov.ph');

// ===== ENVIRONMENT SETTINGS =====
define('ENVIRONMENT', 'development'); // 'development' or 'production'
define('GENERATE_TEST_DATA', true);   // Auto-generate test data on registration

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Session timeout settings (in seconds)
define('TIMEOUT_RESIDENT', 3600);  // 1 hour
define('TIMEOUT_STAFF', 3600);     // 1 hour
define('TIMEOUT_ADMIN', 3600);     // 1 hour

// Check session timeout for logged-in users
if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    $inactive = time() - $_SESSION['last_activity'];
    $timeout = TIMEOUT_RESIDENT; // default

    // Set timeout based on user role
    if (isset($_SESSION['user_role'])) {
        switch ($_SESSION['user_role']) {
            case 'admin':
                $timeout = TIMEOUT_ADMIN;
                break;
            case 'staff':
                $timeout = TIMEOUT_STAFF;
                break;
            case 'resident':
                $timeout = TIMEOUT_RESIDENT;
                break;
        }
    }

    // Check if session expired
    if ($inactive >= $timeout) {
        // Clear session
        $_SESSION = array();

        // Destroy session cookie
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destroy session
        session_destroy();

        // Redirect to login with timeout message
        $current_page = $_SERVER['REQUEST_URI'];
        if (strpos($current_page, '/admin/') !== false) {
            header('Location: ' . APP_URL . '/admin/login.php?timeout=1');
        } elseif (strpos($current_page, '/staff/') !== false) {
            header('Location: ' . APP_URL . '/staff/login.php?timeout=1');
        } else {
            header('Location: ' . APP_URL . '/public/login.php?timeout=1');
        }
        exit();

        // Check if user is logged in and is admin
        if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
            header('Location: ' . APP_URL . '/public/login.php');
            exit;
        }
    }
}

// Update last activity time (for logged-in users)
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

// Error reporting (based on environment)
if (ENVIRONMENT === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Set timezone to Asia/Manila
date_default_timezone_set('Asia/Manila');
