<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../public/login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$message = '';
$error = '';

// Handle appointment status update
if (isset($_POST['update_status'])) {
    $appointment_id = $_POST['appointment_id'];
    $new_status = $_POST['new_status'];
    
    $update = $conn->query("UPDATE certificate_requests SET appointment_status = '$new_status' WHERE id = $appointment_id");
    
    if ($update) {
        $message = "Appointment status updated to " . ucfirst($new_status) . "!";
    } else {
        $error = "Failed to update appointment status.";
    }
}

// Get filter status from URL
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query based on filter
$query = "SELECT cr.*, u.first_name, u.last_name, u.email 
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
            cr.created_at DESC";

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
    <title>Manage Appointments - Admin - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
        }
        
        body {
            background: linear-gradient(135deg, #0f1219 0%, #1a1f2e 100%);
            min-height: 100vh;
        }
        
        .glass-card {
            background: #1a1f2e;
            border: 1px solid #3a4155;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
        }
        
        .stats-card {
            background: #1a1f2e;
            border: 1px solid #3a4155;
            border-radius: 16px;
            padding: 1.5rem;
            border-bottom: 4px solid var(--accent);
        }
        
        .appointment-row {
            background: #1a1f2e;
            border: 1px solid #3a4155;
            transition: all 0.3s;
        }
        
        .appointment-row:hover {
            border-color: var(--accent);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-confirmed { background: #DBEAFE; color: #1E40AF; }
        .status-completed { background: #D1FAE5; color: #065F46; }
        .status-cancelled { background: #FEE2E2; color: #991B1B; }
        
        .btn-primary {
            background: var(--accent);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        .btn-primary:hover { background: #6B8E23; }
        
        .btn-outline {
            background: transparent;
            border: 1px solid var(--accent);
            color: var(--text-light);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-outline:hover { background: var(--accent); color: white; }
        
        .filter-tab {
            padding: 0.5rem 1.5rem;
            border-radius: 30px;
            background: #1a1f2e;
            border: 1px solid #3a4155;
            color: var(--text-muted);
            transition: all 0.3s;
        }
        .filter-tab:hover { border-color: var(--accent); color: white; }
        .filter-tab.active { background: var(--accent); color: white; border-color: var(--accent); }
        
        .transaction-code {
            font-family: monospace;
            background: #2d3345;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            color: var(--accent);
            font-weight: 600;
        }
    </style>
</head>
<body class="p-4">
    <div class="max-w-7xl mx-auto">
        <!-- Back to Dashboard -->
        <a href="dashboard.php" class="inline-flex items-center text-white/80 hover:text-white mb-4 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
        </a>
        
        <!-- Header -->
        <div class="glass-card p-6 mb-6">
            <h1 class="text-3xl font-bold text-white flex items-center">
                <i class="fas fa-calendar-check mr-3 text-accent"></i>
                Appointment Management
            </h1>
            <p class="text-muted mt-2">Manage all resident appointments</p>
        </div>
        
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i> <?= $message ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
            <div class="stats-card">
                <p class="text-sm text-muted">Pending</p>
                <p class="text-2xl font-bold text-white"><?= $pending_count['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-muted">Confirmed</p>
                <p class="text-2xl font-bold text-white"><?= $confirmed_count['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-muted">Completed</p>
                <p class="text-2xl font-bold text-white"><?= $completed_count['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-muted">Cancelled</p>
                <p class="text-2xl font-bold text-white"><?= $cancelled_count['total'] ?></p>
            </div>
        </div>
        
        <!-- Filter Tabs -->
        <div class="flex flex-wrap gap-2 mb-6">
            <a href="?status=all" class="filter-tab <?= $status_filter == 'all' ? 'active' : '' ?>">All</a>
            <a href="?status=pending" class="filter-tab <?= $status_filter == 'pending' ? 'active' : '' ?>">Pending</a>
            <a href="?status=confirmed" class="filter-tab <?= $status_filter == 'confirmed' ? 'active' : '' ?>">Confirmed</a>
            <a href="?status=completed" class="filter-tab <?= $status_filter == 'completed' ? 'active' : '' ?>">Completed</a>
            <a href="?status=cancelled" class="filter-tab <?= $status_filter == 'cancelled' ? 'active' : '' ?>">Cancelled</a>
        </div>
        
        <!-- Appointments Table -->
        <div class="glass-card p-6 overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="text-left text-muted border-b border-dark">
                        <th class="pb-3">Transaction Code</th>
                        <th class="pb-3">Resident</th>
                        <th class="pb-3">Document</th>
                        <th class="pb-3">Preferred Schedule</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($appointments && $appointments->num_rows > 0): ?>
                        <?php while ($row = $appointments->fetch_assoc()): ?>
                            <tr class="border-b border-dark">
                                <td class="py-3">
                                    <span class="transaction-code"><?= htmlspecialchars($row['transaction_code']) ?></span>
                                </td>
                                <td class="py-3 text-white">
                                    <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                                </td>
                                <td class="py-3 text-white">
                                    <?= htmlspecialchars($row['appointment_type']) ?>
                                </td>
                                <td class="py-3 text-white">
                                    <?= date('M d, Y', strtotime($row['preferred_date'])) ?><br>
                                    <span class="text-sm text-muted"><?= date('h:i A', strtotime($row['preferred_time'])) ?></span>
                                </td>
                                <td class="py-3">
                                    <span class="status-badge status-<?= $row['appointment_status'] ?>">
                                        <?= ucfirst($row['appointment_status']) ?>
                                    </span>
                                </td>
                                <td class="py-3">
                                    <?php if ($row['appointment_status'] == 'pending'): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="confirmed">
                                            <button type="submit" name="update_status" class="btn-primary text-sm mr-1">
                                                Confirm
                                            </button>
                                        </form>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="cancelled">
                                            <button type="submit" name="update_status" class="btn-outline text-sm">
                                                Cancel
                                            </button>
                                        </form>
                                    <?php elseif ($row['appointment_status'] == 'confirmed'): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="appointment_id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="new_status" value="completed">
                                            <button type="submit" name="update_status" class="btn-primary text-sm">
                                                Mark Completed
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-8">No appointments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>