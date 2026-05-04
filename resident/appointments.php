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

        /* Olive green colors - SAME AS book_appointment.php */
        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-olive {
            background-color: var(--olive);
        }

        .bg-olive-light {
            background-color: var(--olive-light);
        }

        .bg-olive-soft {
            background-color: var(--olive-soft);
        }

        .text-olive {
            color: var(--olive);
        }

        .text-olive-light {
            color: var(--olive-light);
        }

        .border-olive {
            border-color: var(--olive);
        }

        /* Body background - SAME AS book_appointment.php */
        body {
            background: linear-gradient(135deg, var(--olive) 0%, var(--olive-light) 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        /* Content card - SAME AS book_appointment.php */
        .content-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            max-width: 1280px;
            margin: 0 auto;
        }

        /* Stats cards */
        .stats-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid #d1d5db;
            border-bottom: 4px solid var(--olive);
        }

        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
        }

        /* Appointment cards */
        .appointment-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            border: 1px solid var(--gray-soft);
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

        /* Status badges */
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

        /* Transaction code */
        .transaction-code {
            font-family: monospace;
            background: #f3f4f6;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-weight: 600;
            color: var(--olive);
        }

        /* Back button - SAME AS book_appointment.php */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            color: var(--olive);
            padding: 0.5rem 1.25rem;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }

        .btn-back:hover {
            background: var(--olive-soft);
            color: white;
            transform: translateX(-5px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        /* Primary button - SAME AS book_appointment.php */
        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.5rem 1.25rem;
            border-radius: 30px;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -5px rgba(85, 107, 47, 0.3);
        }

        /* Title style */
        .page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--olive);
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: #6B7280;
            margin-bottom: 1.5rem;
        }
    </style>
</head>

<body>
    <div class="max-w-7xl mx-auto">
        <!-- Back Button - SAME AS book_appointment.php -->
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> 
            <span>Back to Dashboard</span>
        </a>

        <!-- Main Content Card - SAME AS book_appointment.php -->
        <div class="content-card">
            <!-- Header - NO NAVIGATION BAR, just title and new appointment button -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
                <div>
                    <h1 class="page-title">📋 My Appointments</h1>
                    <p class="page-subtitle">View and manage your appointment requests</p>
                </div>
                <a href="book_appointment.php" class="btn-primary">
                    <i class="fas fa-plus"></i> New Appointment
                </a>
            </div>

            <!-- Stats Cards Grid -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Pending</span>
                        <i class="fas fa-clock text-yellow-500"></i>
                    </div>
                    <p class="text-2xl font-bold text-gray-800"><?= $pending_count['total'] ?></p>
                </div>
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Confirmed</span>
                        <i class="fas fa-check-circle text-blue-500"></i>
                    </div>
                    <p class="text-2xl font-bold text-gray-800"><?= $confirmed_count['total'] ?></p>
                </div>
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Completed</span>
                        <i class="fas fa-check-double text-green-500"></i>
                    </div>
                    <p class="text-2xl font-bold text-gray-800"><?= $completed_count['total'] ?></p>
                </div>
                <div class="stats-card">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-gray-500 text-sm font-medium">Cancelled</span>
                        <i class="fas fa-times-circle text-red-500"></i>
                    </div>
                    <p class="text-2xl font-bold text-gray-800"><?= $cancelled_count['total'] ?></p>
                </div>
            </div>

            <!-- Appointments List -->
            <?php if ($appointments && $appointments->num_rows > 0): ?>
                <div class="space-y-4">
                    <?php while ($row = $appointments->fetch_assoc()): ?>
                        <div class="appointment-card <?= $row['appointment_status'] ?>">
                            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center gap-3 mb-2">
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
                    <a href="book_appointment.php" class="inline-flex items-center mt-4 btn-primary">
                        <i class="fas fa-calendar-check mr-2"></i> Book Appointment
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>