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

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header('Location: blotter.php');
    exit;
}

$blotter_id = intval($_GET['id']);
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $incident_type = $conn->real_escape_string($_POST['incident_type']);
    $incident_date = $conn->real_escape_string($_POST['incident_date']);
    $incident_time = $conn->real_escape_string($_POST['incident_time']);
    $location = $conn->real_escape_string($_POST['location']);
    $narrative = $conn->real_escape_string($_POST['narrative']);
    $respondent_name = $conn->real_escape_string($_POST['respondent_name'] ?? '');
    $respondent_address = $conn->real_escape_string($_POST['respondent_address'] ?? '');
    $status = $conn->real_escape_string($_POST['status']);
    $resolution_notes = $conn->real_escape_string($_POST['resolution_notes'] ?? '');
    
    // Set resolved/dismissed dates based on status
    $resolved_at = ($status == 'resolved') ? 'NOW()' : 'NULL';
    $dismissed_at = ($status == 'dismissed') ? 'NOW()' : 'NULL';
    
    $query = "UPDATE blotter_reports SET 
              incident_type = '$incident_type',
              incident_date = '$incident_date',
              incident_time = '$incident_time',
              location = '$location',
              narrative = '$narrative',
              respondent_name = '$respondent_name',
              respondent_address = '$respondent_address',
              status = '$status',
              resolution_notes = CONCAT(IFNULL(resolution_notes,''), '\n\nUpdated: $resolution_notes'),
              updated_at = NOW(),
              resolved_at = $resolved_at,
              dismissed_at = $dismissed_at
              WHERE id = $blotter_id";
    
    if ($conn->query($query)) {
        $success = "Blotter updated successfully!";
    } else {
        $error = "Failed to update blotter: " . $conn->error;
    }
}

// Get blotter details
$query = "SELECT br.*, u.first_name, u.last_name, u.email 
          FROM blotter_reports br 
          JOIN users u ON br.complainant_id = u.id 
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Blotter - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --bg-light: #F8FAFC;
            --gray-soft: #E2E8F0;
        }

        body { background: var(--bg-light); }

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

        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.2s;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .btn-save {
            background: var(--primary);
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-save:hover {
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
    </style>
</head>
<body>
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    <span class="text-xl font-bold">Barangay San Roque</span>
                    <span class="bg-white/20 text-xs px-3 py-1 rounded-full">Staff Portal</span>
                </div>
                <a href="logout.php" class="bg-white/20 hover:bg-white/30 px-4 py-2 rounded-lg">Logout</a>
            </div>
        </div>
    </nav>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-4">
            <a href="view_blotter.php?id=<?= $blotter_id ?>" class="text-gray-600 hover:text-primary-dark">
                <i class="fas fa-arrow-left mr-2"></i> Back to Blotter Details
            </a>
        </div>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-edit"></i> Edit Blotter - Case #<?= htmlspecialchars($blotter['case_number']) ?></h2>
            </div>

            <div class="card-body">
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 p-4 rounded-lg mb-4"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 p-4 rounded-lg mb-4"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Incident Type</label>
                            <input type="text" name="incident_type" value="<?= htmlspecialchars($blotter['incident_type']) ?>" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="pending" <?= $blotter['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="investigating" <?= $blotter['status'] == 'investigating' ? 'selected' : '' ?>>Investigating</option>
                                <option value="resolved" <?= $blotter['status'] == 'resolved' ? 'selected' : '' ?>>Resolved</option>
                                <option value="dismissed" <?= $blotter['status'] == 'dismissed' ? 'selected' : '' ?>>Dismissed</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Date</label>
                            <input type="date" name="incident_date" value="<?= $blotter['incident_date'] ?>" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Time</label>
                            <input type="time" name="incident_time" value="<?= $blotter['incident_time'] ?>" required class="form-input">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" value="<?= htmlspecialchars($blotter['location']) ?>" required class="form-input">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Narrative</label>
                        <textarea name="narrative" rows="4" required class="form-textarea"><?= htmlspecialchars($blotter['narrative']) ?></textarea>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Respondent Name</label>
                            <input type="text" name="respondent_name" value="<?= htmlspecialchars($blotter['respondent_name'] ?? '') ?>" class="form-input">
                        </div>
                        <div>
                            <label class="form-label">Respondent Address</label>
                            <input type="text" name="respondent_address" value="<?= htmlspecialchars($blotter['respondent_address'] ?? '') ?>" class="form-input">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Resolution/Update Notes</label>
                        <textarea name="resolution_notes" rows="3" class="form-textarea" placeholder="Add any updates or resolution notes..."></textarea>
                    </div>

                    <button type="submit" class="btn-save">Save Changes</button>
                    <a href="view_blotter.php?id=<?= $blotter_id ?>" class="btn-cancel">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</body>
</html>