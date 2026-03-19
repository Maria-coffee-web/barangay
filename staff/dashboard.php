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

// Get staff details
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// ============= GET STATISTICS =============
$total_residents = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident'")->fetch_assoc();
$total_staff = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'staff'")->fetch_assoc();
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE appointment_status = 'pending'")->fetch_assoc();
$pending_incidents = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'pending'")->fetch_assoc();

// ============= DEMOGRAPHICS & SERVICE STATISTICS =============

// 1. Resident Demographics
$male_count = 0;
$female_count = 0;

// Kunin ang male count
$male_result = $conn->query("
    SELECT COUNT(*) as total 
    FROM users u 
    INNER JOIN resident_profiles rp ON u.id = rp.user_id 
    WHERE u.role = 'resident' AND rp.gender = 'Male'
");
$male_count = $male_result->fetch_assoc()['total'] ?? 0;

// Kunin ang female count
$female_result = $conn->query("
    SELECT COUNT(*) as total 
    FROM users u 
    INNER JOIN resident_profiles rp ON u.id = rp.user_id 
    WHERE u.role = 'resident' AND rp.gender = 'Female'
");
$female_count = $female_result->fetch_assoc()['total'] ?? 0;

// Kunin ang total residents count para sa percentage
$total_residents_count = $total_residents['total'] ?? 1;

// 2. Service Statistics
$total_requests_all = $conn->query("SELECT COUNT(*) as total FROM certificate_requests")->fetch_assoc()['total'] ?? 0;
$approved_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status = 'approved'")->fetch_assoc()['total'] ?? 0;
$pending_requests_count = $pending_requests['total'] ?? 0;

// 3. Service-specific counts
$vaccinated_count = 0;
$medicine_received = 0;
$relief_goods = 0;
$cash_assistance = 0;

// Check resident_profiles
$table_check = $conn->query("SHOW TABLES LIKE 'resident_profiles'");
if ($table_check && $table_check->num_rows > 0) {
    $col_check = $conn->query("SHOW COLUMNS FROM resident_profiles LIKE 'vaccination_status'");
    if ($col_check && $col_check->num_rows > 0) {
        $vaccinated_count = $conn->query("SELECT COUNT(DISTINCT user_id) as total FROM resident_profiles WHERE vaccination_status = 1")->fetch_assoc()['total'] ?? 0;
    }
}

// Check medicine_distribution
$table_check = $conn->query("SHOW TABLES LIKE 'medicine_distribution'");
if ($table_check && $table_check->num_rows > 0) {
    $medicine_received = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM medicine_distribution")->fetch_assoc()['total'] ?? 0;
}

// Check relief_distribution
$table_check = $conn->query("SHOW TABLES LIKE 'relief_distribution'");
if ($table_check && $table_check->num_rows > 0) {
    $relief_goods = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM relief_distribution")->fetch_assoc()['total'] ?? 0;
}

// Check cash_assistance
$table_check = $conn->query("SHOW TABLES LIKE 'cash_assistance'");
if ($table_check && $table_check->num_rows > 0) {
    $cash_assistance = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM cash_assistance")->fetch_assoc()['total'] ?? 0;
}

// 4. Incident Statistics
$total_incidents = $conn->query("SELECT COUNT(*) as total FROM incident_reports")->fetch_assoc()['total'] ?? 0;
$resolved_incidents = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'resolved'")->fetch_assoc()['total'] ?? 0;
$pending_incidents_count = $pending_incidents['total'] ?? 0;

// 5. Monthly trends
$monthly_requests = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as total 
    FROM certificate_requests 
    WHERE created_at IS NOT NULL
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY MAX(created_at) DESC
    LIMIT 6
");

$monthly_incidents = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as total 
    FROM incident_reports 
    WHERE created_at IS NOT NULL
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY MAX(created_at) DESC
    LIMIT 6
");

// 6. Recent activities
$recent_activities = $conn->query("
    (SELECT 'request' as type, cr.id, u.first_name, u.last_name, cr.appointment_type as item, cr.status, cr.created_at as activity_date
     FROM certificate_requests cr
     JOIN users u ON cr.user_id = u.id
     ORDER BY cr.created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'incident' as type, ir.id, u.first_name, u.last_name, ir.incident_type as item, ir.status, ir.created_at as activity_date
     FROM incident_reports ir
     JOIN users u ON ir.complainant_id = u.id
     ORDER BY ir.created_at DESC LIMIT 5)
    ORDER BY activity_date DESC LIMIT 8
");

// 7. Recent pending requests and incidents
$recent_requests = $conn->query("SELECT cr.*, u.first_name, u.last_name, u.email 
                                 FROM certificate_requests cr 
                                 JOIN users u ON cr.user_id = u.id 
                                 WHERE cr.status = 'pending' 
                                 ORDER BY cr.created_at DESC LIMIT 5");
$recent_incidents = $conn->query("SELECT ir.*, u.first_name, u.last_name 
                                  FROM incident_reports ir 
                                  JOIN users u ON ir.complainant_id = u.id 
                                  WHERE ir.status = 'pending' 
                                  ORDER BY ir.created_at DESC LIMIT 5");
$announcements = $conn->query("SELECT * FROM announcements WHERE is_published = 1 AND target_audience IN ('all', 'staff') ORDER BY created_at DESC LIMIT 3");

$total_residents_count = $total_residents['total'] ?? 1; // Prevent division by zero
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* New Color Palette */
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

        .text-primary-dark {
            color: var(--primary-dark);
        }

        .text-primary {
            color: var(--primary);
        }

        .border-primary {
            border-color: var(--primary);
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-bottom: 4px solid var(--primary);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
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
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.1);
        }

        .progress-bar {
            height: 8px;
            border-radius: 4px;
            background: var(--gray-soft);
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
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
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.1);
        }

        .action-card:hover::before {
            width: 8px;
        }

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
            background-color: rgba(181, 217, 132, 0.1);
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

        .list-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid var(--gray-soft);
            transition: background-color 0.2s ease;
        }

        .list-item:last-child {
            border-bottom: none;
        }

        .list-item:hover {
            background-color: rgba(181, 217, 132, 0.1);
            padding-left: 0.5rem;
            padding-right: 0.5rem;
            border-radius: 8px;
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
            background: var(--primary);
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
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -5px rgba(20, 68, 37, 0.3);
        }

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
            box-shadow: 0 10px 15px -5px rgba(20, 68, 37, 0.2);
        }

        .chart-container {
            position: relative;
            height: 200px;
            width: 100%;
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

        <!-- Welcome Banner -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">Welcome back, <?php echo htmlspecialchars($staff['first_name']); ?>! 👋</h1>
                    <p class="text-white/90 text-lg">Here's what's happening in Barangay San Roque today.</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-chart-line text-4xl"></i>
                </div>
            </div>
        </div>

        <!-- Quick Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="stats-card">
                <div class="flex items-center justify-between mb-2">
                    <div class="bg-secondary/30 rounded-full p-3">
                        <i class="fas fa-users text-primary-dark text-xl"></i>
                    </div>
                    <span class="text-3xl font-bold text-primary-dark"><?php echo $total_residents['total']; ?></span>
                </div>
                <p class="text-sm text-gray-500 font-medium">Total Residents</p>
            </div>

            <div class="stats-card">
                <div class="flex items-center justify-between mb-2">
                    <div class="bg-secondary/30 rounded-full p-3">
                        <i class="fas fa-file-alt text-primary-dark text-xl"></i>
                    </div>
                    <span class="text-3xl font-bold text-primary-dark"><?php echo $total_requests_all; ?></span>
                </div>
                <p class="text-sm text-gray-500 font-medium">Total Requests</p>
                <div class="flex gap-2 mt-2 text-xs">
                    <span class="badge badge-approved"><?php echo $approved_requests; ?> Approved</span>
                    <span class="badge badge-pending"><?php echo $pending_requests_count; ?> Pending</span>
                </div>
            </div>

            <div class="stats-card">
                <div class="flex items-center justify-between mb-2">
                    <div class="bg-accent/30 rounded-full p-3">
                        <i class="fas fa-exclamation-triangle text-primary-dark text-xl"></i>
                    </div>
                    <span class="text-3xl font-bold text-primary-dark"><?php echo $total_incidents; ?></span>
                </div>
                <p class="text-sm text-gray-500 font-medium">Total Incidents</p>
                <div class="flex gap-2 mt-2 text-xs">
                    <span class="badge badge-resolved"><?php echo $resolved_incidents; ?> Resolved</span>
                    <span class="badge badge-pending"><?php echo $pending_incidents_count; ?> Pending</span>
                </div>
            </div>

            <div class="stats-card">
                <div class="flex items-center justify-between mb-2">
                    <div class="bg-secondary/30 rounded-full p-3">
                        <i class="fas fa-hand-holding-heart text-primary-dark text-xl"></i>
                    </div>
                    <span class="text-3xl font-bold text-primary-dark"><?php echo $medicine_received + $relief_goods + $cash_assistance; ?></span>
                </div>
                <p class="text-sm text-gray-500 font-medium">Total Assistance</p>
                <div class="flex gap-2 mt-2 text-xs">
                    <span class="badge bg-green-100 text-green-700"><?php echo $medicine_received; ?> Medicine</span>
                    <span class="badge bg-orange-100 text-orange-700"><?php echo $relief_goods; ?> Relief</span>
                </div>
            </div>
        </div>

        <!-- What's Happening Section -->
        <div class="section-header">
            <span class="indicator"></span>
            <h2 class="text-xl font-bold text-primary-dark">📊 What's Happening in Barangay San Roque</h2>
        </div>

        <!-- Demographics and Service Statistics Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

            <!-- Gender Demographics -->
            <div class="demographic-card">
                <h3 class="font-bold text-primary-dark mb-4 flex items-center">
                    <i class="fas fa-venus-mars text-primary mr-2"></i>
                    Gender Distribution
                </h3>
                <?php if ($male_count > 0 || $female_count > 0): ?>
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-medium">Male</span>
                                <span class="text-primary-dark font-bold"><?php echo $male_count; ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $total_residents_count > 0 ? ($male_count / $total_residents_count * 100) : 0; ?>%"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span class="font-medium">Female</span>
                                <span class="text-primary-dark font-bold"><?php echo $female_count; ?></span>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $total_residents_count > 0 ? ($female_count / $total_residents_count * 100) : 0; ?>%"></div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-sm">No gender data available</p>
                <?php endif; ?>
            </div>

            <!-- Service Utilization -->
            <div class="demographic-card">
                <h3 class="font-bold text-primary-dark mb-4 flex items-center">
                    <i class="fas fa-hand-holding-heart text-primary mr-2"></i>
                    Service Utilization
                </h3>
                <div class="space-y-4">
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="font-medium">Vaccinated</span>
                            <span class="text-primary-dark font-bold"><?php echo $vaccinated_count; ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $total_residents_count > 0 ? ($vaccinated_count / $total_residents_count * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="font-medium">Medicine Received</span>
                            <span class="text-primary-dark font-bold"><?php echo $medicine_received; ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $total_residents_count > 0 ? ($medicine_received / $total_residents_count * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="font-medium">Relief Goods</span>
                            <span class="text-primary-dark font-bold"><?php echo $relief_goods; ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $total_residents_count > 0 ? ($relief_goods / $total_residents_count * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="font-medium">Cash Assistance</span>
                            <span class="text-primary-dark font-bold"><?php echo $cash_assistance; ?></span>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $total_residents_count > 0 ? ($cash_assistance / $total_residents_count * 100) : 0; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Summary -->
            <div class="demographic-card">
                <h3 class="font-bold text-primary-dark mb-4 flex items-center">
                    <i class="fas fa-chart-pie text-primary mr-2"></i>
                    Summary
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center p-3 bg-secondary/10 rounded-lg">
                        <span class="font-medium">Total Residents</span>
                        <span class="text-2xl font-bold text-primary-dark"><?php echo $total_residents['total']; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-accent/10 rounded-lg">
                        <span class="font-medium">Active Requests</span>
                        <span class="text-2xl font-bold text-primary-dark"><?php echo $pending_requests_count; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-secondary/10 rounded-lg">
                        <span class="font-medium">Active Incidents</span>
                        <span class="text-2xl font-bold text-primary-dark"><?php echo $pending_incidents_count; ?></span>
                    </div>
                    <div class="flex justify-between items-center p-3 bg-accent/10 rounded-lg">
                        <span class="font-medium">Total Assistance</span>
                        <span class="text-2xl font-bold text-primary-dark"><?php echo $medicine_received + $relief_goods + $cash_assistance; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Monthly Requests Chart -->
            <div class="content-card">
                <h3 class="font-bold text-primary-dark mb-4 flex items-center">
                    <i class="fas fa-chart-line text-primary mr-2"></i>
                    Monthly Requests
                </h3>
                <div class="chart-container">
                    <canvas id="requestsChart"></canvas>
                </div>
            </div>

            <!-- Monthly Incidents Chart -->
            <div class="content-card">
                <h3 class="font-bold text-primary-dark mb-4 flex items-center">
                    <i class="fas fa-chart-bar text-primary mr-2"></i>
                    Monthly Incidents
                </h3>
                <div class="chart-container">
                    <canvas id="incidentsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-header">
            <span class="indicator"></span>
            <h2 class="text-xl font-bold text-primary-dark">Quick Actions</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <a href="appointments.php" class="action-card">
                <div class="bg-secondary/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-calendar-check text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">Manage Appointments</h3>
                <p class="text-xs text-gray-600 mb-2"><?php echo $pending_requests_count; ?> pending</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>

            <a href="blotter.php" class="action-card">
                <div class="bg-accent/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-exclamation-circle text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">Manage Incidents</h3>
                <p class="text-xs text-gray-600 mb-2"><?php echo $pending_incidents_count; ?> pending</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>

            <a href="announcements.php" class="action-card">
                <div class="bg-secondary/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-bullhorn text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">Post Announcements</h3>
                <p class="text-xs text-gray-600 mb-2">Create new announcement</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>

            <a href="residents.php" class="action-card">
                <div class="bg-accent/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-users text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">View Residents</h3>
                <p class="text-xs text-gray-600 mb-2"><?php echo $total_residents['total']; ?> total</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>
        </div>

        <!-- Recent Activity Feed -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Activity Timeline -->
            <div class="content-card">
                <div class="section-header mb-4">
                    <span class="indicator"></span>
                    <h2 class="text-lg font-bold text-primary-dark flex items-center">
                        <i class="fas fa-clock text-primary mr-2"></i>
                        Recent Activity
                    </h2>
                </div>

                <?php if ($recent_activities && $recent_activities->num_rows > 0): ?>
                    <div class="space-y-1">
                        <?php while ($activity = $recent_activities->fetch_assoc()): ?>
                            <div class="activity-item">
                                <div class="activity-icon <?php echo $activity['type'] == 'request' ? 'bg-secondary/20' : 'bg-accent/20'; ?>">
                                    <i class="fas <?php echo $activity['type'] == 'request' ? 'fa-file-alt' : 'fa-exclamation-triangle'; ?> text-primary"></i>
                                </div>
                                <div class="flex-1">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="font-medium text-sm text-primary-dark">
                                                <?php echo htmlspecialchars($activity['first_name'] . ' ' . $activity['last_name']); ?>
                                            </p>
                                            <p class="text-xs text-gray-600">
                                                <?php echo htmlspecialchars($activity['item']); ?>
                                            </p>
                                        </div>
                                        <span class="badge <?php
                                                            echo $activity['status'] == 'pending' ? 'badge-pending' : ($activity['status'] == 'approved' || $activity['status'] == 'resolved' ? 'badge-approved' : ($activity['status'] == 'investigating' ? 'badge-investigating' : 'bg-gray-100'));
                                                            ?>">
                                            <?php echo ucfirst($activity['status']); ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1">
                                        <i class="far fa-clock mr-1"></i>
                                        <?php echo date('M d, Y h:i A', strtotime($activity['activity_date'])); ?>
                                    </p>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-4">No recent activity</p>
                <?php endif; ?>
            </div>

            <!-- Announcements Section -->
            <div class="content-card">
                <div class="section-header mb-4">
                    <span class="indicator"></span>
                    <h2 class="text-lg font-bold text-primary-dark flex items-center">
                        <i class="fas fa-bullhorn text-primary mr-2"></i>
                        Latest Announcements
                    </h2>
                    <a href="announcements.php" class="ml-auto text-primary hover:text-primary-dark text-sm font-medium">View All</a>
                </div>

                <?php if ($announcements && $announcements->num_rows > 0): ?>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <?php while ($row = $announcements->fetch_assoc()): ?>
                            <div class="border-l-4 border-primary pl-4 py-2 hover:bg-secondary/10 rounded-r-lg transition">
                                <h3 class="font-semibold text-primary-dark"><?php echo htmlspecialchars($row['title']); ?></h3>
                                <p class="text-sm text-gray-600"><?php echo substr(htmlspecialchars($row['content']), 0, 100); ?>...</p>
                                <p class="text-xs text-gray-400 mt-1">
                                    <i class="far fa-calendar mr-1"></i> <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                                </p>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500 text-center py-4">No announcements yet</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-white border-t mt-10 py-6">
            <div class="max-w-7xl mx-auto px-4 text-center">
                <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Barangay San Roque - Staff Portal</p>
            </div>
        </footer>

        <script>
            // Prepare data for charts
            const requestsMonths = <?php
                                    $months = [];
                                    if ($monthly_requests) {
                                        while ($row = $monthly_requests->fetch_assoc()) {
                                            $months[] = $row['month'];
                                        }
                                        $monthly_requests->data_seek(0);
                                    }
                                    echo json_encode($months);
                                    ?>;

            const requestsData = <?php
                                    $values = [];
                                    if ($monthly_requests) {
                                        while ($row = $monthly_requests->fetch_assoc()) {
                                            $values[] = $row['total'];
                                        }
                                    }
                                    echo json_encode($values);
                                    ?>;

            const incidentsMonths = <?php
                                    $months = [];
                                    if ($monthly_incidents) {
                                        while ($row = $monthly_incidents->fetch_assoc()) {
                                            $months[] = $row['month'];
                                        }
                                        $monthly_incidents->data_seek(0);
                                    }
                                    echo json_encode($months);
                                    ?>;

            const incidentsData = <?php
                                    $values = [];
                                    if ($monthly_incidents) {
                                        while ($row = $monthly_incidents->fetch_assoc()) {
                                            $values[] = $row['total'];
                                        }
                                    }
                                    echo json_encode($values);
                                    ?>;

            // Requests Chart
            const ctx1 = document.getElementById('requestsChart').getContext('2d');
            new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: requestsMonths,
                    datasets: [{
                        label: 'Number of Requests',
                        data: requestsData,
                        borderColor: '#46953D',
                        backgroundColor: 'rgba(70, 149, 61, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // Incidents Chart
            const ctx2 = document.getElementById('incidentsChart').getContext('2d');
            new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: incidentsMonths,
                    datasets: [{
                        label: 'Number of Incidents',
                        data: incidentsData,
                        backgroundColor: '#82D1C5',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });
        </script>
</body>

</html>