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

// Get all announcements
$announcements = $conn->query("SELECT a.*, u.first_name, u.last_name 
                               FROM announcements a 
                               JOIN users u ON a.created_by = u.id 
                               ORDER BY a.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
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

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .page-header h1 { color: var(--text-light); font-size: 28px; font-weight: 700; }

        .add-btn {
            background: var(--accent);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .add-btn:hover {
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

        /* Priority badges */
        .priority-badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .priority-high { background: #991b1b; color: #fee2e2; }
        .priority-normal { background: #166534; color: #dcfce7; }
        .priority-low { background: #854d0e; color: #fef9c3; }

        /* Status badges */
        .status-badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        .status-published { background: #166534; color: #dcfce7; }
        .status-draft { background: #854d0e; color: #fef9c3; }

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
        .action-btn.delete:hover { color: #ef4444; }

        /* Audience badge */
        .audience-badge {
            background: var(--bg-input);
            color: var(--text-muted);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
        }

        /* Responsive */
        @media (max-width: 1280px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 768px) {
            .main-content { padding: 16px; }
            .table-container { overflow-x: auto; }
            table { min-width: 800px; }
            .page-header { flex-direction: column; gap: 16px; align-items: flex-start; }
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
                <a href="announcements.php" class="menu-item active"><i class="fas fa-bullhorn"></i>Announcements</a>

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
                    <h1>Announcements</h1>
                    <a href="announcement_create.php" class="add-btn">
                        <i class="fas fa-plus"></i> New Announcement
                    </a>
                </div>

                <!-- Announcements Table -->
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Posted By</th>
                                <th>Date</th>
                                <th>Priority</th>
                                <th>Audience</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($announcements->num_rows > 0): ?>
                                <?php while ($row = $announcements->fetch_assoc()): ?>
                                    <tr>
                                        <td class="font-medium"><?= htmlspecialchars($row['title']) ?></td>
                                        <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                                        <td><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
                                        <td>
                                            <span class="priority-badge priority-<?= $row['priority'] ?>">
                                                <?= ucfirst($row['priority']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="audience-badge">
                                                <?= ucfirst($row['target_audience']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $row['is_published'] ? 'status-published' : 'status-draft' ?>">
                                                <?= $row['is_published'] ? 'Published' : 'Draft' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="announcement_edit.php?id=<?= $row['id'] ?>" class="action-btn" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="announcement_delete.php?id=<?= $row['id'] ?>" 
                                               class="action-btn delete" 
                                               title="Delete"
                                               onclick="return confirm('Delete this announcement?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-8 text-muted">
                                        <i class="fas fa-bullhorn text-4xl mb-2"></i><br>
                                        No announcements yet
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php if (isset($_SESSION['success_msg'])): ?>
    <script>
        // Use a modern browser alert or a simple JavaScript alert
        alert("<?php echo $_SESSION['success_msg']; ?>");
    </script>
    <?php 
    // Clear the message so it doesn't pop up again on refresh
    unset($_SESSION['success_msg']); 
    ?>
<?php endif; ?>
</body>

</html>