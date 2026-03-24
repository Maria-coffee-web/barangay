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

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get staff details for welcome message
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Get filter from URL
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT ir.*, u.first_name, u.last_name, u.email, u.phone 
          FROM incident_reports ir
          JOIN users u ON ir.complainant_id = u.id
          WHERE 1=1";

if (!empty($status_filter)) {
    $query .= " AND ir.status = '$status_filter'";
}

if (!empty($search)) {
    $query .= " AND (u.first_name LIKE '%$search%' 
                    OR u.last_name LIKE '%$search%' 
                    OR ir.incident_type LIKE '%$search%' 
                    OR ir.location LIKE '%$search%')";
}

$query .= " ORDER BY 
            CASE ir.status
                WHEN 'pending' THEN 1
                WHEN 'investigating' THEN 2
                WHEN 'resolved' THEN 3
                WHEN 'dismissed' THEN 4
            END,
            ir.created_at DESC";

$incidents = $conn->query($query);

// Get counts for stats
$pending_count = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'pending'")->fetch_assoc();
$investigating_count = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'investigating'")->fetch_assoc();
$resolved_count = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'resolved'")->fetch_assoc();
$dismissed_count = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE status = 'dismissed'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Reports - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }

        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --gray-soft: #E2E8F0;
        }

        body {
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            min-height: 100vh;
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-bottom: 4px solid var(--primary);
            transition: all 0.3s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
        }

        .content-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
        }

        .filter-input, .filter-select {
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.3s;
            width: 100%;
        }
        .filter-input:focus, .filter-select:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }

        .filter-btn {
            background: var(--primary);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            transition: all 0.3s;
        }
        .filter-btn:hover {
            background: var(--primary-dark);
        }

        .incident-row {
            border-bottom: 1px solid var(--gray-soft);
            transition: all 0.3s;
        }
        .incident-row:hover {
            background-color: rgba(181, 217, 132, 0.1);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-investigating { background: #DBEAFE; color: #1E40AF; }
        .status-resolved { background: #D1FAE5; color: #065F46; }
        .status-dismissed { background: #FEE2E2; color: #991B1B; }

        .btn-outline {
            background: transparent;
            color: var(--primary-dark);
            border: 2px solid var(--primary);
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            transition: all 0.3s;
        }
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
    </style>
</head>
<body>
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

        <!-- Header -->
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-primary-dark">📋 Incident Reports</h1>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="stats-card">
                <p class="text-sm text-gray-500">Pending</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $pending_count['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Investigating</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $investigating_count['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Resolved</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $resolved_count['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Dismissed</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $dismissed_count['total'] ?></p>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="bg-white rounded-xl p-6 mb-8 border border-gray-200">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[250px]">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                           placeholder="Search by name, incident type, location..." 
                           class="filter-input">
                </div>
                <div class="w-64">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Status</label>
                    <select name="status" class="filter-select">
                        <option value="">All</option>
                        <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="investigating" <?= $status_filter == 'investigating' ? 'selected' : '' ?>>Investigating</option>
                        <option value="resolved" <?= $status_filter == 'resolved' ? 'selected' : '' ?>>Resolved</option>
                        <option value="dismissed" <?= $status_filter == 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                    </select>
                </div>
                <button type="submit" class="filter-btn">Apply Filter</button>
                <a href="incidents.php" class="text-gray-500 hover:text-primary-dark transition font-medium">Clear</a>
            </form>
        </div>

        <!-- Incidents Table -->
        <div class="content-card overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-gray-600 border-b border-gray-200">
                        <th class="pb-3">Reporter</th>
                        <th class="pb-3">Incident Type</th>
                        <th class="pb-3">Location</th>
                        <th class="pb-3">Date/Time</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($incidents && $incidents->num_rows > 0): ?>
                        <?php while ($row = $incidents->fetch_assoc()): ?>
                            <tr class="incident-row">
                                <td class="py-3">
                                    <p class="font-medium"><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></p>
                                    <p class="text-sm text-gray-500"><?= htmlspecialchars($row['email']) ?></p>
                                </td>
                                <td class="py-3"><?= htmlspecialchars($row['incident_type']) ?></td>
                                <td class="py-3"><?= htmlspecialchars($row['location']) ?></td>
                                <td class="py-3">
                                    <?= date('M d, Y', strtotime($row['created_at'])) ?><br>
                                    <span class="text-sm text-gray-500"><?= date('h:i A', strtotime($row['created_at'])) ?></span>
                                </td>
                                <td class="py-3">
                                    <span class="status-badge status-<?= $row['status'] ?>">
                                        <?= ucfirst($row['status']) ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <a href="view_incident.php?id=<?= $row['id'] ?>" class="text-primary hover:text-primary-dark font-medium">
                                        View <i class="fas fa-arrow-right ml-1"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-gray-500 py-8">No incident reports found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>