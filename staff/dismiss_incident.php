<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';


// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: login.php');
    exit;
}

if(!isset($_GET['id'])) {
    header('Location: incidents.php');
    exit;
}

$incident_id = intval($_GET['id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';

// Get incident details
$incident = $conn->query("SELECT * FROM incident_reports WHERE id = $incident_id")->fetch_assoc();

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reason = $conn->real_escape_string($_POST['dismiss_reason']);
    
    $conn->query("UPDATE incident_reports SET 
                  status = 'dismissed', 
                  updated_at = NOW(),
                  resolution_notes = CONCAT(IFNULL(resolution_notes,''), '\n\nDismissed: $reason')
                  WHERE id = $incident_id");
    
    $_SESSION['success'] = "Case dismissed successfully!";
    header('Location: view-incident.php?id=' . $incident_id);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dismiss Case - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .text-olive { color: #556B2F; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="mb-4">
            <a href="view-incident.php?id=<?php echo $incident_id; ?>" class="text-olive hover:underline">
                <i class="fas fa-arrow-left mr-2"></i>Back to Incident
            </a>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-olive text-white px-6 py-4">
                <h2 class="text-xl font-bold">Dismiss Case</h2>
            </div>
            
            <div class="p-6">
                <div class="mb-4 p-4 bg-red-50 rounded-lg">
                    <p class="text-sm text-red-800">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        You are dismissing case: <strong><?php echo htmlspecialchars($incident['case_number'] ?? 'N/A'); ?></strong>
                    </p>
                </div>
                
                <form method="POST">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Dismissal</label>
                        <textarea name="dismiss_reason" rows="5" required
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive"
                                  placeholder="Enter reason for dismissal..."></textarea>
                    </div>
                    
                    <div class="flex space-x-4">
                        <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700" onclick="return confirm('Are you sure you want to dismiss this case?')">
                            <i class="fas fa-times-circle mr-2"></i>Dismiss Case
                        </button>
                        <a href="view-incident.php?id=<?php echo $incident_id; ?>" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>