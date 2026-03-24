<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: ../public/login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get staff details - NO phone column
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id, s.address, s.profile_photo
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Handle photo upload
if (isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $target_dir = __DIR__ . '/../uploads/profiles/';
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);

        $file = $_FILES['profile_photo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'staff_' . $user_id . '_' . time() . '.' . $ext;
        $target_file = $target_dir . $filename;

        // Validate
        $check = getimagesize($file['tmp_name']);
        if ($check === false) {
            $error = "File is not an image.";
        } elseif ($file['size'] > 2000000) {
            $error = "File is too large. Max 2MB.";
        } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
            $error = "Only JPG, PNG & GIF allowed.";
        } elseif (move_uploaded_file($file['tmp_name'], $target_file)) {
            $photo_path = 'uploads/profiles/' . $filename;

            // Check if staff record exists
            $check = $conn->query("SELECT * FROM staff WHERE user_id = $user_id");
            if ($check->num_rows > 0) {
                // Get old photo to delete
                $old = $conn->query("SELECT profile_photo FROM staff WHERE user_id = $user_id")->fetch_assoc();
                if (!empty($old['profile_photo']) && file_exists(__DIR__ . '/../' . $old['profile_photo'])) {
                    unlink(__DIR__ . '/../' . $old['profile_photo']);
                }
                $conn->query("UPDATE staff SET profile_photo = '$photo_path' WHERE user_id = $user_id");
            } else {
                $conn->query("INSERT INTO staff (user_id, profile_photo) VALUES ($user_id, '$photo_path')");
            }
            $success = "Profile photo updated successfully!";

            // Refresh staff data
            $stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id, s.address, s.profile_photo
                                    FROM users u 
                                    LEFT JOIN staff s ON u.id = s.user_id 
                                    WHERE u.id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $staff = $stmt->get_result()->fetch_assoc();
        } else {
            $error = "Upload failed. Please try again.";
        }
    } else {
        $error = "Please select a file to upload.";
    }
}

// Handle profile update - NO phone column
if (isset($_POST['update_profile'])) {
    $address = $conn->real_escape_string($_POST['address'] ?? '');

    $check = $conn->query("SELECT * FROM staff WHERE user_id = $user_id");
    if ($check->num_rows > 0) {
        $conn->query("UPDATE staff SET address='$address' WHERE user_id=$user_id");
    } else {
        $conn->query("INSERT INTO staff (user_id, address) VALUES ($user_id, '$address')");
    }
    $success = "Profile updated successfully!";

    // Refresh staff data
    $stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id, s.address, s.profile_photo
                            FROM users u 
                            LEFT JOIN staff s ON u.id = s.user_id 
                            WHERE u.id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $staff = $stmt->get_result()->fetch_assoc();
}

// Get phone from users table (if it exists there)
$phone = $conn->query("SELECT phone FROM users WHERE id = $user_id")->fetch_assoc()['phone'] ?? '';

// Default avatar if no photo
$profile_photo = (!empty($staff['profile_photo']) && file_exists(__DIR__ . '/../' . $staff['profile_photo']))
    ? '../' . $staff['profile_photo'] . '?v=' . time()
    : 'https://ui-avatars.com/api/?name=' . urlencode($staff['first_name'] . '+' . $staff['last_name']) . '&size=128&background=144425&color=fff&bold=true';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Profile - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-primary-dark {
            background-color: var(--primary-dark);
        }

        .bg-primary {
            background-color: var(--primary);
        }

        .text-primary-dark {
            color: var(--primary-dark);
        }

        .text-primary {
            color: var(--primary);
        }

        body {
            background: var(--bg-light);
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .card {
            background: white;
            border: 1px solid var(--gray-soft);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            background: var(--primary);
            padding: 20px 28px;
        }

        .card-header h2 {
            color: white;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .card-body {
            padding: 32px;
        }

        .profile-photo-container {
            position: relative;
            width: 160px;
            height: 160px;
            margin: 0 auto 24px;
        }

        .profile-photo {
            width: 160px;
            height: 160px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            cursor: pointer;
            transition: all 0.3s;
        }

        .profile-photo:hover {
            opacity: 0.9;
            transform: scale(1.05);
        }

        .photo-label {
            display: block;
            width: 160px;
            height: 160px;
            margin: 0 auto;
            cursor: pointer;
        }

        #profile_photo {
            display: none;
        }

        .form-label {
            display: block;
            color: var(--text-dark);
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .form-input,
        .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            background: white;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            color: var(--text-dark);
            transition: all 0.2s;
            font-size: 0.95rem;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }

        .form-input[readonly] {
            background: #F1F5F9;
            cursor: not-allowed;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.875rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: white;
            color: #166534;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            border: 2px solid #166534;
        }

        .btn-outline:hover {
            background: var(--olive-soft);
            transform: translateY(-2px);
        }

        .message {
            padding: 1rem 1.5rem;
            border-radius: 12px;
            margin-bottom: 24px;
            font-weight: 500;
        }

        .message-success {
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            color: #166534;
        }

        .message-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 32px;
        }

        .grid-2-small {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        .section-title {
            color: var(--primary-dark);
            font-size: 1.125rem;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title i {
            color: var(--primary);
        }

        .divider {
            height: 1px;
            background: var(--gray-soft);
            margin: 32px 0 24px;
        }

        .info-label {
            color: var(--text-dark);
            font-size: 0.875rem;
            opacity: 0.6;
            margin-bottom: 0.25rem;
        }

        .info-value {
            color: var(--text-dark);
            font-weight: 600;
        }

        .space-y-4>*+* {
            margin-top: 1rem;
        }

        .mt-8 {
            margin-top: 2rem;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: var(--text-dark);
            opacity: 0.6;
        }

        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .card-body {
                padding: 24px;
            }

            .profile-photo-container {
                width: 140px;
                height: 140px;
            }

            .profile-photo {
                width: 140px;
                height: 140px;
            }

            .photo-label {
                width: 140px;
                height: 140px;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation -->
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-2 lg:space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                </div>

                <?php $current_page = basename($_SERVER['PHP_SELF']); ?>

                <div class="hidden md:flex items-center justify-center flex-1 space-x-1 lg:space-x-2 xl:space-x-3">
                    <a href="dashboard.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Dashboard
                    </a>
                    <a href="appointments.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'appointments.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Appointments
                    </a>
                    <a href="blotter.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'blotter.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Blotter
                    </a>
                    <a href="incidents.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'incidents.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Incidents
                    </a>
                    <a href="announcements.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Announcements
                    </a>
                    <a href="profile.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Profile
                    </a>
                </div>

                <div class="flex items-center space-x-4">
                    <div class="hidden md:block text-right">
                        <p class="text-sm font-bold text-white whitespace-nowrap"><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></p>
                        <p class="text-xs text-white/80 font-medium whitespace-nowrap"><?= htmlspecialchars($staff['position'] ?? 'Staff') ?></p>
                    </div>
                    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg transition text-sm font-medium backdrop-blur-sm flex items-center">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-primary-dark">My Profile</h1>
        </div>

        <?php if ($success): ?>
            <div class="message message-success">
                <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message message-error">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-user-circle mr-2"></i> Staff Profile</h2>
            </div>

            <div class="card-body">
                <!-- Photo Upload -->
                <form method="POST" enctype="multipart/form-data" class="text-center mb-8">
                    <div class="profile-photo-container">
                        <label for="profile_photo" class="photo-label">
                            <img src="<?php echo $profile_photo; ?>" class="profile-photo" id="profilePhoto">
                        </label>
                        <input type="file" name="profile_photo" id="profile_photo" accept="image/*" onchange="this.form.submit()">
                        <input type="hidden" name="upload_photo" value="1">
                    </div>
                    <p class="text-sm text-muted">Click photo to change your profile picture</p>
                </form>

                <!-- Profile Info Form -->
                <form method="POST">
                    <div class="grid-2">
                        <!-- Personal Information -->
                        <div>
                            <h3 class="section-title">
                                <i class="fas fa-user-circle"></i>
                                Personal Information
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="form-label">First Name</label>
                                    <input type="text" value="<?php echo htmlspecialchars($staff['first_name']); ?>"
                                        class="form-input" readonly>
                                </div>
                                <div>
                                    <label class="form-label">Last Name</label>
                                    <input type="text" value="<?php echo htmlspecialchars($staff['last_name']); ?>"
                                        class="form-input" readonly>
                                </div>
                                <div>
                                    <label class="form-label">Email Address</label>
                                    <input type="email" value="<?php echo htmlspecialchars($staff['email']); ?>"
                                        class="form-input" readonly>
                                </div>
                                <?php if (!empty($staff['position'])): ?>
                                    <div>
                                        <label class="form-label">Position</label>
                                        <input type="text" value="<?php echo htmlspecialchars($staff['position']); ?>"
                                            class="form-input" readonly>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($staff['employee_id'])): ?>
                                    <div>
                                        <label class="form-label">Employee ID</label>
                                        <input type="text" value="<?php echo htmlspecialchars($staff['employee_id']); ?>"
                                            class="form-input" readonly>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($phone)): ?>
                                    <div>
                                        <label class="form-label">Phone Number</label>
                                        <input type="text" value="<?php echo htmlspecialchars($phone); ?>"
                                            class="form-input" readonly>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div>
                            <h3 class="section-title">
                                <i class="fas fa-address-card"></i>
                                Contact Information
                            </h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="form-label">Address</label>
                                    <textarea name="address" rows="4"
                                        class="form-textarea"
                                        placeholder="Enter your complete address"><?php echo htmlspecialchars($staff['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Divider -->
                    <div class="divider"></div>

                    <!-- Account Information -->
                    <div>
                        <h3 class="section-title">
                            <i class="fas fa-cog"></i>
                            Account Information
                        </h3>
                        <div class="grid-2-small">
                            <div>
                                <div class="info-label">Member Since</div>
                                <div class="info-value"><?php echo date('F d, Y', strtotime($staff['created_at'])); ?></div>
                            </div>
                            <div>
                                <div class="info-label">Last Login</div>
                                <div class="info-value"><?php echo !empty($staff['last_login']) ? date('F d, Y', strtotime($staff['last_login'])) : 'Never'; ?></div>
                            </div>
                            <div>
                                <div class="info-label">Department</div>
                                <div class="info-value"><?php echo htmlspecialchars($staff['department'] ?? 'N/A'); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <button type="submit" name="update_profile" class="btn-primary">
                            <i class="fas fa-save mr-2"></i>
                            Save Changes
                        </button>

                        <a href="dashboard.php" class="btn-outline">
                            <i class="fas fa-arrow-left mr-2"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 mt-8 py-4">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Barangay San Roque - Staff Portal</p>
        </div>
    </footer>

    <script>
        document.getElementById('profile_photo').addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('profilePhoto').src = e.target.result;
                }
                reader.readAsDataURL(this.files[0]);
            }
        });
    </script>
</body>

</html>