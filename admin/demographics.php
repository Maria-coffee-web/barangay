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

// Get all residents with profile
$residents = $conn->query("
    SELECT u.id, u.first_name, u.last_name, u.email, u.created_at, u.status,
           rp.gender, rp.birth_date, rp.civil_status, rp.occupation, rp.address, rp.phone
    FROM users u
    LEFT JOIN resident_profiles rp ON u.id = rp.user_id
    WHERE u.role = 'resident'
    ORDER BY u.created_at DESC
");

// Summary counts
$total = $residents->num_rows;

$male = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE gender = 'male'")->fetch_assoc()['c'];
$female = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE gender = 'female'")->fetch_assoc()['c'];

$single = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE civil_status = 'single'")->fetch_assoc()['c'];
$married = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE civil_status = 'married'")->fetch_assoc()['c'];
$widowed = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE civil_status = 'widowed'")->fetch_assoc()['c'];
$separated = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE civil_status = 'separated'")->fetch_assoc()['c'];

$senior = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE birth_date IS NOT NULL AND TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) >= 60")->fetch_assoc()['c'];
$voters = $conn->query("SELECT COUNT(*) as c FROM resident_profiles WHERE birth_date IS NOT NULL AND TIMESTAMPDIFF(YEAR, birth_date, CURDATE()) >= 18")->fetch_assoc()['c'];

$active = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'resident' AND status = 'active'")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'resident' AND status = 'pending'")->fetch_assoc()['c'];
$inactive = $conn->query("SELECT COUNT(*) as c FROM users WHERE role = 'resident' AND status = 'inactive'")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demographics - Barangay San Roque</title>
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
        .badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-active { background: #166534; color: #dcfce7; }
        .badge-pending { background: #854d0e; color: #fef9c3; }
        .badge-inactive { background: #991b1b; color: #fee2e2; }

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
            table { min-width: 900px; }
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

                <a href="reports.php" class="menu-item"><i class="fas fa-chart-pie"></i>Reports Dashboard</a>
                <a href="demographics.php" class="menu-item active"><i class="fas fa-users"></i>Demographics</a>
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
                    <h1>📈 Resident Demographics</h1>
                    <p>Detailed demographic information and resident profiling</p>
                </div>

                <!-- Summary Cards -->
                <div class="stats-grid">
                    <div class="stat-card"><strong>Total Residents</strong><span><?= $total ?></span></div>
                    <div class="stat-card"><strong>Male</strong><span><?= $male ?></span></div>
                    <div class="stat-card"><strong>Female</strong><span><?= $female ?></span></div>
                    <div class="stat-card"><strong>Senior (60+)</strong><span><?= $senior ?></span></div>
                </div>

                <!-- Second Row Stats -->
                <div class="stats-grid">
                    <div class="stat-card"><strong>Voting Age (18+)</strong><span><?= $voters ?></span></div>
                    <div class="stat-card"><strong>Active</strong><span><?= $active ?></span></div>
                    <div class="stat-card"><strong>Pending</strong><span><?= $pending ?></span></div>
                    <div class="stat-card"><strong>Inactive</strong><span><?= $inactive ?></span></div>
                </div>

                <!-- Charts Row -->
                <div class="chart-grid">
                    <!-- Gender Chart -->
                    <div class="chart-card">
                        <h2><i class="fas fa-venus-mars"></i> Gender Distribution</h2>
                        <canvas id="genderChart" style="max-height: 300px;"></canvas>
                    </div>

                    <!-- Civil Status Chart -->
                    <div class="chart-card">
                        <h2><i class="fas fa-heart"></i> Civil Status</h2>
                        <canvas id="civilChart" style="max-height: 300px;"></canvas>
                    </div>
                </div>

                <!-- Residents Table -->
                <div class="table-container">
                    <h2><i class="fas fa-list"></i> All Residents</h2>
                    <div class="overflow-x-auto">
                        <table>
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Gender</th>
                                    <th>Age</th>
                                    <th>Civil Status</th>
                                    <th>Occupation</th>
                                    <th>Phone</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($residents->num_rows > 0): ?>
                                    <?php while ($row = $residents->fetch_assoc()): 
                                        $age = $row['birth_date'] ? date_diff(date_create($row['birth_date']), date_create('today'))->y : 'N/A';
                                    ?>
                                        <tr>
                                            <td><?= $row['id'] ?></td>
                                            <td class="font-medium"><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                            <td><?= htmlspecialchars($row['email']) ?></td>
                                            <td><?= ucfirst($row['gender'] ?? '—') ?></td>
                                            <td><?= $age ?></td>
                                            <td><?= ucfirst($row['civil_status'] ?? '—') ?></td>
                                            <td><?= htmlspecialchars($row['occupation'] ?? '—') ?></td>
                                            <td><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
                                            <td>
                                                <span class="badge badge-<?= $row['status'] ?>">
                                                    <?= ucfirst($row['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="../residents/view.php?id=<?= $row['id'] ?>" class="action-btn" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="../residents/edit.php?id=<?= $row['id'] ?>" class="action-btn" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center py-8 text-muted">
                                            <i class="fas fa-users text-4xl mb-2"></i><br>
                                            No residents found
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
                labels: ['Male', 'Female', 'Other'],
                datasets: [{
                    data: [<?= $male ?>, <?= $female ?>, 0],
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
                labels: ['Single', 'Married', 'Widowed', 'Separated'],
                datasets: [{
                    label: 'Residents',
                    data: [<?= $single ?>, <?= $married ?>, <?= $widowed ?>, <?= $separated ?>],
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
    </script>
</body>

</html>