<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/includes/timeout_check.php';
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is staff
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    header('Location: ../public/login.php');
    exit;
}

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: blotter.php');
    exit;
}

$blotter_id = intval($_GET['id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';

// Get current staff name for default value
$staff_query = $conn->query("SELECT id, first_name, last_name FROM users WHERE id = {$_SESSION['user_id']}");
$current_staff = $staff_query->fetch_assoc();
$current_staff_name = $current_staff['first_name'] . ' ' . $current_staff['last_name'];

// Get blotter details
$query = "SELECT br.*, u.first_name, u.last_name, u.email 
          FROM blotter_reports br 
          LEFT JOIN users u ON br.complainant_id = u.id 
          WHERE br.id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $blotter_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: blotter.php');
    exit;
}

$blotter = $result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $investigation_notes = $conn->real_escape_string($_POST['investigation_notes'] ?? '');
    $investigating_officer = $conn->real_escape_string($_POST['investigating_officer'] ?? $current_staff_name);
    $amicable_settlement = $conn->real_escape_string($_POST['amicable_settlement'] ?? '');
    $action_taken = $conn->real_escape_string($_POST['action_taken'] ?? '');
    $remarks = $conn->real_escape_string($_POST['remarks'] ?? '');
    $noted_by = $conn->real_escape_string($_POST['noted_by'] ?? '');

    // Get selected status from dropdown
    $selected_status = $conn->real_escape_string($_POST['case_status'] ?? 'investigating');

    $current_datetime = date('Y-m-d H:i:s');

    $update_query = "UPDATE blotter_reports SET 
          status = '$selected_status',
          investigator = '$investigating_officer',
          action_taken = CONCAT(IFNULL(action_taken,''), '\n[$current_datetime] Action Taken: $action_taken'),
          remarks = CONCAT(IFNULL(remarks,''), '\n\n[$current_datetime] Investigation Notes: $investigation_notes\nAmicable Settlement: $amicable_settlement\nRemarks: $remarks'),
          approved_by = '$noted_by'
          WHERE id = $blotter_id";
    
    // ✅ EXECUTE THE QUERY
    if ($conn->query($update_query)) {
        $success = "Investigation saved successfully! Case status: " . ucfirst($selected_status);
    } else {
        $error = "Failed to save investigation: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investigate Blotter - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        body {
            background: var(--bg-light);
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
        }

        .card-header {
            background: var(--primary);
            padding: 20px 28px;
            color: white;
        }

        .card-header h2 {
            font-size: 1.25rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .card-body {
            padding: 32px;
        }

        .form-label {
            display: block;
            color: var(--text-dark);
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.5rem;
        }

        .form-input,
        .form-textarea,
        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.2s;
            background: white;
        }

        .form-input:focus,
        .form-textarea:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }

        .form-select {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20' stroke='%236B7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3E%3C/svg%3E");
            background-position: right 1rem center;
            background-repeat: no-repeat;
            background-size: 1.5rem;
        }

        .btn-start {
            background: var(--primary);
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-start:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: #6B7280;
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            text-decoration: none;
            display: inline-block;
            margin-left: 1rem;
        }

        .btn-view-case {
            background: var(--accent);
            color: var(--primary-dark);
            padding: 0.875rem 2rem;
            border-radius: 12px;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-view-case:hover {
            background: var(--secondary);
            transform: translateY(-2px);
        }

        .btn-group {
            display: flex;
            gap: 1rem;
            align-items: center;
            flex-wrap: wrap;
        }

        .section-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--primary-dark);
            margin-top: 1.5rem;
            margin-bottom: 0.75rem;
            padding-bottom: 0.25rem;
            border-bottom: 2px solid var(--secondary);
        }

        .section-title:first-of-type {
            margin-top: 0;
        }

        .status-select-group {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1.5rem;
        }

        .status-select-group label {
            font-weight: 600;
            color: var(--primary-dark);
        }
    </style>
</head>

<body>
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold">Barangay San Roque</span>
                    <span class="bg-white/20 text-xs px-3 py-1 rounded-full">Staff Portal</span>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="dashboard.php" class="text-white/80 hover:text-white">Dashboard</a>
                    <a href="blotter.php" class="text-white/80 hover:text-white">Blotter</a>
                    <a href="logout.php" class="bg-white/20 px-4 py-2 rounded-lg">Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-2xl mx-auto px-4 py-8">
        <div class="mb-4">
            <a href="view_blotter.php?id=<?= $blotter_id ?>" class="text-gray-600 hover:text-primary-dark">
                <i class="fas fa-arrow-left mr-2"></i> Back to Blotter Details
            </a>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-search"></i> Start Investigation - Case #<?= htmlspecialchars($blotter['case_number']) ?></h2>
            </div>

            <div class="card-body">
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 p-4 rounded-lg mb-4">
                        <?= $success ?><br>
                        <div class="btn-group mt-4">
                            <a href="view_blotter.php?id=<?= $blotter_id ?>" class="btn-view-case">
                                <i class="fas fa-eye mr-2"></i> View Case
                            </a>
                            <a href="blotter.php" class="btn-cancel">Back to List</a>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 p-4 rounded-lg mb-4"><?= $error ?></div>
                <?php endif; ?>

                <?php if (!$success): ?>
                    <div class="mb-6 p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <p class="text-sm text-yellow-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            You are starting investigation for case: <strong><?= htmlspecialchars($blotter['case_number']) ?></strong>
                        </p>
                        <div class="text-sm text-gray-600 mt-3 space-y-1">
                            <p><span class="font-medium">Complainant:</span> <?= htmlspecialchars($blotter['first_name'] . ' ' . $blotter['last_name'] ?? 'N/A') ?></p>
                            <p><span class="font-medium">Incident Type:</span> <?= htmlspecialchars($blotter['incident_type'] ?? 'N/A') ?></p>
                            <p><span class="font-medium">Location:</span> <?= htmlspecialchars($blotter['location'] ?? 'N/A') ?></p>
                            <p><span class="font-medium">Date:</span> <?= !empty($blotter['incident_date']) ? date('M d, Y', strtotime($blotter['incident_date'])) : 'N/A' ?></p>
                        </div>
                    </div>

                    <form method="POST">
                        <!-- Investigation Notes -->
                        <div class="mb-5">
                            <label class="form-label">Investigation Notes</label>
                            <textarea name="investigation_notes" rows="5" required class="form-textarea"
                                placeholder="Enter initial investigation notes, findings, statements, etc."></textarea>
                        </div>

                        <!-- INVESTIGATING OFFICER -->
                        <div class="mb-5">
                            <label class="form-label">Investigating Officer</label>
                            <input type="text" name="investigating_officer" class="form-input"
                                value="<?= htmlspecialchars($current_staff_name) ?>"
                                placeholder="Enter name of investigating officer">
                        </div>

                        <!-- AMICABLE SETTLEMENT -->
                        <div class="mb-5">
                            <label class="form-label">Amicable Settlement</label>
                            <textarea name="amicable_settlement" rows="3" class="form-textarea"
                                placeholder="Enter any amicable settlement or agreement between parties..."></textarea>
                        </div>

                        <!-- ACTION TAKEN -->
                        <div class="mb-5">
                            <label class="form-label">Action Taken</label>
                            <textarea name="action_taken" rows="3" class="form-textarea"
                                placeholder="Enter the actions taken by the barangay..."></textarea>
                        </div>

                        <!-- REMARKS -->
                        <div class="mb-5">
                            <label class="form-label">Remarks</label>
                            <textarea name="remarks" rows="3" class="form-textarea"
                                placeholder="Enter any additional remarks..."></textarea>
                        </div>

                        <!-- NOTED BY -->
                        <div class="mb-5">
                            <label class="form-label">Noted By</label>
                            <input type="text" name="noted_by" class="form-input"
                                placeholder="Name of barangay captain or approving officer">
                        </div>

                        <!-- CASE STATUS DROPDOWN -->
                        <div class="status-select-group">
                            <label class="form-label font-bold">📌 Set Case Status</label>
                            <select name="case_status" class="form-select">
                                <option value="investigating">🔍 Investigating</option>
                                <option value="for_followup">📞 For Follow Up</option>
                                <option value="resolved">✅ Resolved</option>
                                <option value="dismissed">❌ Dismissed</option>
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Select the status for this case after investigation</p>
                        </div>

                        <div class="btn-group">
                            <button type="submit" class="btn-start">Save Investigation</button>
                            <a href="view_blotter.php?id=<?= $blotter_id ?>" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>