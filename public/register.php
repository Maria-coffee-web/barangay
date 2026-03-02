<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new Auth();
$error = '';
$message = '';

// Initialize form data from POST or keep empty
$form_data = [
    'first_name' => $_POST['first_name'] ?? '',
    'middle_name' => $_POST['middle_name'] ?? '',
    'last_name' => $_POST['last_name'] ?? '',
    'suffix' => $_POST['suffix'] ?? '',
    'gender' => $_POST['gender'] ?? '',
    'email' => $_POST['email'] ?? '',
    'birth_date' => $_POST['birth_date'] ?? '',
    'civil_status' => $_POST['civil_status'] ?? '',
    'occupation' => $_POST['occupation'] ?? '',
    'address' => $_POST['address'] ?? '',
    'phone' => $_POST['phone'] ?? ''
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate inputs - walang special characters except comma at period
    $name_pattern = "/^[a-zA-Z\s,.-]+$/";

    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name']);
    $suffix = trim($_POST['suffix'] ?? '');
    $gender = $_POST['gender'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Update form data with current POST values
    $form_data = [
        'first_name' => $first_name,
        'middle_name' => $middle_name,
        'last_name' => $last_name,
        'suffix' => $suffix,
        'gender' => $gender,
        'email' => $_POST['email'],
        'birth_date' => $_POST['birth_date'],
        'civil_status' => $_POST['civil_status'],
        'occupation' => $_POST['occupation'],
        'address' => $_POST['address'],
        'phone' => $_POST['phone']
    ];

    // Validate names (no special characters except comma, period, and space)
    if (!preg_match($name_pattern, $first_name)) {
        $error = "First name should not contain numbers or special characters (except comma and period)";
    } elseif (!empty($middle_name) && !preg_match($name_pattern, $middle_name)) {
        $error = "Middle name should not contain numbers or special characters (except comma and period)";
    } elseif (!preg_match($name_pattern, $last_name)) {
        $error = "Last name should not contain numbers or special characters (except comma and period)";
    } elseif (!empty($suffix) && !preg_match("/^[a-zA-Z\s,.-]+$/", $suffix)) {
        $error = "Suffix should not contain numbers or special characters";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        $data = [
            'first_name' => $first_name,
            'middle_name' => $middle_name,
            'last_name' => $last_name,
            'suffix' => $suffix,
            'gender' => $gender,
            'email' => $_POST['email'],
            'password' => $password,
            'birth_date' => $_POST['birth_date'],
            'civil_status' => $_POST['civil_status'],
            'occupation' => $_POST['occupation'],
            'address' => $_POST['address'],
            'phone' => $_POST['phone']
        ];

        $result = $auth->registerResident($data);

        if ($result['success']) {
            $_SESSION['temp_user_id'] = $result['user_id'];
            $_SESSION['temp_email'] = $data['email'];
            header('Location: verify_otp.php');
            exit;
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Register - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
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

        .focus\:ring-olive:focus {
            --tw-ring-color: #556B2F;
        }

        @media (max-width: 640px) {
            .container {
                padding-left: 1rem;
                padding-right: 1rem;
            }
        }

        /* Style for required field indicator */
        .required:after {
            content: " *";
            color: #dc2626;
            font-weight: bold;
        }

        .optional {
            color: #6b7280;
            font-size: 0.75rem;
            font-style: italic;
        }
        
        .password-match {
            transition: all 0.3s ease;
        }
    </style>
</head>

<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center py-12 px-4">
        <div class="bg-white rounded-lg shadow-lg p-8 w-full max-w-2xl">
            <div class="text-center mb-8">
                <img src="../assets/images/logo.jpg" alt="Logo" class="w-20 h-20 rounded-full mx-auto mb-4">
                <h2 class="text-2xl font-bold text-olive">Resident Registration</h2>
                <p class="text-gray-600">Barangay San Roque</p>
            </div>

            <!-- Validation Rules Notice -->
            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-exclamation-triangle text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700">
                            <span class="font-bold">NO</span> numbers or special characters (except commas , and periods .) in names.<br>
                            <span class="font-bold text-red-600">REQUIRED</span> to fill out all fields except those marked as optional.<br>
                            <span class="font-bold text-red-600">DON'T PROCEED</span> if there's a blank required field.
                        </p>
                    </div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $error; ?>
                    <p class="text-xs text-gray-600 mt-2">Please correct the error above. Your other inputs have been saved.</p>
                </div>
            <?php endif; ?>

            <?php if ($message): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4" onsubmit="return validateForm()">
                <!-- Full Name Section -->
                <div class="border-b border-gray-200 pb-4">
                    <h3 class="text-lg font-semibold text-olive mb-4">Full Name</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- First Name (Required) -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 required">
                                First Name
                            </label>
                            <input type="text" name="first_name" 
                                   value="<?php echo htmlspecialchars($form_data['first_name']); ?>"
                                   required
                                   pattern="[A-Za-z\s,.-]+"
                                   title="No numbers or special characters except comma (,) and period (.)"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                                   placeholder="e.g., Juan">
                        </div>

                        <!-- Middle Name (Optional) -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">
                                Middle Name <span class="optional">(optional)</span>
                            </label>
                            <input type="text" name="middle_name"
                                   value="<?php echo htmlspecialchars($form_data['middle_name']); ?>"
                                   pattern="[A-Za-z\s,.-]+"
                                   title="No numbers or special characters except comma (,) and period (.)"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                                   placeholder="e.g., Dela Cruz">
                        </div>

                        <!-- Last Name (Required) -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 required">
                                Last Name
                            </label>
                            <input type="text" name="last_name" 
                                   value="<?php echo htmlspecialchars($form_data['last_name']); ?>"
                                   required
                                   pattern="[A-Za-z\s,.-]+"
                                   title="No numbers or special characters except comma (,) and period (.)"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                                   placeholder="e.g., Santos">
                        </div>

                        <!-- Suffix (Optional) -->
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2">
                                Suffix <span class="optional">(optional)</span>
                            </label>
                            <select name="suffix" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive">
                                <option value="">None</option>
                                <option value="Jr." <?php echo $form_data['suffix'] == 'Jr.' ? 'selected' : ''; ?>>Jr.</option>
                                <option value="Sr." <?php echo $form_data['suffix'] == 'Sr.' ? 'selected' : ''; ?>>Sr.</option>
                                <option value="II" <?php echo $form_data['suffix'] == 'II' ? 'selected' : ''; ?>>II</option>
                                <option value="III" <?php echo $form_data['suffix'] == 'III' ? 'selected' : ''; ?>>III</option>
                                <option value="IV" <?php echo $form_data['suffix'] == 'IV' ? 'selected' : ''; ?>>IV</option>
                                <option value="V" <?php echo $form_data['suffix'] == 'V' ? 'selected' : ''; ?>>V</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Gender and Contact Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Gender (Required) -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 required">
                            Gender
                        </label>
                        <select name="gender" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive">
                            <option value="">Select Gender</option>
                            <option value="male" <?php echo $form_data['gender'] == 'male' ? 'selected' : ''; ?>>Male</option>
                            <option value="female" <?php echo $form_data['gender'] == 'female' ? 'selected' : ''; ?>>Female</option>
                            <option value="other" <?php echo $form_data['gender'] == 'other' ? 'selected' : ''; ?>>Other</option>
                            <option value="prefer_not_to_say" <?php echo $form_data['gender'] == 'prefer_not_to_say' ? 'selected' : ''; ?>>Prefer not to say</option>
                        </select>
                    </div>

                    <!-- Email (Required) -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 required">
                            Email Address
                        </label>
                        <input type="email" name="email" 
                               value="<?php echo htmlspecialchars($form_data['email']); ?>"
                               required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                               placeholder="example@email.com">
                    </div>
                </div>

                <!-- Password with Eye Icon -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2 required">
                        Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="password" 
                               id="password"
                               required
                               minlength="8"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive pr-12"
                               placeholder="At least 8 characters">
                        <button type="button" 
                                onclick="togglePassword('password', 'eyeIcon')"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-olive">
                            <i class="fas fa-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Minimum of 8 characters</p>
                </div>

                <!-- Confirm Password with Eye Icon -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2 required">
                        Confirm Password
                    </label>
                    <div class="relative">
                        <input type="password" 
                               name="confirm_password" 
                               id="confirm_password"
                               required
                               minlength="8"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive pr-12"
                               placeholder="Re-enter password">
                        <button type="button" 
                                onclick="togglePassword('confirm_password', 'confirmEyeIcon')"
                                class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-olive">
                            <i class="fas fa-eye" id="confirmEyeIcon"></i>
                        </button>
                    </div>
                    <!-- Password Match Indicator -->
                    <div id="passwordMatchIndicator" class="text-sm mt-1 hidden password-match"></div>
                </div>

                <!-- Personal Details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Birth Date (Required) -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 required">
                            Birth Date
                        </label>
                        <input type="date" name="birth_date" 
                               value="<?php echo htmlspecialchars($form_data['birth_date']); ?>"
                               required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive">
                    </div>

                    <!-- Civil Status (Required) -->
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2 required">
                            Civil Status
                        </label>
                        <select name="civil_status" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive">
                            <option value="">Select</option>
                            <option value="single" <?php echo $form_data['civil_status'] == 'single' ? 'selected' : ''; ?>>Single</option>
                            <option value="married" <?php echo $form_data['civil_status'] == 'married' ? 'selected' : ''; ?>>Married</option>
                            <option value="widowed" <?php echo $form_data['civil_status'] == 'widowed' ? 'selected' : ''; ?>>Widowed</option>
                            <option value="separated" <?php echo $form_data['civil_status'] == 'separated' ? 'selected' : ''; ?>>Separated</option>
                        </select>
                    </div>
                </div>

                <!-- Occupation -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2 required">
                        Occupation
                    </label>
                    <input type="text" name="occupation" 
                           value="<?php echo htmlspecialchars($form_data['occupation']); ?>"
                           required
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                           placeholder="e.g., Teacher, Student, etc.">
                </div>

                <!-- Address -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2 required">
                        Address
                    </label>
                    <textarea name="address" rows="2" required
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                              placeholder="House No., Street, Barangay, City"><?php echo htmlspecialchars($form_data['address']); ?></textarea>
                </div>

                <!-- Phone Number -->
                <div>
                    <label class="block text-gray-700 text-sm font-bold mb-2 required">
                        Phone Number
                    </label>
                    <input type="tel" name="phone" 
                           value="<?php echo htmlspecialchars($form_data['phone']); ?>"
                           required
                           pattern="[0-9]{11}"
                           title="11-digit phone number"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                           placeholder="09123456789">
                    <p class="text-xs text-gray-500 mt-1">11-digit mobile number (e.g., 09123456789)</p>
                </div>

                <!-- Submit Button -->
                <button type="submit"
                    class="w-full bg-olive text-white py-3 rounded-lg hover:bg-olive-light transition font-bold text-lg mt-6">
                    Register
                </button>
            </form>

            <div class="mt-4 text-center">
                <p class="text-gray-600">Already have an account? <a href="login.php" class="text-olive hover:underline">Login here</a></p>
            </div>
        </div>
    </div>

    <script>
        // Toggle password visibility
        function togglePassword(inputId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const eyeIcon = document.getElementById(iconId);
            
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

        // Real-time password match checking
        document.addEventListener('DOMContentLoaded', function() {
            const password = document.getElementById('password');
            const confirmPassword = document.getElementById('confirm_password');
            const indicator = document.getElementById('passwordMatchIndicator');
            
            function checkPasswordMatch() {
                if (confirmPassword.value.length > 0) {
                    if (password.value === confirmPassword.value) {
                        indicator.classList.remove('hidden', 'text-red-600');
                        indicator.classList.add('text-green-600');
                        indicator.innerHTML = '<i class="fas fa-check-circle text-green-500 mr-1"></i> <span>Passwords match</span>';
                    } else {
                        indicator.classList.remove('hidden', 'text-green-600');
                        indicator.classList.add('text-red-600');
                        indicator.innerHTML = '<i class="fas fa-exclamation-circle text-red-500 mr-1"></i> <span>Passwords do not match</span>';
                    }
                } else {
                    indicator.classList.add('hidden');
                }
            }
            
            password.addEventListener('keyup', checkPasswordMatch);
            confirmPassword.addEventListener('keyup', checkPasswordMatch);
        });

        // Form validation
        function validateForm() {
            const requiredFields = document.querySelectorAll('[required]');
            for (let field of requiredFields) {
                if (!field.value.trim()) {
                    alert('Please fill out all required fields.');
                    field.focus();
                    return false;
                }
            }

            // Validate name pattern
            const nameFields = document.querySelectorAll('input[pattern="[A-Za-z\\s,.-]+"]');
            const namePattern = /^[A-Za-z\s,.-]+$/;
            for (let field of nameFields) {
                if (field.value && !namePattern.test(field.value)) {
                    alert('Names should not contain numbers or special characters (except comma and period)');
                    field.focus();
                    return false;
                }
            }

            // Check if passwords match
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                alert('Passwords do not match!');
                return false;
            }

            return true;
        }
    </script>
</body>

</html>