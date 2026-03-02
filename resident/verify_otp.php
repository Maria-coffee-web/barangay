<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['temp_email'])) {
    header('Location: login.php');
    exit;
}

$auth = new Auth();
$error = '';
$success = '';

// Handle OTP verification
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify'])) {
    $otp = $_POST['otp_1'] . $_POST['otp_2'] . $_POST['otp_3'] . $_POST['otp_4'] . $_POST['otp_5'] . $_POST['otp_6'];
    $email = $_SESSION['temp_email'];
    
    $result = $auth->verifyLoginOTP($email, $otp);
    
    if($result['success']) {
        // Redirect based on role
        if($result['role'] == 'resident') {
            header('Location: ../resident/dashboard.php');
        } elseif($result['role'] == 'staff') {
            header('Location: ../staff/dashboard.php');
        } elseif($result['role'] == 'admin') {
            header('Location: ../admin/dashboard.php');
        }
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_user_id']);
        exit;
    } else {
        $error = $result['message'];
    }
}

// Handle resend OTP
if(isset($_POST['resend'])) {
    $email = $_SESSION['temp_email'];
    
    if(isset($_SESSION['temp_user_id'])) {
        $user_id = $_SESSION['temp_user_id'];
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        if($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $user_id = $user['id'];
            $_SESSION['temp_user_id'] = $user_id;
        } else {
            $error = "User not found";
        }
    }
    
    if(isset($user_id)) {
        $otp = $auth->generateOTP($user_id, $email, 'login');
        if($otp) {
            $user_data = $auth->getUserById($user_id);
            $name = $user_data['first_name'] ?? 'User';
            if($auth->sendOTPEmail($email, $otp, $name)) {
                $success = "New OTP has been sent to your email!";
            } else {
                $error = "Failed to send OTP. Please try again.";
            }
        } else {
            $error = "Failed to generate OTP. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .bg-olive-light { background-color: #6B8E23; }
        .text-olive { color: #556B2F; }
        .border-olive { border-color: #556B2F; }
        
        /* Logo wrapper - no extra circle! */
        .logo-wrapper {
            display: flex;
            justify-content: center;
            margin-bottom: 24px;
        }
        
        .logo-wrapper img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #556B2F;
        }
        
        .otp-input {
            width: 3.5rem;
            height: 3.5rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 600;
            border: 2px solid #e5e7eb;
            border-radius: 0.75rem;
            transition: all 0.2s;
        }
        .otp-input:focus {
            border-color: #556B2F;
            outline: none;
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.1);
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Back Button -->
        <a href="login.php" class="inline-flex items-center text-gray-600 hover:text-olive mb-4 transition group">
            <i class="fas fa-arrow-left mr-2 group-hover:-translate-x-1 transition"></i>
            Back to Login
        </a>
        
        <!-- Main Card -->
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <!-- Logo only - no extra circle! -->
            <div class="logo-wrapper">
                <img src="../assets/images/logo.jpg" alt="Barangay Logo">
            </div>
            
            <!-- Header -->
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-800 mb-2">Verify Your Email</h2>
                <p class="text-gray-600">
                    We sent a 6-digit code to<br>
                    <span class="font-semibold text-olive"><?php echo htmlspecialchars($_SESSION['temp_email']); ?></span>
                </p>
            </div>
            
            <!-- Messages -->
            <?php if($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl mb-6 flex items-start">
                <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <?php if($success): ?>
            <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-xl mb-6 flex items-start">
                <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
            <?php endif; ?>
            
            <!-- OTP Form -->
            <form method="POST" id="otpForm">
                <div class="flex justify-center gap-2 mb-6" id="otpContainer">
                    <input type="text" name="otp_1" maxlength="1" 
                           class="otp-input" 
                           onkeyup="moveToNext(this, event)"
                           onkeydown="handleBackspace(this, event)"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           autofocus required>
                    <input type="text" name="otp_2" maxlength="1" 
                           class="otp-input"
                           onkeyup="moveToNext(this, event)"
                           onkeydown="handleBackspace(this, event)"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           required>
                    <input type="text" name="otp_3" maxlength="1" 
                           class="otp-input"
                           onkeyup="moveToNext(this, event)"
                           onkeydown="handleBackspace(this, event)"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           required>
                    <input type="text" name="otp_4" maxlength="1" 
                           class="otp-input"
                           onkeyup="moveToNext(this, event)"
                           onkeydown="handleBackspace(this, event)"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           required>
                    <input type="text" name="otp_5" maxlength="1" 
                           class="otp-input"
                           onkeyup="moveToNext(this, event)"
                           onkeydown="handleBackspace(this, event)"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           required>
                    <input type="text" name="otp_6" maxlength="1" 
                           class="otp-input"
                           onkeyup="moveToNext(this, event)"
                           onkeydown="handleBackspace(this, event)"
                           oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                           required>
                </div>
                
                <input type="hidden" name="verify" value="1">
                
                <button type="submit" 
                        class="w-full bg-olive text-white py-3 rounded-xl font-semibold hover:bg-olive-light transition mb-3">
                    Verify Code
                </button>
            </form>
            
            <!-- Resend -->
            <div class="text-center">
                <p class="text-gray-600 text-sm mb-2">Didn't receive the code?</p>
                <form method="POST">
                    <input type="hidden" name="resend" value="1">
                    <button type="submit" 
                            class="text-olive font-semibold hover:text-olive-light transition">
                        <i class="fas fa-redo-alt mr-1"></i>
                        Resend Code
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <script>
    // Move to next input when typing - but NO auto-submit!
    function moveToNext(current, event) {
        // Only move to next if a digit was entered
        if (current.value.length === 1) {
            const next = current.nextElementSibling;
            if (next && next.classList.contains('otp-input')) {
                next.focus();
            }
        }
    }
    
    // Handle backspace for smooth deletion
    function handleBackspace(current, event) {
        if (event.key === 'Backspace') {
            if (current.value.length === 0) {
                // If current is empty and backspace is pressed, go to previous input
                const prev = current.previousElementSibling;
                if (prev && prev.classList.contains('otp-input')) {
                    prev.focus();
                }
            }
        }
    }
    
    // Prevent form resubmission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
    </script>
</body>
</html>