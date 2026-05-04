<?php
// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== SESSION TIMEOUT CHECKER ==========
$timeout_duration = 1800; // 30 minutes

if (isset($_SESSION['last_activity'])) {
    $elapsed_time = time() - $_SESSION['last_activity'];
    
    if ($elapsed_time > $timeout_duration) {
        // TIMEOUT - record this as last_login
        if (isset($_SESSION['user_id'])) {
            require_once __DIR__ . '/../../includes/config.php';
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            $conn->close();
        }
        
        session_unset();
        session_destroy();
        header('Location: /barangay_san_roque/public/login.php?timeout=1');
        exit;
    }
}

$_SESSION['last_activity'] = time();
// ========== END OF TIMEOUT CHECKER ==========

// ========== CHECK IF USER IS LOGGED IN AND IS STAFF ==========
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: /barangay_san_roque/public/login.php');
    exit;
}
?>