<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is resident
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: ../public/login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$user_id = $_SESSION['user_id'];

// Get all appointments of the resident
$appointments = $conn->query("
    SELECT * FROM certificate_requests 
    WHERE user_id = $user_id 
    ORDER BY 
        CASE appointment_status
            WHEN 'pending' THEN 1
            WHEN 'confirmed' THEN 2
            WHEN 'completed' THEN 3
            WHEN 'cancelled' THEN 4
        END,
        created_at DESC
");

// Get counts for stats
$pending_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id AND appointment_status = 'pending'")->fetch_assoc();
$confirmed_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id AND appointment_status = 'confirmed'")->fetch_assoc();
$completed_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id AND appointment_status = 'completed'")->fetch_assoc();
$cancelled_count = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id AND appointment_status = 'cancelled'")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
        }

        body {
            background: linear-gradient(135deg, #667a4c 0%, #556B2F 100%);
            min-height: 100vh;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-bottom: 4px solid var(--olive);
        }

        .appointment-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid #e5e7eb;
            transition: all 0.3s;
            border-left: 6px solid transparent;
        }

        .appointment-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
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

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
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

        .transaction-code {
            font-family: monospace;
            background: #f3f4f6;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-weight: 600;
            color: var(--olive);
        }
    </style>
</head>

<body class="p-4">
    <div class="max-w-7xl mx-auto">
        <!-- Back to Dashboard -->
        <a href="dashboard.php" class="inline-flex items-center text-white mb-4 hover:text-white/80">
            <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
        </a>

        <!-- Main Card -->
        <div class="glass-card p-8">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-3xl font-bold text-olive">📋 My Appointments</h1>
                <a href="book_appointment.php" class="bg-olive text-white px-4 py-2 rounded-lg hover:bg-olive-light transition">
                    <i class="fas fa-plus mr-2"></i> New Appointment
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Pending</p>
                    <p class="text-2xl font-bold text-olive"><?= $pending_count['total'] ?></p>
                </div>
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Confirmed</p>
                    <p class="text-2xl font-bold text-olive"><?= $confirmed_count['total'] ?></p>
                </div>
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Completed</p>
                    <p class="text-2xl font-bold text-olive"><?= $completed_count['total'] ?></p>
                </div>
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Cancelled</p>
                    <p class="text-2xl font-bold text-olive"><?= $cancelled_count['total'] ?></p>
                </div>
            </div>

            <!-- Appointments List -->
            <?php if ($appointments && $appointments->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($row = $appointments->fetch_assoc()): ?>
                        <div class="appointment-card <?= $row['appointment_status'] ?>">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex items-center gap-3 mb-2">
                                        <span class="transaction-code"><?= htmlspecialchars($row['transaction_code']) ?></span>
                                        <span class="status-badge status-<?= $row['appointment_status'] ?>">
                                            <?= ucfirst($row['appointment_status']) ?>
                                        </span>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($row['appointment_type']) ?></h3>
                                    <p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($row['notes']) ?></p>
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
                                    </div>
                                </div>
                                <?php if ($row['appointment_status'] == 'confirmed'): ?>
                                    <div class="md:text-right">
                                        <p class="text-sm font-semibold text-green-600">
                                            <i class="fas fa-check-circle mr-1"></i> Approved
                                        </p>
                                    </div>
                                <?php elseif ($row['appointment_status'] == 'completed'): ?>
                                    <div class="md:text-right">
                                        <p class="text-sm font-semibold text-blue-600">
                                            <i class="fas fa-check-double mr-1"></i> Completed
                                        </p>
                                    </div>
                                <?php elseif ($row['appointment_status'] == 'cancelled'): ?>
                                    <div class="md:text-right">
                                        <p class="text-sm font-semibold text-red-600">
                                            <i class="fas fa-times-circle mr-1"></i> Cancelled
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-12">
                    <div class="w-20 h-20 bg-olive-soft rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-calendar-times text-olive text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-gray-800 mb-2">No Appointments Yet</h3>
                    <p class="text-gray-600">Book your first appointment now!</p>
                    <a href="book_appointment.php" class="inline-block mt-4 bg-olive text-black px-6 py-2 rounded-lg hover:bg-olive-light transition">
                        <i class="fas fa-calendar-check mr-2"></i> Book Appointment
                        </button>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>