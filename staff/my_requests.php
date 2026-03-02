<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get all requests of the resident
$requests = $conn->query("SELECT * FROM certificate_requests WHERE user_id = $user_id ORDER BY request_date DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Requests - Barangay San Roque</title>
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

        /* Table styles */
        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            background-color: #556B2F;
            color: white;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 16px 16px;
            /* Consistent padding */
            text-align: left;
            font-weight: 600;
            white-space: nowrap;
        }

        .table td {
            padding: 16px 16px;
            /* Same padding as th */
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .table tr:hover {
            background-color: #f9fafb;
        }

        /* Column widths - para pantay */
        .table th:nth-child(1),
        .table td:nth-child(1) {
            width: 15%;
            /* Tracking # */
        }

        .table th:nth-child(2),
        .table td:nth-child(2) {
            width: 20%;
            /* Certificate Type */
        }

        .table th:nth-child(3),
        .table td:nth-child(3) {
            width: 15%;
            /* Date Requested */
        }

        .table th:nth-child(4),
        .table td:nth-child(4) {
            width: 12%;
            /* Status */
        }

        .table th:nth-child(5),
        .table td:nth-child(5) {
            width: 8%;
            /* PDF */
        }

        .table th:nth-child(6),
        .table td:nth-child(6) {
            width: 25%;
            /* Action */
        }

        /* Status badges */
        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-approved {
            background-color: #D1FAE5;
            color: #065F46;
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-released {
            background-color: #DBEAFE;
            color: #1E40AF;
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .status-rejected {
            background-color: #FEE2E2;
            color: #991B1B;
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            white-space: nowrap;
        }

        .pdf-icon {
            font-size: 1.25rem;
            color: #6b7280;
            transition: color 0.2s;
        }

        .pdf-icon:hover {
            color: #556B2F;
        }

        .action-link {
            color: #556B2F;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;
        }

        .action-link:hover {
            text-decoration: underline;
        }

        /* Responsive */
        @media (max-width: 768px) {

            .table th,
            .table td {
                padding: 12px 8px;
                font-size: 0.85rem;
            }

            .table th:nth-child(1),
            .table td:nth-child(1) {
                width: 20%;
            }

            .table th:nth-child(2),
            .table td:nth-child(2) {
                width: 25%;
            }

            .table th:nth-child(6),
            .table td:nth-child(6) {
                width: 25%;
            }
        }
    </style>
</head>

<body class="bg-gray-50">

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

    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-2xl font-bold text-gray-800">📋 My Certificate Requests</h1>
            <a href="services.php" class="bg-olive text-white px-4 py-2 rounded-lg hover:bg-olive-light transition text-sm">
                + Request New
            </a>
        </div>

        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full table">
                    <thead>
                        <tr>
                            <th>Tracking #</th>
                            <th>Certificate Type</th>
                            <th>Date Requested</th>
                            <th>Status</th>
                            <th>PDF</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($requests->num_rows > 0): ?>
                            <?php while ($row = $requests->fetch_assoc()): ?>
                                <tr>
                                    <td class="font-mono text-sm"><?= htmlspecialchars($row['tracking_code']) ?></td>
                                    <td><?= htmlspecialchars($row['certificate_type']) ?></td>
                                    <td><?= date('M j, Y', strtotime($row['request_date'])) ?></td>
                                    <td>
                                        <span class="status-<?= $row['status'] ?>">
                                            <?= ucfirst($row['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if (!empty($row['pdf_path'])): ?>
                                            <a href="../<?= $row['pdf_path'] ?>" download class="pdf-icon" title="Download PDF">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-gray-300"><i class="fas fa-file-pdf"></i></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] == 'pending'): ?>
                                            <span class="text-sm text-gray-400 italic">Waiting for approval</span>
                                        <?php else: ?>
                                            <a href="view_request.php?id=<?= $row['id'] ?>" class="action-link">
                                                View Details <i class="fas fa-arrow-right ml-1 text-xs"></i>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-8 text-gray-400">
                                    <i class="fas fa-folder-open text-3xl mb-2"></i><br>
                                    No requests yet.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</body>

</html>