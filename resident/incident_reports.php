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

$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $incident_type = $conn->real_escape_string($_POST['incident_type']);
    $location = $conn->real_escape_string($_POST['location']);
    $description = $conn->real_escape_string($_POST['description']);

    $query = "INSERT INTO incident_reports (complainant_id, incident_type, location, description, status, created_at) 
              VALUES ($user_id, '$incident_type', '$location', '$description', 'pending', NOW())";

    if ($conn->query($query)) {
        $success = "Incident report submitted successfully! Barangay personnel will attend to it soon.";
    } else {
        $error = "Failed to submit report. Please try again.";
    }
}

// Get user's incident reports
$incidents = $conn->query("SELECT * FROM incident_reports WHERE complainant_id = $user_id ORDER BY created_at DESC");

// Get user details for display
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Incident - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Olive green colors from public/index.php */
        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }

        .bg-olive {
            background-color: var(--olive);
        }

        .bg-olive-light {
            background-color: var(--olive-light);
        }

        .bg-olive-soft {
            background-color: var(--olive-soft);
        }

        .text-olive {
            color: var(--olive);
        }

        .text-olive-light {
            color: var(--olive-light);
        }

        .border-olive {
            border-color: var(--olive);
        }

        .hover\:bg-olive-dark:hover {
            background-color: #3D4F23;
        }

        /* Status badge colors */
        .status-pending {
            background-color: #FEF3C7;
            color: #92400E;
        }

        .status-in_progress {
            background-color: #DBEAFE;
            color: #1E40AF;
        }

        .status-resolved {
            background-color: #D1FAE5;
            color: #065F46;
        }

        .status-closed {
            background-color: #E5E7EB;
            color: #374151;
        }

        /* Navigation */
        .nav-olive {
            background-color: var(--olive);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        /* Logo circle */
        .logo-circle {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        /* Page header */
        .page-header {
            background: linear-gradient(135deg, var(--olive), var(--olive-light));
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        /* Cards */
        .form-card,
        .reports-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid var(--gray-soft);
            position: relative;
            overflow: hidden;
            height: 100%;
        }

        .form-card::after,
        .reports-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--olive);
        }

        /* Report item */
        .report-item {
            border: 1px solid var(--gray-soft);
            border-radius: 16px;
            padding: 1rem;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .report-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -5px rgba(85, 107, 47, 0.1);
            border-color: var(--olive-soft);
        }

        /* Form elements */
        .form-input,
        .form-select,
        .form-textarea {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .form-input:focus,
        .form-select:focus,
        .form-textarea:focus {
            outline: none;
            border-color: var(--olive);
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.1);
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        /* Buttons */
        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.75rem 2rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            border: none;
            cursor: pointer;
        }

        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(85, 107, 47, 0.2);
        }

        /* Navigation links */
        .nav-link {
            position: relative;
            font-weight: 500;
            transition: all 0.3s ease;
            color: rgba(255, 255, 255, 0.9);
        }

        .nav-link:hover {
            color: white;
        }

        .nav-link.active {
            color: white;
            font-weight: 600;
            border-bottom: 2px solid white;
            padding-bottom: 0.25rem;
        }

        /* Button logout */
        .btn-logout {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
            color: white;
            display: flex;
            align-items: center;
        }

        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        /* Alert messages */
        .alert-success {
            background: #D1FAE5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        .alert-error {
            background: #FEE2E2;
            border: 1px solid #FECACA;
            color: #991B1B;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 3rem 1rem;
            color: #9CA3AF;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: var(--gray-soft);
        }

        /* Scrollbar */
        .reports-list {
            max-height: 500px;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        .reports-list::-webkit-scrollbar {
            width: 6px;
        }

        .reports-list::-webkit-scrollbar-track {
            background: var(--gray-soft);
            border-radius: 10px;
        }

        .reports-list::-webkit-scrollbar-thumb {
            background: var(--olive-soft);
            border-radius: 10px;
        }

        .reports-list::-webkit-scrollbar-thumb:hover {
            background: var(--olive);
        }
    </style>
</head>

<body class="bg-gray-50">

    <!-- Navigation - Olive Green (matching resident dashboard) -->
    <nav class="nav-olive text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo and Brand -->
                <div class="flex items-center space-x-3">
                    <img src="../assets/images/logo.jpg" alt="Logo" class="logo-circle">
                    <span class="text-xl font-extrabold tracking-tight text-white">Barangay San Roque</span>
                </div>

                <?php
                // Tukuyin ang kasalukuyang page filename
                $current_page = basename($_SERVER['PHP_SELF']);
                ?>

                <!-- Desktop Menu - CENTERED (flex-1 with justify-center) -->
                <div class="hidden md:flex items-center justify-center flex-1 space-x-1 lg:space-x-2 xl:space-x-4">
                    <a href="dashboard.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Home
                    </a>
                    <a href="announcements.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        News
                    </a>
                    <a href="services.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'services.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Services
                    </a>
                    <a href="incident_reports.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'incident_reports.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Reports
                    </a>
                    <a href="profile.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Profile
                    </a>
                    <a href="appointments.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                    <?php echo ($current_page == 'appointments.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Appointments
                    </a>
                </div>

                <!-- User Menu -->
                <div class="flex items-center space-x-4">
                    <div class="hidden md:block text-right">
                        <p class="text-sm font-bold text-white"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                        <p class="text-xs text-white/80 font-medium">Resident</p>
                    </div>
                    <a href="logout.php" class="btn-logout">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        <span class="hidden md:inline font-medium">Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- User Menu -->
    <div class="flex items-center space-x-4">
        <div class="hidden md:block text-right">
            <p class="text-sm font-bold text-white"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
            <p class="text-xs text-white/80 font-medium">Resident</p>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt mr-2"></i>
            <span class="hidden md:inline font-medium">Logout</span>
        </a>
    </div>
    </div>
    </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Page Header -->
        <div class="page-header">
            <div class="relative z-10">
                <h1 class="text-3xl font-extrabold mb-2 tracking-tight flex items-center">
                    <i class="fas fa-exclamation-triangle mr-3"></i>
                    Report an Incident
                </h1>
                <p class="text-white/90 text-lg font-light">Help us maintain peace and order in our barangay.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Left Column: Form -->
            <div>
                <div class="form-card">
                    <h2 class="text-xl font-extrabold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-pen-alt text-olive mr-2"></i>
                        Submit New Report
                    </h2>

                    <?php if ($error): ?>
                        <div class="alert-error">
                            <i class="fas fa-exclamation-circle mr-3 text-xl"></i>
                            <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert-success">
                            <i class="fas fa-check-circle mr-3 text-xl"></i>
                            <?= $success ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-tag mr-2 text-olive"></i>
                                Type of Incident
                            </label>
                            <select name="incident_type" required class="form-select">
                                <option value="">Select incident type</option>
                                <option value="Baradong Kanal">Baradong Kanal</option>
                                <option value="Sirang Ilaw sa Poste">Sirang Ilaw sa Poste</option>
                                <option value="Ligaw na Aso">Ligaw na Aso</option>
                                <option value="Basura sa Kalsada">Basura sa Kalsada</option>
                                <option value="Sirang Tubig">Sirang Tubig</option>
                                <option value="Ingay ng Kapitbahay">Ingay ng Kapitbahay</option>
                                <option value="Sira-sirang Daan">Sira-sirang Daan</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">
                                <i class="fas fa-map-marker-alt mr-2 text-olive"></i>
                                Location
                            </label>
                            <input type="text" name="location" required class="form-input"
                                placeholder="e.g., Phase 2, Street name, Landmark">
                        </div>

                        <div class="mb-6">
                            <label class="form-label">
                                <i class="fas fa-align-left mr-2 text-olive"></i>
                                Description
                            </label>
                            <textarea name="description" rows="5" required class="form-textarea"
                                placeholder="Describe the issue in detail..."></textarea>
                        </div>

                        <button type="submit" class="btn-primary">
                            <i class="fas fa-paper-plane mr-2"></i>
                            Submit Report
                        </button>
                    </form>
                </div>
            </div>

            <!-- Right Column: List of Previous Reports -->
            <div>
                <div class="reports-card">
                    <h2 class="text-xl font-extrabold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-history text-olive mr-2"></i>
                        My Incident Reports
                    </h2>

                    <?php if ($incidents && $incidents->num_rows > 0): ?>
                        <div class="reports-list">
                            <?php while ($row = $incidents->fetch_assoc()): ?>
                                <div class="report-item">
                                    <div class="flex justify-between items-start mb-2">
                                        <h3 class="font-extrabold text-gray-800"><?= htmlspecialchars($row['incident_type']) ?></h3>
                                        <span class="px-3 py-1 text-xs font-bold rounded-full status-<?= $row['status'] ?>">
                                            <?php
                                            $status = $row['status'];
                                            if ($status == 'in_progress') echo 'In Progress';
                                            else echo ucfirst($status);
                                            ?>
                                        </span>
                                    </div>

                                    <div class="flex items-start mb-2">
                                        <i class="fas fa-map-marker-alt text-olive mr-2 mt-1 text-xs"></i>
                                        <p class="text-sm text-gray-600 font-light"><?= htmlspecialchars($row['location']) ?></p>
                                    </div>

                                    <p class="text-sm text-gray-500 mb-3 font-light">
                                        <?= nl2br(htmlspecialchars(substr($row['description'], 0, 100))) ?>...
                                    </p>

                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-gray-400">
                                            <i class="far fa-calendar mr-1"></i>
                                            <?= date('M d, Y', strtotime($row['created_at'])) ?>
                                        </span>
                                        <a href="view_incident.php?id=<?= $row['id'] ?>"
                                            class="text-olive hover:text-olive-light font-bold flex items-center group">
                                            View Details
                                            <i class="fas fa-arrow-right ml-1 group-hover:translate-x-1 transition-transform"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-clipboard-list"></i>
                            <p class="text-gray-500 font-light">No incident reports yet</p>
                            <p class="text-xs text-gray-400 mt-1">Your submitted reports will appear here</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Back to Dashboard Link -->
        <div class="mt-8 text-center">
            <a href="dashboard.php" class="inline-flex items-center text-olive hover:text-olive-light font-bold transition">
                <i class="fas fa-arrow-left mr-2"></i>
                Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Footer - Olive Green -->
    <footer class="bg-olive text-white mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-olive-soft text-sm font-light">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>
</body>

</html>