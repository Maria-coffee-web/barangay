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

// Get user data (including vaccination_status)
$user = $conn->query("SELECT u.*, rp.*, rp.vaccination_status 
                      FROM users u 
                      LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
                      WHERE u.id = $user_id")->fetch_assoc();

// Set vaccination_status variable
$vaccination_status = $user['vaccination_status'] ?? 0;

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

        /* Olive green colors - SAME AS dashboard.php */
        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-olive { background-color: var(--olive); }
        .bg-olive-light { background-color: var(--olive-light); }
        .bg-olive-soft { background-color: var(--olive-soft); }
        .text-olive { color: var(--olive); }
        .text-olive-light { color: var(--olive-light); }
        .border-olive { border-color: var(--olive); }
        .hover\:bg-olive-dark:hover { background-color: #3D4F23; }

        /* Navigation - SAME AS dashboard.php */
        .nav-olive { background-color: var(--olive); box-shadow: 0 4px 20px rgba(0,0,0,0.1); }

        /* Logo circle */
        .logo-circle { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid white; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }

        /* Page Header - SAME AS dashboard.php welcome banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--olive) 0%, var(--olive-light) 100%);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .welcome-banner::after {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        /* Profile card - SAME AS dashboard cards */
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
        .profile-photo-container { position: relative; width: 150px; height: 150px; margin: -75px auto 1rem; }
        .profile-photo {
            width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid white;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2); cursor: pointer; transition: all 0.3s ease;
        }
        .profile-photo:hover { transform: scale(1.05); box-shadow: 0 20px 30px rgba(85,107,47,0.3); }
        .photo-label { display: block; width: 150px; height: 150px; margin: -75px auto 1rem; cursor: pointer; position: relative; }
        #profile_photo { display: none; }
        .photo-overlay {
            position: absolute; bottom: 0; right: 0; background: var(--olive); color: white;
            width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            border: 3px solid white; box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }

        /* Form elements */
        .form-input, .form-textarea {
            width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--gray-soft); border-radius: 12px;
            transition: all 0.3s; font-size: 0.95rem; background: white;
        }
        .form-input:focus, .form-textarea:focus { outline: none; border-color: var(--olive); box-shadow: 0 0 0 3px rgba(85,107,47,0.1); }
        .form-input.readonly, .form-textarea.readonly { background: var(--bg-light); cursor: not-allowed; }
        .form-label { display: block; font-weight: 600; color: var(--text-dark); margin-bottom: 0.5rem; font-size: 0.95rem; }

        /* Buttons - SAME AS dashboard.php */
        .btn-primary {
            background: var(--olive); color: white; padding: 0.75rem 2rem; border-radius: 30px;
            font-weight: 600; transition: all 0.3s; display: inline-flex; align-items: center; border: none; cursor: pointer;
        }
        .btn-primary:hover { background: var(--olive-light); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(85,107,47,0.2); }
        
        .btn-outline {
            background: transparent; color: var(--olive); padding: 0.75rem 2rem; border-radius: 30px;
            font-weight: 600; transition: all 0.3s; display: inline-flex; align-items: center; border: 2px solid var(--olive);
        }
        .btn-outline:hover { background: var(--olive); color: white; transform: translateY(-2px); }

        /* Navigation links */
        .nav-link { position: relative; font-weight: 500; transition: all 0.3s ease; color: rgba(255,255,255,0.9); }
        .nav-link:hover { color: white; }
        .nav-link.active { color: white; font-weight: 600; border-bottom: 2px solid white; padding-bottom: 0.25rem; }

        /* Button logout - SAME AS dashboard.php */
        .btn-logout { background: rgba(255,255,255,0.2); backdrop-filter: blur(5px); padding: 0.5rem 1rem; border-radius: 8px; transition: all 0.3s; color: white; display: flex; align-items: center; }
        .btn-logout:hover { background: rgba(255,255,255,0.3); }

        /* Alert messages */
        .alert-success { background: #D1FAE5; border: 1px solid #A7F3D0; color: #065F46; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; display: flex; align-items: center; }
        .alert-error { background: #FEE2E2; border: 1px solid #FECACA; color: #991B1B; padding: 1rem; border-radius: 12px; margin-bottom: 1rem; display: flex; align-items: center; }

        /* Info card */
        .info-card { background: var(--bg-light); border-radius: 12px; padding: 1rem; border: 1px solid var(--gray-soft); }
        .cursor-not-allowed { cursor: not-allowed; }
        
        /* Status badge */
        .status-badge { padding: 0.25rem 0.75rem; border-radius: 30px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .status-active { background: #D1FAE5; color: #065F46; }
        .status-inactive { background: #FEE2E2; color: #991B1B; }
        
        /* Section header - SAME AS dashboard.php */
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        .section-header .indicator {
            width: 6px;
            height: 28px;
            background: var(--olive);
            border-radius: 3px;
            margin-right: 12px;
        }
        
        body {
            background-color: var(--bg-light);
        }
    </style>
</head>

<body>

    <!-- Navigation - SAME AS dashboard.php -->
    <nav class="nav-olive text-white shadow-lg sticky top-0 z-50">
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
                    <a href="dashboard.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Dashboard</a>
                    <a href="services.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'services.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Services</a>
                    <a href="appointments.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'appointments.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Appointments</a>
                    <a href="profile.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Profile</a>
                </div>

                <div class="flex items-center space-x-4">
                    <div class="hidden md:block text-right">
                        <p class="text-sm font-bold text-white whitespace-nowrap"><?php echo htmlspecialchars($nav_user['first_name'] . ' ' . $nav_user['last_name']); ?></p>
                        <p class="text-xs text-white/80 font-medium whitespace-nowrap">Resident</p>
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

        <!-- Page Header - SAME AS dashboard.php welcome banner -->
        <div class="welcome-banner">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">My Profile</h1>
                    <p class="text-white/90 text-lg">Manage your personal information and settings.</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-user-circle text-4xl"></i>
                </div>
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
                    <!-- Left Column - Personal Information -->
                    <div>
                        <div class="section-header mb-4">
                            <span class="indicator"></span>
                            <h3 class="text-lg font-bold text-olive">Personal Information</h3>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="form-label"><i class="fas fa-tag mr-2 text-olive w-5"></i> First Name</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['first_name']); ?>"
                                    class="form-input bg-gray-50 cursor-not-allowed" readonly>
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-tag mr-2 text-olive w-5"></i> Last Name</label>
                                <input type="text" value="<?php echo htmlspecialchars($user['last_name']); ?>"
                                    class="form-input bg-gray-50 cursor-not-allowed" readonly>
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-envelope mr-2 text-olive w-5"></i> Email Address</label>
                                <input type="email" value="<?php echo htmlspecialchars($user['email']); ?>"
                                    class="form-input bg-gray-50 cursor-not-allowed" readonly>
                            </div>
                            <?php if (!empty($user['birth_date'])): ?>
                                <div>
                                    <label class="form-label"><i class="fas fa-birthday-cake mr-2 text-olive w-5"></i> Birth Date</label>
                                    <input type="text" value="<?php echo date('F j, Y', strtotime($user['birth_date'])); ?>"
                                        class="form-input bg-gray-50 cursor-not-allowed" readonly>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($user['gender'])): ?>
                                <div>
                                    <label class="form-label"><i class="fas fa-venus-mars mr-2 text-olive w-5"></i> Gender</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['gender']); ?>"
                                        class="form-input bg-gray-50 cursor-not-allowed" readonly>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Right Column - Contact Information -->
                    <div>
                        <div class="section-header mb-4">
                            <span class="indicator"></span>
                            <h3 class="text-lg font-bold text-olive">Contact Information</h3>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="form-label"><i class="fas fa-phone mr-2 text-olive w-5"></i> Phone Number</label>
                                <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                    placeholder="e.g., 09123456789" class="form-input">
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-map-marker-alt mr-2 text-olive w-5"></i> Complete Address</label>
                                <textarea name="address" rows="4" class="form-textarea" placeholder="Enter your complete address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            <div>
                                <label class="form-label"><i class="fas fa-briefcase mr-2 text-olive w-5"></i> Occupation</label>
                                <input type="text" name="occupation" value="<?php echo htmlspecialchars($user['occupation'] ?? ''); ?>"
                                    placeholder="e.g., Employed, Student, Self-employed" class="form-input">
                            </div>
                            <?php if (!empty($user['civil_status'])): ?>
                                <div>
                                    <label class="form-label"><i class="fas fa-heart mr-2 text-olive w-5"></i> Civil Status</label>
                                    <input type="text" value="<?php echo htmlspecialchars($user['civil_status']); ?>"
                                        class="form-input bg-gray-50 cursor-not-allowed" readonly>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Account Information Summary -->
                <div class="mt-8 info-card">
                    <div class="section-header mb-3">
                        <span class="indicator"></span>
                        <h4 class="font-bold text-olive">Account Information</h4>
                    </div>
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
                            <span class="text-gray-500">Vaccination Status:</span>
                            <span class="ml-2">
                                <span class="status-badge <?= $vaccination_status ? 'status-active' : 'status-inactive' ?>">
                                    <?= $vaccination_status ? '✅ Vaccinated' : '❌ Not yet' ?>
                                </span>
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
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                    <a href="dashboard.php" class="btn-outline">
                        <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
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

    <!-- Footer - SAME AS dashboard.php -->
    <footer class="bg-olive text-white py-6 mt-10">
        <div class="text-center">
            <p class="text-olive-soft text-sm font-light">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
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