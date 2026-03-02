<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// ---------- DEMOGRAPHICS ----------
$total_residents = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident'")->fetch_assoc()['total'];

// Gender
$gender = $conn->query("SELECT gender, COUNT(*) as count FROM resident_profiles WHERE gender IS NOT NULL GROUP BY gender");

// Civil Status
$civil_status = $conn->query("SELECT civil_status, COUNT(*) as count FROM resident_profiles WHERE civil_status IS NOT NULL GROUP BY civil_status");

// Age Groups
$age_groups = ['0-17' => 0, '18-30' => 0, '31-50' => 0, '51+' => 0];
$ages = $conn->query("SELECT birth_date FROM resident_profiles WHERE birth_date IS NOT NULL");
while ($row = $ages->fetch_assoc()) {
    $age = date_diff(date_create($row['birth_date']), date_create('today'))->y;
    if ($age <= 17) $age_groups['0-17']++;
    elseif ($age <= 30) $age_groups['18-30']++;
    elseif ($age <= 50) $age_groups['31-50']++;
    else $age_groups['51+']++;
}

// ---------- REQUESTS SUMMARY ----------
$requests_summary = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(status = 'pending') as pending,
        SUM(status = 'approved') as approved,
        SUM(status = 'released') as released,
        SUM(status = 'rejected') as rejected
    FROM certificate_requests
")->fetch_assoc();

$requests_per_type = $conn->query("SELECT certificate_type, COUNT(*) as count FROM certificate_requests GROUP BY certificate_type");

// ---------- INCIDENTS SUMMARY ----------
$incidents_summary = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(status = 'pending') as pending,
        SUM(status = 'investigating') as investigating,
        SUM(status = 'resolved') as resolved,
        SUM(status = 'dismissed') as dismissed
    FROM incident_reports
")->fetch_assoc();

$incidents_per_type = $conn->query("SELECT incident_type, COUNT(*) as count FROM incident_reports GROUP BY incident_type");

// Get recent requests for table
$recent_requests = $conn->query("SELECT tracking_code, certificate_type, status, request_date FROM certificate_requests ORDER BY request_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        /* Dark theme colors - matching dashboard */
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

        .bg-dark { background-color: var(--bg-dark); }
        .bg-card { background-color: var(--bg-card); }
        .bg-sidebar { background-color: var(--bg-sidebar); }
        .bg-input { background-color: var(--bg-input); }
        .border-dark { border-color: var(--border-dark); }
        .text-light { color: var(--text-light); }
        .text-muted { color: var(--text-muted); }
        .bg-accent { background-color: var(--accent); }
        .bg-accent-light { background-color: var(--accent-light); }
        .text-accent { color: var(--accent); }
        .border-accent { border-color: var(--accent); }
        .hover\:bg-accent-dark:hover { background-color: var(--accent-dark); }

        body { background: var(--bg-dark); margin: 0; padding: 0; }
        html, body { height: 100%; overflow: hidden; }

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
            width: 280px;
            border-right: 1px solid var(--border-dark);
            flex-shrink: 0;
        }

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-track { background: var(--border-dark); }
        .sidebar::-webkit-scrollbar-thumb { background: var(--accent); border-radius: 4px; }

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

        .menu-item:hover { background: var(--bg-input); }
        .menu-item.active { background: var(--accent); }
        .menu-item i { width: 24px; margin-right: 12px; }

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

        .page-header { margin-bottom: 24px; }
        .page-header h1 { color: var(--text-light); font-size: 28px; font-weight: 700; }
        .page-header p { color: var(--text-muted); margin-top: 4px; }

        /* Stats grid */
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

        /* Charts grid */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-bottom: 24px;
        }

        .chart-card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            padding: 20px;
        }

        .chart-card h2 {
            color: var(--text-light);
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 16px;
        }

        .chart-card h2 i {
            color: var(--accent);
            margin-right: 8px;
        }

        /* Table container */
        .table-container {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            overflow: hidden;
            margin-top: 24px;
        }

        .table-container h2 {
            color: var(--text-light);
            font-size: 16px;
            font-weight: 600;
            padding: 16px 20px;
            border-bottom: 1px solid var(--border-dark);
        }

        .table-container h2 i {
            color: var(--accent);
            margin-right: 8px;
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

        /* Status badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .status-pending { background: #854d0e; color: #fef9c3; }
        .status-approved { background: #166534; color: #dcfce7; }
        .status-released { background: #1e40af; color: #dbeafe; }
        .status-rejected { background: #991b1b; color: #fee2e2; }

        /* Responsive */
        @media (max-width: 1280px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 1024px) {
            .chart-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .main-content { padding: 16px; }
            .table-container { overflow-x: auto; }
            table { min-width: 600px; }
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
                <a href="requests.php" class="menu-item"><i class="fas fa-file-alt"></i>Requests</a>
                <a href="incidents.php" class="menu-item"><i class="fas fa-exclamation-triangle"></i>Incidents</a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i>Announcements</a>

                <!-- REPORTS SECTION -->
                <div class="border-t border-dark my-2"></div>
                <p class="text-xs uppercase tracking-wider text-muted px-4 py-1">REPORTS</p>

                <a href="reports.php" class="menu-item active"><i class="fas fa-chart-pie"></i>Reports Dashboard</a>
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
                    <h1>📊 Reports & Analytics</h1>
                    <p>Demographic summaries, request trends, and incident insights</p>
                </div>

                <!-- Summary Cards -->
                <div class="stats-grid">
                    <div class="stat-card"><strong>Total Residents</strong><span><?= $total_residents ?></span></div>
                    <div class="stat-card"><strong>Total Requests</strong><span><?= $requests_summary['total'] ?></span></div>
                    <div class="stat-card"><strong>Pending Requests</strong><span><?= $requests_summary['pending'] ?></span></div>
                    <div class="stat-card"><strong>Total Incidents</strong><span><?= $incidents_summary['total'] ?></span></div>
                </div>

                <!-- Charts Row 1 -->
                <div class="chart-grid">
                    <div class="chart-card">
                        <h2><i class="fas fa-venus-mars"></i> Gender Distribution</h2>
                        <canvas id="genderChart" style="max-height: 300px;"></canvas>
                    </div>
                    <div class="chart-card">
                        <h2><i class="fas fa-heart"></i> Civil Status</h2>
                        <canvas id="civilChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>

                <!-- Charts Row 2 -->
                <div class="chart-grid">
                    <div class="chart-card">
                        <h2><i class="fas fa-calendar-alt"></i> Age Groups</h2>
                        <canvas id="ageChart" style="max-height: 300px;"></canvas>
                    </div>
                    <div class="chart-card">
                        <h2><i class="fas fa-file-alt"></i> Requests by Type</h2>
                        <canvas id="typeChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>

                <!-- Charts Row 3 -->
                <div class="chart-grid">
                    <div class="chart-card">
                        <h2><i class="fas fa-tasks"></i> Request Status</h2>
                        <canvas id="statusChart" style="max-height: 300px;"></canvas>
                    </div>
                    <div class="chart-card">
                        <h2><i class="fas fa-exclamation-triangle"></i> Incidents by Type</h2>
                        <canvas id="incidentTypeChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>

                <!-- Recent Requests Table -->
                <div class="table-container">
                    <h2><i class="fas fa-clock"></i> Recent Requests (Last 10)</h2>
                    <div class="overflow-x-auto">
                        <table>
                            <thead>
                                <tr>
                                    <th>Tracking #</th>
                                    <th>Certificate Type</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recent_requests->num_rows > 0): ?>
                                    <?php while ($row = $recent_requests->fetch_assoc()): ?>
                                        <tr>
                                            <td class="font-mono"><?= htmlspecialchars($row['tracking_code']) ?></td>
                                            <td><?= htmlspecialchars($row['certificate_type']) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= $row['status'] ?>">
                                                    <?= ucfirst($row['status']) ?>
                                                </span>
                                            </td>
                                            <td><?= date('M d, Y', strtotime($row['request_date'])) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-8 text-muted">
                                            <i class="fas fa-inbox text-4xl mb-2"></i><br>
                                            No requests found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Gender Chart
        new Chart(document.getElementById('genderChart'), {
            type: 'pie',
            data: {
                labels: [<?php
                    $gender->data_seek(0);
                    while ($g = $gender->fetch_assoc()) echo "'" . ucfirst($g['gender']) . "',";
                ?>],
                datasets: [{
                    data: [<?php
                        $gender->data_seek(0);
                        while ($g = $gender->fetch_assoc()) echo $g['count'] . ",";
                    ?>],
                    backgroundColor: ['#3b82f6', '#ec4899', '#a78bfa']
                }]
            },
            options: {
                plugins: {
                    legend: {
                        labels: { color: '#e5e7eb' }
                    }
                }
            }
        });

        // Civil Status Chart
        new Chart(document.getElementById('civilChart'), {
            type: 'bar',
            data: {
                labels: [<?php
                    $civil_status->data_seek(0);
                    while ($c = $civil_status->fetch_assoc()) echo "'" . ucfirst($c['civil_status']) . "',";
                ?>],
                datasets: [{
                    label: 'Residents',
                    data: [<?php
                        $civil_status->data_seek(0);
                        while ($c = $civil_status->fetch_assoc()) echo $c['count'] . ",";
                    ?>],
                    backgroundColor: '#6B8E23'
                }]
            },
            options: {
                plugins: {
                    legend: { labels: { color: '#e5e7eb' } }
                },
                scales: {
                    y: { ticks: { color: '#9ca3af' }, grid: { color: '#334155' } },
                    x: { ticks: { color: '#e5e7eb' } }
                }
            }
        });

        // Age Chart
        new Chart(document.getElementById('ageChart'), {
            type: 'bar',
            data: {
                labels: ['0-17', '18-30', '31-50', '51+'],
                datasets: [{
                    label: 'Residents',
                    data: [<?= $age_groups['0-17'] ?>, <?= $age_groups['18-30'] ?>, <?= $age_groups['31-50'] ?>, <?= $age_groups['51+'] ?>],
                    backgroundColor: '#556B2F'
                }]
            },
            options: {
                plugins: {
                    legend: { labels: { color: '#e5e7eb' } }
                },
                scales: {
                    y: { ticks: { color: '#9ca3af' }, grid: { color: '#334155' } },
                    x: { ticks: { color: '#e5e7eb' } }
                }
            }
        });

        // Requests by Type
        new Chart(document.getElementById('typeChart'), {
            type: 'bar',
            data: {
                labels: [<?php
                    $types = $conn->query("SELECT certificate_type FROM certificate_requests GROUP BY certificate_type");
                    while ($t = $types->fetch_assoc()) echo "'" . $t['certificate_type'] . "',";
                ?>],
                datasets: [{
                    data: [<?php
                        $types->data_seek(0);
                        while ($t = $types->fetch_assoc()) {
                            $c = $conn->query("SELECT COUNT(*) as c FROM certificate_requests WHERE certificate_type = '{$t['certificate_type']}'")->fetch_assoc()['c'];
                            echo $c . ",";
                        }
                    ?>],
                    backgroundColor: '#6B8E23'
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { ticks: { color: '#9ca3af' }, grid: { color: '#334155' } },
                    x: { ticks: { color: '#e5e7eb' } }
                }
            }
        });

        // Request Status
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Released', 'Rejected'],
                datasets: [{
                    data: [
                        <?= $requests_summary['pending'] ?>,
                        <?= $requests_summary['approved'] ?>,
                        <?= $requests_summary['released'] ?>,
                        <?= $requests_summary['rejected'] ?>
                    ],
                    backgroundColor: ['#F59E0B', '#10B981', '#3B82F6', '#EF4444']
                }]
            },
            options: {
                plugins: {
                    legend: { labels: { color: '#e5e7eb' } }
                }
            }
        });

        // Incidents by Type
        new Chart(document.getElementById('incidentTypeChart'), {
            type: 'bar',
            data: {
                labels: [<?php
                    $inc_types = $conn->query("SELECT incident_type FROM incident_reports GROUP BY incident_type");
                    while ($it = $inc_types->fetch_assoc()) echo "'" . $it['incident_type'] . "',";
                ?>],
                datasets: [{
                    data: [<?php
                        $inc_types->data_seek(0);
                        while ($it = $inc_types->fetch_assoc()) {
                            $ic = $conn->query("SELECT COUNT(*) as c FROM incident_reports WHERE incident_type = '{$it['incident_type']}'")->fetch_assoc()['c'];
                            echo $ic . ",";
                        }
                    ?>],
                    backgroundColor: '#EF4444'
                }]
            },
            options: {
                plugins: { legend: { display: false } },
                scales: {
                    y: { ticks: { color: '#9ca3af' }, grid: { color: '#334155' } },
                    x: { ticks: { color: '#e5e7eb' } }
                }
            }
        });
    </script>
</body>

</html>