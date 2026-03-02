<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Handle status filter
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT cr.*, u.first_name, u.last_name, u.email 
          FROM certificate_requests cr 
          JOIN users u ON cr.user_id = u.id 
          WHERE 1=1";

if (!empty($status_filter)) {
    $query .= " AND cr.status = '$status_filter'";
}

if (!empty($search)) {
    $query .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.email LIKE '%$search%' OR cr.certificate_type LIKE '%$search%' OR cr.tracking_code LIKE '%$search%')";
}

$query .= " ORDER BY cr.request_date DESC";
$requests = $conn->query($query);

// Get counts for stats
$pending_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status = 'pending'")->fetch_assoc();
$approved_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status = 'approved'")->fetch_assoc();
$released_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status = 'released'")->fetch_assoc();
$rejected_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE status = 'rejected'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Requests - Barangay San Roque</title>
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

        /* Filter card */
        .filter-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
        }

        /* Form elements */
        .filter-input,
        .filter-select,
        .filter-input option,
        .filter-select option {
            background-color: var(--bg-input);
            color: var(--text-light);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            padding: 10px 16px;
            width: 100%;
        }

        .filter-input:focus,
        .filter-select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(85, 107, 47, 0.2);
        }

        .filter-input::placeholder {
            color: var(--text-muted);
        }

        .filter-select option {
            background-color: var(--bg-card);
        }

        .filter-btn {
            background: var(--accent);
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .filter-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }

        /* Table container */
        .table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            overflow: hidden;
        }

        /* Table styles */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #1e2538;
            color: var(--text-muted);
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--border-dark);
        }

        td {
            padding: 12px 16px;
            color: var(--text-light);
            border-bottom: 1px solid var(--border-dark);
        }

        tr:hover td {
            background: var(--bg-input);
        }

        /* Status badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #854d0e;
            color: #fef9c3;
        }

        .status-approved {
            background: #166534;
            color: #dcfce7;
        }

        .status-released {
            background: #1e40af;
            color: #dbeafe;
        }

        .status-rejected {
            background: #991b1b;
            color: #fee2e2;
        }

        /* Action buttons */
        .action-btn {
            color: var(--text-muted);
            margin: 0 4px;
            transition: all 0.2s;
        }

        .action-btn:hover {
            color: var(--accent);
            transform: scale(1.1);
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

        /* Responsive breakpoints */
        @media (max-width: 1280px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 1024px) {
            .filter-form {
                flex-wrap: wrap;
            }

            .filter-form .flex-1,
            .filter-form .w-48,
            .filter-form button,
            .filter-form a {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .main-content {
                padding: 16px;
            }

            .sidebar.expanded {
                width: 240px;
            }

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 800px;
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

        /* Page header with accent */
        .page-header {
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border-dark);
        }

        .page-header h1 {
            color: var(--text-light);
            font-size: 28px;
            font-weight: 700;
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="p-6 text-center border-b border-dark">
                <div class="flex justify-center mb-4">
                    <div class="bg-card p-1 rounded-full border-2 border-accent">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-20 h-20 rounded-full object-cover">
                    </div>
                </div>
                <h2 class="text-xl font-bold text-light">Barangay San Roque</h2>
                <p class="text-sm text-muted mb-4">Admin Panel</p>
                <div class="bg-input rounded-lg p-3">
                    <p class="text-sm text-muted">Welcome,</p>
                    <p class="font-bold text-light truncate"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                    <p class="text-xs text-muted">Administrator</p>
                </div>
            </div>

            <nav class="flex-1 py-4">
                <!-- Main Navigation -->
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
                <a href="residents/index.php" class="menu-item"><i class="fas fa-users"></i>Residents</a>
                <a href="staff/index.php" class="menu-item"><i class="fas fa-user-tie"></i>Staff</a>
                <a href="requests.php" class="menu-item active"><i class="fas fa-file-alt"></i>Requests</a>
                <a href="incidents.php" class="menu-item"><i class="fas fa-exclamation-triangle"></i>Incidents</a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i>Announcements</a>

                <!-- REPORTS SECTION -->
                <div class="border-t border-dark my-2"></div>
                <p class="text-xs uppercase tracking-wider text-muted px-4 py-1">REPORTS</p>

                <a href="reports.php" class="menu-item"><i class="fas fa-chart-pie"></i>Reports Dashboard</a>
                <a href="demographics.php" class="menu-item"><i class="fas fa-users"></i>Demographics</a>
                <a href="incident_reports.php" class="menu-item"><i class="fas fa-chart-line"></i>Incident Reports</a>

                <!-- Profile -->
                <div class="border-t border-dark my-2"></div>
                <a href="profile.php" class="menu-item"><i class="fas fa-user-circle"></i>Profile</a>
            </nav>

            <!-- Logout -->
            <div class="p-4 border-t border-dark">
                <a href="logout.php" class="menu-item hover:bg-red-600/20"><i class="fas fa-sign-out-alt"></i>Logout</a>
            </div>
        </div>
        <!-- Main Content -->
        <div class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Certificate Requests</h1>
                </div>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="bg-yellow-900/30 rounded-full p-3 mr-4">
                                <i class="fas fa-clock text-yellow-500 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Pending</p>
                                <p class="text-3xl font-bold text-light"><?= $pending_count['total'] ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="bg-green-900/30 rounded-full p-3 mr-4">
                                <i class="fas fa-check-circle text-green-500 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Approved</p>
                                <p class="text-3xl font-bold text-light"><?= $approved_count['total'] ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="bg-blue-900/30 rounded-full p-3 mr-4">
                                <i class="fas fa-check-double text-blue-500 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Released</p>
                                <p class="text-3xl font-bold text-light"><?= $released_count['total'] ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="flex items-center">
                            <div class="bg-red-900/30 rounded-full p-3 mr-4">
                                <i class="fas fa-times-circle text-red-500 text-xl"></i>
                            </div>
                            <div>
                                <p class="text-sm text-muted">Rejected</p>
                                <p class="text-3xl font-bold text-light"><?= $rejected_count['total'] ?></p>
                            </div>
                        </div>
                    </div>
                    <!-- Stats Cards - with Total -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <p class="text-sm text-muted">Total Requests</p>
                            <p class="text-3xl font-bold text-light"><?= $requests->num_rows ?></p>
                        </div>
                        <!-- existing cards... -->
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="filter-card">
                    <div class="flex flex-wrap gap-4 items-end">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-muted text-sm mb-1">Search</label>
                            <input type="text"
                                id="searchInput"
                                value="<?= htmlspecialchars($search) ?>"
                                placeholder="Name, email, tracking code..."
                                class="filter-input"
                                onkeyup="filterRequests()">
                        </div>
                        <div class="w-48">
                            <label class="block text-muted text-sm mb-1">Status</label>
                            <select id="statusSelect"
                                class="filter-select"
                                onchange="filterRequests()">
                                <option value="">All</option>
                                <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $status_filter == 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="released" <?= $status_filter == 'released' ? 'selected' : '' ?>>Released</option>
                                <option value="rejected" <?= $status_filter == 'rejected' ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <a href="requests.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Clear</a>
                    </div>
                </div>

                <!-- Requests Table -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tracking #</th>
                                <th>Resident</th>
                                <th>Certificate Type</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="requestsTableBody">
                            <tr>
                                <td colspan="6" class="text-center py-8 text-muted">
                                    <i class="fas fa-spinner fa-spin text-2xl"></i><br>
                                    Loading...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function filterRequests() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusSelect').value;

            // Show loading indicator
            document.getElementById('requestsTableBody').innerHTML = `
        <tr>
            <td colspan="6" class="text-center py-8 text-muted">
                <i class="fas fa-spinner fa-spin text-2xl"></i><br>
                Loading...
            </td>
        </tr>
    `;

            // Use the API
            fetch(`admin_reports_api.php?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('requestsTableBody').innerHTML = data;
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('requestsTableBody').innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-8 text-red-400">
                        <i class="fas fa-exclamation-circle text-2xl mb-2"></i><br>
                        Error loading data
                    </td>
                </tr>
            `;
                });
        }

        // Load on page load
        document.addEventListener('DOMContentLoaded', function() {
            filterRequests();
        });
    </script>
</body>

</html>