<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ========== TIMEOUT CHECK ==========
if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    $idle = time() - $_SESSION['last_activity'];
    if ($idle > 120) { // 2 minutes
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->query("UPDATE users SET last_login = NOW() WHERE id = " . $_SESSION['user_id']);
        $conn->close();
        session_destroy();
        header('Location: /barangay_san_roque/public/login.php?timeout=1');
        exit;
    }
}
$_SESSION['last_activity'] = time();

// ========== CHECK IF STAFF ==========
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: /barangay_san_roque/public/login.php');
    exit;
}

// ========== YOUR EXISTING CODE CONTINUES ==========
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

// Gender Demographics
$male_result = $conn->query("SELECT COUNT(*) as total FROM users u INNER JOIN resident_profiles rp ON u.id = rp.user_id WHERE u.role = 'resident' AND rp.gender = 'Male'");
$male_count = $male_result->fetch_assoc()['total'] ?? 0;

$female_result = $conn->query("SELECT COUNT(*) as total FROM users u INNER JOIN resident_profiles rp ON u.id = rp.user_id WHERE u.role = 'resident' AND rp.gender = 'Female'");
$female_count = $female_result->fetch_assoc()['total'] ?? 0;

$total_residents_count = $total_residents['total'] ?? 1;

// Age group demographics (Senior = 60+, Teenager = 13-19, Male/Female adults)
$senior_count = 0;
$teenager_count = 0;
$table_check = $conn->query("SHOW TABLES LIKE 'resident_profiles'");
if ($table_check && $table_check->num_rows > 0) {
    $col_check = $conn->query("SHOW COLUMNS FROM resident_profiles LIKE 'birthdate'");
    if ($col_check && $col_check->num_rows > 0) {
        $senior_result = $conn->query("SELECT COUNT(*) as total FROM resident_profiles WHERE TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= 60");
        $senior_count = $senior_result->fetch_assoc()['total'] ?? 0;
        $teen_result = $conn->query("SELECT COUNT(*) as total FROM resident_profiles WHERE TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN 13 AND 19");
        $teenager_count = $teen_result->fetch_assoc()['total'] ?? 0;
    }
}

// Service Statistics
$total_requests_all = $conn->query("SELECT COUNT(*) as total FROM certificate_requests")->fetch_assoc()['total'] ?? 0;
$approved_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status = 'approved'")->fetch_assoc()['total'] ?? 0;
$pending_requests_count = $pending_requests['total'] ?? 0;

// Service-specific counts
$vaccinated_count = 0;
$medicine_received = 0;
$relief_goods = 0;
$cash_assistance = 0;
$local_employment = 0;
$first_time_jobseeker = 0;

$table_check = $conn->query("SHOW TABLES LIKE 'resident_profiles'");
if ($table_check && $table_check->num_rows > 0) {
    $col_check = $conn->query("SHOW COLUMNS FROM resident_profiles LIKE 'vaccination_status'");
    if ($col_check && $col_check->num_rows > 0) {
        $vaccinated_count = $conn->query("SELECT COUNT(DISTINCT user_id) as total FROM resident_profiles WHERE vaccination_status = 1")->fetch_assoc()['total'] ?? 0;
    }
}
$table_check = $conn->query("SHOW TABLES LIKE 'medicine_distribution'");
if ($table_check && $table_check->num_rows > 0) {
    $medicine_received = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM medicine_distribution")->fetch_assoc()['total'] ?? 0;
}
$table_check = $conn->query("SHOW TABLES LIKE 'relief_distribution'");
if ($table_check && $table_check->num_rows > 0) {
    $relief_goods = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM relief_distribution")->fetch_assoc()['total'] ?? 0;
}
$table_check = $conn->query("SHOW TABLES LIKE 'cash_assistance'");
if ($table_check && $table_check->num_rows > 0) {
    $cash_assistance = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM cash_assistance")->fetch_assoc()['total'] ?? 0;
}

// Certificate request types breakdown
$cert_types_result = $conn->query("SELECT appointment_type, COUNT(*) as total FROM certificate_requests GROUP BY appointment_type ORDER BY total DESC LIMIT 6");
$cert_types = [];
while ($row = $cert_types_result->fetch_assoc()) {
    $cert_types[] = $row;
}

// Monthly Reports (Blotter vs Incidents)
$total_blotter = $conn->query("SELECT COUNT(*) as total FROM blotter_reports")->fetch_assoc()['total'] ?? 0;
$total_incidents = $conn->query("SELECT COUNT(*) as total FROM incident_reports")->fetch_assoc()['total'] ?? 0;
$resolved_incidents = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'resolved'")->fetch_assoc()['total'] ?? 0;
$pending_incidents_count = $pending_incidents['total'] ?? 0;

// Monthly trends - last 6 months
$monthly_requests_data = [];
$monthly_incidents_data = [];
$monthly_labels = [];

for ($i = 5; $i >= 0; $i--) {
    $month_label = date('M', strtotime("-$i months"));
    $month_year = date('Y-m', strtotime("-$i months"));
    $monthly_labels[] = $month_label;

    $req = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month_year'");
    $monthly_requests_data[] = $req->fetch_assoc()['total'] ?? 0;

    $inc = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month_year'");
    $monthly_incidents_data[] = $inc->fetch_assoc()['total'] ?? 0;
}

// Monthly Registration (by week of current month)
$weekly_reg = [];
$weekly_labels = ['1st Week', '2nd Week', '3rd Week', '4th Week'];
for ($w = 1; $w <= 4; $w++) {
    $start_day = ($w - 1) * 7 + 1;
    $end_day = $w * 7;
    $month = date('m');
    $year = date('Y');
    $reg = $conn->query("SELECT COUNT(*) as total FROM users WHERE role='resident' AND MONTH(created_at)=$month AND YEAR(created_at)=$year AND DAY(created_at) BETWEEN $start_day AND $end_day");
    $weekly_reg[] = $reg->fetch_assoc()['total'] ?? 0;
}

// Weekly successful requests/reports
$weekly_success = [];
for ($w = 1; $w <= 4; $w++) {
    $start_day = ($w - 1) * 7 + 1;
    $end_day = $w * 7;
    $month = date('m');
    $year = date('Y');
    $suc = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status IN ('approved','released') AND MONTH(created_at)=$month AND YEAR(created_at)=$year AND DAY(created_at) BETWEEN $start_day AND $end_day");
    $weekly_success[] = $suc->fetch_assoc()['total'] ?? 0;
}

// Recent activities
$recent_activities = $conn->query("
    (SELECT 'request' as type, cr.id, u.first_name, u.last_name, cr.appointment_type as item, cr.status, cr.created_at as activity_date
     FROM certificate_requests cr JOIN users u ON cr.user_id = u.id ORDER BY cr.created_at DESC LIMIT 5)
    UNION ALL
    (SELECT 'incident' as type, ir.id, u.first_name, u.last_name, ir.incident_type as item, ir.status, ir.created_at as activity_date
     FROM incident_reports ir JOIN users u ON ir.complainant_id = u.id ORDER BY ir.created_at DESC LIMIT 5)
    ORDER BY activity_date DESC LIMIT 8
");

$announcements = $conn->query("SELECT * FROM announcements WHERE is_published = 1 AND target_audience IN ('all', 'staff') ORDER BY created_at DESC LIMIT 3");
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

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

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
        }

        html,
        body {
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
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

        .chart-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            transition: all 0.3s ease;
        }

        .chart-card:hover {
            box-shadow: 0 10px 20px -5px rgba(20, 68, 37, 0.12);
        }

        .chart-card h3 {
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }

        .chart-container {
            position: relative;
            width: 100%;
        }

        .chart-container-sm {
            height: 200px;
        }

        .chart-container-md {
            height: 220px;
        }

        .chart-container-pie {
            height: 200px;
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

        .realtime-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #22c55e;
            margin-right: 6px;
            animation: pulse-dot 2s infinite;
        }

        @keyframes pulse-dot {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: 0.5;
                transform: scale(0.8);
            }
        }

        .last-updated {
            font-size: 0.7rem;
            color: #94a3b8;
        }

        .demographic-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            transition: all 0.3s ease;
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

        .section-divider {
            border: none;
            border-top: 1px solid var(--gray-soft);
            margin: 2rem 0;
        }

        @media (max-width: 768px) {

            .chart-container-sm,
            .chart-container-md,
            .chart-container-pie {
                height: 180px;
            }
        }
    </style>
</head>


<body class="bg-gray-50">
    <!-- Navigation -->
    <!-- Navigation -->
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">

                <!-- LOGO - may MR-AUTO para pakanan -->
                <div class="flex items-center space-x-2 lg:space-x-3 mr-auto">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                </div>

                <?php
                $current_page = basename($_SERVER['PHP_SELF']);
                ?>

                <!-- Desktop Menu - CENTERED -->
                <div class="hidden md:flex items-center justify-center flex-1 space-x-1 lg:space-x-2 xl:space-x-3">
                    <a href="dashboard.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Dashboard
                    </a>
                    <a href="announcements.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Announcements
                    </a>
                    <a href="residents.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                <?php echo ($current_page == 'residents.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Residents
                    </a>
                    <a href="profile.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Profile
                    </a>
                </div>

                <!-- LOGOUT BUTTON - may ML-AUTO para pakaliwa -->
                <div class="flex items-center space-x-4 ml-auto">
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
                    <p class="text-white/70 text-sm mt-1"><span class="realtime-dot"></span>Live data — auto-refreshes every 30 seconds</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-chart-line text-4xl"></i>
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

            <a href="incidents.php" class="action-card">
                <div class="bg-accent/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-exclamation-circle text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">Manage Incidents</h3>
                <p class="text-xs text-gray-600 mb-2"><?php echo $pending_incidents_count; ?> pending</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>

            <a href="blotter.php" class="action-card">
                <div class="bg-accent/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-users text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">Manage Blotter</h3>
                <p class="text-xs text-gray-600 mb-2"><?php echo $total_residents['total']; ?> total</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>

            <a href="service_utilization.php" class="action-card">
                <div class="bg-accent/20 rounded-full w-12 h-12 flex items-center justify-center mb-3">
                    <i class="fas fa-users text-primary text-xl"></i>
                </div>
                <h3 class="font-bold text-primary-dark mb-1">Service Utilization</h3>
                <p class="text-xs text-gray-600 mb-2"><?php echo $total_residents['total']; ?> total</p>
                <span class="text-primary text-sm font-medium flex items-center group">
                    Go <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                </span>
            </a>
        </div>



        <!-- ========== ANALYTICS SECTION ========== -->
        <div class="section-header">
            <span class="indicator"></span>
            <h2 class="text-xl font-bold text-green-900">📊 Analytics &amp; Reports</h2>
            <span class="ml-auto last-updated"><span class="realtime-dot"></span>Last updated: <span id="last-updated-time">--:--</span></span>
        </div>

        <!-- Row 1: Pie Charts -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">

            <!-- Monthly Reports (Blotter vs Incidents) -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie text-green-600 mr-2"></i>Monthly Reports</h3>
                <div class="chart-container chart-container-pie">
                    <canvas id="monthlyReportsChart"></canvas>
                </div>
            </div>

            <!-- Monthly Requests by Type -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie text-green-600 mr-2"></i>Monthly Requests</h3>
                <div class="chart-container chart-container-pie">
                    <canvas id="requestTypesChart"></canvas>
                </div>
            </div>

            <!-- Service Utilization Pie -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-pie text-green-600 mr-2"></i>Service Utilization</h3>
                <div class="chart-container chart-container-pie">
                    <canvas id="serviceUtilChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Row 2: Bar Charts -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">

            <!-- Total Residents by Category -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-bar text-green-600 mr-2"></i>Total Residents</h3>
                <div class="chart-container chart-container-md">
                    <canvas id="residentsChart"></canvas>
                </div>
            </div>

            <!-- Monthly Registration -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-bar text-green-600 mr-2"></i>Monthly Registration</h3>
                <div class="chart-container chart-container-md">
                    <canvas id="monthlyRegChart"></canvas>
                </div>
            </div>

            <!-- Successful Requests and Reports -->
            <div class="chart-card">
                <h3><i class="fas fa-chart-bar text-green-600 mr-2"></i>Successful Requests &amp; Reports</h3>
                <div class="chart-container chart-container-md">
                    <canvas id="successChart"></canvas>
                </div>
            </div>
        </div>
    </div>

        <footer class="nav-gradient text-white py-6">
        <div class="text-center">
            <p class="text-white/80 text-sm">© <?php echo date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>




</body>

</html>

<script>
    // ===== CHART COLOR PALETTE (matching green theme) =====
    const PIE_COLORS = [
        '#144425', '#46953D', '#B5D984', '#82D1C5',
        '#6EAF64', '#A8D8A0', '#4DB6AC', '#80CBC4'
    ];
    const BAR_GREEN = '#46953D';
    const BAR_TEAL = '#82D1C5';
    const BAR_LIGHT = '#B5D984';

    // ===== INITIAL DATA FROM PHP =====
    let dashData = {
        blotter: <?php echo (int)$total_blotter; ?>,
        incidents: <?php echo (int)$total_incidents; ?>,
        certTypes: <?php echo json_encode(array_column($cert_types, 'total')); ?>,
        certLabels: <?php echo json_encode(array_column($cert_types, 'appointment_type')); ?>,
        vaccinated: <?php echo (int)$vaccinated_count; ?>,
        medicine: <?php echo (int)$medicine_received; ?>,
        relief: <?php echo (int)$relief_goods; ?>,
        cash: <?php echo (int)$cash_assistance; ?>,
        senior: <?php echo (int)$senior_count; ?>,
        teenager: <?php echo (int)$teenager_count; ?>,
        male: <?php echo (int)$male_count; ?>,
        female: <?php echo (int)$female_count; ?>,
        weeklyReg: <?php echo json_encode($weekly_reg); ?>,
        weeklySuccess: <?php echo json_encode($weekly_success); ?>,
        monthlyReqLabels: <?php echo json_encode($monthly_labels); ?>,
        monthlyReqData: <?php echo json_encode($monthly_requests_data); ?>,
        monthlyIncData: <?php echo json_encode($monthly_incidents_data); ?>,
        totalResidents: <?php echo (int)$total_residents['total']; ?>,
        totalRequests: <?php echo (int)$total_requests_all; ?>,
        approved: <?php echo (int)$approved_requests; ?>,
        pendingReq: <?php echo (int)$pending_requests_count; ?>,
        resolved: <?php echo (int)$resolved_incidents; ?>,
        pendingInc: <?php echo (int)$pending_incidents_count; ?>,
        totalAssistance: <?php echo (int)($medicine_received + $relief_goods + $cash_assistance); ?>
    };

    const weeklyLabels = ['1st Week', '2nd Week', '3rd Week', '4th Week'];

    // ===== CHART DEFAULTS =====
    Chart.defaults.font.family = 'Inter, sans-serif';
    Chart.defaults.font.size = 11;
    Chart.defaults.plugins.legend.labels.boxWidth = 12;
    Chart.defaults.plugins.legend.labels.padding = 8;

    // ===== 1. Monthly Reports Pie =====
    const monthlyReportsChart = new Chart(document.getElementById('monthlyReportsChart'), {
        type: 'pie',
        data: {
            labels: ['Blotter', 'Incidents'],
            datasets: [{
                data: [dashData.blotter, dashData.incidents],
                backgroundColor: [PIE_COLORS[0], PIE_COLORS[2]],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // ===== 2. Request Types Pie =====
    const requestTypesChart = new Chart(document.getElementById('requestTypesChart'), {
        type: 'pie',
        data: {
            labels: dashData.certLabels.length ? dashData.certLabels : ['No Data'],
            datasets: [{
                data: dashData.certTypes.length ? dashData.certTypes : [1],
                backgroundColor: PIE_COLORS,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // ===== 3. Service Utilization Pie =====
    const serviceUtilChart = new Chart(document.getElementById('serviceUtilChart'), {
        type: 'pie',
        data: {
            labels: ['Vaccinated', 'Medicine', 'Relief Goods', 'Cash Assistance'],
            datasets: [{
                data: [dashData.vaccinated, dashData.medicine, dashData.relief, dashData.cash],
                backgroundColor: [PIE_COLORS[0], PIE_COLORS[1], PIE_COLORS[2], PIE_COLORS[3]],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // ===== 4. Total Residents Bar =====
    const residentsChart = new Chart(document.getElementById('residentsChart'), {
        type: 'bar',
        data: {
            labels: ['Senior', 'Teenager', 'Male', 'Female'],
            datasets: [{
                label: 'Count',
                data: [dashData.senior, dashData.teenager, dashData.male, dashData.female],
                backgroundColor: [PIE_COLORS[0], '#9B59B6', '#E67E22', '#E74C3C'],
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

    // ===== 5. Monthly Registration Bar =====
    const monthlyRegChart = new Chart(document.getElementById('monthlyRegChart'), {
        type: 'bar',
        data: {
            labels: weeklyLabels,
            datasets: [{
                label: 'New Registrations',
                data: dashData.weeklyReg,
                backgroundColor: BAR_GREEN,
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

    // ===== 6. Successful Requests Bar =====
    const successChart = new Chart(document.getElementById('successChart'), {
        type: 'bar',
        data: {
            labels: weeklyLabels,
            datasets: [{
                label: 'Successful',
                data: dashData.weeklySuccess,
                backgroundColor: BAR_TEAL,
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

    // ===== 7. Monthly Requests Line =====
    const requestsChart = new Chart(document.getElementById('requestsChart'), {
        type: 'line',
        data: {
            labels: dashData.monthlyReqLabels,
            datasets: [{
                label: 'Requests',
                data: dashData.monthlyReqData,
                borderColor: BAR_GREEN,
                backgroundColor: 'rgba(70,149,61,0.12)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: BAR_GREEN,
                pointRadius: 4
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

    // ===== 8. Monthly Incidents Line =====
    const incidentsChart = new Chart(document.getElementById('incidentsChart'), {
        type: 'line',
        data: {
            labels: dashData.monthlyReqLabels,
            datasets: [{
                label: 'Incidents',
                data: dashData.monthlyIncData,
                borderColor: BAR_TEAL,
                backgroundColor: 'rgba(130,209,197,0.15)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: BAR_TEAL,
                pointRadius: 4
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

    // ===== REAL-TIME AUTO REFRESH =====
    function updateTimestamp() {
        const now = new Date();
        document.getElementById('last-updated-time').textContent = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit'
        });
    }

    function updateChartData(chart, newData) {
        chart.data.datasets[0].data = newData;
        chart.update('none');
    }

    function fetchDashboardData() {
        fetch('dashboard_ajax.php?action=stats', {
                cache: 'no-cache'
            })
            .then(r => r.json())
            .then(data => {
                if (!data) return;

                // Update stat cards
                if (data.totalResidents !== undefined) {
                    document.getElementById('stat-residents').textContent = data.totalResidents;
                    document.getElementById('sum-residents').textContent = data.totalResidents;
                }
                if (data.totalRequests !== undefined) document.getElementById('stat-requests').textContent = data.totalRequests;
                if (data.approved !== undefined) document.getElementById('stat-approved').textContent = data.approved + ' Approved';
                if (data.pendingReq !== undefined) {
                    document.getElementById('stat-pending-req').textContent = data.pendingReq + ' Pending';
                    document.getElementById('sum-requests').textContent = data.pendingReq;
                }
                if (data.totalIncidents !== undefined) document.getElementById('stat-incidents').textContent = data.totalIncidents;
                if (data.resolved !== undefined) document.getElementById('stat-resolved').textContent = data.resolved + ' Resolved';
                if (data.pendingInc !== undefined) {
                    document.getElementById('stat-pending-inc').textContent = data.pendingInc + ' Pending';
                    document.getElementById('sum-incidents').textContent = data.pendingInc;
                }
                if (data.totalAssistance !== undefined) {
                    document.getElementById('stat-assistance').textContent = data.totalAssistance;
                    document.getElementById('sum-assistance').textContent = data.totalAssistance;
                }

                // Update gender bars
                if (data.male !== undefined && data.totalResidents > 0) {
                    document.getElementById('demo-male').textContent = data.male;
                    document.getElementById('bar-male').style.width = Math.round(data.male / data.totalResidents * 100) + '%';
                }
                if (data.female !== undefined && data.totalResidents > 0) {
                    document.getElementById('demo-female').textContent = data.female;
                    document.getElementById('bar-female').style.width = Math.round(data.female / data.totalResidents * 100) + '%';
                }

                // Update pie charts
                if (data.blotter !== undefined && data.totalIncidents !== undefined) {
                    monthlyReportsChart.data.datasets[0].data = [data.blotter, data.totalIncidents];
                    monthlyReportsChart.update('none');
                }
                if (data.vaccinated !== undefined) {
                    serviceUtilChart.data.datasets[0].data = [data.vaccinated, data.medicine, data.relief, data.cash];
                    serviceUtilChart.update('none');
                }

                // Update bar charts
                if (data.senior !== undefined) {
                    updateChartData(residentsChart, [data.senior, data.teenager, data.male, data.female]);
                }
                if (data.weeklyReg !== undefined) updateChartData(monthlyRegChart, data.weeklyReg);
                if (data.weeklySuccess !== undefined) updateChartData(successChart, data.weeklySuccess);

                // Update line charts
                if (data.monthlyReqData !== undefined) {
                    requestsChart.data.labels = data.monthlyReqLabels;
                    requestsChart.data.datasets[0].data = data.monthlyReqData;
                    requestsChart.update('none');
                    incidentsChart.data.labels = data.monthlyReqLabels;
                    incidentsChart.data.datasets[0].data = data.monthlyIncData;
                    incidentsChart.update('none');
                }
                if (data.certTypes !== undefined) {
                    requestTypesChart.data.labels = data.certLabels;
                    requestTypesChart.data.datasets[0].data = data.certTypes;
                    requestTypesChart.update('none');
                }

                updateTimestamp();
            })
            .catch(() => {
                // silently fail - server might not have dashboard_ajax.php yet
                updateTimestamp();
            });
    }

    // Init timestamp and start polling
    updateTimestamp();
    setInterval(fetchDashboardData, 30000); // refresh every 30 seconds
</script>
</body>

</html>