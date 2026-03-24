<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: login.php');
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

// Handle appointment status update
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_status = $_POST['new_status'];

    $update = $conn->query("UPDATE certificate_requests SET appointment_status = '$new_status' WHERE id = $appointment_id");

    if ($update) {
        $success = "Appointment status updated to " . ucfirst($new_status) . "!";
    } else {
        $error = "Failed to update appointment status.";
    }
}

// Get filter status from URL
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'pending';

// Build query based on filter
$query = "SELECT cr.*, u.first_name, u.last_name, u.email, u.phone 
          FROM certificate_requests cr
          JOIN users u ON cr.user_id = u.id";

if ($status_filter != 'all') {
    $query .= " WHERE cr.appointment_status = '$status_filter'";
}

$query .= " ORDER BY 
            CASE cr.appointment_status
                WHEN 'pending' THEN 1
                WHEN 'confirmed' THEN 2
                WHEN 'completed' THEN 3
                WHEN 'cancelled' THEN 4
            END,
            cr.preferred_date ASC,
            cr.preferred_time ASC";

$appointments = $conn->query($query);

// Get counts for stats
$pending_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE appointment_status = 'pending'")->fetch_assoc();
$confirmed_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE appointment_status = 'confirmed'")->fetch_assoc();
$completed_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE appointment_status = 'completed'")->fetch_assoc();
$cancelled_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE appointment_status = 'cancelled'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Color Palette - exactly like dashboard */
        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --text-light: #F8FAFC;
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
        }

        /* Navigation - exactly like dashboard */
        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        /* Welcome Banner - exactly like dashboard */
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

        /* Stats Cards - exactly like dashboard */
        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-bottom: 4px solid var(--primary);
            cursor: pointer;
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
        }

        .stats-card.active {
            border-bottom-width: 6px;
            background: var(--secondary);
        }

        /* Section Headers */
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

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
        }

        /* Appointment Card */
        .appointment-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid var(--gray-soft);
            transition: all 0.3s ease;
            margin-bottom: 1rem;
            border-left: 6px solid transparent;
        }

        .appointment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
        }

        .appointment-card.pending {
            border-left-color: #F59E0B;
        }

        .appointment-card.confirmed {
            border-left-color: #3B82F6;
        }

        .appointment-card.completed {
            border-left-color: #10B981;
        }

        .appointment-card.cancelled {
            border-left-color: #EF4444;
        }

        /* Status Badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background: #FEF3C7;
            color: #92400E;
        }

        .status-confirmed {
            background: #DBEAFE;
            color: #1E40AF;
        }

        .status-completed {
            background: #D1FAE5;
            color: #065F46;
        }

        .status-cancelled {
            background: #FEE2E2;
            color: #991B1B;
        }

        /* Transaction Code */
        .transaction-code {
            font-family: monospace;
            background: var(--gray-soft);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--primary-dark);
        }

        /* Buttons */
        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-outline {
            background: transparent;
            color: var(--primary-dark);
            border: 2px solid var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        .btn-sm {
            padding: 0.25rem 0.75rem;
            font-size: 0.875rem;
        }

        /* Filter tabs */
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

        /* Empty state */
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
    </style>
</head>

<body class="bg-gray-50">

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

        <!-- Welcome Banner -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">📅 Appointment Management</h1>
                    <p class="text-white/90 text-lg">Manage resident appointments and scheduling.</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-calendar-check text-4xl"></i>
                </div>
            </div>
        </div>

        <!-- Stats Cards - clickable filters -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <a href="?status=pending" class="stats-card <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Pending</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $pending_count['total']; ?></p>
            </a>
            <a href="?status=confirmed" class="stats-card <?php echo $status_filter == 'confirmed' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Confirmed</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $confirmed_count['total']; ?></p>
            </a>
            <a href="?status=completed" class="stats-card <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Completed</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $completed_count['total']; ?></p>
            </a>
            <a href="?status=cancelled" class="stats-card <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Cancelled</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $cancelled_count['total']; ?></p>
            </a>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <a href="?status=all" class="filter-tab <?php echo $status_filter == 'all' ? 'active' : ''; ?>">All Appointments</a>
            <a href="?status=pending" class="filter-tab <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">Pending</a>
            <a href="?status=confirmed" class="filter-tab <?php echo $status_filter == 'confirmed' ? 'active' : ''; ?>">Confirmed</a>
            <a href="?status=completed" class="filter-tab <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">Completed</a>
            <a href="?status=cancelled" class="filter-tab <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">Cancelled</a>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Appointments List -->
        <div class="content-card">
            <div class="section-header">
                <span class="indicator"></span>
                <h2 class="text-xl font-bold text-primary-dark">
                    <?php echo ucfirst($status_filter); ?> Appointments
                </h2>
            </div>

            <?php if ($appointments && $appointments->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($row = $appointments->fetch_assoc()): ?>
                        <div class="appointment-card <?php echo $row['appointment_status']; ?>">
                            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                                <!-- Left side - Resident Info -->
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <span class="transaction-code">
                                            <?php echo htmlspecialchars($row['transaction_code'] ?? 'N/A'); ?>
                                        </span>
                                        <span class="status-badge status-<?php echo $row['appointment_status']; ?>">
                                            <?php echo ucfirst($row['appointment_status']); ?>
                                        </span>
                                    </div>

                                    <h3 class="text-lg font-bold text-primary-dark">
                                        <?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?>
                                    </h3>

                                    <p class="text-sm text-gray-600">
                                        <?php echo htmlspecialchars($row['appointment_type']); ?>
                                    </p>

                                    <div class="flex flex-wrap gap-4 mt-2 text-sm text-gray-500">
                                        <span>
                                            <i class="fas fa-calendar mr-1"></i>
                                            Preferred:
                                            <?php
                                            if (!empty($row['preferred_date'])) {
                                                echo date('M d, Y', strtotime($row['preferred_date']));
                                            } else {
                                                echo '<span class="text-gray-400">Not set</span>';
                                            }
                                            ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-clock mr-1"></i>
                                            <?php
                                            if (!empty($row['preferred_time'])) {
                                                echo date('h:i A', strtotime($row['preferred_time']));
                                            } else {
                                                echo '<span class="text-gray-400">Not set</span>';
                                            }
                                            ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-phone mr-1"></i>
                                            <?php echo htmlspecialchars($row['phone'] ?? 'N/A'); ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Right side - Actions -->
                                <div class="flex flex-wrap gap-2">
                                    <?php if ($row['appointment_status'] == 'pending'): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="new_status" value="confirmed">
                                            <button type="submit" name="update_status" class="btn-primary btn-sm">
                                                <i class="fas fa-check mr-1"></i> Confirm
                                            </button>
                                        </form>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="new_status" value="cancelled">
                                            <button type="submit" name="update_status" class="btn-outline btn-sm">
                                                <i class="fas fa-times mr-1"></i> Cancel
                                            </button>
                                        </form>
                                    <?php elseif ($row['appointment_status'] == 'confirmed'): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="new_status" value="completed">
                                            <button type="submit" name="update_status" class="btn-primary btn-sm">
                                                <i class="fas fa-check-double mr-1"></i> Mark Completed
                                            </button>
                                        </form>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="new_status" value="cancelled">
                                            <button type="submit" name="update_status" class="btn-outline btn-sm">
                                                <i class="fas fa-times mr-1"></i> Cancel
                                            </button>
                                        </form>
                                    <?php elseif ($row['appointment_status'] == 'completed'): ?>
                                        <span class="text-green-600 text-sm font-medium">
                                            <i class="fas fa-check-circle mr-1"></i> Completed
                                        </span>
                                    <?php else: ?>
                                        <span class="text-red-600 text-sm font-medium">
                                            <i class="fas fa-ban mr-1"></i> Cancelled
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <!-- Empty state -->
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <h3 class="text-xl font-bold text-primary-dark mb-2">No Appointments Found</h3>
                    <p class="text-gray-500 font-light">There are no <?php echo $status_filter; ?> appointments at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-white border-t mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Barangay San Roque - Staff Portal</p>
        </div>
    </footer>
</body>

</html>