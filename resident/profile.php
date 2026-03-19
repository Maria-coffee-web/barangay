<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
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
        $filename = time() . '_' . $user_id . '.' . $ext;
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

            // Update database
            $check = $conn->query("SELECT * FROM resident_profiles WHERE user_id = $user_id");
            if ($check->num_rows > 0) {
                $conn->query("UPDATE resident_profiles SET profile_photo = '$photo_path' WHERE user_id = $user_id");
            } else {
                $conn->query("INSERT INTO resident_profiles (user_id, profile_photo) VALUES ($user_id, '$photo_path')");
            }
            $success = "Photo updated successfully!";
        } else {
            $error = "Upload failed. Please try again.";
        }
    } else {
        $error = "Please select a file to upload.";
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $phone = $conn->real_escape_string($_POST['phone']);
    $address = $conn->real_escape_string($_POST['address']);
    $occupation = $conn->real_escape_string($_POST['occupation']);

    $check = $conn->query("SELECT * FROM resident_profiles WHERE user_id = $user_id");
    if ($check->num_rows > 0) {
        $conn->query("UPDATE resident_profiles SET phone='$phone', address='$address', occupation='$occupation' WHERE user_id=$user_id");
    } else {
        $conn->query("INSERT INTO resident_profiles (user_id, phone, address, occupation) VALUES ($user_id, '$phone', '$address', '$occupation')");
    }
    $success = "Profile updated successfully!";
}

// Get user data (including all registration fields)
$user = $conn->query("SELECT u.*, rp.* FROM users u LEFT JOIN resident_profiles rp ON u.id=rp.user_id WHERE u.id=$user_id")->fetch_assoc();

// Get all resident data from registration
$full_name = $user['first_name'] . ' ' . $user['last_name'];
$profile_photo = (!empty($user['profile_photo']) && file_exists(__DIR__ . '/../' . $user['profile_photo']))
    ? '../' . $user['profile_photo'] . '?v=' . time()
    : 'https://ui-avatars.com/api/?name=' . urlencode($user['first_name'] . '+' . $user['last_name']) . '&size=128&background=556B2F&color=fff';

// Get user details for navigation display
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$nav_user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Olive green colors from public/index.php */
        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-olive {
            background-color: var(--olive);
        }

        .bg-olive-light {
            background-color: var(--olive-light);
        }

        .bg-olive-soft {
            background-color: var(--olive-soft);
        }

        .text-olive {
            color: var(--olive);
        }

        .text-olive-light {
            color: var(--olive-light);
        }

        .border-olive {
            border-color: var(--olive);
        }

        .hover\:bg-olive-dark:hover {
            background-color: #3D4F23;
        }

        /* Navigation */
        .nav-olive {
            background-color: var(--olive);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        /* Logo circle */
        .logo-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Page header */
        .page-header {
            background: linear-gradient(135deg, var(--olive), var(--olive-light));
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        /* Profile card */
        .profile-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            position: relative;
            overflow: hidden;
        }

        .profile-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--olive);
        }

        /* Profile header */
        .profile-header {
            background: linear-gradient(135deg, var(--olive), var(--olive-light));
            padding: 2rem;
            color: white;
        }

        /* Profile photo */
        .profile-photo-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: -75px auto 1rem;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-photo:hover {
            transform: scale(1.05);
            box-shadow: 0 20px 30px rgba(85, 107, 47, 0.3);
        }

        .photo-label {
            display: block;
            width: 150px;
            height: 150px;
            margin: -75px auto 1rem;
            cursor: pointer;
            position: relative;
        }

        #profile_photo {
            display: none;
        }

        .photo-overlay {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--olive);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 3px solid white;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        /* Form elements */
        .form-input,
        .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.3s;
            font-size: 0.95rem;
            background: white;
        }

        .form-input:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--olive);
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.1);
        }

        .form-input.readonly,
        .form-textarea.readonly {
            background: var(--bg-light);
            cursor: not-allowed;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        /* Buttons */
        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(85, 107, 47, 0.2);
        }

        .btn-outline {
            background: white;
            color: var(--olive);
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            border: 2px solid var(--olive);
        }

        .btn-outline:hover {
            background: var(--olive-soft);
            transform: translateY(-2px);
        }

        /* Navigation links */
        .nav-link {
            position: relative;
            font-weight: 500;
            transition: all 0.3s ease;
            color: rgba(255, 255, 255, 0.9);
        }

        .nav-link:hover {
            color: white;
        }

        .nav-link.active {
            color: white;
            font-weight: 600;
            border-bottom: 2px solid white;
            padding-bottom: 0.25rem;
        }

        /* Button logout */
        .btn-logout {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            color: white;
            display: flex;
            align-items: center;
        }

        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Alert messages */
        .alert-success {
            background: #D1FAE5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .alert-error {
            background: #FEE2E2;
            border: 1px solid #FECACA;
            color: #991B1B;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        /* Info card */
        .info-card {
            background: var(--bg-light);
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid var(--gray-soft);
        }

        /* Read-only cursor */
        .cursor-not-allowed {
            cursor: not-allowed;
        }
    </style>
</head>

<body class="bg-gray-50">

    <!-- Navigation - Olive Green (matching resident dashboard) -->
    <nav class="nav-olive text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo and Brand -->
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/logo.jpg" alt="Logo" class="logo-circle">
                    <span class="text-xl font-extrabold tracking-tight text-white">Barangay San Roque</span>
                </div>

                <?php
                // Tukuyin ang kasalukuyang page filename
                $current_page = basename($_SERVER['PHP_SELF']);
                ?>

                <!-- Desktop Menu - CENTERED (flex-1 with justify-center) -->
                <div class="hidden md:flex items-center justify-center flex-1 space-x-1 lg:space-x-2 xl:space-x-4">
                    <a href="dashboard.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Home
                    </a>
                    <a href="announcements.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        News
                    </a>
                    <a href="services.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'services.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Services
                    </a>
                    <a href="incident_reports.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'incident_reports.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Reports
                    </a>
                    <a href="profile.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Profile
                    </a>
                    <a href="appointments.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'appointments.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Appointments
                    </a>
                </div>

                <!-- User Menu -->
                <div class="flex items-center space-x-4">
                    <div class="hidden md:block text-right">
                        <p class="text-sm font-bold text-white"><?php echo htmlspecialchars($nav_user['first_name'] . ' ' . $nav_user['last_name']); ?></p>
                        <p class="text-xs text-white/80 font-medium">Resident</p>
                    </div>
                    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')" class="btn-logout">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        <span class="hidden md:inline font-medium">Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Page Header -->
        <div class="page-header">
            <div class="relative z-10">
                <h1 class="text-3xl font-extrabold mb-2 tracking-tight flex items-center">
                    <i class="fas fa-user-circle mr-3"></i>
                    My Profile
                </h1>
                <p class="text-white/90 text-lg font-light">Manage your personal information and settings.</p>
            </div>
        </div>

        <!-- Alert Messages -->
        <?php if ($success): ?>
            <div class="alert-success mb-6">
                <i class="fas fa-check-circle mr-3 text-xl"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert-error mb-6">
                <i class="fas fa-exclamation-circle mr-3 text-xl"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Profile Card -->
        <div class="profile-card">
            <!-- Profile Header -->
            <div class="profile-header">
                <div class="flex items-center">
                    <i class="fas fa-id-card text-3xl mr-3"></i>
                    <div>
                        <h2 class="text-2xl font-extrabold"><?php echo htmlspecialchars($full_name); ?></h2>
                        <p class="text-white/80">Resident since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>

            <!-- Photo Upload Form -->
            <form method="POST" enctype="multipart/form-data" class="text-center">
                <label for="profile_photo" class="photo-label">
                    <img src="<?php echo $profile_photo; ?>" class="profile-photo" id="profilePhoto">
                    <div class="photo-overlay">
                        <i class="fas fa-camera"></i>
                    </div>
                </label>
                <input type="file" name="profile_photo" id="profile_photo" accept="image/*" onchange="this.form.submit()">
                <input type="hidden" name="upload_photo" value="1">
                <p class="text-sm text-gray-500 mt-2 mb-6">Click photo to change profile picture</p>
            </form>

            <!-- Profile Info Form -->
            <form method="POST" class="p-6 pt-0">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Left Column - Personal Information (from registration) -->
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user text-olive mr-2"></i>
                            Personal Information
                        </h3>

                        <div class="space-y-4">
                            <div>
                                <label class="form-label">
                                    <i class="fas fa-tag mr-2 text-olive"></i>
                                    First Name
                                </label>
                                <input type="text" value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 cursor-not-allowed"
                                    readonly>
                            </div>

                            <div>
                                <label class="form-label">
                                    <i class="fas fa-tag mr-2 text-olive"></i>
                                    Last Name
                                </label>
                                <input type="text" value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 cursor-not-allowed"
                                    readonly>
                            </div>

                            <div>
                                <label class="form-label">
                                    <i class="fas fa-envelope mr-2 text-olive"></i>
                                    Email Address
                                </label>
                                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 cursor-not-allowed"
                                    readonly>
                            </div>

                            <?php if (!empty($user['birth_date'])): ?>
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-birthday-cake mr-2 text-olive"></i>
                                        Birth Date
                                    </label>
                                    <input type="text" value="<?php echo date('F j, Y', strtotime($user['birth_date'])); ?>"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 cursor-not-allowed"
                                        readonly>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($user['gender'])): ?>
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-venus-mars mr-2 text-olive"></i>
                                        Gender
                                    </label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['gender']); ?>"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 cursor-not-allowed"
                                        readonly>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column - Contact Information (editable) -->
                    <div>
                        <h3 class="text-lg font-extrabold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-address-book text-olive mr-2"></i>
                            Contact Information
                        </h3>

                        <div class="space-y-4">
                            <div>
                                <label class="form-label">
                                    <i class="fas fa-phone mr-2 text-olive"></i>
                                    Phone Number
                                </label>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                    placeholder="e.g., 09123456789"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:border-olive focus:ring focus:ring-olive/20">
                            </div>

                            <div>
                                <label class="form-label">
                                    <i class="fas fa-map-marker-alt mr-2 text-olive"></i>
                                    Complete Address
                                </label>
                                <textarea name="address" rows="4"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:border-olive focus:ring focus:ring-olive/20"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>

                            <div>
                                <label class="form-label">
                                    <i class="fas fa-briefcase mr-2 text-olive"></i>
                                    Occupation
                                </label>
                                <input type="text" name="occupation" value="<?php echo htmlspecialchars($user['occupation'] ?? ''); ?>"
                                    placeholder="e.g., Employed, Student, Self-employed"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:border-olive focus:ring focus:ring-olive/20">
                            </div>

                            <!-- Additional Info from Registration -->
                            <?php if (!empty($user['civil_status'])): ?>
                                <div>
                                    <label class="form-label">
                                        <i class="fas fa-heart mr-2 text-olive"></i>
                                        Civil Status
                                    </label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['civil_status']); ?>"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50 text-gray-700 cursor-not-allowed"
                                        readonly>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Account Information Summary -->
                <div class="mt-8 info-card">
                    <h4 class="font-extrabold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-shield-alt text-olive mr-2"></i>
                        Account Information
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500">Account Status:</span>
                            <span class="ml-2 font-bold text-green-600">Active</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Member Since:</span>
                            <span class="ml-2 font-medium"><?php echo date('F j, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Last Login:</span>
                            <span class="ml-2 font-medium">
                                <?php 
                                if (!empty($user['last_login'])) {
                                    echo date('F j, Y \a\t g:i A', strtotime($user['last_login']));
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-gray-500">User Type:</span>
                            <span class="ml-2 font-medium text-olive">Resident</span>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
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

        <!-- Additional Note -->
        <div class="mt-6 text-center text-sm text-gray-500">
            <i class="fas fa-info-circle mr-1 text-olive"></i>
            Personal information from registration (name, email, birth date, gender, civil status) cannot be edited.
            For changes, please contact the barangay hall.
        </div>
    </div>

    <!-- Footer - Olive Green -->
    <footer class="bg-olive text-white mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-olive-soft text-sm font-light">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Preview image before upload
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