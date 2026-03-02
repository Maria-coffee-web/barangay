<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Handle search and filters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$query = "SELECT u.*, rp.address, rp.phone FROM users u 
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
          WHERE u.role = 'resident'";

if (!empty($search)) {
    $query .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.email LIKE '%$search%')";
}

if (!empty($status)) {
    $query .= " AND u.status = '$status'";
}

$query .= " ORDER BY u.created_at DESC";

$residents = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Residents - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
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

        /* Layout */
        .flex {
            display: flex;
        }

        .h-screen {
            height: 100vh;
        }

        /* Sidebar styles */
        .sidebar {
            background: var(--bg-sidebar);
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow-y: auto;
            width: 256px;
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

        /* Menu items */
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-light);
            transition: all 0.2s;
            margin: 4px 8px;
            border-radius: 8px;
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

        /* Main content */
        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            background: var(--bg-dark);
        }

        /* Page header */
        .page-header {
            margin-bottom: 24px;
        }

        .page-header h1 {
            color: var(--text-light);
            font-size: 28px;
            font-weight: 700;
        }

        /* Search card */
        .search-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 20px;
            border: 1px solid var(--border-dark);
            margin-bottom: 24px;
        }

        /* Form elements */
        .input-field {
            width: 100%;
            padding: 10px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            color: var(--text-light);
            transition: all 0.2s;
        }

        .input-field:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.2);
        }

        .input-field::placeholder {
            color: var(--text-muted);
        }

        .select-field {
            width: 100%;
            padding: 10px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            color: var(--text-light);
            cursor: pointer;
        }

        .select-field:focus {
            outline: none;
            border-color: var(--accent);
        }

        .select-field option {
            background: var(--bg-card);
            color: var(--text-light);
        }

        .filter-btn {
            background: var(--accent);
            color: white;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
        }

        .filter-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }

        /* Table container */
        .table-container {
            background: var(--bg-card);
            border-radius: 16px;
            border: 1px solid var(--border-dark);
            overflow: hidden;
        }

        /* Table */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background: var(--bg-input);
            padding: 12px 16px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border-dark);
        }

        .table td {
            padding: 16px;
            color: var(--text-light);
            border-bottom: 1px solid var(--border-dark);
        }

        .table tbody tr:hover {
            background: var(--bg-input);
        }

        /* Status badges */
        .badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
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

        /* Action buttons */
        .action-btn {
            color: var(--text-muted);
            transition: all 0.2s;
            margin: 0 4px;
            font-size: 16px;
        }

        .action-btn:hover {
            transform: scale(1.1);
        }

        .action-btn.view:hover {
            color: #3b82f6;
        }

        .action-btn.edit:hover {
            color: #22c55e;
        }

        .action-btn.delete:hover {
            color: #ef4444;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 48px;
            color: var(--text-muted);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 16px;
            opacity: 0.5;
        }

        /* Form layout */
        .search-form {
            display: flex;
            gap: 16px;
            align-items: center;
        }

        .flex-1 {
            flex: 1;
        }

        .w-48 {
            width: 192px;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .search-form {
                flex-wrap: wrap;
            }

            .search-form .flex-1,
            .search-form .w-48,
            .search-form .filter-btn {
                width: 100%;
            }
        }

        @media (max-width: 768px) {
            .table-container {
                overflow-x: auto;
            }

            .table {
                min-width: 900px;
            }

            .main-content {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="flex h-screen">
        <!-- SIDEBAR - FIXED -->
        <div class="sidebar">
            <div class="p-6 text-center border-b border-dark">
                <div class="flex justify-center mb-4">
                    <div class="bg-card p-1 rounded-full border-2 border-accent">
                        <img src="../../assets/images/logo.jpg" alt="Logo" class="w-20 h-20 rounded-full object-cover">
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
                <a href="../dashboard.php" class="menu-item <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>Dashboard
                </a>

                <a href="index.php" class="menu-item active">
                    <i class="fas fa-users"></i>Residents
                </a>

                <a href="../staff/index.php" class="menu-item">
                    <i class="fas fa-user-tie"></i>Staff
                </a>

                <a href="../requests.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>Requests
                </a>

                <a href="../incidents.php" class="menu-item">
                    <i class="fas fa-exclamation-triangle"></i>Incidents
                </a>

                <a href="../announcements.php" class="menu-item">
                    <i class="fas fa-bullhorn"></i>Announcements
                </a>

                <div class="border-t border-dark my-2"></div>
                <p class="text-xs uppercase tracking-wider text-muted px-4 py-1">REPORTS</p>

                <a href="../reports.php" class="menu-item">
                    <i class="fas fa-chart-pie"></i>Reports Dashboard
                </a>

                <a href="../demographics.php" class="menu-item">
                    <i class="fas fa-users"></i>Demographics
                </a>

                <a href="../incident_reports.php" class="menu-item">
                    <i class="fas fa-chart-line"></i>Incident Reports
                </a>

                <div class="border-t border-dark my-2"></div>
                <a href="../profile.php" class="menu-item">
                    <i class="fas fa-user-circle"></i>Profile
                </a>
            </nav>

            <div class="p-4 border-t border-dark">
                <a href="../logout.php" class="menu-item hover:bg-red-600/20">
                    <i class="fas fa-sign-out-alt"></i>Logout
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Page Header -->
            <div class="page-header">
                <h1>Manage Residents</h1>
            </div>

            <!-- Search and Filter Card -->
            <div class="search-card">
                <form method="GET" class="search-form">
                    <div class="flex-1">
                        <input type="text"
                            name="search"
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Search by name or email..."
                            class="input-field">
                    </div>
                    <div class="w-48">
                        <select name="status" class="select-field">
                            <option value="">All Status</option>
                            <option value="active" <?php echo $status == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="inactive" <?php echo $status == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                    <button type="submit" class="filter-btn">
                        <i class="fas fa-search"></i>
                        Filter
                    </button>
                </form>
            </div>

            <!-- Residents Table -->
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($residents->num_rows > 0): ?>
                            <?php while ($row = $residents->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['id']; ?></td>
                                    <td class="font-medium">
                                        <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                                    <td><?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge 
                                        <?php echo $row['status'] == 'active' ? 'badge-active' : ($row['status'] == 'pending' ? 'badge-pending' :
                                            'badge-inactive'); ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                    <td>
                                        <a href="view.php?id=<?php echo $row['id']; ?>" class="action-btn view" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="edit.php?id=<?php echo $row['id']; ?>" class="action-btn edit" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="delete.php?id=<?php echo $row['id']; ?>"
                                            class="action-btn delete"
                                            title="Delete"
                                            onclick="return confirm('Are you sure you want to delete this resident? This action cannot be undone.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <p>No residents found</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>