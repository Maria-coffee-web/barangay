<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to THEIR dashboard
if(isset($_SESSION['user_id'])) {
    if($_SESSION['user_role'] == 'admin') {
        header('Location: ../admin/dashboard.php');
    } elseif($_SESSION['user_role'] == 'staff') {
        header('Location: ../staff/dashboard.php');
    } elseif($_SESSION['user_role'] == 'resident') {
        header('Location: ../resident/dashboard.php');
    } else {
        header('Location: index.php');
    }
    exit;
}

$auth = new Auth();
$error = '';
$email = '';
$show_alert = false;
$alert_message = '';
$alert_type = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'] ?? '';
    
    if(empty($password)) {
        $error = "Password is required";
    } else {
        // Check if user exists
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $stmt = $conn->prepare("SELECT id, first_name, last_name, password, role, status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if(password_verify($password, $user['password'])) {
                // Check if account is active
                if($user['status'] != 'active') {
                    $error = "Your account is not active. Please contact administrator.";
                } else {
                    // Send OTP
                    $otp_result = $auth->sendLoginOTP($email);
                    
                    if($otp_result['success']) {
                        $_SESSION['temp_email'] = $email;
                        $_SESSION['temp_user_id'] = $user['id'];
                        $_SESSION['temp_role'] = $user['role'];
                        header('Location: verify_otp.php');
                        exit;
                    } else {
                        $error = $otp_result['message'];
                    }
                }
            } else {
                $error = "Invalid password";
            }
        } else {
            $error = "Email not found";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Portal - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }

        /* Custom olive green colors - matching index.php */
        .bg-olive { background-color: #556B2F; }
        .bg-olive-light { background-color: #6B8E23; }
        .bg-olive-soft { background-color: #A9BA9D; }
        .text-olive { color: #556B2F; }
        .text-olive-light { color: #6B8E23; }
        .border-olive { border-color: #556B2F; }
        .hover\:bg-olive-dark:hover { background-color: #3D4F23; }
        .hover\:text-olive-dark:hover { color: #3D4F23; }

        /* Font weight classes - matching index.php */
        .font-extrabold { font-weight: 800; }
        .font-bold { font-weight: 700; }
        .font-semibold { font-weight: 600; }
        .font-medium { font-weight: 500; }
        .font-normal { font-weight: 400; }
        .font-light { font-weight: 300; }

        /* Letter spacing */
        .tracking-tight { letter-spacing: -0.025em; }
        .tracking-normal { letter-spacing: 0; }
        .tracking-wide { letter-spacing: 0.025em; }

        /* Hero background with overlay - same as landing page */
        .hero-bg {
            background-image: linear-gradient(rgba(85, 107, 47, 0.85), rgba(85, 107, 47, 0.85)), url('../assets/images/background.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Circular logo */
        .logo-circle {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Glass card effect */
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Form elements */
        .input-field {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s;
            background: white;
        }

        .input-field:focus {
            border-color: #556B2F;
            outline: none;
            box-shadow: 0 0 0 4px rgba(85, 107, 47, 0.1);
        }

        .input-field.error {
            border-color: #ef4444;
        }

        /* Buttons - matching landing page */
        .btn-primary {
            background-color: #556B2F;
            color: white;
            padding: 14px 24px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s;
            width: 100%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background-color: #6B8E23;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(85, 107, 47, 0.3);
        }

        .btn-outline {
            background: transparent;
            border: 2px solid #556B2F;
            color: #556B2F;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-outline:hover {
            background-color: #556B2F;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(85, 107, 47, 0.2);
        }

        /* Messages */
        .message {
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .message-success {
            background: #D1FAE5;
            border: 1px solid #A7F3D0;
            color: #065F46;
        }

        .message-error {
            background: #FEE2E2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }

        .message-warning {
            background: #FEF3C7;
            border: 1px solid #FDE68A;
            color: #92400E;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 24px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            animation: slideIn 0.3s ease;
            box-shadow: 0 30px 60px rgba(0,0,0,0.3);
            border-top: 4px solid #556B2F;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-30px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .modal-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }

        .modal-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 15px;
            color: #1E293B;
        }

        .modal-message {
            color: #475569;
            margin-bottom: 25px;
            line-height: 1.6;
        }

        .modal-button {
            background: #556B2F;
            color: white;
            border: none;
            padding: 12px 40px;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 15px;
        }

        .modal-button:hover {
            background: #6B8E23;
            transform: scale(1.05);
        }

        /* Role badge */
        .role-badge {
            background: #A9BA9D;
            color: #3D4F23;
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
        }
    </style>
</head>
<body class="hero-bg">

    <!-- WELCOME POP-UP -->
    <div id="welcomeModal" class="modal" style="display: flex;">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-users text-olive text-5xl"></i>
            </div>
            <h3 class="modal-title">Welcome to Barangay San Roque Portal</h3>
            <p class="modal-message">
                Please login using your registered email. You will be redirected to your respective dashboard based on your role (Admin, Staff, or Resident).
            </p>
            <button onclick="closeWelcomeModal()" class="modal-button">Continue to Login</button>
        </div>
    </div>

    <!-- ERROR POP-UP -->
    <div id="alertModal" class="modal" style="display: <?php echo $show_alert ? 'flex' : 'none'; ?>;">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-exclamation-triangle text-red-500 text-5xl"></i>
            </div>
            <h3 class="modal-title">Notice</h3>
            <p class="modal-message"><?php echo $alert_message; ?></p>
            <button onclick="closeModal()" class="modal-button">OK</button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="w-full max-w-md px-4">
        <!-- Back to Home Link -->
        <a href="index.php" class="inline-flex items-center text-white/90 hover:text-white mb-4 transition font-medium">
            <i class="fas fa-arrow-left mr-2"></i> Back to Home
        </a>
        
        <!-- Login Card -->
        <div class="glass-card p-8">
            <!-- Logo and Header -->
            <div class="text-center mb-8">
                <div class="flex justify-center mb-4">
                    <img src="../assets/images/logo.jpg" alt="Barangay San Roque Logo" class="logo-circle">
                </div>
                <h1 class="text-2xl font-extrabold text-olive tracking-tight">Welcome Back!</h1>
                <p class="text-gray-600 font-light mt-1">Sign in to your account</p>
                <div class="role-badge mt-3">
                    <i class="fas fa-users"></i>
                    <span>Admin · Staff · Resident</span>
                </div>
            </div>

            <!-- Messages -->
            <?php if(isset($_GET['logout'])): ?>
            <div class="message message-success">
                <i class="fas fa-check-circle text-xl"></i>
                <span>You have been successfully logged out.</span>
            </div>
            <?php endif; ?>

            <?php if(isset($_GET['timeout'])): ?>
            <div class="message message-warning">
                <i class="fas fa-clock text-xl"></i>
                <span>Your session has expired. Please login again.</span>
            </div>
            <?php endif; ?>

            <?php if($error): ?>
            <div class="message message-error">
                <i class="fas fa-exclamation-circle text-xl"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" class="space-y-5">
                <!-- Email Field -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-envelope text-olive mr-2"></i>Email Address
                    </label>
                    <input type="email" 
                           name="email" 
                           value="<?php echo htmlspecialchars($email); ?>"
                           required 
                           class="input-field"
                           placeholder="your.email@example.com">
                </div>

                <!-- Password Field -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-lock text-olive mr-2"></i>Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="password" 
                               id="password"
                               required 
                               class="input-field pr-12"
                               placeholder="••••••••">
                        <button type="button" 
                                onclick="togglePassword()"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-olive transition">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Forgot Password Link -->
                <div class="text-right">
                    <a href="forgot_password.php" class="text-sm text-olive hover:text-olive-light font-medium inline-flex items-center">
                        <i class="fas fa-question-circle mr-1"></i>
                        Forgot Password?
                    </a>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    Send OTP
                </button>
            </form>

            <!-- Register Link -->
            <div class="mt-6 pt-6 border-t border-gray-200 text-center">
                <p class="text-gray-600 font-light">
                    Not a resident yet? 
                    <a href="register.php" class="text-olive font-extrabold hover:text-olive-light transition">
                        Register Here
                    </a>
                </p>
            </div>

            <!-- Security Note -->
            <div class="mt-4 text-center">
                <p class="text-xs text-gray-400">
                    <i class="fas fa-shield-alt mr-1 text-olive"></i>
                    Secured with 2-Factor Authentication
                </p>
            </div>
        </div>

        <!-- Footer -->
        <p class="text-center text-sm text-white/80 mt-6 font-light">
            © <?php echo date('Y'); ?> Barangay San Roque, Marikina City
        </p>
    </div>

    <script>
    function togglePassword() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');
        
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.remove('fa-eye');
            eyeIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('fa-eye-slash');
            eyeIcon.classList.add('fa-eye');
        }
    }
    
    function closeWelcomeModal() {
        document.getElementById('welcomeModal').style.display = 'none';
    }
    
    function closeModal() {
        document.getElementById('alertModal').style.display = 'none';
        window.location.href = 'login.php';
    }
    
    // Auto-show error modal if PHP set it
    <?php if($show_alert): ?>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('alertModal').style.display = 'flex';
    });
    <?php endif; ?>
    </script>
</body>
</html>