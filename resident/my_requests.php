<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is resident
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get all requests for this resident
$requests = $conn->query("SELECT * FROM certificate_requests WHERE user_id = $user_id ORDER BY created_at DESC");

// Get counts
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
    <title>My Requests - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }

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

        .transaction-code {
            font-family: monospace;
            background: #f3f4f6;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-weight: 600;
            color: var(--olive);
        }

        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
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
            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-3xl font-bold text-olive">📋 My Certificate Requests</h1>
                <a href="book_appointment.php" class="btn-primary">
                    <i class="fas fa-plus mr-2"></i> Request New
                </a>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Pending</p>
                    <p class="text-2xl font-bold text-olive"><?= $pending_count['total'] ?? 0 ?></p>
                </div>
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Confirmed</p>
                    <p class="text-2xl font-bold text-olive"><?= $confirmed_count['total'] ?? 0 ?></p>
                </div>
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Completed</p>
                    <p class="text-2xl font-bold text-olive"><?= $completed_count['total'] ?? 0 ?></p>
                </div>
                <div class="stats-card">
                    <p class="text-sm text-gray-500">Cancelled</p>
                    <p class="text-2xl font-bold text-olive"><?= $cancelled_count['total'] ?? 0 ?></p>
                </div>
            </div>

            <!-- Requests Table -->
            <div class="overflow-x-auto">
                <?php if ($requests && $requests->num_rows > 0): ?>
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-gray-600 border-b border-gray-200">
                                <th class="pb-3">Transaction Code</th>
                                <th class="pb-3">Document Type</th>
                                <th class="pb-3">Date Requested</th>
                                <th class="pb-3">Status</th>
                                <th class="pb-3">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $requests->fetch_assoc()): ?>
                                <tr class="border-b border-gray-200 hover:bg-gray-50">
                                    <td class="py-3">
                                        <span class="transaction-code">
                                            <?php 
                                            if (!empty($row['transaction_code'])) {
                                                echo htmlspecialchars($row['transaction_code']);
                                            } elseif (!empty($row['tracking_code'])) {
                                                echo htmlspecialchars($row['tracking_code']);
                                            } else {
                                                echo 'N/A';
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        <?php 
                                        if (!empty($row['appointment_type'])) {
                                            echo htmlspecialchars($row['appointment_type']);
                                        } elseif (!empty($row['certificate_type'])) {
                                            echo htmlspecialchars($row['certificate_type']);
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td class="py-3">
                                        <?= date('M d, Y', strtotime($row['created_at'] ?? 'now')) ?>
                                    </td>
                                    <td class="py-3">
                                        <span class="status-badge status-<?= $row['appointment_status'] ?? 'pending' ?>">
                                            <?= ucfirst($row['appointment_status'] ?? 'pending') ?>
                                        </span>
                                    </td>
                                    <td class="py-3">
                                        <?php if (($row['appointment_status'] ?? '') == 'completed'): ?>
                                            <a href="download.php?id=<?= $row['id'] ?>" class="text-olive hover:text-olive-light mr-3">
                                                <i class="fas fa-download"></i> PDF
                                            </a>
                                        <?php endif; ?>
                                        <a href="view_request.php?id=<?= $row['id'] ?>" class="text-olive hover:text-olive-light">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="text-center py-12">
                        <div class="w-20 h-20 bg-olive-soft rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-file-alt text-olive text-3xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">No Requests Yet</h3>
                        <p class="text-gray-600">Book your first appointment now!</p>
                        <a href="book_appointment.php" class="inline-block mt-4 btn-primary">
                            Book Appointment
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>