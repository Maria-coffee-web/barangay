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

// Determine which status to display (use appointment_status if available)
$status = $request['appointment_status'] ?? $request['status'] ?? 'pending';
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
        * {
            font-family: 'Inter', sans-serif;
        }

        .bg-olive {
            background-color: #556B2F;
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

        .status-confirmed {
            background-color: #DBEAFE;
            color: #1E40AF;
        }

        .status-approved {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-completed {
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

        .status-cancelled {
            background-color: #FEE2E2;
            color: #991B1B;
        }

        .detail-label {
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.25rem;
        }

        .detail-value {
            font-weight: 500;
            color: #1f2937;
        }

        .transaction-code {
            font-family: monospace;
            background: #f3f4f6;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 700;
            letter-spacing: 1px;
            display: inline-block;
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
                <a href="dashboard.php" class="px-4 py-2 rounded-lg bg-olive text-white hover:bg-olive-light transition-all duration-200">Dashboard</a>
                <a href="my_requests.php" class="px-4 py-2 rounded-lg bg-olive text-white hover:bg-olive-light transition-all duration-200">My Requests</a>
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
                <span class="status-badge status-<?= $status ?>">
                    <?= ucfirst($status) ?>
                </span>
            </div>

            <!-- Content -->
            <div class="p-6">
                <!-- Transaction Code Highlight -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6 border border-gray-200">
                    <p class="detail-label">Transaction Code</p>
                    <p class="transaction-code">
                        <?php
                        if (!empty($request['transaction_code'])) {
                            echo htmlspecialchars($request['transaction_code']);
                        } elseif (!empty($request['tracking_code'])) {
                            echo htmlspecialchars($request['tracking_code']);
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Column -->
                    <div class="space-y-4">
                        <div>
                            <p class="detail-label">Document Type</p>
                            <p class="detail-value">
                                <?php
                                if (!empty($request['appointment_type'])) {
                                    echo htmlspecialchars($request['appointment_type']);
                                } elseif (!empty($request['certificate_type'])) {
                                    echo htmlspecialchars($request['certificate_type']);
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </p>
                        </div>

                        <div>
                            <p class="detail-label">Notes / Purpose</p>
                            <p class="detail-value whitespace-pre-line">
                                <?php
                                if (!empty($request['notes'])) {
                                    echo nl2br(htmlspecialchars($request['notes']));
                                } elseif (!empty($request['purpose'])) {
                                    echo nl2br(htmlspecialchars($request['purpose']));
                                } else {
                                    echo '—';
                                }
                                ?>
                            </p>
                        </div>

                        <div>
                            <p class="detail-label">Request Date</p>
                            <p class="detail-value"><?= date('F j, Y \a\t g:i A', strtotime($request['created_at'] ?? 'now')) ?></p>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-4">
                        <div>
                            <p class="detail-label">Preferred Schedule</p>
                            <p class="detail-value">
                                <?php
                                if (!empty($request['preferred_date'])) {
                                    echo date('F j, Y', strtotime($request['preferred_date']));
                                    if (!empty($request['preferred_time'])) {
                                        echo ' at ' . date('g:i A', strtotime($request['preferred_time']));
                                    }
                                } else {
                                    echo 'Not set';
                                }
                                ?>
                            </p>
                        </div>

                        <div>
                            <p class="detail-label">Confirmed Schedule</p>
                            <p class="detail-value">
                                <?php
                                if (!empty($request['appointment_date'])) {
                                    echo date('F j, Y', strtotime($request['appointment_date']));
                                    if (!empty($request['appointment_time'])) {
                                        echo ' at ' . date('g:i A', strtotime($request['appointment_time']));
                                    }
                                } else {
                                    echo '—';
                                }
                                ?>
                            </p>
                        </div>

                        <?php if (!empty($request['remarks'])): ?>
                            <div>
                                <p class="detail-label">Staff Remarks</p>
                                <p class="detail-value text-gray-700"><?= nl2br(htmlspecialchars($request['remarks'])) ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($request['processed_at'])): ?>
                            <div>
                                <p class="detail-label">Processed Date</p>
                                <p class="detail-value"><?= date('F j, Y \a\t g:i A', strtotime($request['processed_at'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</body>

</html>