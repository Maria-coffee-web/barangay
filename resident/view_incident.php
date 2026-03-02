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

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: incident_reports.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$incident_id = intval($_GET['id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get incident details (ensure it belongs to the logged-in resident)
$query = "SELECT * FROM incident_reports WHERE id = ? AND complainant_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $incident_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: incident_reports.php');
    exit;
}

$incident = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Details - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-primary { background-color: #144425; }
        .text-primary { color: #144425; }
        
        .status-pending { background-color: #FEF3C7; color: #92400E; }
        .status-in_progress { background-color: #DBEAFE; color: #1E40AF; }
        .status-resolved { background-color: #D1FAE5; color: #065F46; }
        .status-closed { background-color: #E5E7EB; color: #374151; }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-primary text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    <span class="text-xl font-bold">Barangay San Roque</span>
                </div>
                <a href="logout.php" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-lg">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <!-- Back Button -->
        <div class="mb-4">
            <a href="incident_reports.php" class="text-gray-600 hover:text-primary inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Incident Reports
            </a>
        </div>

        <!-- Incident Details Card -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-primary text-white px-6 py-4">
                <h2 class="text-xl font-bold">Incident Report Details</h2>
            </div>
            
            <div class="p-6">
                <!-- Status -->
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <span class="text-sm text-gray-500">Status</span>
                        <div>
                            <span class="px-3 py-1 text-sm rounded-full status-<?= $incident['status'] ?>">
                                <?php 
                                $status = $incident['status'];
                                if ($status == 'in_progress') echo 'In Progress';
                                else echo ucfirst($status);
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="text-sm text-gray-500">Reported on</span>
                        <div class="font-medium"><?= date('F j, Y \a\t g:i A', strtotime($incident['created_at'])) ?></div>
                    </div>
                </div>

                <div class="space-y-4">
                    <!-- Incident Type -->
                    <div>
                        <span class="text-sm text-gray-500">Incident Type</span>
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($incident['incident_type']) ?></p>
                    </div>

                    <!-- Location -->
                    <div>
                        <span class="text-sm text-gray-500">Location</span>
                        <p class="font-medium text-gray-800"><?= htmlspecialchars($incident['location']) ?></p>
                    </div>

                    <!-- Description -->
                    <div>
                        <span class="text-sm text-gray-500">Description</span>
                        <div class="bg-gray-50 p-4 rounded-lg mt-1">
                            <p class="text-gray-700 whitespace-pre-line"><?= nl2br(htmlspecialchars($incident['description'])) ?></p>
                        </div>
                    </div>

                    <!-- Updates -->
                    <?php if ($incident['remarks']): ?>
                    <div>
                        <span class="text-sm text-gray-500">Barangay Updates</span>
                        <div class="bg-blue-50 p-4 rounded-lg mt-1">
                            <p class="text-gray-700"><?= nl2br(htmlspecialchars($incident['remarks'])) ?></p>
                            <?php if ($incident['updated_at']): ?>
                                <p class="text-xs text-gray-500 mt-2">Last updated: <?= date('F j, Y \a\t g:i A', strtotime($incident['updated_at'])) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Resolution -->
                    <?php if ($incident['resolved_at']): ?>
                    <div>
                        <span class="text-sm text-gray-500">Resolved on</span>
                        <p class="font-medium text-gray-800"><?= date('F j, Y \a\t g:i A', strtotime($incident['resolved_at'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Back Button -->
                <div class="mt-8">
                    <a href="incident_reports.php" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 inline-flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>