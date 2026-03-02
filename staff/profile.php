<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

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
                if ($old['profile_photo'] && file_exists(__DIR__ . '/../' . $old['profile_photo'])) {
                    unlink(__DIR__ . '/../' . $old['profile_photo']);
                }
                $conn->query("UPDATE staff SET profile_photo = '$photo_path' WHERE user_id = $user_id");
            } else {
                $conn->query("INSERT INTO staff (user_id, profile_photo) VALUES ($user_id, '$photo_path')");
            }
            $success = "Profile photo updated successfully!";
        } else {
            $error = "Upload failed. Please try again.";
        }
    } else {
        $error = "Please select a file to upload.";
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $phone = $conn->real_escape_string($_POST['phone'] ?? '');
    $address = $conn->real_escape_string($_POST['address'] ?? '');

    $check = $conn->query("SELECT * FROM staff WHERE user_id = $user_id");
    if ($check->num_rows > 0) {
        $conn->query("UPDATE staff SET contact_number='$phone', address='$address' WHERE user_id=$user_id");
    } else {
        $conn->query("INSERT INTO staff (user_id, contact_number, address) VALUES ($user_id, '$phone', '$address')");
    }
    $success = "Profile updated successfully!";
}

// Get user data with staff info
$user = $conn->query("SELECT u.*, s.* FROM users u LEFT JOIN staff s ON u.id = s.user_id WHERE u.id = $user_id")->fetch_assoc();

// Default avatar if no photo
$profile_photo = (!empty($user['profile_photo']) && file_exists(__DIR__ . '/../' . $user['profile_photo']))
    ? '../' . $user['profile_photo'] . '?v=' . time()
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'] . '+' . $user['last_name']) . '&size=128&background=144425&color=fff&bold=true';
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

        /* New Color Palette - Matching Staff Portal */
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

        /* Background colors */
        .bg-primary-dark {
            background-color: var(--primary-dark);
        }

        .bg-primary {
            background-color: var(--primary);
        }

        .bg-secondary {
            background-color: var(--secondary);
        }

        .bg-accent {
            background-color: var(--accent);
        }

        /* Text colors */
        .text-primary-dark {
            color: var(--primary-dark);
        }

        .text-primary {
            color: var(--primary);
        }

        .text-secondary {
            color: var(--secondary);
        }

        .text-accent {
            color: var(--accent);
        }

        /* Border colors */
        .border-primary-dark {
            border-color: var(--primary-dark);
        }

        .border-primary {
            border-color: var(--primary);
        }

        .border-secondary {
            border-color: var(--secondary);
        }

        .border-accent {
            border-color: var(--accent);
        }

        body {
            background: var(--bg-light);
            margin: 0;
            padding: 0;
        }

        /* Layout */
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: auto;
            /* ITO ANG MAGPAPA-SCROLL */
        }

        /* Navigation */
        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .dashboard-container {
            display: flex;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            background: var(--bg-light);
        }

        /* Sidebar - Updated with new colors */
        .sidebar {
            background: var(--primary-dark);
            color: white;
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow-y: auto;
            width: 280px;
            flex-shrink: 0;
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.05);
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 4px;
        }

        /* Menu items */
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: rgba(255, 255, 255, 0.8);
            transition: all 0.2s;
            margin: 4px 8px;
            border-radius: 8px;
            text-decoration: none;
        }

        .menu-item:hover {
            background: rgba(70, 149, 61, 0.3);
            color: white;
        }

        .menu-item.active {
            background: var(--primary);
            color: white;
        }

        .menu-item i {
            width: 24px;
            margin-right: 12px;
        }

        /* Main content */
        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 32px;
            background: var(--bg-light);
        }

        /* Content wrapper */
        .content-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        /* Page header */
        .page-header {
            margin-bottom: 32px;
        }

        .page-header h1 {
            color: var(--primary-dark);
            font-size: 2rem;
            font-weight: 700;
        }

        /* Card */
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

        /* Profile photo */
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

        /* Form elements */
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
            border-color: var(--gray-soft);
            cursor: not-allowed;
        }

        .form-textarea {
            resize: vertical;
            min-height: 100px;
        }

        /* Button */
        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.875rem 2rem;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(20, 68, 37, 0.3);
        }

        /* Messages */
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

        /* Grid */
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

        /* Section title */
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
            font-size: 1.25rem;
        }

        /* Divider */
        .divider {
            height: 1px;
            background: var(--gray-soft);
            margin: 32px 0 24px;
        }

        /* Info styles */
        .info-label {
            color: var(--text-dark);
            font-size: 0.875rem;
            opacity: 0.6;
            margin-bottom: 0.25rem;
        }

        .info-value {
            color: var(--text-dark);
            font-weight: 600;
            font-size: 1rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 240px;
            }
        }

        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
                gap: 24px;
            }

            .main-content {
                padding: 20px;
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

        /* Utilities */
        .space-y-4>*+* {
            margin-top: 1rem;
        }

        .space-y-6>*+* {
            margin-top: 1.5rem;
        }

        .mt-8 {
            margin-top: 2rem;
        }

        .mb-2 {
            margin-bottom: 0.5rem;
        }

        .text-center {
            text-align: center;
        }

        .text-muted {
            color: var(--text-dark);
            opacity: 0.6;
        }
    </style>
</head>

<body>
    <!-- Top Navigation -->
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                    <span class="bg-white/20 text-white text-xs px-3 py-1 rounded-full font-medium backdrop-blur-sm">Staff Portal</span>
                </div>

                <div class="hidden md:flex items-center space-x-6">
                    <a href="dashboard.php" class="text-white/80 hover:text-white transition font-medium">Dashboard</a>
                    <a href="requests.php" class="text-white/80 hover:text-white transition font-medium">Appointments</a>
                    <a href="blotter.php" class="text-white/80 hover:text-white transition font-medium">Blotter</a>
                    <a href="announcements.php" class="text-white/80 hover:text-white transition font-medium">Announcements</a>
                    <a href="profile.php" class="text-white font-semibold border-b-2 border-white pb-1">Profile</a>
                </div>

                <div class="flex items-center space-x-4">
                    <a href="logout.php" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg transition text-sm font-medium backdrop-blur-sm flex items-center">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Page Header -->
        <div class="page-header">
            <h1>My Profile</h1>
        </div>

        <!-- Messages -->
        <?php if ($success): ?>
            <div class="message message-success">
                <i class="fas fa-check-circle mr-2"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message message-error">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <?php echo $error; ?>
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
                                    <input type="text" value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                        class="form-input" readonly>
                                </div>

                                <div>
                                    <label class="form-label">Last Name</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                        class="form-input" readonly>
                                </div>

                                <div>
                                    <label class="form-label">Email Address</label>
                                    <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>"
                                        class="form-input" readonly>
                                </div>

                                <?php if (!empty($user['position'])): ?>
                                    <div>
                                        <label class="form-label">Position</label>
                                        <input type="text" value="<?php echo htmlspecialchars($user['position']); ?>"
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
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone"
                                        value="<?php echo htmlspecialchars($user['contact_number'] ?? ''); ?>"
                                        class="form-input"
                                        placeholder="Enter your phone number">
                                </div>

                                <div>
                                    <label class="form-label">Address</label>
                                    <textarea name="address" rows="4"
                                        class="form-textarea"
                                        placeholder="Enter your complete address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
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
                                <div class="info-value"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></div>
                            </div>
                            <div>
                                <div class="info-label">Last Login</div>
                                <div class="info-value"><?php echo $user['last_login'] ? date('F d, Y', strtotime($user['last_login'])) : 'Never'; ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="mt-8">
                        <button type="submit" name="update_profile" class="btn-primary">
                            <i class="fas fa-save mr-2"></i>
                            Save Changes
                        </button>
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
</body>

</html>