<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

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

    // check if existing email
    $check = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) {
        $error = "Email already exists";
    } else {
        // if id exist
        $check_id = $conn->query("SELECT id FROM staff WHERE employee_id = '$employee_id'");
        if ($check_id->num_rows > 0) {
            $error = "Employee ID already exists";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $conn->begin_transaction();

            try {
                // db
                $stmt1 = $conn->prepare("INSERT INTO users (email, password, first_name, last_name, contact_number, role, status, email_verified) VALUES (?, ?, ?, ?, ?, 'staff', 'active', 1)");
                $stmt1->bind_param("sssss", $email, $hashed, $first_name, $last_name, $contact);
                $stmt1->execute();

                $user_id = $conn->insert_id;

                $stmt2 = $conn->prepare("INSERT INTO staff (user_id, position, department, employee_id, address) VALUES (?, ?, ?, ?, ?)");
                $stmt2->bind_param("issss", $user_id, $position, $department, $employee_id, $address);
                $stmt2->execute();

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
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --bg-input: #2d3345;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
            --accent-light: #6B8E23;
        }

        body {
            background-color: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Inter', sans-serif;
        }

        .input-field {
            width: 100%;
            padding: 10px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            color: var(--text-light);
            transition: all 0.2s;
        }

        .input-field:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.2);
        }

        /* Dropdown specific styling */
        select.input-field {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239ca3af'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1.2em;
        }

        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
        }

        .btn-primary {
            background: var(--accent);
            transition: all 0.2s;
        }

        .btn-primary:hover {
            background: var(--accent-light);
            transform: translateY(-1px);
        }
    </style>
</head>

<body class="p-4 md:p-8">
    <div class="max-w-4xl mx-auto">
        <!-- Breadcrumb -->
        <div class="mb-6">
            <a href="index.php" class="text-muted hover:text-white transition flex items-center gap-2">
                <i class="fas fa-arrow-left"></i>
                Back to Staff Management
            </a>
        </div>

        <div class="card overflow-hidden">
            <!-- Header -->
            <div class="p-6 border-b border-dark">
                <h1 class="text-2xl font-bold">Create New Staff Account</h1>
                <p class="text-muted text-sm">Fill in the information to register a new barangay staff member.</p>
            </div>

            <form method="POST" class="p-6">
                <?php if ($error): ?>
                    <div class="bg-red-500/10 border border-red-500/50 text-red-500 px-4 py-3 rounded-lg mb-6">
                        <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="bg-green-500/10 border border-green-500/50 text-green-500 px-4 py-3 rounded-lg mb-6">
                        <i class="fas fa-check-circle mr-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Column 1: Personal -->
                    <div class="space-y-4">
                        <h3 class="text-accent font-semibold flex items-center gap-2">
                            <i class="fas fa-user text-sm"></i> Personal Details
                        </h3>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-muted mb-1">First Name</label>
                                <input type="text" name="first_name" required class="input-field" placeholder="Juan">
                            </div>
                            <div>
                                <label class="block text-xs uppercase tracking-wider text-muted mb-1">Last Name</label>
                                <input type="text" name="last_name" required class="input-field" placeholder="DelaCruz">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Email Address</label>
                            <input type="email" name="email" required class="input-field" placeholder="juan.delacruz@example.com">
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Password</label>
                            <input type="password" name="password" required minlength="6" class="input-field" placeholder="••••••••">
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Contact Number</label>
                            <input type="text" name="contact" class="input-field" placeholder="0912 345 6789">
                        </div>
                    </div>

                    <!-- Column 2: Work -->
                    <div class="space-y-4">
                        <h3 class="text-accent font-semibold flex items-center gap-2">
                            <i class="fas fa-briefcase text-sm"></i> Work Details
                        </h3>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Employee ID</label>
                            <input type="text" name="employee_id" required class="input-field" placeholder="EMP-2026-001">
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Position</label>
                            <select name="position" required class="input-field">
                                <option value="" disabled selected>Select Position</option>
                                <option value="Administrative Staff">Administrative Staff</option>
                                <option value="Secretary">Secretary</option>
                                <option value="Cashier">Cashier</option>
                                <option value="Front Desk">Front Desk</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Department</label>
                            <select name="department" required class="input-field">
                                <option value="" disabled selected>Select Department</option>
                                <option value="Secretary">Secretary</option>
                                <option value="Administration">Administration</option>
                                <option value="Mayor's Office">Mayor's Office</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs uppercase tracking-wider text-muted mb-1">Residential Address</label>
                            <textarea name="address" rows="3" class="input-field" placeholder="Complete Address..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="mt-10 pt-6 border-t border-dark flex flex-col md:flex-row gap-4">
                    <button type="submit" class="btn-primary flex-1 text-white font-bold py-3 rounded-lg">
                        <i class="fas fa-user-plus mr-2"></i> Register Staff Account
                    </button>
                    <a href="index.php" class="bg-input hover:bg-gray-700 text-center flex-1 text-white font-bold py-3 rounded-lg transition">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>

</html>