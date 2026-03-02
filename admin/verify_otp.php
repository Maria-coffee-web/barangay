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
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_user_id']);
        header('Location: dashboard.php');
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
            $name = $user_data['first_name'] ?? 'Admin';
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
    <title>Verify OTP - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Dark theme colors - matching admin login */
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --bg-input: #2d3345;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
            --accent-light: #6B8E23;
            --accent-dark: #3D4F23;
        }
        
        body {
            background: linear-gradient(135deg, #0f1219 0%, #1a1f2e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        
        /* Back button */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            text-decoration: none;
            transition: all 0.2s;
            margin-bottom: 16px;
        }
        
        .back-link:hover {
            color: var(--accent);
            transform: translateX(-5px);
        }
        
        /* Main card */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 24px;
            padding: 32px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
        }
        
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
            border: 2px solid var(--accent);
        }
        
        /* Header */
        .header {
            text-align: center;
            margin-bottom: 32px;
        }
        
        .header h2 {
            color: var(--text-light);
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .header p {
            color: var(--text-muted);
            font-size: 14px;
        }
        
        .header .email {
            color: var(--accent);
            font-weight: 600;
            margin-top: 4px;
        }
        
        /* OTP Input Styles */
        .otp-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .otp-input {
            width: 3.5rem;
            height: 3.5rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 600;
            background: var(--bg-input);
            border: 2px solid var(--border-dark);
            border-radius: 12px;
            color: var(--text-light);
            transition: all 0.2s;
        }
        
        .otp-input:focus {
            border-color: var(--accent);
            outline: none;
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.2);
        }
        
        /* Messages */
        .message {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            font-size: 14px;
        }
        
        .message i {
            margin-top: 2px;
        }
        
        .message-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid #ef4444;
            color: #fecaca;
        }
        
        .message-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid #22c55e;
            color: #dcfce7;
        }
        
        /* Verify button */
        .verify-btn {
            width: 100%;
            background: var(--accent);
            color: white;
            padding: 14px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 16px;
        }
        
        .verify-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }
        
        /* Resend button */
        .resend-btn {
            background: none;
            border: none;
            color: var(--accent);
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .resend-btn:hover {
            color: var(--accent-light);
            transform: scale(1.05);
        }
        
        /* Resend container */
        .resend-container {
            text-align: center;
        }
        
        .resend-container p {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 8px;
        }
        
        /* Footer */
        .footer {
            text-align: center;
            margin-top: 24px;
            color: var(--text-muted);
            font-size: 12px;
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .card {
                padding: 24px;
            }
            
            .otp-container {
                gap: 6px;
            }
            
            .otp-input {
                width: 2.8rem;
                height: 2.8rem;
                font-size: 1.25rem;
            }
        }
    </style>
</head>
<body>
    <div class="w-full max-w-md">
        <!-- Back Button -->
        <a href="login.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Back to Login
        </a>
        
        <!-- Main Card -->
        <div class="card">
            <!-- Logo - just the image, no extra circles! -->
            <div class="logo-wrapper">
                <img src="../assets/images/logo.jpg" alt="Barangay Logo">
            </div>
            
            <!-- Header -->
            <div class="header">
                <h2>Admin Verification</h2>
                <p>We sent a 6-digit code to:</p>
                <p class="email"><?php echo htmlspecialchars($_SESSION['temp_email']); ?></p>
            </div>
            
            <!-- Error Message -->
            <?php if($error): ?>
            <div class="message message-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <!-- Success Message -->
            <?php if($success): ?>
            <div class="message message-success">
                <i class="fas fa-check-circle"></i>
                <span><?php echo htmlspecialchars($success); ?></span>
            </div>
            <?php endif; ?>
            
            <!-- OTP Form -->
            <form method="POST" id="otpForm">
                <div class="otp-container">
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
                
                <button type="submit" class="verify-btn">
                    Verify Code
                </button>
            </form>
            
            <!-- Resend -->
            <div class="resend-container">
                <p>Didn't receive the code?</p>
                <form method="POST">
                    <input type="hidden" name="resend" value="1">
                    <button type="submit" class="resend-btn">
                        <i class="fas fa-redo-alt"></i>
                        Resend Code
                    </button>
                </form>
            </div>
            
            <!-- Footer -->
            <div class="footer">
                <i class="fas fa-shield-alt mr-1"></i>
                Secure verification process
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