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
        // Delete in correct order (children first)
        $conn->query("DELETE FROM email_verifications WHERE user_id = $user_id");
        $conn->query("DELETE FROM resident_profiles WHERE user_id = $user_id");
        $conn->query("DELETE FROM incident_reports WHERE complainant_id = $user_id");
        $conn->query("DELETE FROM certificate_requests WHERE user_id = $user_id");
        
        // Finally delete the user (ensure it's a resident)
        $conn->query("DELETE FROM users WHERE id = $user_id AND role = 'resident'");
        
        $conn->commit();
        
        $_SESSION['success'] = "Resident deleted successfully";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Failed to delete resident: " . $e->getMessage();
    }
}

header('Location: index.php');
exit;
?>