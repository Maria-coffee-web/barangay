<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/pdf_generator.php';
require_once __DIR__ . '/../includes/mail_helper.php';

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

// First, get request details for PDF generation
$details_query = "SELECT cr.*, u.first_name, u.last_name, u.email 
                  FROM certificate_requests cr 
                  JOIN users u ON cr.user_id = u.id 
                  WHERE cr.id = ?";
$stmt = $conn->prepare($details_query);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();
$request = $result->fetch_assoc();

if (!$request) {
    $_SESSION['error_message'] = "Request not found.";
    header('Location: requests.php');
    exit;
}

// Generate PDF
$pdf_path = generate_certificate_pdf($request);

// Update request status to approved with PDF path
$query = "UPDATE certificate_requests SET 
          status = 'approved', 
          approved_date = NOW(),
          pdf_path = ? 
          WHERE id = ? AND status = 'pending'";

$stmt = $conn->prepare($query);
$stmt->bind_param("si", $pdf_path, $request_id);

if ($stmt->execute() && $stmt->affected_rows > 0) {
    
    // Send email with PDF
    require_once __DIR__ . '/../includes/mail_helper.php';
    $email_sent = send_certificate_email($request['email'], $request['first_name'], $pdf_path);
    
    if ($email_sent) {
        $_SESSION['success_message'] = "Request approved. PDF generated and emailed to resident.";
    } else {
        $_SESSION['success_message'] = "Request approved. PDF generated but email failed to send.";
    }
} else {
    $_SESSION['error_message'] = "Unable to approve request. It may have been already processed.";
}

header('Location: requests.php');
exit;
?>