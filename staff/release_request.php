<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';


// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: login.php');
    exit;
}

// Check if request ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: requests.php');
    exit;
}

$request_id = intval($_GET['id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Update request status to released
$query = "UPDATE certificate_requests SET 
          status = 'released', 
          released_date = NOW() 
          WHERE id = ? AND status = 'approved'";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $request_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    $_SESSION['success_message'] = "Request #$request_id marked as released.";
} else {
    $_SESSION['error_message'] = "Unable to mark as released. Request must be approved first.";
}

header('Location: requests.php');
exit;
?>