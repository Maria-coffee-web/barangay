<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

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

// Get blotter details - FIXED: removed handled_by column
$query = "SELECT br.*, 
          u.first_name, u.last_name, u.email, u.phone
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Blotter - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        :root {
            --primary-dark: #144425;
            --primary: #46953D;
            --secondary: #B5D984;
            --accent: #82D1C5;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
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
            overflow: hidden;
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

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-pending { background: #FEF3C7; color: #92400E; }
        .status-investigating { background: #DBEAFE; color: #1E40AF; }
        .status-resolved { background: #D1FAE5; color: #065F46; }
        .status-dismissed { background: #FEE2E2; color: #991B1B; }

        .detail-label {
            color: #6B7280;
            font-size: 0.875rem;
            margin-bottom: 0.25rem;
        }

        .detail-value {
            color: var(--text-dark);
            font-weight: 500;
            margin-bottom: 1rem;
        }

        .btn-edit {
            background: var(--primary);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-edit:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-back {
            background: #6B7280;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-back:hover {
            background: #4B5563;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                    <span class="bg-white/20 text-white text-xs px-3 py-1 rounded-full font-medium">Staff Portal</span>
                </div>
                <div class="hidden md:flex items-center space-x-6">
                    <a href="dashboard.php" class="text-white/80 hover:text-white">Dashboard</a>
                    <a href="appointments.php" class="text-white/80 hover:text-white">Appointments</a>
                    <a href="blotter.php" class="text-white font-semibold border-b-2 border-white">Blotter</a>
                    <a href="incidents.php" class="text-white/80 hover:text-white">Incidents</a>
                    <a href="announcements.php" class="text-white/80 hover:text-white">Announcements</a>
                    <a href="profile.php" class="text-white/80 hover:text-white">Profile</a>
                </div>
                <a href="logout.php" onclick="return confirm('Logout?')" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg">Logout</a>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-4xl mx-auto px-4 py-8">
        <!-- Back Button -->
        <div class="mb-4">
            <a href="blotter.php" class="text-gray-600 hover:text-primary-dark inline-flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Back to Blotter
            </a>
        </div>

        <!-- Blotter Details Card -->
        <div class="card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-exclamation-triangle"></i>
                    Blotter Details - Case #<?= htmlspecialchars($blotter['case_number']) ?>
                </h2>
            </div>

            <div class="card-body">
                <!-- Status -->
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <span class="detail-label">Status</span>
                        <div>
                            <span class="status-badge status-<?= $blotter['status'] ?>">
                                <?= ucfirst($blotter['status']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="detail-label">Filed on</span>
                        <div class="text-sm"><?= date('F j, Y \a\t g:i A', strtotime($blotter['created_at'])) ?></div>
                    </div>
                </div>

                <!-- Case Number Highlight -->
                <div class="bg-gray-50 p-4 rounded-lg mb-6">
                    <span class="detail-label">Case Number</span>
                    <p class="text-lg font-mono font-bold text-primary-dark"><?= htmlspecialchars($blotter['case_number']) ?></p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Complainant Info -->
                    <div>
                        <h3 class="font-semibold text-primary-dark mb-3 flex items-center">
                            <i class="fas fa-user-circle mr-2"></i> Complainant Information
                        </h3>
                        <div>
                            <div class="detail-label">Full Name</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['complainant_name'] ?? $blotter['first_name'] . ' ' . $blotter['last_name']) ?></div>

                            <div class="detail-label">Address</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['complainant_address'] ?? 'N/A') ?></div>

                            <div class="detail-label">Age</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['complainant_age'] ?? 'N/A') ?></div>

                            <div class="detail-label">Occupation</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['complainant_occupation'] ?? 'N/A') ?></div>

                            <div class="detail-label">Civil Status</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['complainant_status'] ?? 'N/A') ?></div>
                        </div>
                    </div>

                    <!-- Incident Info -->
                    <div>
                        <h3 class="font-semibold text-primary-dark mb-3 flex items-center">
                            <i class="fas fa-calendar-alt mr-2"></i> Incident Information
                        </h3>
                        <div>
                            <div class="detail-label">Incident Type</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['incident_type'] ?? 'N/A') ?></div>

                            <div class="detail-label">Date</div>
                            <div class="detail-value">
                                <?= !empty($blotter['incident_date']) ? date('F j, Y', strtotime($blotter['incident_date'])) : 'N/A' ?>
                            </div>

                            <div class="detail-label">Location</div>
                            <div class="detail-value"><?= htmlspecialchars($blotter['location'] ?? 'N/A') ?></div>
                        </div>
                    </div>
                </div>

                <!-- Narrative -->
                <div class="mt-6">
                    <h3 class="font-semibold text-primary-dark mb-2">Incident Narrative / Remarks</h3>
                    <div class="bg-gray-50 p-4 rounded-lg border border-green-700">
                        <p class="text-gray-700 whitespace-pre-line"><?= nl2br(htmlspecialchars($blotter['remarks'] ?? $blotter['narrative'] ?? 'No narrative provided.')) ?></p>
                    </div>
                </div>

                <!-- Respondent Info (if any) -->
                <?php if (!empty($blotter['respondent_name'])): ?>
                <div class="mt-6">
                    <h3 class="font-semibold text-primary-dark mb-2 flex items-center">
                        <i class="fas fa-user-secret mr-2"></i> Respondent / Suspect Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-gray-50 p-4 rounded-lg">
                        <div>
                            <span class="detail-label">Name</span>
                            <div class="font-medium"><?= htmlspecialchars($blotter['respondent_name']) ?></div>
                        </div>
                        <div>
                            <span class="detail-label">Address</span>
                            <div class="font-medium"><?= htmlspecialchars($blotter['respondent_address'] ?? 'N/A') ?></div>
                        </div>
                        <div>
                            <span class="detail-label">Age</span>
                            <div class="font-medium"><?= htmlspecialchars($blotter['respondent_age'] ?? 'N/A') ?></div>
                        </div>
                        <div>
                            <span class="detail-label">Occupation</span>
                            <div class="font-medium"><?= htmlspecialchars($blotter['respondent_occupation'] ?? 'N/A') ?></div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Taken & Recommendation -->
                <div class="mt-6">
                    <h3 class="font-semibold text-primary-dark mb-2">Action Taken</h3>
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-gray-700"><?= nl2br(htmlspecialchars($blotter['action_taken'] ?? 'No action recorded yet.')) ?></p>
                    </div>
                </div>

                <?php if (!empty($blotter['recommendation'])): ?>
                <div class="mt-4">
                    <h3 class="font-semibold text-primary-dark mb-2">Recommendation</h3>
                    <div class="bg-blue-50 p-4 rounded-lg">
                        <p class="text-gray-700"><?= nl2br(htmlspecialchars($blotter['recommendation'])) ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-wrap gap-4">
                    <?php if ($blotter['status'] == 'pending'): ?>
                        <a href="investigate_blotter.php?id=<?= $blotter['id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 inline-flex items-center gap-2">
                            <i class="fas fa-search"></i> Start Investigation
                        </a>
                    <?php endif; ?>
                    <a href="blotter.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>