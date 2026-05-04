<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';


// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['temp_email'])) {
    header('Location: login.php');
    exit;
}

$auth = new Auth();
$error = '';
$success = '';

// Handle OTP verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify'])) {
    $otp = $_POST['otp_1'] . $_POST['otp_2'] . $_POST['otp_3'] . $_POST['otp_4'] . $_POST['otp_5'] . $_POST['otp_6'];
    $email = $_SESSION['temp_email'];

    $result = $auth->verifyLoginOTP($email, $otp);

    if ($result['success']) {
        unset($_SESSION['temp_email']);
        unset($_SESSION['temp_user_id']);
        header('Location: dashboard.php');
        exit;
    } else {
        $error = $result['message'];
    }
}

// Handle resend OTP
if (isset($_POST['resend'])) {
    $email = $_SESSION['temp_email'];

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
            $name = $user_data['first_name'] ?? 'Staff';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Verification - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Color Palette from staff dashboard */
        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --text-light: #F8FAFC;
            --gray-soft: #E2E8F0;
        }

        .bg-primary-dark { background-color: var(--primary-dark); }
        .bg-primary { background-color: var(--primary); }
        .bg-secondary { background-color: var(--secondary); }
        .bg-accent { background-color: var(--accent); }
        .text-primary-dark { color: var(--primary-dark); }
        .text-primary { color: var(--primary); }
        .border-primary { border-color: var(--primary); }
        
        body {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        
        /* Main card - matching login.php */
        .verify-card {
            background: white;
            border-radius: 32px;
            box-shadow: 0 25px 50px -12px rgba(20, 68, 37, 0.25);
            width: 100%;
            max-width: 480px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid var(--gray-soft);
            position: relative;
        }
        
        .verify-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 30px 60px -12px rgba(20, 68, 37, 0.3);
        }
        
        .verify-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary);
        }
        
        /* Header gradient - matching login.php and dashboard */
        .card-header {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            padding: 40px 30px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .card-header::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }
        
        .logo-wrapper {
            background: white;
            border-radius: 50%;
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
            position: relative;
            z-index: 10;
        }
        
        .logo-wrapper img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }
        
        .card-header h1 {
            color: white;
            font-size: 24px;
            font-weight: 700;
            margin: 10px 0 5px;
            position: relative;
            z-index: 10;
        }
        
        .card-header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            position: relative;
            z-index: 10;
        }
        
        /* Badge design - matching staff portal */
        .role-badge {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
            position: relative;
            z-index: 10;
        }
        
        .role-badge i {
            color: var(--secondary);
        }
        
        /* Card body */
        .card-body {
            padding: 40px 30px 30px;
        }
        
        /* Email highlight */
        .email-container {
            background: var(--bg-light);
            border: 1px solid var(--gray-soft);
            border-radius: 50px;
            padding: 12px 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .email-container i {
            color: var(--primary);
            font-size: 18px;
        }
        
        .email-container span {
            color: var(--primary-dark);
            font-weight: 600;
            font-size: 14px;
        }
        
        /* OTP Input Styles */
        .otp-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-bottom: 30px;
        }
        
        .otp-input {
            width: 3.5rem;
            height: 3.5rem;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--bg-light);
            border: 2px solid var(--gray-soft);
            border-radius: 16px;
            color: var(--primary-dark);
            transition: all 0.2s;
        }
        
        .otp-input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
            background: white;
        }
        
        /* Messages - matching dashboard badges */
        .message {
            padding: 16px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            font-size: 14px;
        }
        
        .message i {
            font-size: 18px;
            margin-top: 2px;
        }
        
        .message-error {
            background: #FEE2E2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }
        
        .message-success {
            background: #D1FAE5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }
        
        /* Verify button - matching login.php */
        .btn-primary {
            width: 100%;
            background: var(--primary);
            color: white;
            padding: 16px 24px;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            box-shadow: 0 10px 20px -10px var(--primary-dark);
            margin-bottom: 20px;
        }
        
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 15px 25px -10px var(--primary-dark);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        /* Resend section */
        .resend-section {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid var(--gray-soft);
        }
        
        .resend-section p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .btn-resend {
            background: none;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 12px 30px;
            border-radius: 30px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-resend:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -10px var(--primary);
        }
        
        /* Back button */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-dark);
            text-decoration: none;
            transition: all 0.2s;
            margin-bottom: 16px;
            padding: 8px 16px;
            background: white;
            border-radius: 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            font-weight: 500;
        }
        
        .back-link:hover {
            color: var(--primary);
            transform: translateX(-5px);
            box-shadow: 0 5px 15px rgba(70, 149, 61, 0.15);
        }
        
        /* Footer */
        .card-footer {
            padding: 20px 30px 30px;
            text-align: center;
            border-top: 1px solid var(--gray-soft);
        }
        
        .security-note {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            background: var(--bg-light);
            border-radius: 30px;
            font-size: 12px;
            color: var(--primary-dark);
            border: 1px solid var(--gray-soft);
        }
        
        .security-note i {
            color: var(--primary);
        }
        
        /* Timer */
        .timer {
            color: var(--primary);
            font-weight: 600;
            margin-left: 5px;
        }
        
        /* Responsive */
        @media (max-width: 480px) {
            .card-body {
                padding: 30px 20px;
            }
            
            .otp-container {
                gap: 8px;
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
        <div class="verify-card">
            <!-- Card Header -->
            <div class="card-header">
                <div class="logo-wrapper">
                    <img src="../assets/images/logo.jpg" alt="Barangay Logo">
                </div>
                <h1>Staff Verification</h1>
                <p>Enter the 6-digit code sent to your email</p>
                <div class="role-badge">
                    <i class="fas fa-id-badge"></i>
                    <span>Personnel Only</span>
                </div>
            </div>
            
            <!-- Card Body -->
            <div class="card-body">
                
                <!-- Email Display -->
                <div class="email-container">
                    <i class="fas fa-envelope"></i>
                    <span><?php echo htmlspecialchars($_SESSION['temp_email']); ?></span>
                </div>
                
                <!-- Error Message -->
                <?php if ($error): ?>
                <div class="message message-error">
                    <div class="bg-red-100 rounded-full p-2">
                        <i class="fas fa-exclamation-circle text-red-600"></i>
                    </div>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
                <?php endif; ?>
                
                <!-- Success Message -->
                <?php if ($success): ?>
                <div class="message message-success">
                    <div class="bg-green-100 rounded-full p-2">
                        <i class="fas fa-check-circle text-green-600"></i>
                    </div>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
                <?php endif; ?>
                
                <!-- OTP Form -->
                <form method="POST" id="otpForm">
                    <div class="otp-container">
                        <input type="text" name="otp_1" maxlength="1" 
                               class="otp-input" 
                               onkeyup="moveToNext(this, this.nextElementSibling)"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               autofocus required>
                        <input type="text" name="otp_2" maxlength="1" 
                               class="otp-input"
                               onkeyup="moveToNext(this, this.nextElementSibling)"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               required>
                        <input type="text" name="otp_3" maxlength="1" 
                               class="otp-input"
                               onkeyup="moveToNext(this, this.nextElementSibling)"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               required>
                        <input type="text" name="otp_4" maxlength="1" 
                               class="otp-input"
                               onkeyup="moveToNext(this, this.nextElementSibling)"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               required>
                        <input type="text" name="otp_5" maxlength="1" 
                               class="otp-input"
                               onkeyup="moveToNext(this, this.nextElementSibling)"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               required>
                        <input type="text" name="otp_6" maxlength="1" 
                               class="otp-input"
                               onkeydown="handleBackspace(this, event)"
                               oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                               required>
                    </div>
                    
                    <input type="hidden" name="verify" value="1">
                    
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-check-circle"></i>
                        Verify Code
                    </button>
                </form>
                
                <!-- Resend Section -->
                <div class="resend-section">
                    <p>Didn't receive the code?</p>
                    <form method="POST">
                        <input type="hidden" name="resend" value="1">
                        <button type="submit" class="btn-resend">
                            <i class="fas fa-redo-alt"></i>
                            Resend Code
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Card Footer -->
            <div class="card-footer">
                <div class="security-note">
                    <i class="fas fa-shield-alt"></i>
                    <span>Secure 2-Factor Authentication</span>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    // Move to next input when typing - but NO auto-submit!
    function moveToNext(current, next) {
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