<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth();
$error = '';
$success = '';
$email = '';
$step = 1; // 1 = email, 2 = otp, 3 = new password

// Check if we're in OTP step
if (isset($_SESSION['reset_email']) && isset($_SESSION['reset_user_id'])) {
    $step = 2;
    $email = $_SESSION['reset_email'];
}

// Check if we're in password reset step
if (isset($_SESSION['otp_verified']) && $_SESSION['otp_verified'] === true) {
    $step = 3;
    $email = $_SESSION['reset_email'];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // STEP 1: Send OTP
    if (isset($_POST['send_otp'])) {
        $email = $_POST['email'];

        // Check if email exists
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $stmt = $conn->prepare("SELECT id, first_name FROM users WHERE email = ? AND role = 'resident'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();

            // Generate password reset OTP
            $otp = $auth->generateOTP($user['id'], $email, 'password_reset');

            if ($otp) {
                // Send OTP email
                if ($auth->sendOTPEmail($email, $otp, $user['first_name'])) {
                    $_SESSION['reset_email'] = $email;
                    $_SESSION['reset_user_id'] = $user['id'];
                    $_SESSION['otp_time'] = time();
                    $success = "Reset code sent to your email!";
                    $step = 2;
                } else {
                    $error = "Failed to send reset code. Please check your email settings.";
                }
            } else {
                $error = "Failed to generate reset code.";
            }
        } else {
            $error = "Email not found in our records.";
        }
    }

    // STEP 2: Verify OTP
    if (isset($_POST['verify_otp'])) {
        $otp = $_POST['otp_1'] . $_POST['otp_2'] . $_POST['otp_3'] . $_POST['otp_4'] . $_POST['otp_5'] . $_POST['otp_6'];
        $email = $_SESSION['reset_email'];

        $user_id = $auth->verifyOTP($email, $otp, 'password_reset');

        if ($user_id) {
            $_SESSION['otp_verified'] = true;
            $step = 3;
            $success = "OTP verified! Please enter your new password.";
        } else {
            $error = "Invalid or expired OTP code.";
        }
    }

    // STEP 3: Reset Password
    if (isset($_POST['reset_password'])) {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        $user_id = $_SESSION['reset_user_id'];

        if (strlen($new_password) < 6) {
            $error = "Password must be at least 6 characters long.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);

            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);

            if ($stmt->execute()) {
                // Clear session
                unset($_SESSION['reset_email']);
                unset($_SESSION['reset_user_id']);
                unset($_SESSION['otp_verified']);
                unset($_SESSION['otp_time']);

                $success = "✅ Password successfully changed! You can now login.";
                $step = 4; // success step
            } else {
                $error = "Failed to update password.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .bg-olive {
            background-color: #556B2F;
        }

        .bg-olive-light {
            background-color: #6B8E23;
        }

        .text-olive {
            color: #556B2F;
        }

        .border-olive {
            border-color: #556B2F;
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

        .timer {
            font-feature-settings: "tnum";
            font-variant-numeric: tabular-nums;
        }
    </style>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Back to Login (except success page) -->
        <?php if ($step != 4): ?>
            <a href="login.php" class="inline-flex items-center text-gray-600 hover:text-olive mb-4 transition group">
                <i class="fas fa-arrow-left mr-2 group-hover:-translate-x-1 transition"></i>
                Back to Login
            </a>
        <?php endif; ?>

        <!-- Main Card -->
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <!-- Logo -->
            <img src="../assets/images/logo.jpg" alt="Barangay Logo"
                class="w-20 h-20 rounded-full mx-auto mb-1 border-1 border-olive shadow-lg object-cover">

            <!-- STEP 1: Email Form -->
            <?php if ($step == 1): ?>
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800 mt-4">Forgot Password?</h2>
                    <p class="text-gray-600 text-sm mt-2">
                        No worries! Enter your email and we'll send you a reset code.
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Email Address
                        </label>
                        <input type="email"
                            name="email"
                            value="<?php echo htmlspecialchars($email); ?>"
                            required
                            class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:border-olive"
                            placeholder="juandelacruz@email.com">
                    </div>

                    <button type="submit" name="send_otp"
                        class="w-full bg-olive text-white py-3 rounded-xl font-semibold hover:bg-olive-light transition">
                        <i class="fas fa-paper-plane mr-2"></i>
                        Send Reset Code
                    </button>
                </form>
            <?php endif; ?>

            <!-- STEP 2: OTP Verification -->
            <?php if ($step == 2): ?>
                <div class="text-center mb-6">
                    <h2 class="text-2xl font-bold text-gray-800 mt-4">Check your Email</h2>
                    <p class="text-gray-600 text-sm mt-2">
                        We sent a 6-digit code to<br>
                        <span class="font-semibold text-olive"><?php echo htmlspecialchars($_SESSION['reset_email']); ?></span>
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" id="otpForm">
                    <div class="flex justify-center gap-2 mb-6">
                        <input type="text" name="otp_1" maxlength="1"
                            class="otp-input"
                            onkeyup="moveToNext(this, this.nextElementSibling)"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            autofocus required>
                        <input type="text" name="otp_2" maxlength="1"
                            class="otp-input"
                            onkeyup="moveToNext(this, this.nextElementSibling)"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            required>
                        <input type="text" name="otp_3" maxlength="1"
                            class="otp-input"
                            onkeyup="moveToNext(this, this.nextElementSibling)"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            required>
                        <input type="text" name="otp_4" maxlength="1"
                            class="otp-input"
                            onkeyup="moveToNext(this, this.nextElementSibling)"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            required>
                        <input type="text" name="otp_5" maxlength="1"
                            class="otp-input"
                            onkeyup="moveToNext(this, this.nextElementSibling)"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            required>
                        <input type="text" name="otp_6" maxlength="1"
                            class="otp-input"
                            oninput="this.value=this.value.replace(/[^0-9]/g,'')"
                            required>
                    </div>

                    <!-- Timer -->
                    <div class="text-center mb-4">
                        <span class="timer text-sm text-gray-500" id="timer"></span>
                    </div>

                    <input type="hidden" name="verify_otp" value="1">

                    <button type="submit"
                        class="w-full bg-olive text-white py-3 rounded-xl font-semibold hover:bg-olive-light transition mb-3">
                        Verify Code
                    </button>
                </form>

                <!-- Resend with timer -->
                <div class="text-center">
                    <p class="text-gray-600 text-sm mb-2">Didn't receive the code?</p>
                    <form method="POST" id="resendForm">
                        <input type="hidden" name="send_otp" value="1">
                        <input type="hidden" name="email" value="<?php echo htmlspecialchars($_SESSION['reset_email']); ?>">
                        <button type="submit"
                            class="text-olive font-semibold hover:text-olive-light transition disabled:opacity-50 disabled:cursor-not-allowed"
                            id="resendButton">
                            <i class="fas fa-redo-alt mr-1"></i>
                            Resend Code
                        </button>
                    </form>
                </div>

                <script>
                    let timeLeft = 30;
                    const timerElement = document.getElementById('timer');
                    const resendButton = document.getElementById('resendButton');

                    function startTimer() {
                        resendButton.disabled = true;

                        const timer = setInterval(() => {
                            if (timeLeft <= 0) {
                                clearInterval(timer);
                                resendButton.disabled = false;
                                timerElement.textContent = '';
                            } else {
                                timerElement.textContent = `Resend available in ${timeLeft}s`;
                                timeLeft--;
                            }
                        }, 1000);
                    }

                    startTimer();

                    function moveToNext(current, next) {
                        if (current.value.length >= 1 && next) {
                            next.focus();
                        }
                    }
                </script>
            <?php endif; ?>

            <!-- STEP 3: New Password -->
            <?php if ($step == 3): ?>
                <div class="text-center mb-6">
                        <i class="fas fa-lock text-olive text-3xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800 mt-4">Reset Password</h2>
                    <p class="text-gray-600 text-sm mt-2">
                        Enter your new password (minimum 6 characters)
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                        <span><?php echo htmlspecialchars($error); ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6 flex items-start">
                        <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                        <span><?php echo htmlspecialchars($success); ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            New Password
                        </label>
                        <div class="relative">
                            <input type="password"
                                name="new_password"
                                id="new_password"
                                required
                                minlength="6"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:border-olive pr-12"
                                placeholder="••••••">
                            <button type="button"
                                onclick="toggleNewPassword()"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-olive">
                                <i class="fas fa-eye" id="newEyeIcon"></i>
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">Minimum of 6 characters</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Confirm Password
                        </label>
                        <div class="relative">
                            <input type="password"
                                name="confirm_password"
                                id="confirm_password"
                                required
                                minlength="6"
                                class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:border-olive pr-12"
                                placeholder="••••••">
                            <button type="button"
                                onclick="toggleConfirmPassword()"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-olive">
                                <i class="fas fa-eye" id="confirmEyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" name="reset_password"
                        class="w-full bg-olive text-white py-3 rounded-xl font-semibold hover:bg-olive-light transition">
                        <i class="fas fa-save mr-2"></i>
                        Reset Password
                    </button>
                </form>

                <script>
                    function toggleNewPassword() {
                        const input = document.getElementById('new_password');
                        const icon = document.getElementById('newEyeIcon');

                        if (input.type === 'password') {
                            input.type = 'text';
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        } else {
                            input.type = 'password';
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        }
                    }

                    function toggleConfirmPassword() {
                        const input = document.getElementById('confirm_password');
                        const icon = document.getElementById('confirmEyeIcon');

                        if (input.type === 'password') {
                            input.type = 'text';
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        } else {
                            input.type = 'password';
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        }
                    }
                </script>
            <?php endif; ?>

            <!-- STEP 4: Success -->
            <?php if ($step == 4): ?>
                <div class="text-center">
                    <div class="bg-green-100 rounded-full w-24 h-24 flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-check-circle text-green-600 text-5xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Success!</h2>
                    <p class="text-gray-600 mb-6">Your password has been successfully changed. You can now login with your new password.</p>
                    <a href="login.php"
                        class="inline-block bg-olive text-white px-8 py-3 rounded-xl font-semibold hover:bg-olive-light transition">
                        <i class="fas fa-sign-in-alt mr-2"></i>
                        Go to Login
                    </a>
                </div>
            <?php endif; ?>

            <!-- Register Link (for step 1 only) -->
            <?php if ($step == 1): ?>
                <div class="mt-6 text-center">
                    <p class="text-gray-600">
                        Don't have an account?
                        <a href="../public/register.php" class="text-olive font-semibold hover:underline">
                            Register
                        </a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>