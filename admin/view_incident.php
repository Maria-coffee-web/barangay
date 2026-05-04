<!-- admin/view_incident -->
<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$incident_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$query = "SELECT ir.*, 
          u.first_name as comp_fname, u.last_name as comp_lname, u.email as comp_email,
          staff.first_name as staff_fname, staff.last_name as staff_lname
          FROM incident_reports ir 
          JOIN users u ON ir.complainant_id = u.id 
          LEFT JOIN users staff ON ir.assigned_to = staff.id 
          WHERE ir.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $incident_id);
$stmt->execute();
$result = $stmt->get_result();
$incident = $result->fetch_assoc();

if (!$incident) {
    die("Incident not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Incident #<?= $incident['id'] ?> - San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
        }
        body { background: var(--bg-dark); color: var(--text-light); font-family: 'Inter', sans-serif; }
        .detail-card { background: var(--bg-card); border: 1px solid var(--border-dark); border-radius: 12px; }
        .label { color: var(--text-muted); font-size: 0.875rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .value { color: var(--text-light); font-size: 1.1rem; font-weight: 500; margin-bottom: 1.5rem; }
        .status-badge { padding: 4px 12px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .status-pending { background: #854d0e; color: #fef9c3; }
        .status-investigating { background: #1e40af; color: #dbeafe; }
        .status-resolved { background: #166534; color: #dcfce7; }
        .status-dismissed { background: #991b1b; color: #fee2e2; }
    </style>
</head>
<body class="p-8">
    <div class="max-w-4xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <div>
                <a href="incidents.php" class="text-accent hover:underline mb-2 inline-block">
                    <i class="fas fa-arrow-left mr-2"></i> Back to List
                </a>
                <h1 class="text-3xl font-bold">Incident Details</h1>
                <p class="text-muted">Case Reference: #<?= htmlspecialchars($incident['id']) ?></p>
            </div>
            <div class="text-right">
                <span class="status-badge status-<?= $incident['status'] ?>">
                    <?= $incident['status'] ?>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="detail-card p-6">
                <h2 class="text-xl font-semibold mb-6 border-b border-dark pb-2">Report Information</h2>
                
                <p class="label">Incident Type</p>
                <p class="value"><?= htmlspecialchars($incident['incident_type']) ?></p>

                <p class="label">Occurrence Location</p>
                <p class="value"><?= htmlspecialchars($incident['location']) ?></p>

                <p class="label">Date & Time Reported</p>
                <p class="value"><?= date('F j, Y - h:i A', strtotime($incident['created_at'])) ?></p>

                <p class="label">Last Updated</p>
                <p class="value text-sm"><?= date('F j, Y - h:i A', strtotime($incident['updated_at'])) ?></p>
            </div>

            <div class="detail-card p-6">
                <h2 class="text-xl font-semibold mb-6 border-b border-dark pb-2">Involvement</h2>

                <p class="label">Complainant Name</p>
                <p class="value">
                    <?= htmlspecialchars($incident['comp_fname'] . ' ' . $incident['comp_lname']) ?><br>
                    <span class="text-sm font-normal text-muted"><?= htmlspecialchars($incident['comp_email']) ?></span>
                </p>

                <p class="label">Assigned Officer/Staff</p>
                <p class="value">
                    <?php if ($incident['assigned_to']): ?>
                        <i class="fas fa-user-shield text-accent mr-2"></i>
                        <?= htmlspecialchars($incident['staff_fname'] . ' ' . $incident['staff_lname']) ?>
                    <?php else: ?>
                        <span class="text-red-400 italic">Unassigned</span>
                    <?php endif; ?>
                </p>
            </div>

            <div class="detail-card p-6 md:col-span-2">
                <h2 class="text-xl font-semibold mb-4 border-b border-dark pb-2">Incident Description</h2>
                <div class="bg-dark/50 p-4 rounded-lg border border-dark text-gray-300 leading-relaxed">
                    <?= nl2br(htmlspecialchars($incident['description'])) ?>
                </div>
            </div>
        </div>
        
        <div class="mt-8 flex gap-4">
            <button onclick="window.print()" class="bg-gray-700 hover:bg-gray-600 px-6 py-2 rounded-lg transition">
                <i class="fas fa-print mr-2"></i> Print Report
            </button>
        </div>
    </div>
</body>
</html>