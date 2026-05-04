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

// Store form data in session for persistence (para hindi mawala pag refresh)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Save all POST data to session
    $_SESSION['blotter_form_data'] = $_POST;
} elseif (isset($_SESSION['blotter_form_data'])) {
    // If there's existing form data in session, restore it
    $_POST = $_SESSION['blotter_form_data'];
}

// Clear session data after successful submission
if (isset($_SESSION['blotter_form_data']) && !empty($success)) {
    unset($_SESSION['blotter_form_data']);
}

// Get residents for dropdown
$residents = $conn->query("SELECT id, first_name, last_name FROM users WHERE role = 'resident' ORDER BY first_name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Complainant details
    $complainant_id = intval($_POST['complainant_id'] ?? 0);
    $complainant_name = $conn->real_escape_string($_POST['complainant_name'] ?? '');
    $complainant_address = $conn->real_escape_string($_POST['complainant_address'] ?? '');
    $complainant_age = $conn->real_escape_string($_POST['complainant_age'] ?? '');
    $complainant_occupation = $conn->real_escape_string($_POST['complainant_occupation'] ?? '');
    $complainant_status = $conn->real_escape_string($_POST['complainant_status'] ?? '');

    // Incident details
    $incident_type = $conn->real_escape_string($_POST['incident_type'] ?? '');
    $incident_date = $conn->real_escape_string($_POST['incident_date'] ?? '');
    $incident_time = $conn->real_escape_string($_POST['incident_time'] ?? '');
    $location = $conn->real_escape_string($_POST['location'] ?? '');
    $remarks = $conn->real_escape_string($_POST['narrative'] ?? '');

    // Respondent/Suspect details
    $respondent_name = $conn->real_escape_string($_POST['suspect_name'] ?? '');
    $respondent_address = $conn->real_escape_string($_POST['suspect_address'] ?? '');
    $respondent_age = $conn->real_escape_string($_POST['suspect_age'] ?? '');
    $respondent_occupation = $conn->real_escape_string($_POST['suspect_occupation'] ?? '');
    $respondent_status = $conn->real_escape_string($_POST['suspect_status'] ?? '');

    // Action and investigator
    $action_taken = $conn->real_escape_string($_POST['action_taken'] ?? '');
    $recommendation = $conn->real_escape_string($_POST['recommendation'] ?? '');
    $investigator = $conn->real_escape_string($_POST['investigator'] ?? '');
    $approved_by = $conn->real_escape_string($_POST['approved_by'] ?? '');

    // Default status for new blotter is 'pending'
    $status = 'pending';

    // Generate case number
    $year = date('Y');
    $month = date('m');
    $case_count = $conn->query("SELECT COUNT(*) as count FROM blotter_reports WHERE YEAR(created_at) = $year")->fetch_assoc()['count'] + 1;
    $case_number = "CASE-$year-$month-" . str_pad($case_count, 4, '0', STR_PAD_LEFT);

    $query = "INSERT INTO blotter_reports (
        complainant_id, complainant_name, complainant_address, complainant_age, complainant_occupation, complainant_status,
        incident_date, incident_type, location, remarks,
        respondent_name, respondent_address, respondent_age, respondent_occupation, respondent_status,
        action_taken, recommendation, investigator, approved_by,
        case_number, status, created_at
    ) VALUES (
        '$complainant_id', '$complainant_name', '$complainant_address', '$complainant_age', '$complainant_occupation', '$complainant_status',
        '$incident_date', '$incident_type', '$location', '$remarks',
        '$respondent_name', '$respondent_address', '$respondent_age', '$respondent_occupation', '$respondent_status',
        '$action_taken', '$recommendation', '$investigator', '$approved_by',
        '$case_number', '$status', NOW()
    )";

    if ($conn->query($query)) {
        $success = "Blotter report created successfully! Case number: $case_number";
        // Clear session data on success
        unset($_SESSION['blotter_form_data']);
    } else {
        $error = "Failed to create blotter report: " . $conn->error;
    }
}

// Helper function to preserve form values
function old($field, $default = '') {
    return isset($_POST[$field]) ? htmlspecialchars($_POST[$field]) : $default;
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
            max-width: 1000px;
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

        .section-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--primary-dark);
            padding-bottom: 8px;
            border-bottom: 2px solid var(--secondary);
            margin-bottom: 20px;
            margin-top: 20px;
        }

        .section-title:first-of-type {
            margin-top: 0;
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

        .grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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

        .optional-text {
            font-size: 0.7rem;
            color: #9CA3AF;
            margin-left: 4px;
        }

        @media (max-width: 768px) {
            .grid-2,
            .grid-3 {
                grid-template-columns: 1fr;
            }
            .card-body {
                padding: 20px;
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
                    <!-- COMPLAINANT SECTION -->
                    <div class="section-title">
                        <i class="fas fa-user-circle mr-2"></i> COMPLAINANT / VICTIM
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Select Resident <span class="optional-text">(or manually fill details below)</span></label>
                        <select name="complainant_id" class="form-select">
                            <option value="0">-- Select from residents --</option>
                            <?php while ($row = $residents->fetch_assoc()): ?>
                                <option value="<?= $row['id'] ?>" <?= old('complainant_id') == $row['id'] ? 'selected' : '' ?>>
                                    <?= $row['first_name'] . ' ' . $row['last_name'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Name</label>
                            <input type="text" name="complainant_name" class="form-input" placeholder="Full name" value="<?= old('complainant_name') ?>">
                        </div>
                        <div>
                            <label class="form-label">Address</label>
                            <input type="text" name="complainant_address" class="form-input" placeholder="Complete address" value="<?= old('complainant_address') ?>">
                        </div>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Age</label>
                            <input type="text" name="complainant_age" class="form-input" placeholder="Age" value="<?= old('complainant_age') ?>">
                        </div>
                        <div>
                            <label class="form-label">Occupation</label>
                            <input type="text" name="complainant_occupation" class="form-input" placeholder="Occupation" value="<?= old('complainant_occupation') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Status (Civil Status)</label>
                        <input type="text" name="complainant_status" class="form-input" placeholder="Single, Married, Widowed, etc." value="<?= old('complainant_status') ?>">
                    </div>

                    <!-- INCIDENT DETAILS -->
                    <div class="section-title">
                        <i class="fas fa-info-circle mr-2"></i> INCIDENT DETAILS
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="form-label">Incident Type</label>
                            <input type="text" name="incident_type" required class="form-input" placeholder="e.g., Theft, Physical Injury" value="<?= old('incident_type') ?>">
                        </div>
                        <div>
                            <label class="form-label">Location</label>
                            <input type="text" name="location" required class="form-input" placeholder="Specific location" value="<?= old('location') ?>">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="form-label">Date</label>
                            <input type="date" name="incident_date" required class="form-input" value="<?= old('incident_date', date('Y-m-d')) ?>">
                        </div>
                        <div>
                            <label class="form-label">Time</label>
                            <input type="time" name="incident_time" required class="form-input" value="<?= old('incident_time', date('H:i')) ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Narrative / Statement</label>
                        <textarea name="narrative" rows="4" required class="form-textarea" placeholder="Describe the incident in detail..."><?= old('narrative') ?></textarea>
                    </div>

                    <!-- SUSPECT SECTION -->
                    <div class="section-title">
                        <i class="fas fa-user-secret mr-2"></i> SUBJECT / SUSPECT
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Name</label>
                            <input type="text" name="suspect_name" class="form-input" placeholder="Full name (if known)" value="<?= old('suspect_name') ?>">
                        </div>
                        <div>
                            <label class="form-label">Address</label>
                            <input type="text" name="suspect_address" class="form-input" placeholder="Address" value="<?= old('suspect_address') ?>">
                        </div>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Age</label>
                            <input type="text" name="suspect_age" class="form-input" placeholder="Age" value="<?= old('suspect_age') ?>">
                        </div>
                        <div>
                            <label class="form-label">Occupation</label>
                            <input type="text" name="suspect_occupation" class="form-input" placeholder="Occupation" value="<?= old('suspect_occupation') ?>">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Status (Civil Status)</label>
                        <input type="text" name="suspect_status" class="form-input" placeholder="Single, Married, Widowed, etc." value="<?= old('suspect_status') ?>">
                    </div>

                    <!-- OFFICIALS SECTION -->
                    <div class="section-title">
                        <i class="fas fa-gavel mr-2"></i> OFFICIALS & ACTIONS
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Action Taken</label>
                        <textarea name="action_taken" rows="2" class="form-textarea" placeholder="e.g., Summoned both parties, Recorded statements, etc."><?= old('action_taken') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Recommendation <span class="optional-text">(optional)</span></label>
                        <textarea name="recommendation" rows="2" class="form-textarea" placeholder="e.g., File case, Mediation, Refer to court, etc."><?= old('recommendation') ?></textarea>
                    </div>

                    <div class="grid-2 mb-4">
                        <div>
                            <label class="form-label">Investigator</label>
                            <input type="text" name="investigator" class="form-input" placeholder="Name of investigator" value="<?= old('investigator') ?>">
                        </div>
                        <div>
                            <label class="form-label">Approved By</label>
                            <input type="text" name="approved_by" class="form-input" placeholder="Name of approving officer" value="<?= old('approved_by') ?>">
                        </div>
                    </div>

                    <div class="flex gap-3 mt-6">
                        <button type="submit" class="btn-primary">
                            <i class="fas fa-save"></i> Create Blotter Entry
                        </button>
                        <a href="blotter.php" class="btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>

</html>