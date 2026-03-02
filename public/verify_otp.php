<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['temp_email']) || !isset($_SESSION['temp_role'])) {
    header('Location: login.php');
    exit;
}

$auth = new Auth();
$error = '';
$success = '';
$email = $_SESSION['temp_email'];
$role = $_SESSION['temp_role']; // 'admin', 'staff', or 'resident'

// Handle OTP verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify'])) {
    $otp = $_POST['otp_1'] . $_POST['otp_2'] . $_POST['otp_3'] . $_POST['otp_4'] . $_POST['otp_5'] . $_POST['otp_6'];
    
    $result = $auth->verifyLoginOTP($email, $otp);

    if ($result['success']) {
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_user_id']);
        unset($_SESSION['temp_role']);
        
        // Redirect based on role
        if ($role == 'admin') {
            header('Location: ../admin/dashboard.php');
        } elseif ($role == 'staff') {
            header('Location: ../staff/dashboard.php');
        } else {
            header('Location: ../resident/dashboard.php');
        }
        exit;
    } else {
        $error = $result['message'];
    }
}

// Handle resend OTP
if (isset($_POST['resend'])) {
    if (isset($_SESSION['temp_user_id'])) {
        $user_id = $_SESSION['temp_user_id'];
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $user_id = $user['id'];
            $_SESSION['temp_user_id'] = $user_id;
        } else {
            $error = "User not found";
        }
    }

    if (isset($user_id)) {
        $otp = $auth->generateOTP($user_id, $email, 'login');
        if ($otp) {
            $user_data = $auth->getUserById($user_id);
            $name = $user_data['first_name'] ?? 'User';
            if ($auth->sendOTPEmail($email, $otp, $name)) {
                $success = "New OTP has been sent to your email!";
            } else {
                $error = "Failed to send OTP. Please try again.";
            }
        } else {
            $error = "Failed to generate OTP. Please try again.";
        }
    }
}

// Load the appropriate design based on role
if ($role == 'admin') {
    require_once 'verify_otp_admin.php';
} elseif ($role == 'staff') {
    require_once 'verify_otp_staff.php';
} else {
    require_once 'verify_otp_resident.php';
}
?>