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

// Check if request ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: requests.php');
    exit;
}

$request_id = intval($_GET['id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get request details with resident info
$query = "SELECT cr.*, 
                 u.id as user_id, 
                 u.first_name, 
                 u.last_name, 
                 u.email,
                 rp.address,
                 rp.phone,
                 rp.birth_date,
                 rp.civil_status,
                 rp.occupation
          FROM certificate_requests cr
          JOIN users u ON cr.user_id = u.id
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id
          WHERE cr.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $request_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: requests.php');
    exit;
}

$request = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Request - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        .bg-olive {
            background-color: #556B2F;
        }

        .bg-olive-light {
            background-color: #6B8E23;
        }

        .text-olive {
            color: #556B2F;
        }

        .border-olive {
            border-color: #556B2F;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .status-approved {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-released {
            background-color: #DBEAFE;
            color: #1E40AF;
        }

        .status-rejected {
            background-color: #FEE2E2;
            color: #991B1B;
        }
    </style>
</head>

<body class="bg-gray-50">

    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-olive">Barangay San Roque</span>
                    <span class="bg-blue-100 text-blue-800 text-xs px-2 py-1 rounded-full font-medium">Staff Portal</span>
                </div>

                <div class="hidden md:flex items-center space-x-6">
                    <a href="dashboard.php" class="text-gray-600 hover:text-olive transition font-medium">Dashboard</a>
                    <a href="requests.php" class="text-olive font-semibold border-b-2 border-olive pb-1">Requests</a>
                    <a href="incidents.php" class="text-gray-600 hover:text-olive transition font-medium">Incidents</a>
                    <a href="announcements.php" class="text-gray-600 hover:text-olive transition font-medium">Announcements</a>
                    <a href="profile.php" class="text-gray-600 hover:text-olive transition font-medium">Profile</a>
                </div>

                <div class="flex items-center space-x-4">
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition text-sm font-medium shadow-md">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Back Button -->
        <div class="mb-6">
            <a href="requests.php" class="inline-flex items-center text-olive hover:text-olive-light transition">
                <i class="fas fa-arrow-left mr-2"></i> Back to Requests
            </a>
        </div>

        <!-- Request Details Card -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <!-- Header -->
            <div class="bg-olive text-white px-6 py-4 flex justify-between items-center">
                <h2 class="text-xl font-bold">Certificate Request Details</h2>
                <span class="status-badge status-<?php echo $request['status']; ?>">
                    <?php echo ucfirst($request['status']); ?>
                </span>
            </div>

            <!-- Content -->
            <div class="p-6">
                <!-- Tracking Info -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <p class="text-sm text-gray-500">Tracking Code</p>
                    <p class="text-lg font-mono font-bold text-olive"><?php echo htmlspecialchars($request['tracking_code']); ?></p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Resident Information -->
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-user-circle text-olive mr-2"></i>
                            Resident Information
                        </h3>
                        <div class="space-y-2">
                            <p><span class="text-sm text-gray-500">Full Name:</span><br>
                                <span class="font-medium"><?php echo htmlspecialchars($request['first_name'] . ' ' . $request['last_name']); ?></span>
                            </p>
                            <p><span class="text-sm text-gray-500">Email:</span><br>
                                <?php echo htmlspecialchars($request['email']); ?>
                            </p>
                            <p><span class="text-sm text-gray-500">Phone:</span><br>
                                <?php echo htmlspecialchars($request['phone'] ?? 'Not provided'); ?>
                            </p>
                            <p><span class="text-sm text-gray-500">Address:</span><br>
                                <?php echo htmlspecialchars($request['address'] ?? 'Not provided'); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Request Information -->
                    <div>
                        <h3 class="font-semibold text-gray-800 mb-3 flex items-center">
                            <i class="fas fa-file-alt text-olive mr-2"></i>
                            Request Information
                        </h3>
                        <div class="space-y-2">
                            <p><span class="text-sm text-gray-500">Certificate Type:</span><br>
                                <span class="font-medium"><?php echo htmlspecialchars($request['certificate_type']); ?></span>
                            </p>
                            <p><span class="text-sm text-gray-500">Purpose:</span><br>
                                <?php echo nl2br(htmlspecialchars($request['purpose'])); ?>
                            </p>
                            <p><span class="text-sm text-gray-500">Request Date:</span><br>
                                <?php echo date('F j, Y \a\t g:i A', strtotime($request['request_date'])); ?>
                            </p>
                            <?php if ($request['approved_date']): ?>
                                <p><span class="text-sm text-gray-500">Approved Date:</span><br>
                                    <?php echo date('F j, Y \a\t g:i A', strtotime($request['approved_date'])); ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($request['released_date']): ?>
                                <p><span class="text-sm text-gray-500">Released Date:</span><br>
                                    <?php echo date('F j, Y \a\t g:i A', strtotime($request['released_date'])); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-wrap gap-3">
                    <?php if ($request['status'] == 'pending'): ?>
                        <a href="approve_request.php?id=<?php echo $request['id']; ?>"
                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition inline-flex items-center"
                            onclick="return confirm('Approve this request?')">
                            <i class="fas fa-check-circle mr-2"></i> Approve Request
                        </a>
                        <a href="reject_request.php?id=<?php echo $request['id']; ?>"
                            class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition inline-flex items-center"
                            onclick="return confirm('Reject this request?')">
                            <i class="fas fa-times-circle mr-2"></i> Reject Request
                        </a>
                    <?php endif; ?>

                    <?php if ($request['status'] == 'approved'): ?>
                        <a href="release_request.php?id=<?php echo $request['id']; ?>"
                            class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition inline-flex items-center"
                            onclick="return confirm('Mark this request as released?')">
                            <i class="fas fa-check-double mr-2"></i> Mark as Released
                        </a>
                    <?php endif; ?>

                    <a href="requests.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition inline-flex items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Back to List
                    </a>
                </div>
            </div>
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