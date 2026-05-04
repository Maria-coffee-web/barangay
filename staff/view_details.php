<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$auth = new Auth();

// Check session timeout (30 minutes)
if (!$auth->checkSessionTimeout(2)) {
    header('Location: /barangay_san_roque/public/login.php?timeout=1');
    exit;
}

// Check if user is logged in and is staff
$auth->checkAuth('staff');
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get staff details for welcome message
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Get resident ID from URL parameter
$resident_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($resident_id <= 0) {
    header('Location: residents.php');
    exit;
}

// Fetch resident details - REMOVED middle_name, suffix since wala sa table mo
$query = "SELECT u.id, u.email, u.first_name, u.last_name, 
                 u.status, u.created_at, u.valid_id_type, u.valid_id_number, u.valid_id_file,
                 rp.gender, rp.birth_date, rp.civil_status, rp.occupation, rp.phone, 
                 rp.address, rp.vaccination_status, rp.profile_photo
          FROM users u 
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
          WHERE u.id = ? AND u.role = 'resident'";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $resident_id);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();

// If resident not found, redirect back
if (!$resident) {
    header('Location: residents.php');
    exit;
}

// Calculate age from birth date
function calculateAge($birthDate) {
    if (!$birthDate) return 'N/A';
    $birth = new DateTime($birthDate);
    $today = new DateTime();
    $age = $today->diff($birth);
    return $age->y . ' years old';
}

// Get resident's full name (walang middle_name sa table)
$full_name = trim($resident['first_name'] . ' ' . $resident['last_name']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Details - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Staff Portal Color Palette */
        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-primary-dark { background-color: var(--primary-dark); }
        .bg-primary { background-color: var(--primary); }
        .bg-secondary { background-color: var(--secondary); }
        .bg-accent { background-color: var(--accent); }
        .text-primary-dark { color: var(--primary-dark); }
        .text-primary { color: var(--primary); }
        .border-primary { border-color: var(--primary); }

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Navigation */
        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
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

        /* Section Headers */
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header .indicator {
            width: 6px;
            height: 28px;
            background: var(--primary);
            border-radius: 3px;
            margin-right: 12px;
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
        }

        /* Info Row */
        .info-row {
            display: flex;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-soft);
        }

        .info-label {
            width: 35%;
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            width: 65%;
            color: var(--text-dark);
            font-size: 0.9rem;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .status-active { background: #D1FAE5; color: #065F46; }
        .status-inactive { background: #FEE2E2; color: #991B1B; }
        .status-pending { background: #FEF3C7; color: #92400E; }

        /* ID Badge */
        .id-badge {
            background: var(--secondary);
            color: var(--primary-dark);
            padding: 0.3rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Buttons */
        .btn-outline {
            background: transparent;
            color: var(--primary-dark);
            border: 2px solid var(--primary);
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        footer {
            margin-top: auto;
        }

        /* Profile Photo */
        .profile-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary);
            background: var(--secondary);
        }

        /* ID Image Thumbnail */
        .id-thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid var(--gray-soft);
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .id-thumbnail:hover {
            transform: scale(1.05);
            border-color: var(--primary);
        }
    </style>
</head>

<body>

    <!-- Navigation - SAME AS ANNOUNCEMENTS.PHP -->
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
                    <a href="dashboard.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Dashboard</a>
                    <a href="announcements.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Announcements</a>
                    <a href="residents.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'residents.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Residents</a>
                    <a href="profile.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Profile</a>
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
    <div class="px-4 sm:px-6 lg:px-8 py-8">
        
        <!-- Welcome Banner -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">👤 Resident Details</h1>
                    <p class="text-white/90 text-lg">View complete information of registered resident.</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-id-card text-4xl"></i>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="mb-6">
            <a href="residents.php" class="btn-outline">
                <i class="fas fa-arrow-left"></i> Back to Residents List
            </a>
        </div>

        <!-- Resident Details Card -->
        <div class="content-card">
            <!-- Profile Header -->
            <div class="flex flex-col md:flex-row items-center md:items-start gap-6 pb-6 border-b border-gray-200 mb-6">
                <div class="flex-shrink-0">
                    <?php if (!empty($resident['profile_photo']) && file_exists(__DIR__ . '/../' . $resident['profile_photo'])): ?>
                        <img src="../<?= $resident['profile_photo'] ?>" class="profile-photo">
                    <?php else: ?>
                        <div class="profile-photo bg-primary/20 flex items-center justify-center">
                            <i class="fas fa-user text-primary text-5xl"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-center md:text-left flex-1">
                    <h2 class="text-2xl font-bold text-primary-dark"><?= htmlspecialchars($full_name) ?></h2>
                    <p class="text-gray-500 mt-1"><?= htmlspecialchars($resident['email']) ?></p>
                    <div class="flex flex-wrap gap-2 mt-3 justify-center md:justify-start">
                        <span class="status-badge <?= $resident['status'] == 'active' ? 'status-active' : ($resident['status'] == 'inactive' ? 'status-inactive' : 'status-pending') ?>">
                            <i class="fas <?= $resident['status'] == 'active' ? 'fa-check-circle' : ($resident['status'] == 'inactive' ? 'fa-ban' : 'fa-clock') ?>"></i>
                            <?= ucfirst($resident['status']) ?>
                        </span>
                        <?php if (!empty($resident['valid_id_type'])): ?>
                            <span class="id-badge">
                                <i class="fas fa-id-card"></i> <?= htmlspecialchars($resident['valid_id_type']) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Personal Information Section -->
            <div class="mb-6">
                <div class="section-header">
                    <span class="indicator"></span>
                    <h3 class="text-lg font-bold text-primary-dark">Personal Information</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="info-row">
                        <div class="info-label">First Name</div>
                        <div class="info-value"><?= htmlspecialchars($resident['first_name']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Last Name</div>
                        <div class="info-value"><?= htmlspecialchars($resident['last_name']) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Gender</div>
                        <div class="info-value">
                            <?php 
                            $gender = $resident['gender'] ?? '—';
                            if ($gender == 'male') echo '<i class="fas fa-mars text-blue-500 mr-1"></i> Male';
                            elseif ($gender == 'female') echo '<i class="fas fa-venus text-pink-500 mr-1"></i> Female';
                            elseif ($gender == 'other') echo '<i class="fas fa-genderless text-gray-500 mr-1"></i> Other';
                            else echo '—';
                            ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Birth Date</div>
                        <div class="info-value">
                            <?= $resident['birth_date'] ? date('F j, Y', strtotime($resident['birth_date'])) : '—' ?>
                            <?php if ($resident['birth_date']): ?>
                                <span class="text-gray-400 text-xs ml-1">(<?= calculateAge($resident['birth_date']) ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Civil Status</div>
                        <div class="info-value"><?= htmlspecialchars(ucfirst($resident['civil_status'] ?? '—')) ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Occupation</div>
                        <div class="info-value"><?= htmlspecialchars($resident['occupation'] ?: '—') ?></div>
                    </div>
                </div>
            </div>

            <!-- Contact Information Section -->
            <div class="mb-6">
                <div class="section-header">
                    <span class="indicator"></span>
                    <h3 class="text-lg font-bold text-primary-dark">Contact Information</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="info-row">
                        <div class="info-label">Email Address</div>
                        <div class="info-value">
                            <i class="fas fa-envelope text-gray-400 mr-1"></i>
                            <?= htmlspecialchars($resident['email']) ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Phone Number</div>
                        <div class="info-value">
                            <i class="fas fa-phone text-gray-400 mr-1"></i>
                            <?= htmlspecialchars($resident['phone'] ?: '—') ?>
                        </div>
                    </div>
                    <div class="info-row md:col-span-2">
                        <div class="info-label">Address</div>
                        <div class="info-value">
                            <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                            <?= htmlspecialchars($resident['address'] ?: '—') ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Valid ID Information Section -->
            <?php if (!empty($resident['valid_id_type']) || !empty($resident['valid_id_number'])): ?>
            <div class="mb-6">
                <div class="section-header">
                    <span class="indicator"></span>
                    <h3 class="text-lg font-bold text-primary-dark">Valid ID Information</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="info-row">
                        <div class="info-label">ID Type</div>
                        <div class="info-value"><?= htmlspecialchars($resident['valid_id_type'] ?? '—') ?></div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">ID Number</div>
                        <div class="info-value">
                            <span class="font-mono"><?= htmlspecialchars($resident['valid_id_number'] ?? '—') ?></span>
                        </div>
                    </div>
                    <?php if (!empty($resident['valid_id_file'])): ?>
                    <div class="info-row md:col-span-2">
                        <div class="info-label">ID Document</div>
                        <div class="info-value">
                            <?php 
                            $file_ext = strtolower(pathinfo($resident['valid_id_file'], PATHINFO_EXTENSION));
                            if ($file_ext == 'pdf'): ?>
                                <a href="../uploads/valid_ids/<?= $resident['valid_id_file'] ?>" target="_blank" class="text-primary hover:underline flex items-center gap-2">
                                    <i class="fas fa-file-pdf text-red-500 text-xl"></i> View PDF Document
                                </a>
                            <?php else: ?>
                                <img src="../uploads/valid_ids/<?= $resident['valid_id_file'] ?>" 
                                     class="id-thumbnail" 
                                     onclick="window.open('../uploads/valid_ids/<?= $resident['valid_id_file'] ?>', '_blank')"
                                     title="Click to view full image">
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Account Information Section -->
            <div class="mb-6">
                <div class="section-header">
                    <span class="indicator"></span>
                    <h3 class="text-lg font-bold text-primary-dark">Account Information</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    <div class="info-row">
                        <div class="info-label">Member Since</div>
                        <div class="info-value">
                            <i class="far fa-calendar-alt text-gray-400 mr-1"></i>
                            <?= date('F j, Y h:i A', strtotime($resident['created_at'])) ?>
                        </div>
                    </div>
                    <div class="info-row">
                        <div class="info-label">Vaccination Status</div>
                        <div class="info-value">
                            <?php if ($resident['vaccination_status']): ?>
                                <span class="text-green-600"><i class="fas fa-check-circle"></i> Vaccinated</span>
                            <?php else: ?>
                                <span class="text-red-500"><i class="fas fa-times-circle"></i> Not Vaccinated</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap gap-4 pt-4 border-t border-gray-200">
                <a href="residents.php" class="btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to List
                </a>
                <?php if ($resident['valid_id_file']): ?>
                    <a href="../uploads/valid_ids/<?= $resident['valid_id_file'] ?>" target="_blank" class="btn-primary">
                        <i class="fas fa-download"></i> Download Valid ID
                    </a>
                <?php endif; ?>
                <button onclick="window.print()" class="btn-outline">
                    <i class="fas fa-print"></i> Print Details
                </button>
            </div>
        </div>

        <!-- Note: Read Only Mode -->
        <div class="mt-4 text-center text-gray-400 text-sm">
            <i class="fas fa-lock mr-1"></i> This is a read-only view. Information cannot be edited here.
        </div>
    </div>

    <!-- Footer -->
    <footer class="nav-gradient text-white py-6 mt-8">
        <div class="text-center">
            <p class="text-white/80 text-sm">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>

</body>

</html>