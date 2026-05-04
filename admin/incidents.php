<!-- incidents -->
<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$query = "SELECT ir.*, u.first_name, u.last_name, u.email 
          FROM incident_reports ir 
          JOIN users u ON ir.complainant_id = u.id 
          WHERE 1=1";

if (!empty($status_filter)) {
    $query .= " AND ir.status = '$status_filter'";
}

if (!empty($search)) {
    $query .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR ir.incident_type LIKE '%$search%' OR ir.case_number LIKE '%$search%')";
}

$query .= " ORDER BY ir.created_at DESC";
$incidents = $conn->query($query);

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
    <title>Incident Reports - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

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
            margin: 0;
            padding: 0;
        }

        html,
        body {
            height: 100%;
            overflow: hidden;
        }

        .dashboard-container {
            display: flex;
            height: 100vh;
            width: 100vw;
            overflow: hidden;
            background: var(--bg-dark);
        }

        .sidebar {
            background: var(--bg-sidebar);
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow-y: auto;
            width: 280px;
            border-right: 1px solid var(--border-dark);
            flex-shrink: 0;
        }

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

        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-light);
            transition: all 0.2s;
            margin: 4px 8px;
            border-radius: 8px;
            text-decoration: none;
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
        }

        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            background: var(--bg-dark);
        }

        .content-wrapper {
            max-width: 1600px;
            margin: 0 auto;
            width: 100%;
        }

        .page-header {
            margin-bottom: 24px;
        }

        .page-header h1 {
            color: var(--text-light);
            font-size: 28px;
            font-weight: 700;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            padding: 20px;
        }

        .stat-card strong {
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 500;
        }

        .stat-card span {
            color: var(--text-light);
            font-size: 28px;
            font-weight: 700;
            display: block;
            margin-top: 4px;
        }

        .filter-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 24px;
        }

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

        .table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            overflow: hidden;
        }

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

        .status-dropdown option {
            background-color: var(--bg-card);
            color: var(--text-light);
        }
        .status-badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }

        .status-dropdown.status-pending { color: #fef9c3; border-color: #854d0e; }
        .status-dropdown.status-investigating { color: #dbeafe; border-color: #1e40af; }
        .status-dropdown.status-resolved { color: #dcfce7; border-color: #166534; }
        .status-dropdown.status-dismissed { color: #fee2e2; border-color: #991b1b; }

        .action-btn {
            color: var(--text-muted);
            margin: 0 4px;
            transition: all 0.2s;
        }

        .action-btn:hover {
            color: var(--accent);
            transform: scale(1.1);
        }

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

            .table-container {
                overflow-x: auto;
            }

            table {
                min-width: 900px;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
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
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i>Dashboard</a>
                <a href="residents/index.php" class="menu-item"><i class="fas fa-users"></i>Residents</a>
                <a href="staff/index.php" class="menu-item"><i class="fas fa-user-tie"></i>Staff</a>
                <a href="requests.php" class="menu-item"><i class="fas fa-file-alt"></i>Requests</a>
                <a href="incidents.php" class="menu-item active"><i class="fas fa-exclamation-triangle"></i>Incidents</a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i>Announcements</a>

                <div class="border-t border-dark my-2"></div>
                <p class="text-xs uppercase tracking-wider text-muted px-4 py-1">REPORTS</p>

                <a href="reports.php" class="menu-item"><i class="fas fa-chart-pie"></i>Reports Dashboard</a>
                <a href="demographics.php" class="menu-item"><i class="fas fa-users"></i>Demographics</a>
                <a href="incident_reports.php" class="menu-item"><i class="fas fa-chart-line"></i>Incident Reports</a>

                <div class="border-t border-dark my-2"></div>
                <a href="profile.php" class="menu-item"><i class="fas fa-user-circle"></i>Profile</a>
            </nav>

            <div class="p-4 border-t border-dark">
                <a href="logout.php" class="menu-item hover:bg-red-600/20"><i class="fas fa-sign-out-alt"></i>Logout</a>
            </div>
        </div>

        <div class="main-content">
            <div class="content-wrapper">
                <div class="page-header">
                    <h1>Incident Reports</h1>
                </div>

                <div class="stats-grid">
                    <div class="stat-card"><strong>Pending</strong><span><?= $pending_count['total'] ?></span></div>
                    <div class="stat-card"><strong>Investigating</strong><span><?= $investigating_count['total'] ?></span></div>
                    <div class="stat-card"><strong>Resolved</strong><span><?= $resolved_count['total'] ?></span></div>
                    <div class="stat-card"><strong>Dismissed</strong><span><?= $dismissed_count['total'] ?></span></div>
                </div>

                <div class="filter-card">
                    <div class="flex flex-wrap gap-4 items-end">
                        <div class="flex-1 min-w-[200px]">
                            <label class="block text-muted text-sm mb-1">Search</label>
                            <input type="text"
                                id="searchInput"
                                placeholder="Search by case #, type, or complainant..."
                                class="filter-input"
                                onkeyup="filterIncidents()">
                        </div>
                        <div class="w-48">
                            <label class="block text-muted text-sm mb-1">Status</label>
                            <select id="statusSelect"
                                class="filter-select"
                                onchange="filterIncidents()">
                                <option value="">All</option>
                                <option value="pending">Pending</option>
                                <option value="investigating">Investigating</option>
                                <option value="resolved">Resolved</option>
                                <option value="dismissed">Dismissed</option>
                            </select>
                        </div>
                        <a href="incidents.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Clear</a>
                    </div>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Case #</th>
                                <th>Complainant</th>
                                <th>Incident Type</th>
                                <th>Date/Time</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($incidents->num_rows > 0): ?>
                                <?php while ($row = $incidents->fetch_assoc()): ?>
                                    <tr>
                                        <td class="font-mono"><?= htmlspecialchars($row['case_number'] ?? 'N/A') ?></td>
                                        <td>
                                            <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                            <div class="text-xs text-muted"><?= htmlspecialchars($row['email']) ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($row['incident_type']) ?></td>
                                        <td>
                                            <?= date('M d, Y', strtotime($row['created_at'])) ?>
                                            
                                            <div class="text-xs text-muted">
                                                <?= date('h:i A', strtotime($row['created_at'])) ?>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($row['location']) ?></td>
                                        <td>
                                            <select 
                                                onchange="updateStatus(<?= $row['id'] ?>, this.value)"
                                                class="status-dropdown status-<?= $row['status'] ?> bg-transparent border border-dark rounded px-2 py-1 text-xs font-semibold focus:outline-none cursor-pointer"
                                            >
                                                <option value="pending" <?= $row['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="investigating" <?= $row['status'] == 'investigating' ? 'selected' : '' ?>>Investigating</option>
                                                <option value="resolved" <?= $row['status'] == 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                                <option value="dismissed" <?= $row['status'] == 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                                            </select>
                                        </td>
                                        <td>
                                            <a href="view_incident.php?id=<?= $row['id'] ?>" class="action-btn" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-8 text-muted">
                                        <i class="fas fa-inbox text-4xl mb-2"></i><br>
                                        No incidents found
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function filterIncidents() {
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusSelect').value;

            document.getElementById('incidentsTableBody').innerHTML = `
        <tr>
            <td colspan="7" class="text-center py-8 text-muted">
                <i class="fas fa-spinner fa-spin text-2xl"></i><br>
                Loading...
            </td>
        </tr>
    `;

            fetch(admin_incidents_api.php?search=${encodeURIComponent(search)}&status=${encodeURIComponent(status)})
                .then(response => response.text())
                .then(data => {
                    document.getElementById('incidentsTableBody').innerHTML = data;
                })
                .catch(error => {
                    document.getElementById('incidentsTableBody').innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-8 text-red-400">
                        <i class="fas fa-exclamation-circle text-2xl mb-2"></i><br>
                        Error loading data
                    </td>
                </tr>
            `;
                });
        }

        document.addEventListener('DOMContentLoaded', filterIncidents);

        function updateStatus(id, newStatus) {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('status', newStatus);

        fetch('update_incident_status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const selectElement = event.target;
                selectElement.className = status-dropdown status-${newStatus} bg-transparent border border-dark rounded px-2 py-1 text-xs font-semibold focus:outline-none cursor-pointer;
                
                console.log('Status updated successfully');
            } else {
                alert('Error updating status: ' + data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
    </script>

</body>

</html>