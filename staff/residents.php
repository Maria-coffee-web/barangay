<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$auth = new Auth();

// Check session timeout (30 minutes)
if (!$auth->checkSessionTimeout(30)) {
    header('Location: /barangay_san_roque/public/login.php?timeout=1');
    exit;
}

// Check if user is logged in and is staff
$auth->checkAuth('staff');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Get filter status from URL
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Search and filter
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$gender_filter = isset($_GET['gender']) ? $conn->real_escape_string($_GET['gender']) : '';
$id_type_filter = isset($_GET['id_type']) ? $conn->real_escape_string($_GET['id_type']) : '';

$where_clauses = ["u.role = 'resident'"];

// Apply status filter
if ($status_filter != 'all') {
    $where_clauses[] = "u.status = '$status_filter'";
}

if (!empty($search)) {
    $where_clauses[] = "(u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR u.email LIKE '%$search%' OR u.valid_id_number LIKE '%$search%')";
}
if (!empty($gender_filter)) {
    $where_clauses[] = "rp.gender = '$gender_filter'";
}
if (!empty($id_type_filter)) {
    $where_clauses[] = "u.valid_id_type = '$id_type_filter'";
}
$where_sql = implode(' AND ', $where_clauses);

// Get counts for stats
$total_residents = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident'")->fetch_assoc();
$pending_count = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident' AND status = 'pending'")->fetch_assoc();
$active_count = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident' AND status = 'active'")->fetch_assoc();
$inactive_count = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident' AND status = 'inactive'")->fetch_assoc();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM users u LEFT JOIN resident_profiles rp ON u.id = rp.user_id WHERE $where_sql";
$total_result = $conn->query($count_query);
$total_rows = $total_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);

// Get distinct ID types for filter
$id_types_result = $conn->query("SELECT DISTINCT valid_id_type FROM users WHERE valid_id_type IS NOT NULL AND valid_id_type != ''");

// Get residents
$query = "SELECT u.id, u.email, u.first_name, u.last_name, u.status, u.created_at,
                 u.valid_id_type, u.valid_id_number, u.valid_id_file,
                 rp.gender, rp.birth_date, rp.phone, rp.address, rp.occupation, 
                 rp.vaccination_status, rp.profile_photo
          FROM users u 
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
          WHERE $where_sql
          ORDER BY u.created_at DESC 
          LIMIT $offset, $limit";
$residents = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Residents - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Staff Portal Color Palette - SAME AS ANNOUNCEMENTS.PHP */
        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-primary-dark {
            background-color: var(--primary-dark);
        }

        .bg-primary {
            background-color: var(--primary);
        }

        .bg-secondary {
            background-color: var(--secondary);
        }

        .bg-accent {
            background-color: var(--accent);
        }

        .text-primary-dark {
            color: var(--primary-dark);
        }

        .text-primary {
            color: var(--primary);
        }

        .border-primary {
            border-color: var(--primary);
        }

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* Navigation - SAME AS ANNOUNCEMENTS.PHP */
        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        /* Welcome Banner - MAS MALIIT, KATULAD NG ANNOUNCEMENTS */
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

        /* Section Headers - SAME AS ANNOUNCEMENTS.PHP */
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

        /* Content Card - SAME AS ANNOUNCEMENTS.PHP */
        .content-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
        }

        /* Stats Cards - SAME AS ANNOUNCEMENTS.PHP styling */
        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-bottom: 4px solid var(--primary);
            cursor: pointer;
            display: block;
            text-decoration: none;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
        }

        .stats-card.active {
            border-bottom-width: 6px;
            background: var(--secondary);
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-bottom: 1.5rem;
        }

        .filter-tab {
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            background: white;
            border: 1px solid var(--gray-soft);
            color: var(--text-dark);
            text-decoration: none;
        }

        .filter-tab:hover {
            border-color: var(--primary);
            color: var(--primary);
        }

        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        /* Resident Card - SAME STYLE AS ANNOUNCEMENTS CARD */
        .resident-card {
            background: white;
            border-radius: 16px;
            padding: 1.25rem;
            transition: all 0.3s ease;
            border: 1px solid var(--gray-soft);
            border-left: 6px solid var(--primary);
        }

        .resident-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.1);
        }

        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .status-active {
            background: #D1FAE5;
            color: #065F46;
        }

        .status-inactive {
            background: #FEE2E2;
            color: #991B1B;
        }

        .status-pending {
            background: #FEF3C7;
            color: #92400E;
        }

        /* ID Badge */
        .id-badge {
            background: #E0E7FF;
            color: #3730A3;
            padding: 0.2rem 0.6rem;
            border-radius: 30px;
            font-size: 0.65rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        /* Buttons - SAME AS ANNOUNCEMENTS.PHP */
        .btn-outline {
            background: transparent;
            color: var(--primary-dark);
            border: 2px solid var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.75rem;
            cursor: pointer;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* Pagination */
        .pagination-btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            background: white;
            border: 1px solid var(--gray-soft);
            color: var(--text-dark);
            text-decoration: none;
        }

        .pagination-btn:hover {
            background: var(--primary);
            color: white;
        }

        .pagination-active {
            background: var(--primary);
            color: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
        }

        .empty-state-icon {
            width: 80px;
            height: 80px;
            background: var(--secondary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
        }

        .empty-state-icon i {
            color: var(--primary-dark);
            font-size: 2rem;
        }

        footer {
            margin-top: auto;
        }

        /* Search bar */
        .search-bar {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            border: 1px solid var(--gray-soft);
            margin-bottom: 1.5rem;
        }
    </style>
</head>

<body>

    <!-- Navigation - SAME AS ANNOUNCEMENTS.PHP -->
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
                    <a href="dashboard.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Dashboard</a>
                    <a href="announcements.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Announcements</a>
                    <a href="residents.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'residents.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Residents</a>
                    <a href="profile.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">Profile</a>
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

    <!-- Main Content - SAME CONTAINER AS ANNOUNCEMENTS.PHP -->
    <div class="px-4 sm:px-6 lg:px-8 py-8">

        <!-- Welcome Banner - MAS MALIIT, KATULAD NG ANNOUNCEMENTS.PHP -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">👥 Resident Management</h1>
                    <p class="text-white/90 text-lg">View and manage all registered residents.</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-users text-4xl"></i>
                </div>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <a href="?status=all" class="stats-card <?php echo $status_filter == 'all' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Total Residents</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $total_residents['total']; ?></p>
            </a>
            <a href="?status=active" class="stats-card <?php echo $status_filter == 'active' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Active</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $active_count['total']; ?></p>
            </a>
            <a href="?status=pending" class="stats-card <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Pending</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $pending_count['total']; ?></p>
            </a>
            <a href="?status=inactive" class="stats-card <?php echo $status_filter == 'inactive' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Inactive</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $inactive_count['total']; ?></p>
            </a>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?status=all&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="filter-tab <?php echo $status_filter == 'all' ? 'active' : ''; ?>">All Residents</a>
            <a href="?status=active&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="filter-tab <?php echo $status_filter == 'active' ? 'active' : ''; ?>">Active</a>
            <a href="?status=pending&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="filter-tab <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="?status=inactive&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="filter-tab <?php echo $status_filter == 'inactive' ? 'active' : ''; ?>">Inactive</a>
        </div>

        <!-- Search Bar -->
        <div class="search-bar">
            <form method="GET" action="" class="flex flex-wrap gap-3 items-end">
                <input type="hidden" name="status" value="<?= $status_filter ?>">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Search</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                        placeholder="Name, email, or ID number..."
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:border-primary focus:outline-none">
                </div>
                <div class="w-32">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Gender</label>
                    <select name="gender" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        <option value="">All</option>
                        <option value="Male" <?= $gender_filter == 'Male' ? 'selected' : '' ?>>Male</option>
                        <option value="Female" <?= $gender_filter == 'Female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="w-40">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">ID Type</label>
                    <select name="id_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg">
                        <option value="">All</option>
                        <?php while ($id_type = $id_types_result->fetch_assoc()): ?>
                            <option value="<?= htmlspecialchars($id_type['valid_id_type']) ?>" <?= $id_type_filter == $id_type['valid_id_type'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($id_type['valid_id_type']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-search mr-2"></i> Filter
                    </button>
                    <a href="residents.php?status=<?= $status_filter ?>" class="text-gray-500 px-3 py-2 hover:text-primary transition">
                        <i class="fas fa-undo-alt"></i> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Results Count -->
        <div class="flex justify-between items-center mb-4">
            <p class="text-sm text-gray-500">
                <i class="fas fa-users mr-1"></i> Showing <?= $residents->num_rows ?> of <?= $total_rows ?> residents
            </p>
        </div>

        <!-- Residents List - SAME CONTENT CARD STYLE AS ANNOUNCEMENTS.PHP -->
        <div class="content-card">
            <div class="section-header">
                <span class="indicator"></span>
                <h2 class="text-xl font-bold text-primary-dark">
                    <?php echo ucfirst($status_filter); ?> Residents
                </h2>
            </div>

            <?php if ($residents && $residents->num_rows > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php while ($row = $residents->fetch_assoc()): ?>
                        <div class="resident-card">
                            <div class="flex items-start gap-3">
                                <div class="flex-shrink-0">
                                    <?php if (!empty($row['profile_photo']) && file_exists(__DIR__ . '/../' . $row['profile_photo'])): ?>
                                        <img src="../<?= $row['profile_photo'] ?>" class="w-14 h-14 rounded-full object-cover border-2 border-primary">
                                    <?php else: ?>
                                        <div class="w-14 h-14 rounded-full bg-primary/20 flex items-center justify-center border-2 border-primary">
                                            <i class="fas fa-user text-primary text-2xl"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1">
                                    <div class="flex items-center justify-between flex-wrap gap-1">
                                        <h3 class="font-bold text-gray-800"><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></h3>
                                        <span class="status-badge <?= $row['status'] == 'active' ? 'status-active' : ($row['status'] == 'inactive' ? 'status-inactive' : 'status-pending') ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        <i class="fas fa-envelope mr-1"></i> <?= htmlspecialchars($row['email']) ?>
                                    </p>

                                    <?php if (!empty($row['valid_id_type'])): ?>
                                        <div class="mt-2">
                                            <span class="id-badge">
                                                <i class="fas fa-id-card"></i> <?= htmlspecialchars($row['valid_id_type']) ?>
                                            </span>
                                            <span class="text-xs text-gray-500 ml-2">
                                                <?= htmlspecialchars($row['valid_id_number']) ?>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-xs text-gray-400 mt-1">
                                            <i class="fas fa-id-card"></i> No valid ID on file
                                        </p>
                                    <?php endif; ?>

                                    <div class="flex gap-2 mt-3">
                                        <a href="view_details.php?id=<?= $row['id'] ?>"
                                            class="btn-outline text-xs px-3 py-1 no-underline">
                                            <i class="fas fa-eye mr-1"></i> View
                                        </a>
                                        <button onclick="viewValidID(<?= $row['id'] ?>, '<?= htmlspecialchars($row['valid_id_file']) ?>')"
                                            class="btn-outline text-xs px-3 py-1"
                                            <?= empty($row['valid_id_file']) ? 'disabled style="opacity:0.5; cursor:not-allowed;"' : '' ?>>
                                            <i class="fas fa-id-card mr-1"></i> View ID
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="flex justify-center items-center gap-2 mt-6 pt-4 border-t border-gray-100">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="pagination-btn"><i class="fas fa-chevron-left"></i> Previous</a>
                        <?php endif; ?>
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="pagination-btn pagination-active"><?= $i ?></span>
                            <?php else: ?>
                                <a href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="pagination-btn"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>&gender=<?= urlencode($gender_filter) ?>&id_type=<?= urlencode($id_type_filter) ?>" class="pagination-btn">Next <i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-users-slash"></i>
                    </div>
                    <h3 class="text-xl font-bold text-primary-dark mb-2">No Residents Found</h3>
                    <p class="text-gray-500 font-light">There are no <?php echo $status_filter; ?> residents at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer - SAME AS ANNOUNCEMENTS.PHP -->
    <footer class="nav-gradient text-white py-6">
        <div class="text-center">
            <p class="text-white/80 text-sm">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>

    <!-- Modal for View Resident Details -->
    <div id="residentModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-gray-100 px-6 py-4 flex justify-between items-center">
                <h3 class="text-xl font-bold text-primary-dark">Resident Details</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <div id="modalContent" class="p-6">
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-3xl text-primary"></i>
                    <p class="mt-2 text-gray-500">Loading...</p>
                </div>
            </div>
        </div>
    </div>

    <div id="validIdModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl max-w-lg w-full">
            <div class="sticky top-0 bg-white border-b border-gray-100 px-6 py-4 flex justify-between items-center">
                <h3 class="text-xl font-bold text-primary-dark">Valid ID</h3>
                <button onclick="closeValidIdModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <div id="validIdContent" class="p-6 text-center">
                <img id="validIdImage" src="" class="max-w-full max-h-96 mx-auto rounded-lg">
                <p id="validIdText" class="text-gray-500 mt-4">No ID uploaded</p>
            </div>
        </div>
    </div>

    <script>
        function viewResident(id) {
            const modal = document.getElementById('residentModal');
            const modalContent = document.getElementById('modalContent');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modalContent.innerHTML = `<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-3xl text-primary"></i><p class="mt-2 text-gray-500">Loading resident details...</p></div>`;

            fetch(`get_resident_details.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const r = data.resident;
                        modalContent.innerHTML = `
                            <div class="flex items-center gap-4 mb-6">
                                <div class="w-24 h-24 rounded-full bg-primary/20 flex items-center justify-center">
                                    ${r.profile_photo ? `<img src="../${r.profile_photo}" class="w-24 h-24 rounded-full object-cover">` : `<i class="fas fa-user text-primary text-4xl"></i>`}
                                </div>
                                <div>
                                    <h2 class="text-2xl font-bold text-gray-800">${r.first_name} ${r.last_name}</h2>
                                    <p class="text-gray-500">${r.email}</p>
                                    <span class="status-badge ${r.status === 'active' ? 'status-active' : (r.status === 'inactive' ? 'status-inactive' : 'status-pending')} mt-1 inline-block">${r.status.charAt(0).toUpperCase() + r.status.slice(1)}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Phone Number</p><p class="font-medium">${r.phone || 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Gender</p><p class="font-medium">${r.gender || 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Birth Date</p><p class="font-medium">${r.birth_date ? new Date(r.birth_date).toLocaleDateString() : 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Occupation</p><p class="font-medium">${r.occupation || 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3 md:col-span-2"><p class="text-xs text-gray-500">Address</p><p class="font-medium">${r.address || 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Valid ID Type</p><p class="font-medium">${r.valid_id_type || 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Valid ID Number</p><p class="font-medium">${r.valid_id_number || 'Not provided'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Vaccination Status</p><p class="font-medium ${r.vaccination_status ? 'text-green-600' : 'text-red-500'}">${r.vaccination_status ? '✅ Vaccinated' : '❌ Not vaccinated'}</p></div>
                                <div class="bg-gray-50 rounded-lg p-3"><p class="text-xs text-gray-500">Member Since</p><p class="font-medium">${new Date(r.created_at).toLocaleDateString()}</p></div>
                            </div>
                        `;
                    } else {
                        modalContent.innerHTML = `<div class="text-center py-8"><i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-3"></i><p class="text-gray-500">${data.message}</p></div>`;
                    }
                })
                .catch(error => {
                    modalContent.innerHTML = `<div class="text-center py-8"><i class="fas fa-exclamation-triangle text-red-500 text-4xl mb-3"></i><p class="text-gray-500">Failed to load resident details.</p></div>`;
                });
        }

        function viewValidID(id, filename) {
            if (!filename) {
                alert('No valid ID uploaded for this resident.');
                return;
            }
            const modal = document.getElementById('validIdModal');
            const img = document.getElementById('validIdImage');
            const text = document.getElementById('validIdText');

            const fileExt = filename.split('.').pop().toLowerCase();
            if (fileExt === 'pdf') {
                img.style.display = 'none';
                text.innerHTML = `<a href="../uploads/valid_ids/${filename}" target="_blank" class="text-primary underline">View PDF Document</a>`;
            } else {
                img.style.display = 'block';
                img.src = `../uploads/valid_ids/${filename}`;
                text.innerHTML = '';
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeModal() {
            document.getElementById('residentModal').classList.add('hidden');
            document.getElementById('residentModal').classList.remove('flex');
        }

        function closeValidIdModal() {
            document.getElementById('validIdModal').classList.add('hidden');
            document.getElementById('validIdModal').classList.remove('flex');
        }

        document.getElementById('residentModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        document.getElementById('validIdModal').addEventListener('click', function(e) {
            if (e.target === this) closeValidIdModal();
        });
    </script>
</body>

</html>