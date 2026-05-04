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

        /* Staff Portal Color Palette */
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

        .bg-primary-dark { background-color: var(--primary-dark); }
        .bg-primary { background-color: var(--primary); }
        .bg-secondary { background-color: var(--secondary); }
        .bg-accent { background-color: var(--accent); }
        .text-primary-dark { color: var(--primary-dark); }
        .text-primary { color: var(--primary); }
        .border-primary { border-color: var(--primary); }

        body {
            background-color: var(--bg-light);
            color: var(--text-dark);
        }

        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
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

        /* Stats Cards - READ ONLY (no cursor, no hover effect) */
        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border-bottom: 4px solid var(--primary);
            display: block;
        }

        /* No hover effect, no cursor pointer - READ ONLY */
        .stats-card:hover {
            transform: none;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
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

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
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

        /* Back Button */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: whitesmoke;
            color: black;
            padding: 0.5rem 1.25rem;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(30, 2, 2, 0.82);
            margin-bottom: 1.5rem;
            text-decoration: none;
        }

        .btn-back:hover {
            background: var(--secondary);
            color: var(--primary-dark);
            transform: translateX(-5px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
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

        /* DROPDOWN FILTER - REPLACES FILTER TABS */
        .filter-dropdown {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .filter-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: var(--text-dark);
        }

        .filter-select {
            padding: 0.5rem 2rem 0.5rem 1rem;
            border-radius: 30px;
            font-weight: 500;
            background: white;
            border: 1px solid var(--gray-soft);
            color: var(--text-dark);
            cursor: pointer;
            font-size: 0.875rem;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3E%3Cpath stroke='%236B7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.75rem center;
            background-size: 1.25rem;
        }

        .filter-select:hover {
            border-color: var(--primary);
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--primary);
            ring: 2px solid var(--primary);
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

        /* Footer */
        footer {
            margin-top: 3rem;
        }
    </style>
</head>

<body>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Back Button -->
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Dashboard</span>
        </a>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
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

        <!-- Stats Cards - READ ONLY (not clickable) -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 my-8">
            <div class="stats-card <?php echo $status_filter == 'pending' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Pending</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $pending_count['total']; ?></p>
            </div>
            <div class="stats-card <?php echo $status_filter == 'confirmed' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Confirmed</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $confirmed_count['total']; ?></p>
            </div>
            <div class="stats-card <?php echo $status_filter == 'completed' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Completed</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $completed_count['total']; ?></p>
            </div>
            <div class="stats-card <?php echo $status_filter == 'cancelled' ? 'active' : ''; ?>">
                <p class="text-sm text-gray-500 font-medium">Cancelled</p>
                <p class="text-3xl font-bold text-primary-dark"><?php echo $cancelled_count['total']; ?></p>
            </div>
        </div>

        <!-- DROPDOWN FILTER - replaces filter tabs -->
        <div class="filter-dropdown">
            <span class="filter-label">
                <i class="fas fa-filter mr-1 text-primary"></i> Filter by status:
            </span>
            <select id="statusFilter" class="filter-select" onchange="window.location.href='?status=' + this.value">
                <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Appointments</option>
                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
        </div>

        <!-- Success/Error Messages -->
        <?php if (isset($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-4">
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

    <footer class="nav-gradient text-white py-6">
        <div class="text-center">
            <p class="text-white/80 text-sm">© <?php echo date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>

</body>

</html>