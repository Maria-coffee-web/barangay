<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle profile photo upload
if (isset($_POST['upload_photo'])) {
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] == 0) {
        $target_dir = __DIR__ . '/../uploads/profiles/';
        if (!file_exists($target_dir)) mkdir($target_dir, 0777, true);
        
        $file = $_FILES['profile_photo'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = 'admin_' . $user_id . '_' . time() . '.' . $ext;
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
if (!empty($user['profile_photo']) && file_exists(__DIR__ . '/../' . $user['profile_photo'])) {
    $profile_photo = '../' . $user['profile_photo'] . '?v=' . time();
} else {
    $profile_photo = 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'] . '+' . $user['last_name']) . '&size=128&background=556B2F&color=fff&bold=true';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        /* Dark theme colors - matching dashboard */
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --bg-sidebar: #1a1f2e;
            --bg-input: #2d3345;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
            --accent-light: #6B8E23;
            --accent-dark: #3D4F23;
        }

        .bg-dark { background-color: var(--bg-dark); }
        .bg-card { background-color: var(--bg-card); }
        .bg-sidebar { background-color: var(--bg-sidebar); }
        .bg-input { background-color: var(--bg-input); }
        .border-dark { border-color: var(--border-dark); }
        .text-light { color: var(--text-light); }
        .text-muted { color: var(--text-muted); }
        .bg-accent { background-color: var(--accent); }
        .bg-accent-light { background-color: var(--accent-light); }
        .text-accent { color: var(--accent); }
        .border-accent { border-color: var(--accent); }
        .hover\:bg-accent-dark:hover { background-color: var(--accent-dark); }

        body { background: var(--bg-dark); margin: 0; padding: 0; }
        html, body { height: 100%; overflow: hidden; }

        .dashboard-container {
            display: flex;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            background: var(--bg-dark);
        }

        /* Sidebar */
        .sidebar {
            background: var(--bg-sidebar);
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow-y: auto;
            width: 280px;
            border-right: 1px solid var(--border-dark);
            flex-shrink: 0;
        }

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: var(--border-dark); }
        .sidebar::-webkit-scrollbar-thumb { background: var(--accent); border-radius: 4px; }

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-light);
            transition: all 0.2s;
            margin: 4px 8px;
            border-radius: 8px;
            text-decoration: none;
        }

        .menu-item:hover { background: var(--bg-input); }
        .menu-item.active { background: var(--accent); }
        .menu-item i { width: 24px; margin-right: 12px; }

        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            background: var(--bg-dark);
        }

        .content-wrapper {
            max-width: 1200px;
            margin: 0 auto;
            width: 100%;
        }

        .page-header { margin-bottom: 24px; }
        .page-header h1 { color: var(--text-light); font-size: 28px; font-weight: 700; }

        /* Profile card */
        .profile-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            overflow: hidden;
        }

        .profile-header {
            background: var(--accent);
            padding: 20px 24px;
        }

        .profile-header h2 {
            color: white;
            font-size: 20px;
            font-weight: 700;
        }

        .profile-body {
            padding: 24px;
        }

        /* Profile photo */
        .photo-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--accent);
        }

        .photo-upload-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: var(--accent);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            border: 2px solid var(--bg-card);
        }

        .photo-upload-btn:hover {
            background: var(--accent-light);
            transform: scale(1.1);
        }

        #profile_photo {
            display: none;
        }

        /* Form elements */
        .form-label {
            display: block;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 6px;
        }

        .form-input,
        .form-textarea {
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            padding: 10px 16px;
            color: var(--text-light);
            width: 100%;
            transition: all 0.2s;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--accent);
        }

        .form-input[readonly] {
            opacity: 0.8;
            cursor: not-allowed;
        }

        .form-textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn-primary {
            background: var(--accent);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }

        /* Messages */
        .message {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .message-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid #22c55e;
            color: #86efac;
        }

        .message-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid #ef4444;
            color: #fecaca;
        }

        /* Grid */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        /* Section title */
        .section-title {
            color: var(--text-light);
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .section-title i {
            color: var(--accent);
            margin-right: 8px;
        }

        /* Divider */
        .divider {
            height: 1px;
            background: var(--border-dark);
            margin: 24px 0;
        }

        /* Info grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .info-label {
            color: var(--text-muted);
            font-size: 12px;
        }

        .info-value {
            color: var(--text-light);
            font-weight: 500;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .grid-2 {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .main-content {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="p-6 text-center border-b border-dark">
                <div class="flex justify-center mb-4">
                    <div class="bg-card p-1 rounded-full border-2 border-accent">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-20 h-20 rounded-full object-cover">
                    </div>
                </div>
                <h2 class="text-xl font-bold text-light">Barangay San Roque</h2>
                <p class="text-sm text-muted mb-4">Admin Panel</p>
                <div class="bg-input rounded-lg p-3">
                    <p class="text-sm text-muted">Welcome,</p>
                    <p class="font-bold text-light truncate"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                    <p class="text-xs text-muted">Administrator</p>
                </div>
            </div>

            <nav class="flex-1 py-4">
                <!-- Main Navigation -->
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
                <a href="residents/index.php" class="menu-item"><i class="fas fa-users"></i>Residents</a>
                <a href="staff/index.php" class="menu-item"><i class="fas fa-user-tie"></i>Staff</a>
                <a href="requests.php" class="menu-item"><i class="fas fa-file-alt"></i>Requests</a>
                <a href="incidents.php" class="menu-item"><i class="fas fa-exclamation-triangle"></i>Incidents</a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i>Announcements</a>

                <!-- REPORTS SECTION -->
                <div class="border-t border-dark my-2"></div>
                <p class="text-xs uppercase tracking-wider text-muted px-4 py-1">REPORTS</p>

                <a href="reports.php" class="menu-item"><i class="fas fa-chart-pie"></i>Reports Dashboard</a>
                <a href="demographics.php" class="menu-item"><i class="fas fa-users"></i>Demographics</a>
                <a href="incident_reports.php" class="menu-item"><i class="fas fa-chart-line"></i>Incident Reports</a>

                <!-- Profile -->
                <div class="border-t border-dark my-2"></div>
                <a href="profile.php" class="menu-item active"><i class="fas fa-user-circle"></i>Profile</a>
            </nav>

            <!-- Logout -->
            <div class="p-4 border-t border-dark">
                <a href="logout.php" class="menu-item hover:bg-red-600/20"><i class="fas fa-sign-out-alt"></i>Logout</a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-wrapper">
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
                <div class="profile-card">
                    <div class="profile-header">
                        <h2>Administrator Profile</h2>
                    </div>

                    <div class="profile-body">
                        <!-- Photo Upload Section -->
                        <form method="POST" enctype="multipart/form-data" class="text-center mb-8">
                            <div class="photo-container">
                                <img src="<?= $profile_photo ?>" alt="Profile Photo" class="profile-photo" id="profilePhoto">
                                
                                <label for="profile_photo" class="photo-upload-btn">
                                    <i class="fas fa-camera"></i>
                                </label>
                                
                                <input type="file" 
                                       name="profile_photo" 
                                       id="profile_photo" 
                                       accept="image/jpeg,image/png,image/gif"
                                       onchange="this.form.submit()">
                                <input type="hidden" name="upload_photo" value="1">
                            </div>
                            <p class="text-sm text-muted mt-2">Click the camera icon to change your profile photo</p>
                        </form>

                        <!-- Profile Information Form -->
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
                                            <input type="text" 
                                                   value="<?= htmlspecialchars($user['first_name']) ?>" 
                                                   class="form-input" 
                                                   readonly>
                                        </div>

                                        <div>
                                            <label class="form-label">Last Name</label>
                                            <input type="text" 
                                                   value="<?= htmlspecialchars($user['last_name']) ?>" 
                                                   class="form-input" 
                                                   readonly>
                                        </div>

                                        <div>
                                            <label class="form-label">Email Address</label>
                                            <input type="email" 
                                                   value="<?= htmlspecialchars($user['email']) ?>" 
                                                   class="form-input" 
                                                   readonly>
                                        </div>

                                        <div>
                                            <label class="form-label">Role</label>
                                            <input type="text" 
                                                   value="Administrator" 
                                                   class="form-input" 
                                                   readonly>
                                        </div>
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
                                            <input type="text" 
                                                   name="phone" 
                                                   value="<?= htmlspecialchars($user['contact_number'] ?? '') ?>" 
                                                   class="form-input" 
                                                   placeholder="Enter your phone number">
                                        </div>

                                        <div>
                                            <label class="form-label">Address</label>
                                            <textarea name="address" 
                                                      class="form-textarea" 
                                                      placeholder="Enter your address"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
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

                                <div class="info-grid">
                                    <div>
                                        <div class="info-label">Member Since</div>
                                        <div class="info-value"><?= date('F j, Y', strtotime($user['created_at'])) ?></div>
                                    </div>
                                    <div>
                                        <div class="info-label">Last Login</div>
                                        <div class="info-value"><?= $user['last_login'] ? date('F j, Y', strtotime($user['last_login'])) : 'Never' ?></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div class="mt-8">
                                <button type="submit" name="update_profile" class="btn-primary">
                                    <i class="fas fa-save mr-2"></i>
                                    Update Profile
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>