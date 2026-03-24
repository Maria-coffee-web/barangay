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

// Get staff details for welcome message
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Get all announcements for staff
$announcements = $conn->query("SELECT * FROM announcements 
                               WHERE is_published = 1 
                               AND (target_audience = 'all' OR target_audience = 'staff')
                               ORDER BY 
                                   CASE priority 
                                       WHEN 'high' THEN 1 
                                       WHEN 'normal' THEN 2 
                                       WHEN 'low' THEN 3 
                                   END, 
                                   created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Staff - Barangay San Roque</title>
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
            --text-light: #F8FAFC;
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

        /* Announcement Card */
        .announcement-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid var(--gray-soft);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
            border-left: 6px solid transparent;
        }

        .announcement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.1);
        }

        .priority-high {
            border-left-color: #EF4444;
        }

        .priority-normal {
            border-left-color: var(--primary);
        }

        .priority-low {
            border-left-color: #9CA3AF;
        }

        /* Priority Badges */
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .badge-high { background: #FEE2E2; color: #991B1B; }
        .badge-normal { background: var(--secondary); color: var(--primary-dark); }
        .badge-low { background: #F3F4F6; color: #4B5563; }

        /* Date Badge */
        .date-badge {
            background: var(--gray-soft);
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--text-dark);
            display: inline-flex;
            align-items: center;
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
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Navigation -->
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo and Brand (left side) - REMOVED "Staff Portal" -->
                <div class="flex items-center space-x-2 lg:space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                </div>

                <?php
                // Tukuyin ang kasalukuyang page filename
                $current_page = basename($_SERVER['PHP_SELF']);
                ?>

                <!-- Desktop Menu - CENTERED (COMPRESSED like resident) -->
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

                <!-- User Menu (right side) - COMPACT: name and position only -->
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
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Welcome Banner (Smaller Version) -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">📢 Announcements</h1>
                    <p class="text-white/90 text-lg">Stay updated with the latest news and information.</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-bullhorn text-4xl"></i>
                </div>
            </div>
        </div>

        <!-- Announcements List -->
        <div class="content-card">
            <div class="section-header">
                <span class="indicator"></span>
                <h2 class="text-xl font-bold text-primary-dark">Latest Announcements</h2>
            </div>

            <?php if($announcements && $announcements->num_rows > 0): ?>
                <div class="space-y-4 mt-6">
                    <?php while($row = $announcements->fetch_assoc()): ?>
                        <div class="announcement-card priority-<?php echo $row['priority']; ?>">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-3">
                                        <span class="date-badge">
                                            <i class="far fa-calendar mr-1"></i> 
                                            <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                                        </span>
                                        <?php if($row['priority'] == 'high'): ?>
                                            <span class="priority-badge badge-high">
                                                <i class="fas fa-exclamation-circle mr-1"></i> Important
                                            </span>
                                        <?php elseif($row['priority'] == 'normal'): ?>
                                            <span class="priority-badge badge-normal">
                                                <i class="fas fa-flag mr-1"></i> Normal
                                            </span>
                                        <?php else: ?>
                                            <span class="priority-badge badge-low">
                                                <i class="fas fa-info-circle mr-1"></i> Low Priority
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <h3 class="text-xl font-bold text-primary-dark mb-2">
                                        <?php echo htmlspecialchars($row['title']); ?>
                                    </h3>
                                    
                                    <div class="text-gray-700 font-light leading-relaxed whitespace-pre-line">
                                        <?php echo nl2br(htmlspecialchars($row['content'])); ?>
                                    </div>

                                    <div class="mt-3 flex items-center gap-3 text-sm text-gray-400">
                                        <span>
                                            <i class="far fa-clock mr-1"></i>
                                            <?php echo date('h:i A', strtotime($row['created_at'])); ?>
                                        </span>
                                        <?php if($row['target_audience'] == 'staff'): ?>
                                            <span class="text-primary font-medium">
                                                <i class="fas fa-user-tie mr-1"></i> For Staff Only
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="w-24 h-24 bg-secondary/20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-newspaper text-primary text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-primary-dark mb-2">No Announcements Yet</h3>
                    <p class="text-gray-500 font-light">Check back later for updates.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Barangay San Roque - Staff Portal</p>
        </div>
    </footer>
</body>
</html>