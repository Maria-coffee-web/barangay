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

// Check if valid_id_number column exists, if not, add it
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$check_column = $conn->query("SHOW COLUMNS FROM users LIKE 'valid_id_type'");
if ($check_column->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN valid_id_type VARCHAR(50) DEFAULT NULL AFTER email");
    $conn->query("ALTER TABLE users ADD COLUMN valid_id_number VARCHAR(100) DEFAULT NULL AFTER valid_id_type");
    $conn->query("ALTER TABLE users ADD COLUMN valid_id_file VARCHAR(255) DEFAULT NULL AFTER valid_id_number");
    $conn->query("ALTER TABLE users ADD UNIQUE INDEX idx_valid_id_number (valid_id_number)");
}
$conn->close();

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
    'phone' => $_POST['phone'] ?? '',
    'valid_id_type' => $_POST['valid_id_type'] ?? '',
    'valid_id_number' => $_POST['valid_id_number'] ?? ''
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
    $valid_id_type = trim($_POST['valid_id_type']);
    $valid_id_number = trim($_POST['valid_id_number']);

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
        'phone' => $_POST['phone'],
        'valid_id_type' => $valid_id_type,
        'valid_id_number' => $valid_id_number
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
    } elseif (empty($valid_id_type)) {
        $error = "Please select a valid ID type";
    } elseif (empty($valid_id_number)) {
        $error = "Please enter your valid ID number";
    } elseif (empty($_FILES['valid_id_file']) || $_FILES['valid_id_file']['error'] != 0) {
        $error = "Please upload a valid ID (JPG, PNG, or PDF)";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        // Check if valid ID number already exists (DUPLICATE CHECK)
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $check_id = $conn->prepare("SELECT id FROM users WHERE valid_id_number = ?");
        $check_id->bind_param("s", $valid_id_number);
        $check_id->execute();
        $check_id->store_result();
        
        if ($check_id->num_rows > 0) {
            $error = "This ID number is already registered! Each valid ID can only be used once.";
        } else {
            // Handle file upload
            $target_dir = __DIR__ . '/../uploads/valid_ids/';
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $file = $_FILES['valid_id_file'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf'];
            
            if (!in_array($ext, $allowed_exts)) {
                $error = "Only JPG, PNG, and PDF files are allowed for valid ID!";
            } elseif ($file['size'] > 2000000) {
                $error = "File size too large! Max 2MB.";
            } else {
                $id_filename = time() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $valid_id_number) . '.' . $ext;
                $target_file = $target_dir . $id_filename;
                
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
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
                        'phone' => $_POST['phone'],
                        'valid_id_type' => $valid_id_type,
                        'valid_id_number' => $valid_id_number,
                        'valid_id_file' => $id_filename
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
                } else {
                    $error = "Failed to upload valid ID. Please try again.";
                }
            }
        }
        $conn->close();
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
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js"></script>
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

        /* OCR loading spinner */
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        .ocr-spinner {
            display: inline-block;
            width: 14px;
            height: 14px;
            border: 2px solid #556B2F;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
            vertical-align: middle;
            margin-right: 6px;
        }

        /* Auto-filled success highlight */
        .auto-filled {
            border-color: #22c55e !important;
            background-color: #f0fdf4 !important;
            transition: background-color 0.4s ease, border-color 0.4s ease;
        }

        /* OCR status badge */
        #ocr_status {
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
                            <span class="font-bold text-red-600">DON'T PROCEED</span> if there's a blank required field.<br>
                            <span class="font-bold">Each valid ID can only be used for ONE account.</span>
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

            <form method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="return validateForm()">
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

                <!-- VALID ID SECTION -->
                <div class="border-t border-gray-200 pt-4 mt-4">
                    <h3 class="text-lg font-semibold text-olive mb-4 flex items-center">
                        <i class="fas fa-id-card mr-2"></i> Valid ID Verification
                    </h3>
                    <p class="text-sm text-gray-500 mb-4">Each valid ID can only be used for ONE account. Please upload a clear copy.</p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 required">
                                ID Type
                            </label>
                            <select name="valid_id_type" id="valid_id_type" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive">
                                <option value="">Select ID Type</option>
                                <option value="UMID" <?php echo $form_data['valid_id_type'] == 'UMID' ? 'selected' : ''; ?>>UMID</option>
                                <option value="Driver's License" <?php echo $form_data['valid_id_type'] == "Driver's License" ? 'selected' : ''; ?>>Driver's License</option>
                                <option value="Passport" <?php echo $form_data['valid_id_type'] == 'Passport' ? 'selected' : ''; ?>>Passport</option>
                                <option value="Postal ID" <?php echo $form_data['valid_id_type'] == 'Postal ID' ? 'selected' : ''; ?>>Postal ID</option>
                                <option value="PhilSys ID" <?php echo $form_data['valid_id_type'] == 'PhilSys ID' ? 'selected' : ''; ?>>PhilSys ID (National ID)</option>
                                <option value="PRC ID" <?php echo $form_data['valid_id_type'] == 'PRC ID' ? 'selected' : ''; ?>>PRC ID</option>
                                <option value="GSIS ID" <?php echo $form_data['valid_id_type'] == 'GSIS ID' ? 'selected' : ''; ?>>GSIS ID</option>
                                <option value="SSS ID" <?php echo $form_data['valid_id_type'] == 'SSS ID' ? 'selected' : ''; ?>>SSS ID</option>
                                <option value="Voter's ID" <?php echo $form_data['valid_id_type'] == "Voter's ID" ? 'selected' : ''; ?>>Voter's ID</option>
                                <option value="Barangay ID" <?php echo $form_data['valid_id_type'] == 'Barangay ID' ? 'selected' : ''; ?>>Barangay ID</option>
                                <option value="PhilHealth ID" <?php echo $form_data['valid_id_type'] == 'PhilHealth ID' ? 'selected' : ''; ?>>PhilHealth ID</option>
                                <option value="Others" <?php echo $form_data['valid_id_type'] == 'Others' ? 'selected' : ''; ?>>Others</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm font-bold mb-2 required">
                                ID Number
                            </label>
                            <input type="text" name="valid_id_number" id="valid_id_number" required
                                   value="<?php echo htmlspecialchars($form_data['valid_id_number']); ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive"
                                   placeholder="Upload your ID to auto-fill">
                            <!-- OCR Status indicator -->
                            <div id="ocr_status" class="text-xs mt-1 hidden"></div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2 required">
                            Upload Valid ID (Image or PDF)
                        </label>
                        <input type="file" name="valid_id_file" id="valid_id_file" accept="image/*,.pdf" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive focus:ring-olive">
                        <p class="text-xs text-gray-500 mt-1">Accepted formats: JPG, PNG, PDF (Max 2MB) &mdash; <span class="text-olive font-semibold">ID number will be auto-detected from image uploads.</span></p>
                    </div>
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

        // =============================================
        // AUTO ID NUMBER EXTRACTION FROM UPLOADED IMAGE
        // =============================================
        document.getElementById('valid_id_file').addEventListener('change', async function(e) {
            const file = e.target.files[0];
            if (!file) return;

            const idNumberInput = document.getElementById('valid_id_number');
            const idTypeSelect  = document.getElementById('valid_id_type');
            const ocrStatus     = document.getElementById('ocr_status');

            // PDFs cannot be read via image vision — skip OCR silently
            if (file.type === 'application/pdf') {
                ocrStatus.classList.remove('hidden', 'text-green-600', 'text-red-500');
                ocrStatus.classList.add('text-gray-500');
                ocrStatus.innerHTML = '<i class="fas fa-info-circle mr-1"></i> PDF uploaded — please enter the ID number manually.';
                return;
            }

            // Show loading state
            ocrStatus.classList.remove('hidden', 'text-green-600', 'text-red-500', 'text-gray-500');
            ocrStatus.classList.add('text-olive');
            ocrStatus.innerHTML = '<span class="ocr-spinner"></span> Reading ID number from image...';
            idNumberInput.disabled = true;
            idNumberInput.classList.remove('auto-filled');

            try {
                // Use Tesseract.js — free, runs in browser, no API key needed
                const result = await Tesseract.recognize(file, 'eng', {
                    logger: () => {} // suppress logs
                });

                const text = result.data.text;

                // Extract ID number: look for patterns like digits with dashes/spaces (common in PH IDs)
                // Try multiple patterns from most specific to least
                const patterns = [
                    /\b\d{2}-\d{9}-\d{1}\b/,           // SSS: 00-0000000-0
                    /\b\d{4}-\d{7}-\d{1}\b/,           // PhilHealth: 0000-0000000-0
                    /\b\d{3}-\d{3}-\d{3}-\d{3}\b/,    // PhilSys: 000-000-000-000
                    /\b[A-Z]\d{2}-\d{2}-\d{6}\b/,      // Driver's License
                    /\b\d{4}[-\s]\d{4}[-\s]\d{4}\b/, // UMID/GSIS
                    /\b[A-Z]{1,2}\d{6,9}\b/,              // Passport
                    /\b\d{7,12}\b/                         // Generic long number fallback
                ];

                let extracted = null;
                for (const pattern of patterns) {
                    const match = text.match(pattern);
                    if (match) {
                        extracted = match[0].trim();
                        break;
                    }
                }

                if (extracted) {
                    idNumberInput.value = extracted;
                    idNumberInput.classList.add('auto-filled');
                    ocrStatus.classList.remove('text-olive');
                    ocrStatus.classList.add('text-green-600');
                    ocrStatus.innerHTML = '<i class="fas fa-check-circle mr-1"></i> ID number auto-filled! Please verify it is correct.';
                } else {
                    ocrStatus.classList.remove('text-olive');
                    ocrStatus.classList.add('text-gray-500');
                    ocrStatus.innerHTML = '<i class="fas fa-info-circle mr-1"></i> Could not detect ID number — please enter it manually.';
                    idNumberInput.placeholder = 'Enter your ID number manually';
                }

            } catch (err) {
                console.error('OCR error:', err);
                ocrStatus.classList.remove('text-olive');
                ocrStatus.classList.add('text-red-500');
                ocrStatus.innerHTML = '<i class="fas fa-exclamation-circle mr-1"></i> Auto-detection failed — please enter the ID number manually.';
                idNumberInput.placeholder = 'Enter your ID number';
            } finally {
                idNumberInput.disabled = false;
            }
        });

        // If user changes ID type AFTER uploading, re-run OCR on the existing file
        document.getElementById('valid_id_type').addEventListener('change', function() {
            const fileInput = document.getElementById('valid_id_file');
            if (fileInput.files && fileInput.files[0]) {
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    </script>
</body>

</html>
