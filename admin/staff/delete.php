<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

if(isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Delete from staff table first
        $conn->query("DELETE FROM staff WHERE user_id = $user_id");
        
        // Delete from users table (with role check for safety)
        $conn->query("DELETE FROM users WHERE id = $user_id AND role = 'staff'");
        
        $conn->commit();
        
        $_SESSION['success'] = "Staff member deleted successfully";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Failed to delete staff: " . $e->getMessage();
    }
}

header('Location: index.php');
exit;
?>