<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $password = $_POST['password'];
    $position = $conn->real_escape_string($_POST['position']);
    $department = $conn->real_escape_string($_POST['department']);
    $employee_id = $conn->real_escape_string($_POST['employee_id']);
    $contact = $conn->real_escape_string($_POST['contact']);
    $address = $conn->real_escape_string($_POST['address']);

    // Check if email exists
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $error = "Email already exists";
    } else {
        // Check if employee ID exists
        $check_id = $conn->query("SELECT id FROM staff WHERE employee_id = '$employee_id'");
        if ($check_id->num_rows > 0) {
            $error = "Employee ID already exists";
        } else {
            // Hash password
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // Start transaction
            $conn->begin_transaction();

            try {
                // Insert into users table
                // Insert into users table (with contact_number)
                $conn->query("INSERT INTO users (email, password, first_name, last_name, contact_number, role, status, email_verified) 
             VALUES ('$email', '$hashed', '$first_name', '$last_name', '$contact', 'staff', 'active', 1)");

                $user_id = $conn->insert_id;

                // Insert into staff table (without contact_number)
                $conn->query("INSERT INTO staff (user_id, position, department, employee_id, address) 
             VALUES ($user_id, '$position', '$department', '$employee_id', '$address')");

                $conn->commit();
                $success = "Staff account created successfully!";
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Failed to create staff account: " . $e->getMessage();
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
    <title>Create Staff - Barangay San Roque</title>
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
    </style>
</head>

<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-olive text-white">
            <div class="p-4">
                <img src="../../assets/images/logo.jpg" alt="Logo" class="w-12 h-12 rounded-full mx-auto mb-2 object-cover">
                <h2 class="text-lg font-bold text-center">Barangay San Roque</h2>
                <p class="text-xs text-center opacity-75">Admin Panel</p>
            </div>

            <nav class="mt-4">
                <a href="../dashboard.php" class="block py-2 px-4 hover:bg-olive-light transition">📊 Dashboard</a>
                <a href="../residents/index.php" class="block py-2 px-4 hover:bg-olive-light transition">👥 Residents</a>
                <a href="index.php" class="block py-2 px-4 bg-olive-light">👤 Staff</a>
                <a href="../announcements.php" class="block py-2 px-4 hover:bg-olive-light transition">📢 Announcements</a>
                <a href="../logout.php" class="block py-2 px-4 hover:bg-olive-light transition mt-8">🚪 Logout</a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <div class="mb-6">
                    <a href="index.php" class="text-olive hover:underline">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Staff List
                    </a>
                </div>

                <div class="bg-white rounded-lg shadow overflow-hidden max-w-3xl mx-auto">
                    <!-- Header -->
                    <div class="bg-olive text-white px-6 py-4">
                        <h2 class="text-xl font-bold">Create New Staff Account</h2>
                    </div>

                    <!-- Form -->
                    <form method="POST" class="p-6">
                        <?php if ($error): ?>
                            <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-lg mb-6">
                                <i class="fas fa-exclamation-circle mr-2"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="bg-green-50 border border-green-200 text-green-600 px-4 py-3 rounded-lg mb-6">
                                <i class="fas fa-check-circle mr-2"></i>
                                <?php echo htmlspecialchars($success); ?>
                            </div>
                        <?php endif; ?>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Personal Information -->
                            <div class="space-y-4">
                                <h3 class="font-semibold text-gray-700">Personal Information</h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                                    <input type="text" name="first_name" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                                    <input type="text" name="last_name" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                    <input type="email" name="email" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Password</label>
                                    <input type="password" name="password" required minlength="6"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                    <p class="text-xs text-gray-500 mt-1">Minimum 6 characters</p>
                                </div>
                            </div>

                            <!-- Work Information -->
                            <div class="space-y-4">
                                <h3 class="font-semibold text-gray-700">Work Information</h3>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee ID</label>
                                    <input type="text" name="employee_id" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive"
                                        placeholder="e.g., EMP-2024-001">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                                    <input type="text" name="position" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive"
                                        placeholder="e.g., Secretary, Treasurer">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                                    <input type="text" name="department" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive"
                                        placeholder="e.g., Administration">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Contact Number</label>
                                    <input type="text" name="contact"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                    <textarea name="address" rows="2"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="mt-8 flex space-x-4">
                            <button type="submit" class="bg-olive text-white px-6 py-2 rounded-lg hover:bg-olive-light transition">
                                <i class="fas fa-save mr-2"></i>Create Staff Account
                            </button>
                            <a href="index.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>

</html>