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

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';

// Get residents for dropdown
$residents = $conn->query("SELECT id, first_name, last_name FROM users WHERE role = 'resident' ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $complainant_id = intval($_POST['complainant_id']);
    $incident_type = $conn->real_escape_string($_POST['incident_type']);
    $incident_date = $conn->real_escape_string($_POST['incident_date']);
    $incident_time = $conn->real_escape_string($_POST['incident_time']);
    $location = $conn->real_escape_string($_POST['location']);
    $narrative = $conn->real_escape_string($_POST['narrative']);
    $respondent_name = $conn->real_escape_string($_POST['respondent_name'] ?? '');
    $respondent_address = $conn->real_escape_string($_POST['respondent_address'] ?? '');
    $status = $conn->real_escape_string($_POST['status']); // Get status from form

    // Generate case number
    $year = date('Y');
    $month = date('m');
    $case_count = $conn->query("SELECT COUNT(*) as count FROM blotter_reports WHERE YEAR(created_at) = $year")->fetch_assoc()['count'] + 1;
    $case_number = "CASE-$year-$month-" . str_pad($case_count, 4, '0', STR_PAD_LEFT);

    $query = "INSERT INTO blotter_reports (
    complainant_id, incident_type, incident_date, incident_time, location, 
    narrative, respondent_name, respondent_address, case_number, status, created_at
) VALUES (
    '$complainant_id', '$incident_type', '$incident_date', '$incident_time', '$location',
    '$narrative', '$respondent_name', '$respondent_address', '$case_number', '$status', NOW()
)";

    if ($conn->query($query)) {
        $success = "Blotter report created successfully! Case number: $case_number";
    } else {
        $error = "Failed to create blotter report: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Blotter Entry - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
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
            min-height: 100vh;
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 32px 16px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-dark);
            text-decoration: none;
            margin-bottom: 16px;
            transition: all 0.2s;
        }

        .back-link:hover {
            color: var(--primary);
            transform: translateX(-5px);
        }

        .card {
            background: white;
            border: 1px solid var(--gray-soft);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            background: var(--primary);
            padding: 20px 28px;
        }

        .card-header h2 {
            color: white;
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
        .form-select,
        .form-textarea {
            background: white;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            padding: 0.75rem 1rem;
            color: var(--text-dark);
            width: 100%;
            transition: all 0.2s;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }

        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(20, 68, 37, 0.3);
        }

        .btn-secondary {
            background: #6B7280;
            color: white;
            padding: 0.875rem 2rem;
            border-radius: 12px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: #4B5563;
            transform: translateY(-2px);
        }

        .message-success {
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            color: #166534;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 24px;
        }

        .message-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 24px;
        }

        @media (max-width: 640px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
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
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                    <span class="bg-white/20 text-white text-xs px-3 py-1 rounded-full font-medium backdrop-blur-sm">Staff Portal</span>
                </div>
                <div class="hidden md:flex items-center space-x-6">
                    <a href="dashboard.php" class="text-white/80 hover:text-white">Dashboard</a>
                    <a href="requests.php" class="text-white/80 hover:text-white">Requests</a>
                    <a href="blotter.php" class="text-white font-semibold border-b-2 border-white">Blotter</a>
                    <a href="announcements.php" class="text-white/80 hover:text-white">Announcements</a>
                    <a href="profile.php" class="text-white/80 hover:text-white">Profile</a>
                </div>
                <a href="logout.php" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <a href="blotter.php" class="back-link">
            <i class="fas fa-arrow-left"></i> Back to Blotter
        </a>

        <div class="card">
            <div class="card-header">
                <h2><i class="fas fa-exclamation-triangle"></i> Create New Blotter Entry</h2>
            </div>

            <div class="card-body">
                <?php if ($success): ?>
                    <div class="message-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="message-error"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label">Complainant</label>
                        <select name="complainant_id" required class="form-select">
                            <option value="">Select Resident</option>
                            <?php while ($row = $residents->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>"><?= $row['first_name'] . ' ' . $row['last_name'] ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Incident Type</label>
                            <input type="text" name="incident_type" required class="form-input" placeholder="e.g., Theft, Physical Injury">
                        </div>
                        <div>
                            <label class="form-label">Status</label>
                            <select name="status" required class="form-select">
                                <option value="pending">Pending</option>
                                <option value="investigating">Investigating</option>
                                <option value="resolved">Resolved</option>
                                <option value="dismissed">Dismissed</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Date</label>
                            <input type="date" name="incident_date" required class="form-input" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div>
                            <label class="form-label">Time</label>
                            <input type="time" name="incident_time" required class="form-input" value="<?= date('H:i') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Location</label>
                        <input type="text" name="location" required class="form-input" placeholder="Specific location">
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Narrative</label>
                        <textarea name="narrative" rows="4" required class="form-textarea" placeholder="Describe the incident..."></textarea>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Respondent Name</label>
                            <input type="text" name="respondent_name" class="form-input" placeholder="Optional">
                        </div>
                        <div>
                            <label class="form-label">Respondent Address</label>
                            <input type="text" name="respondent_address" class="form-input" placeholder="Optional">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary">
                        <i class="fas fa-save"></i> Create Blotter Entry
                    </button>
                    <a href="blotter.php" class="btn-secondary ml-2">Cancel</a>
                </form>
            </div>
        </div>
    </div>
</body>

</html>