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

$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get user details
$stmt = $conn->prepare("SELECT u.*, rp.* FROM users u 
                        LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get statistics for cards
$total_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id")->fetch_assoc()['total'];
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id AND appointment_status = 'pending'")->fetch_assoc()['total'];
$my_complaints = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE complainant_id = $user_id")->fetch_assoc()['total'];

// Get actual vaccination status from database
$vaccination_status = $conn->query("SELECT vaccination_status FROM resident_profiles WHERE user_id = $user_id")->fetch_assoc()['vaccination_status'] ?? 0;

// These will be managed by staff
$received_medicine = $conn->query("SELECT COUNT(*) as total FROM medicine_distribution WHERE resident_id = $user_id")->fetch_assoc()['total'] ?? 0;
$relief_goods = $conn->query("SELECT COUNT(*) as total FROM relief_distribution WHERE resident_id = $user_id")->fetch_assoc()['total'] ?? 0;
$cash_assistance = $conn->query("SELECT COUNT(*) as total FROM cash_assistance WHERE resident_id = $user_id")->fetch_assoc()['total'] ?? 0;

// Get recent activities
$recent_activities = $conn->query("
    (SELECT 'request' as type, cr.id, cr.appointment_type as item, cr.status, cr.created_at as activity_date
     FROM certificate_requests cr
     WHERE cr.user_id = $user_id
     ORDER BY cr.created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'incident' as type, ir.id, ir.incident_type as item, ir.status, ir.created_at as activity_date
     FROM incident_reports ir
     WHERE ir.complainant_id = $user_id
     ORDER BY ir.created_at DESC LIMIT 5)
    ORDER BY activity_date DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Olive green colors - ALIGNED WITH services.php */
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

        /* Navigation - matching services.php */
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

        /* Para sagad sa baba ang footer */
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
        }

        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-bottom: 4px solid var(--olive);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
        }

        .demographic-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            transition: all 0.3s ease;
        }

        .demographic-card:hover {
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.1);
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: var(--gray-soft);
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--olive);
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        .action-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            border: 1px solid var(--gray-soft);
            position: relative;
            overflow: hidden;
        }

        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--olive);
            transition: width 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.1);
        }

        .action-card:hover::before {
            width: 8px;
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--olive) 0%, var(--olive-light) 100%);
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

        .announcement {
            background: white;
            border-radius: 30px;
            border: 2px solid var(--olive);
            padding: 2rem;
            color: #1E293B;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }

        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-header .indicator {
            width: 6px;
            height: 28px;
            background: var(--olive);
            border-radius: 3px;
            margin-right: 12px;
        }

        .content-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid var(--gray-soft);
            transition: all 0.2s ease;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-item:hover {
            background-color: rgba(169, 186, 157, 0.1);
            border-radius: 12px;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-pending {
            background: #FEF3C7;
            color: #92400E;
        }

        .badge-approved {
            background: #D1FAE5;
            color: #065F46;
        }

        .badge-released {
            background: #DBEAFE;
            color: #1E40AF;
        }

        .badge-rejected {
            background: #FEE2E2;
            color: #991B1B;
        }

        .badge-investigating {
            background: #DBEAFE;
            color: #1E40AF;
        }

        .badge-resolved {
            background: #D1FAE5;
            color: #065F46;
        }

        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -5px rgba(85, 107, 47, 0.3);
        }

        .btn-outline {
            background: transparent;
            color: var(--olive);
            border: 2px solid var(--olive);
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-outline:hover {
            background: var(--olive);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -5px rgba(85, 107, 47, 0.2);
        }

        /* Footer full width */
        footer {
            width: 100%;
            margin-top: auto;
        }
    </style>
</head>

<body>

    <!-- Navigation - MATCHING services.php -->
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
                        <p class="text-sm font-bold text-white whitespace-nowrap"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></p>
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
    <div class="main-content">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

            <!-- Welcome Banner -->
            <div class="welcome-banner mb-8">
                <div class="flex items-center justify-between relative z-10">
                    <div>
                        <h1 class="text-3xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋</h1>
                        <p class="text-white/90 text-lg">Manage your barangay services and track your requests.</p>
                    </div>
                    <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                        <i class="fas fa-user-check text-4xl"></i>
                    </div>
                </div>
            </div>

            <div class="section-header">
                <span class="indicator"></span>
                <h2 class="text-xl font-bold text-olive">Quick Actions</h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <a href="book_appointment.php" class="action-card">
                    <div class="bg-olive-soft rounded-full w-12 h-12 flex items-center justify-center mb-3">
                        <i class="fas fa-calendar-check text-olive text-xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-1">Book Appointment</h3>
                    <p class="text-xs text-gray-600 mb-2">Request certificate/document</p>
                    <span class="text-olive text-sm font-medium flex items-center group">Book Now <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i></span>
                </a>

                <a href="incident_reports.php" class="action-card">
                    <div class="bg-olive-soft rounded-full w-12 h-12 flex items-center justify-center mb-3">
                        <i class="fas fa-exclamation-triangle text-olive text-xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-1">File Report</h3>
                    <p class="text-xs text-gray-600 mb-2">Report incident or complaint</p>
                    <span class="text-olive text-sm font-medium flex items-center group">File Now <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i></span>
                </a>

                <a href="services.php" class="action-card">
                    <div class="bg-olive-soft rounded-full w-12 h-12 flex items-center justify-center mb-3">
                        <i class="fas fa-hand-holding-heart text-olive text-xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-1">View Services</h3>
                    <p class="text-xs text-gray-600 mb-2">Health & social services</p>
                    <span class="text-olive text-sm font-medium flex items-center group">View All <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i></span>
                </a>

                <a href="my_requests.php" class="action-card">
                    <div class="bg-olive-soft rounded-full w-12 h-12 flex items-center justify-center mb-3">
                        <i class="fas fa-file-alt text-olive text-xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-1">My Requests</h3>
                    <p class="text-xs text-gray-600 mb-2"><?= $total_requests ?> total, <?= $pending_requests ?> pending</p>
                    <span class="text-olive text-sm font-medium flex items-center group">Track <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i></span>
                </a>
            </div>

            <!-- Latest Announcement -->
            <div class="announcement mb-8">
                <div class="flex flex-col relative z-10 h-full">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-xl font-bold text-olive flex items-center">
                            <i class="fas fa-bullhorn text-olive mr-2"></i>
                            Latest Announcement
                        </h3>
                        <a href="announcements.php" class="text-olive text-sm font-medium hover:underline">
                            See All →
                        </a>
                    </div>

                    <?php
                    $latest_announcement = $conn->query("SELECT * FROM announcements WHERE is_published = 1 AND (target_audience = 'all' OR target_audience = 'residents') ORDER BY created_at DESC LIMIT 1");

                    if ($latest_announcement && $latest_announcement->num_rows > 0):
                        $announcement = $latest_announcement->fetch_assoc();
                    ?>
                        <div class="p-4 border-l-4 border-olive" style="background: rgba(85, 107, 47, 0.05); border-radius: 12px;">
                            <div class="flex items-center justify-between mb-2 flex-wrap gap-2">
                                <h4 class="font-bold text-gray-800 text-lg"><?= htmlspecialchars($announcement['title']) ?></h4>
                                <span class="text-xs text-gray-500 bg-white px-2 py-1 rounded-full">
                                    <i class="far fa-calendar-alt mr-1"></i> <?= date('F j, Y', strtotime($announcement['created_at'])) ?>
                                </span>
                            </div>
                            <p class="text-gray-600 leading-relaxed">
                                <?= htmlspecialchars($announcement['content']) ?>
                            </p>
                            <?php if ($announcement['priority'] == 'high'): ?>
                                <span class="inline-block mt-3 text-xs bg-red-100 text-red-600 px-2 py-1 rounded-full">
                                    <i class="fas fa-flag mr-1"></i> Important
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8" style="background: rgba(85, 107, 47, 0.05); border-radius: 12px;">
                            <i class="fas fa-newspaper text-gray-300 text-5xl mb-3"></i>
                            <p class="text-gray-500">No announcements yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- My Statistics Section -->
            <div class="section-header">
                <span class="indicator"></span>
                <h2 class="text-xl font-bold text-olive">📊 My Statistics</h2>
            </div>

            <!-- Stats Cards Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Total Requests</span>
                        <i class="fas fa-file-alt text-olive text-xl"></i>
                    </div>
                    <div class="text-3xl font-bold text-gray-800"><?= $total_requests ?></div>
                    <div class="mt-2 text-xs text-gray-400">All time requests</div>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Pending Requests</span>
                        <i class="fas fa-clock text-yellow-500 text-xl"></i>
                    </div>
                    <div class="text-3xl font-bold text-gray-800"><?= $pending_requests ?></div>
                    <div class="mt-2 text-xs text-gray-400">Waiting for approval</div>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">My Complaints</span>
                        <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                    </div>
                    <div class="text-3xl font-bold text-gray-800"><?= $my_complaints ?></div>
                    <div class="mt-2 text-xs text-gray-400">Filed reports</div>
                </div>

                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Assistance Received</span>
                        <i class="fas fa-gift text-green-600 text-xl"></i>
                    </div>
                    <div class="text-3xl font-bold text-gray-800"><?= $received_medicine + $relief_goods + $cash_assistance ?></div>
                    <div class="mt-2 text-xs text-gray-400">Medicine • Relief • Cash</div>
                </div>
            </div>

            <!-- Service Utilization Section -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- My Service Utilization -->
                <div class="demographic-card">
                    <h3 class="font-bold text-olive mb-4 flex items-center">
                        <i class="fas fa-chart-pie text-olive mr-2"></i>
                        My Service Utilization
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-medium">Vaccination Status</span>
                                <span class="text-olive font-bold"><?= $vaccination_status ? '✅ Completed' : '❌ Not yet' ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $vaccination_status ? '100' : '0' ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-medium">Medicine Received</span>
                                <span class="text-olive font-bold"><?= $received_medicine ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(($received_medicine / 5) * 100, 100) ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-medium">Relief Goods Received</span>
                                <span class="text-olive font-bold"><?= $relief_goods ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(($relief_goods / 5) * 100, 100) ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-medium">Cash Assistance</span>
                                <span class="text-olive font-bold"><?= $cash_assistance ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= min(($cash_assistance / 5) * 100, 100) ?>%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="demographic-card">
                    <h3 class="font-bold text-olive mb-4 flex items-center">
                        <i class="fas fa-history text-olive mr-2"></i>
                        Recent Activities
                    </h3>
                    <div class="space-y-2">
                        <?php if ($recent_activities && $recent_activities->num_rows > 0): ?>
                            <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                                <div class="activity-item">
                                    <div class="activity-icon bg-olive-soft">
                                        <i class="fas <?= $activity['type'] == 'request' ? 'fa-file-alt' : 'fa-exclamation-triangle' ?> text-olive"></i>
                                    </div>
                                    <div class="flex-1">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <p class="font-medium text-gray-800 text-sm">
                                                    <?= $activity['type'] == 'request' ? 'Certificate Request' : 'Incident Report' ?>
                                                </p>
                                                <p class="text-xs text-gray-500"><?= htmlspecialchars($activity['item']) ?></p>
                                            </div>
                                            <span class="badge <?= $activity['status'] == 'pending' ? 'badge-pending' : ($activity['status'] == 'approved' ? 'badge-approved' : 'badge-resolved') ?>">
                                                <?= ucfirst($activity['status']) ?>
                                            </span>
                                        </div>
                                        <p class="text-xs text-gray-400 mt-1">
                                            <?= date('M d, Y h:i A', strtotime($activity['activity_date'])) ?>
                                        </p>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center py-8">
                                <i class="fas fa-inbox text-gray-300 text-4xl mb-2"></i>
                                <p class="text-gray-500">No recent activities</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="mt-4 pt-3 border-t border-gray-100">
                        <a href="my_requests.php" class="text-olive text-sm font-medium flex items-center justify-center group">
                            View All Activities <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer - MATCHING services.php -->
    <footer class="bg-olive text-white py-6">
        <div class="text-center">
            <p class="text-olive-soft text-sm font-light">© <?php echo date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>

</body>

</html>