<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/timeout_check.php';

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

// Get staff details for name display
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Handle status filter from URL or from click on stats card
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT br.* 
          FROM blotter_reports br 
          WHERE 1=1";

if (!empty($status_filter)) {
    // Convert display status to database status
    $db_status = $status_filter;
    if ($status_filter == 'for follow up') {
        $db_status = 'for_followup';
    }
    $query .= " AND br.status = '$db_status'";
}

if (!empty($search)) {
    $query .= " AND (br.complainant_name LIKE '%$search%' 
                    OR br.respondent_name LIKE '%$search%' 
                    OR br.case_number LIKE '%$search%'
                    OR br.incident_type LIKE '%$search%'
                    OR br.location LIKE '%$search%')";
}

$query .= " ORDER BY br.created_at DESC";
$incidents = $conn->query($query);

// Get counts for stats
$pending_count = $conn->query("SELECT COUNT(*) as total FROM blotter_reports WHERE status = 'pending'")->fetch_assoc();
$for_followup_count = $conn->query("SELECT COUNT(*) as total FROM blotter_reports WHERE status = 'for_followup'")->fetch_assoc();
$investigating_count = $conn->query("SELECT COUNT(*) as total FROM blotter_reports WHERE status = 'investigating'")->fetch_assoc();
$resolved_count = $conn->query("SELECT COUNT(*) as total FROM blotter_reports WHERE status = 'resolved'")->fetch_assoc();
$dismissed_count = $conn->query("SELECT COUNT(*) as total FROM blotter_reports WHERE status = 'dismissed'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Blotter Reports - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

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
        .text-primary-dark { color: var(--primary-dark); }
        .text-primary { color: var(--primary); }

        body {
            background: var(--bg-light);
            color: var(--text-dark);
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        /* Stats Cards - CLICKABLE */
        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-bottom: 4px solid var(--primary);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: block;
            color: inherit;
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
        }

        .stats-card.active {
            background: var(--secondary);
            border-bottom-width: 6px;
        }

        .filter-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            margin-bottom: 1.5rem;
        }

        .filter-input,
        .filter-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            background-color: white;
        }

        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }

        .filter-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20' stroke='%231E293B'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 1rem center;
            background-repeat: no-repeat;
            background-size: 1.5rem;
        }

        .filter-btn {
            background: var(--primary);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .filter-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* ========== RESPONSIVE TABLE ========== */
        .table-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            min-width: 100%;
        }

        th {
            background: var(--primary-dark);
            color: white;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            padding: 0.75rem 0.75rem;
            text-align: left;
            white-space: normal;
            word-break: break-word;
        }

        td {
            padding: 0.75rem 0.75rem;
            color: var(--text-dark);
            border-bottom: 1px solid var(--gray-soft);
            font-size: 0.85rem;
            word-break: break-word;
            white-space: normal;
        }

        tr:hover td {
            background-color: rgba(181, 217, 132, 0.1);
        }

        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-for_followup { background: #FEF9C3; color: #854D0E; }
        .status-investigating { background: #DBEAFE; color: #1E40AF; }
        .status-resolved { background: #D1FAE5; color: #065F46; }
        .status-dismissed { background: #FEE2E2; color: #991B1B; }

        /* Action buttons */
        .action-btn {
            color: #9CA3AF;
            margin: 0 0.25rem;
            transition: all 0.2s ease;
            display: inline-block;
        }

        .action-btn:hover {
            transform: scale(1.1);
            color: var(--primary);
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: var(--primary-dark);
            font-size: 2rem;
            font-weight: 700;
        }

        .add-btn {
            background: var(--primary);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
        }

        .add-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            th, td { padding: 0.6rem 0.6rem; }
            th { font-size: 0.7rem; }
            td { font-size: 0.8rem; }
        }

        @media (max-width: 768px) {
            .page-header { flex-direction: column; gap: 16px; align-items: flex-start; }
            .page-header h1 { font-size: 1.5rem; }
            th { font-size: 0.65rem; padding: 0.5rem; }
            td { padding: 0.5rem; font-size: 0.75rem; }
        }

        @media (max-width: 640px) {
            .stats-card { padding: 1rem; }
            .stats-card p.text-3xl { font-size: 1.5rem; }
            .filter-card form { flex-direction: column; }
            .filter-card .flex-1, .filter-card .w-56 { width: 100%; }
            .table-container { overflow-x: auto; }
        }
    </style>
</head>

<body>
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

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Welcome Banner with Create Button -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">📋 Blotter Report</h1>
                    <p class="text-white/90 text-lg">Manage resident blotter reports.</p>
                </div>
                <div class="flex items-center gap-4">
                    <a href="create_blotter.php" class="bg-white text-primary-dark hover:bg-gray-100 px-5 py-2.5 rounded-lg font-semibold transition-all duration-300 flex items-center gap-2 shadow-md hover:shadow-lg hover:-translate-y-0.5">
                        <i class="fas fa-plus-circle text-lg"></i>
                        New Blotter Entry
                    </a>
                    <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                        <i class="fas fa-laptop-code text-4xl"></i>
                    </div>
                </div>
            </div>
        </div>

        

        <!-- Stats Cards - 5 cards for all statuses -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-6 mb-8">
            <a href="?status=pending" class="stats-card <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500">Pending</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $pending_count['total']; ?></p>
            </a>
            <a href="?status=for follow up" class="stats-card <?php echo $status_filter == 'for follow up' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500">For Follow Up</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $for_followup_count['total']; ?></p>
            </a>
            <a href="?status=investigating" class="stats-card <?php echo $status_filter == 'investigating' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500">Investigating</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $investigating_count['total']; ?></p>
            </a>
            <a href="?status=resolved" class="stats-card <?php echo $status_filter == 'resolved' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500">Resolved</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $resolved_count['total']; ?></p>
            </a>
            <a href="?status=dismissed" class="stats-card <?php echo $status_filter == 'dismissed' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500">Dismissed</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $dismissed_count['total']; ?></p>
            </a>
        </div>

        <!-- Filter Section -->
        <div class="filter-card">
            <form method="GET" class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Search</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                        placeholder="Search by case #, complainant, respondent..." class="filter-input">
                </div>
                <div class="w-56">
                    <label class="block text-sm font-medium text-gray-600 mb-1">Status</label>
                    <select name="status" class="filter-select" onchange="this.form.submit()">
                        <option value="">All</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="for follow up" <?php echo $status_filter == 'for follow up' ? 'selected' : ''; ?>>For Follow Up</option>
                        <option value="investigating" <?php echo $status_filter == 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                        <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="dismissed" <?php echo $status_filter == 'dismissed' ? 'selected' : ''; ?>>Dismissed</option>
                    </select>
                </div>
            </form>
        </div>

        <!-- Blotter Table -->
        <div class="table-container">
            <div class="overflow-x-auto">
                 <table>
                    <thead>
                        <tr>
                            <th>Case #</th>
                            <th>Complainant</th>
                            <th>Respondent</th>
                            <th>Incident Type</th>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($incidents && $incidents->num_rows > 0): ?>
                            <?php while ($row = $incidents->fetch_assoc()): ?>
                                <tr>
                                    <td class="font-mono"><?php echo htmlspecialchars($row['case_number'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['complainant_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['respondent_name'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($row['incident_type'] ?? 'N/A'); ?></td>
                                    <td><?php echo !empty($row['incident_date']) ? date('M d, Y', strtotime($row['incident_date'])) : 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($row['location'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php
                                        $status_display = $row['status'];
                                        $status_class = $status_display;
                                        if ($status_display == 'for_followup') {
                                            $status_display = 'For Follow Up';
                                            $status_class = 'for_followup';
                                        }
                                        ?>
                                        <span class="status-badge status-<?= $status_class ?>">
                                            <?= ucfirst($status_display) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex items-center space-x-2">
                                            <a href="view_blotter.php?id=<?php echo $row['id']; ?>" class="action-btn" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-8 text-gray-500">No blotter reports found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer class="bg-white border-t mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Barangay San Roque - Staff Portal</p>
        </div>
    </footer>
</body>

</html>