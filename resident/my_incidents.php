<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if logged in as resident
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get status filter from URL
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Base query
$query = "SELECT * FROM incident_reports WHERE complainant_id = ?";

// Add status filter if not 'all'
if ($status_filter != 'all') {
    $query .= " AND status = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("is", $user_id, $status_filter);
} else {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$incidents = $stmt->get_result();

// Get counts for stats
$stats = [
    'pending' => 0,
    'investigating' => 0,
    'resolved' => 0,
    'dismissed' => 0
];

$count_query = "SELECT status, COUNT(*) as count FROM incident_reports WHERE complainant_id = ? GROUP BY status";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();

while ($row = $count_result->fetch_assoc()) {
    $stats[$row['status']] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Incidents - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .text-olive { color: #556B2F; }
        .border-olive { border-color: #556B2F; }
        
        .status-pending { background-color: #FEF3C7; color: #92400E; }
        .status-investigating { background-color: #DBEAFE; color: #1E40AF; }
        .status-resolved { background-color: #D1FAE5; color: #065F46; }
        .status-dismissed { background-color: #FEE2E2; color: #991B1B; }
        
        .stats-card {
            transition: all 0.3s ease;
            border-left: 4px solid #556B2F;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.2);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation (same as dashboard) -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-olive">Barangay San Roque</span>
                </div>
                
                <div class="hidden md:flex items-center space-x-8">
                    <a href="dashboard.php" class="text-gray-600 hover:text-olive transition font-medium">Dashboard</a>
                    <a href="announcements.php" class="text-gray-600 hover:text-olive transition font-medium">Announcements</a>
                    <a href="services.php" class="text-gray-600 hover:text-olive transition font-medium">Services</a>
                    <a href="profile.php" class="text-gray-600 hover:text-olive transition font-medium">Profile</a>
                </div>
                
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition text-sm">
                    <i class="fas fa-sign-out-alt mr-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <!-- Header with Back Button -->
        <div class="mb-6 flex items-center justify-between">
            <a href="dashboard.php" class="text-olive hover:underline inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
            </a>
            <h1 class="text-2xl font-bold text-gray-800">My Incident Reports</h1>
            <div></div> <!-- Spacer -->
        </div>

        <!-- Stats Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
            <div class="bg-white rounded-lg shadow p-4 stats-card border-l-4 border-yellow-400">
                <p class="text-sm text-gray-500">Pending</p>
                <p class="text-2xl font-bold"><?php echo $stats['pending']; ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 stats-card border-l-4 border-blue-400">
                <p class="text-sm text-gray-500">Investigating</p>
                <p class="text-2xl font-bold"><?php echo $stats['investigating']; ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 stats-card border-l-4 border-green-400">
                <p class="text-sm text-gray-500">Resolved</p>
                <p class="text-2xl font-bold"><?php echo $stats['resolved']; ?></p>
            </div>
            <div class="bg-white rounded-lg shadow p-4 stats-card border-l-4 border-red-400">
                <p class="text-sm text-gray-500">Dismissed</p>
                <p class="text-2xl font-bold"><?php echo $stats['dismissed']; ?></p>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="bg-white rounded-lg shadow p-4 mb-6">
            <div class="flex flex-wrap gap-2">
                <a href="?status=all" 
                   class="px-4 py-2 rounded-lg <?php echo $status_filter == 'all' ? 'bg-olive text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition">
                    All
                </a>
                <a href="?status=pending" 
                   class="px-4 py-2 rounded-lg <?php echo $status_filter == 'pending' ? 'bg-yellow-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition">
                    Pending
                </a>
                <a href="?status=investigating" 
                   class="px-4 py-2 rounded-lg <?php echo $status_filter == 'investigating' ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition">
                    Investigating
                </a>
                <a href="?status=resolved" 
                   class="px-4 py-2 rounded-lg <?php echo $status_filter == 'resolved' ? 'bg-green-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition">
                    Resolved
                </a>
                <a href="?status=dismissed" 
                   class="px-4 py-2 rounded-lg <?php echo $status_filter == 'dismissed' ? 'bg-red-500 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'; ?> transition">
                    Dismissed
                </a>
            </div>
        </div>

        <!-- Incidents Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-olive text-white px-6 py-4">
                <h2 class="text-xl font-bold">Incident Reports</h2>
            </div>
            
            <div class="p-6">
                <?php if ($incidents->num_rows > 0): ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Case #</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Incident Type</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date Reported</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $incidents->fetch_assoc()): ?>
                                <tr class="border-t hover:bg-gray-50">
                                    <td class="px-6 py-4 font-mono"><?php echo htmlspecialchars($row['case_number'] ?? 'N/A'); ?></td>
                                    <td class="px-6 py-4"><?php echo htmlspecialchars($row['incident_type']); ?></td>
                                    <td class="px-6 py-4"><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-1 text-xs rounded-full status-<?php echo $row['status']; ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <a href="view_incident.php?id=<?php echo $row['id']; ?>" 
                                           class="text-olive hover:text-olive-light font-medium inline-flex items-center gap-1">
                                            <i class="fas fa-eye"></i>
                                            <span>View Details</span>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-12">
                        <i class="fas fa-exclamation-triangle text-gray-300 text-5xl mb-4"></i>
                        <p class="text-gray-500 text-lg">No incident reports found.</p>
                        <a href="dashboard.php" class="inline-block mt-4 text-olive hover:underline">
                            Back to Dashboard
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>