<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: ../public/login.php');
    exit;
}

// DEBUG - ALISIN LATER
echo "Session user_id: " . ($_SESSION['user_id'] ?? 'NOT SET') . "<br>";
echo "Session user_role: " . ($_SESSION['user_role'] ?? 'NOT SET') . "<br>";
echo "Current script: " . __FILE__ . "<br>";
exit;

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get statistics
$total_residents = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident'")->fetch_assoc();
$total_staff = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'staff'")->fetch_assoc();

// Check kung aling table ang meron (certificate_requests or appointments)
$table_check = $conn->query("SHOW TABLES LIKE 'certificate_requests'");
if ($table_check && $table_check->num_rows > 0) {
    $total_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests")->fetch_assoc();
    $pending_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE appointment_status = 'pending'")->fetch_assoc();
} else {
    $total_requests = ['total' => 0];
    $pending_requests = ['total' => 0];
}

$pending_incidents = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'pending'")->fetch_assoc();

// Get recent residents
$recent_residents = $conn->query("SELECT u.*, rp.address FROM users u 
                                   LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
                                   WHERE u.role = 'resident' 
                                   ORDER BY u.created_at DESC LIMIT 5");

// Get recent staff
$recent_staff = $conn->query("SELECT u.* FROM users u 
                               WHERE u.role = 'staff' 
                               ORDER BY u.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.5, user-scalable=yes">
    <title>Admin Dashboard - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        /* Dark theme colors - matching login.php */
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

        .bg-dark {
            background-color: var(--bg-dark);
        }

        .bg-card {
            background-color: var(--bg-card);
        }

        .bg-sidebar {
            background-color: var(--bg-sidebar);
        }

        .bg-input {
            background-color: var(--bg-input);
        }

        .border-dark {
            border-color: var(--border-dark);
        }

        .text-light {
            color: var(--text-light);
        }

        .text-muted {
            color: var(--text-muted);
        }

        .bg-accent {
            background-color: var(--accent);
        }

        .bg-accent-light {
            background-color: var(--accent-light);
        }

        .text-accent {
            color: var(--accent);
        }

        .border-accent {
            border-color: var(--accent);
        }

        .hover\:bg-accent-dark:hover {
            background-color: var(--accent-dark);
        }

        body {
            background: var(--bg-dark);
        }

        /* Ensure full height and proper scrolling */
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        /* Main container */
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
            flex-shrink: 0;
            border-right: 1px solid var(--border-dark);
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .sidebar.expanded {
            width: 280px;
        }

        .sidebar.collapsed {
            width: 80px;
        }

        .sidebar.collapsed .menu-text,
        .sidebar.collapsed .brand-text,
        .sidebar.collapsed .user-info {
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s;
        }

        /* Hide scrollbar for cleaner look but keep functionality */
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: var(--border-dark);
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: var(--accent);
            border-radius: 4px;
        }

        /* Toggle button */
        .sidebar-toggle {
            position: absolute;
            top: 20px;
            right: -16px;
            width: 32px;
            height: 32px;
            background: var(--accent);
            border: 2px solid var(--border-dark);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 100;
            transition: all 0.3s;
            color: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
        }

        .sidebar-toggle:hover {
            background: var(--accent-light);
            transform: scale(1.1);
        }

        .sidebar.collapsed .sidebar-toggle i {
            transform: rotate(180deg);
        }

        /* Main content */
        .main-content {
            flex: 1;
            background: var(--bg-dark);
            overflow-y: auto;
            overflow-x: auto;
            padding: 24px;
            transition: all 0.3s;
        }

        /* Content wrapper */
        .content-wrapper {
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

        /* Stats grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Stats card */
        .stat-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--border-dark);
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
        }

        /* Two column grid for recent items */
        .recent-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 30px;
        }

        /* Three column grid for quick actions */
        .actions-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        /* Card styles */
        .card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--border-dark);
            transition: all 0.3s;
        }

        .card:hover {
            border-color: var(--accent);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.3);
        }

        /* Action card */
        .action-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s;
            border: 1px solid var(--border-dark);
            text-align: center;
            color: var(--text-light);
        }

        .action-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.4);
        }

        /* Responsive breakpoints */
        @media (max-width: 1280px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 1024px) {
            .recent-grid {
                grid-template-columns: 1fr;
            }

            .actions-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .actions-grid {
                grid-template-columns: 1fr;
            }

            .main-content {
                padding: 16px;
            }

            .sidebar.expanded {
                width: 240px;
            }
        }

        @media (max-width: 640px) {
            .dashboard-container {
                flex-direction: column;
            }

            .sidebar {
                width: 100% !important;
                height: auto;
                max-height: 100vh;
            }

            .sidebar-toggle {
                display: none;
            }
        }

        /* Menu items */
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-light);
            transition: all 0.2s;
            border-radius: 8px;
            margin: 4px 8px;
        }

        .menu-item:hover {
            background: var(--bg-input);
        }

        .menu-item.active {
            background: var(--accent);
        }

        .menu-item i {
            width: 24px;
            margin-right: 12px;
            flex-shrink: 0;
        }

        /* User item in list */
        .user-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border-bottom: 1px solid var(--border-dark);
            transition: all 0.2s;
        }

        .user-item:hover {
            background: var(--bg-input);
        }

        /* Status badges */
        .badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-active {
            background: #166534;
            color: #dcfce7;
        }

        .badge-pending {
            background: #854d0e;
            color: #fef9c3;
        }

        .badge-inactive {
            background: #991b1b;
            color: #fee2e2;
        }

        /* Icon backgrounds */
        .icon-bg {
            background: var(--bg-input);
            border-radius: 50%;
            padding: 12px;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div id="sidebar" class="sidebar expanded">
            <!-- Toggle Button -->
            <div class="sidebar-toggle" onclick="toggleSidebar()">
                <i class="fas fa-chevron-left"></i>
            </div>

            <!-- Logo and user info -->
            <div class="p-6 text-center border-b border-dark">
                <div class="flex justify-center mb-4">
                    <div class="bg-card p-1 rounded-full border-2 border-accent">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-20 h-20 rounded-full object-cover">
                    </div>
                </div>
                <h2 class="brand-text text-xl font-bold text-light">Barangay San Roque</h2>
                <p class="brand-text text-sm text-muted mb-4">Admin Panel</p>
                <div class="user-info bg-input rounded-lg p-3">
                    <p class="text-sm text-muted">Welcome,</p>
                    <p class="font-bold text-light truncate"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                    <p class="text-xs text-muted">Administrator</p>
                </div>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 py-4">
                <!-- Dashboard -->
                <a href="dashboard.php" class="menu-item active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span class="menu-text">Dashboard</span>
                </a>

                <!-- Residents -->
                <a href="residents/index.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span class="menu-text">Residents</span>
                </a>

                <!-- Staff -->
                <a href="staff/index.php" class="menu-item">
                    <i class="fas fa-user-tie"></i>
                    <span class="menu-text">Staff</span>
                </a>

                <!-- Calendar -->
                <a href="calendar.php" class="menu-item">
                    <i class="fas fa-calendar-alt"></i>
                    <span class="menu-text">Calendar</span>
                </a>

                <!-- Appointments -->
                <a href="appointments.php" class="menu-item">
                    <i class="fas fa-calendar-check"></i>
                    <span class="menu-text">Appointments</span>
                </a>

                <!-- Incidents -->
                <a href="incidents.php" class="menu-item">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span class="menu-text">Incidents</span>
                </a>

                <!-- Announcements -->
                <a href="announcements.php" class="menu-item">
                    <i class="fas fa-bullhorn"></i>
                    <span class="menu-text">Announcements</span>
                </a>

                <!-- REPORTS SECTION - ITO ANG BINALIK KO! -->
                <div class="border-t border-dark my-2"></div>
                <p class="text-xs uppercase tracking-wider text-muted px-4 py-1">REPORTS</p>

                <a href="reports.php" class="menu-item">
                    <i class="fas fa-chart-pie"></i>
                    <span class="menu-text">Reports Dashboard</span>
                </a>

                <a href="demographics.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    <span class="menu-text">Demographics</span>
                </a>

                <a href="incident_reports.php" class="menu-item">
                    <i class="fas fa-chart-line"></i>
                    <span class="menu-text">Incident Reports</span>
                </a>

                <!-- Profile -->
                <div class="border-t border-dark my-2"></div>
                <a href="profile.php" class="menu-item">
                    <i class="fas fa-user-circle"></i>
                    <span class="menu-text">Profile</span>
                </a>
            </nav>

            <!-- Logout -->
            <div class="p-4 border-t border-dark">
                <a href="../public/logout.php" class="menu-item hover:bg-red-600/20">
                    <i class="fas fa-sign-out-alt"></i>
                    <span class="menu-text">Logout</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-wrapper">
                <!-- Page Header -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-light">Dashboard</h1>
                    <p class="text-muted mt-2">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>! Here's what's happening in your barangay.</p>
                </div>

                <!-- Statistics Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="icon-bg mr-4">
                                <i class="fas fa-users text-accent text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Total Residents</p>
                                <p class="text-2xl font-bold text-light"><?php echo $total_residents['total']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="icon-bg mr-4">
                                <i class="fas fa-user-tie text-accent text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Total Staff</p>
                                <p class="text-2xl font-bold text-light"><?php echo $total_staff['total']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="icon-bg mr-4">
                                <i class="fas fa-clock text-accent text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Pending Requests</p>
                                <p class="text-2xl font-bold text-light"><?php echo $pending_requests['total']; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="icon-bg mr-4">
                                <i class="fas fa-exclamation-triangle text-accent text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Pending Incidents</p>
                                <p class="text-2xl font-bold text-light"><?php echo $pending_incidents['total']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Residents and Staff -->
                <div class="recent-grid">
                    <!-- Recent Residents Card -->
                    <div class="card">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-lg font-bold text-light flex items-center">
                                <i class="fas fa-users text-accent mr-2"></i>
                                Recent Residents
                            </h2>
                            <a href="residents/index.php" class="text-sm text-accent hover:text-accent-light font-medium">
                                View All <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>

                        <?php if ($recent_residents && $recent_residents->num_rows > 0): ?>
                            <div class="space-y-2">
                                <?php while ($row = $recent_residents->fetch_assoc()): ?>
                                    <div class="user-item">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-medium text-light truncate">
                                                <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>
                                            </p>
                                            <p class="text-sm text-muted truncate">
                                                <?php echo htmlspecialchars($row['email']); ?>
                                            </p>
                                        </div>
                                        <span class="badge <?php 
                                            echo $activity['status'] == 'pending' ? 'badge-pending' : 
                                                ($activity['status'] == 'approved' || $activity['status'] == 'resolved' ? 'badge-approved' : 
                                                ($activity['status'] == 'investigating' ? 'badge-investigating' : 'bg-gray-100')); 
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

            <!-- Pending Items -->
            <div class="content-card">
                <div class="section-header mb-4">
                    <span class="indicator"></span>
                    <h2 class="text-lg font-bold text-primary-dark flex items-center">
                        <i class="fas fa-hourglass-half text-primary mr-2"></i>
                        Pending Items
                    </h2>
                </div>

                <div class="space-y-4">
                    <!-- Pending Requests -->
                    <div>
                        <h3 class="text-sm font-semibold text-primary-dark mb-2 flex items-center">
                            <i class="fas fa-file-alt text-primary mr-2"></i>
                            Certificate Requests
                        </h3>
                        <?php if ($recent_requests && $recent_requests->num_rows > 0): ?>
                            <div class="space-y-2">
                                <?php while ($row = $recent_requests->fetch_assoc()): ?>
                                    <div class="flex justify-between items-center text-sm">
                                        <div>
                                            <span class="font-medium"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></span>
                                            <span class="text-gray-500 text-xs ml-2"><?php echo htmlspecialchars($row['appointment_type']); ?></span>
                                        </div>
                                        <a href="view_request.php?id=<?php echo $row['id']; ?>" class="text-primary hover:text-primary-dark text-xs font-medium">
                                            View
                                        </a>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-500">No pending requests</p>
                        <?php endif; ?>
                    </div>

                    <!-- Pending Incidents -->
                    <div>
                        <h3 class="text-sm font-semibold text-primary-dark mb-2 flex items-center">
                            <i class="fas fa-exclamation-triangle text-primary mr-2"></i>
                            Incident Reports
                        </h3>
                        <?php if ($recent_incidents && $recent_incidents->num_rows > 0): ?>
                            <div class="space-y-2">
                                <?php while ($row = $recent_incidents->fetch_assoc()): ?>
                                    <div class="flex justify-between items-center text-sm">
                                        <div>
                                            <span class="font-medium"><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></span>
                                            <span class="text-gray-500 text-xs ml-2"><?php echo htmlspecialchars($row['incident_type']); ?></span>
                                        </div>
                                        <a href="view_incident.php?id=<?php echo $row['id']; ?>" class="text-primary hover:text-primary-dark text-xs font-medium">
                                            View
                                        </a>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-gray-500">No pending incidents</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mt-4 flex justify-end gap-2">
                    <a href="requests.php" class="btn-outline text-xs py-1 px-3">All Requests</a>
                    <a href="blotter.php" class="btn-outline text-xs py-1 px-3">All Incidents</a>
                </div>
            </div>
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

    <script>
        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('expanded');
            sidebar.classList.toggle('collapsed');
        }
    </script>
</body>

</html>