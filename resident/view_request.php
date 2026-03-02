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

// Check if request ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: my_requests.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$request_id = intval($_GET['id']);

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get request details (ensure it belongs to the logged-in resident)
$query = "SELECT * FROM certificate_requests WHERE id = ? AND user_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $request_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    // Request not found or doesn't belong to this resident
    header('Location: my_requests.php');
    exit;
}

$request = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Details - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .text-olive { color: #556B2F; }
        .border-olive { border-color: #556B2F; }

        .status-badge {
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-pending { background-color: #FEF3C7; color: #92400E; }
        .status-approved { background-color: #D1FAE5; color: #065F46; }
        .status-released { background-color: #DBEAFE; color: #1E40AF; }
        .status-rejected { background-color: #FEE2E2; color: #991B1B; }

        .detail-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }
        .detail-value {
            font-weight: 500;
            color: #1f2937;
        }
    </style>
</head>
<body class="bg-gray-50">

    <!-- Navigation -->
    <nav class="bg-white shadow sticky top-0 z-10">
        <div class="max-w-7xl mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center gap-3">
                <img src="../assets/images/logo.jpg" class="w-10 h-10 rounded-full object-cover border-2 border-olive">
                <span class="text-xl font-bold text-olive">Barangay San Roque</span>
            </div>
            <div class="flex items-center gap-4">
                <a href="dashboard.php" class="text-gray-600 hover:text-olive">Dashboard</a>
                <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <!-- Back Button -->
        <div class="mb-4">
            <a href="my_requests.php" class="text-olive hover:underline inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to My Requests
            </a>
        </div>

        <!-- Request Details Card -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <!-- Header -->
            <div class="bg-olive text-white px-6 py-4 flex justify-between items-center">
                <h2 class="text-xl font-bold">Request Details</h2>
                <span class="status-badge status-<?php echo $request['status']; ?>">
                    <?php echo ucfirst($request['status']); ?>
                </span>
            </div>

            <!-- Content -->
            <div class="p-6">
                <!-- Tracking Code Highlight -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6 border border-gray-200">
                    <p class="detail-label">Tracking Code</p>
                    <p class="text-lg font-mono font-bold text-olive"><?php echo htmlspecialchars($request['tracking_code']); ?></p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Column -->
                    <div class="space-y-4">
                        <div>
                            <p class="detail-label">Certificate Type</p>
                            <p class="detail-value"><?php echo htmlspecialchars($request['certificate_type']); ?></p>
                        </div>

                        <div>
                            <p class="detail-label">Purpose / Notes</p>
                            <p class="detail-value whitespace-pre-line"><?php echo nl2br(htmlspecialchars($request['purpose'])); ?></p>
                        </div>

                        <div>
                            <p class="detail-label">Request Date</p>
                            <p class="detail-value"><?php echo date('F j, Y \a\t g:i A', strtotime($request['request_date'])); ?></p>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-4">
                        <?php if ($request['approved_date']): ?>
                        <div>
                            <p class="detail-label">Approved Date</p>
                            <p class="detail-value"><?php echo date('F j, Y \a\t g:i A', strtotime($request['approved_date'])); ?></p>
                        </div>
                        <?php endif; ?>

                        <?php if ($request['released_date']): ?>
                        <div>
                            <p class="detail-label">Released Date</p>
                            <p class="detail-value"><?php echo date('F j, Y \a\t g:i A', strtotime($request['released_date'])); ?></p>
                        </div>
                        <?php endif; ?>

                        <?php if ($request['remarks']): ?>
                        <div>
                            <p class="detail-label">Staff Remarks</p>
                            <p class="detail-value text-gray-700"><?php echo nl2br(htmlspecialchars($request['remarks'])); ?></p>
                        </div>
                        <?php endif; ?>

                        <!-- PDF Download -->
                        <?php if (!empty($request['pdf_path'])): ?>
                        <div class="pt-4">
                            <a href="../<?php echo $request['pdf_path']; ?>" 
                               class="bg-olive text-white px-4 py-2 rounded-lg hover:bg-olive-light inline-flex items-center gap-2"
                               download>
                                <i class="fas fa-file-pdf"></i>
                                Download Certificate (PDF)
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>