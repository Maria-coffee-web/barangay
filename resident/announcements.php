<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is resident
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: login.php');
    exit;
}

// Get user details for display
$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get all announcements for residents
$announcements = $conn->query("SELECT * FROM announcements 
                               WHERE is_published = 1 
                               AND (target_audience = 'all' OR target_audience = 'residents')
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
    <title>Announcements - Barangay San Roque</title>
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

        /* Navigation - same as resident dashboard */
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

        /* Announcement cards */
        .announcement-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--gray-soft);
            margin-bottom: 1rem;
        }

        .announcement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
        }

        /* Priority borders */
        .priority-high {
            border-left: 6px solid #EF4444;
        }

        .priority-normal {
            border-left: 6px solid var(--olive);
        }

        .priority-low {
            border-left: 6px solid #9CA3AF;
        }

        /* Priority badges */
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .badge-high {
            background: #FEE2E2;
            color: #991B1B;
        }

        .badge-normal {
            background: #A9BA9D;
            color: #3D4F23;
        }

        .badge-low {
            background: #F3F4F6;
            color: #4B5563;
        }

        /* Date badge */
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
                        <p class="text-sm font-bold text-white"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                        <p class="text-xs text-white/80 font-medium">Resident</p>
                    </div>
                    <a href="logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        <span class="hidden md:inline font-medium">Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Page Header (matching welcome banner style) -->
        <div class="page-header">
            <div class="relative z-10">
                <h1 class="text-3xl font-extrabold mb-2 tracking-tight flex items-center">
                    <i class="fas fa-bullhorn mr-3"></i>
                    Announcements
                </h1>
                <p class="text-white/90 text-lg font-light">Stay updated with the latest news and information from your barangay.</p>
            </div>
        </div>

        <!-- Announcements List -->
        <div class="space-y-4">
            <?php if ($announcements && $announcements->num_rows > 0): ?>
                <?php while ($row = $announcements->fetch_assoc()): ?>
                    <div class="announcement-card <?php
                                                    echo $row['priority'] == 'high' ? 'priority-high' : ($row['priority'] == 'normal' ? 'priority-normal' : 'priority-low');
                                                    ?>">

                        <!-- Header with title and priority badge -->
                        <div class="flex flex-wrap items-start justify-between gap-4 mb-3">
                            <h2 class="text-xl font-extrabold text-gray-800 tracking-tight">
                                <?php echo htmlspecialchars($row['title']); ?>
                            </h2>

                            <?php if ($row['priority'] == 'high'): ?>
                                <span class="priority-badge badge-high">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Important
                                </span>
                            <?php elseif ($row['priority'] == 'normal'): ?>
                                <span class="priority-badge badge-normal">
                                    <i class="fas fa-flag mr-1"></i> Normal
                                </span>
                            <?php else: ?>
                                <span class="priority-badge badge-low">
                                    <i class="fas fa-info-circle mr-1"></i> Low Priority
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Content -->
                        <div class="text-gray-700 mb-4 font-light leading-relaxed whitespace-pre-line">
                            <?php echo htmlspecialchars($row['content']); ?>
                        </div>

                        <!-- Date and metadata -->
                        <div class="flex items-center text-sm">
                            <span class="date-badge">
                                <i class="far fa-calendar mr-2"></i>
                                <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                            </span>
                            <span class="date-badge ml-2">
                                <i class="far fa-clock mr-2"></i>
                                <?php echo date('g:i A', strtotime($row['created_at'])); ?>
                            </span>

                            <?php if ($row['target_audience'] == 'residents'): ?>
                                <span class="ml-auto text-xs text-olive font-medium">
                                    <i class="fas fa-users mr-1"></i> For Residents
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Additional info if has expiry -->
                        <?php if (!empty($row['expiry_date']) && strtotime($row['expiry_date']) > time()): ?>
                            <div class="mt-3 text-xs text-gray-500 border-t border-gray-100 pt-2">
                                <i class="far fa-hourglass-half mr-1"></i>
                                Valid until <?php echo date('F j, Y', strtotime($row['expiry_date'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="bg-white rounded-2xl shadow-md p-16 text-center border border-gray-100">
                    <div class="w-24 h-24 bg-olive-soft rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="far fa-newspaper text-olive text-4xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">No Announcements Yet</h3>
                    <p class="text-gray-500 font-light">Check back later for updates from your barangay.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Back to Dashboard Link -->
        <div class="mt-8 text-center">
            <a href="dashboard.php" class="inline-flex items-center text-olive hover:text-olive-light font-bold transition">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Footer - Olive Green -->
    <footer class="bg-olive text-white mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-olive-soft text-sm font-light">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>