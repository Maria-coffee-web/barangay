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

// Get user details
$stmt = $conn->prepare("SELECT u.*, rp.* FROM users u 
                        LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get statistics for cards
$total_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id")->fetch_assoc()['total'];
$pending_requests = $conn->query("SELECT COUNT(*) as total FROM certificate_requests WHERE user_id = $user_id AND appointment_status = 'pending'")->fetch_assoc()['total'];
$my_complaints = $conn->query("SELECT COUNT(*) as total FROM incident_reports WHERE complainant_id = $user_id")->fetch_assoc()['total'];

// These will be managed by staff
$vaccination_status = 1; // 1 = vaccinated, 0 = not vaccinated
$received_medicine = $conn->query("SELECT COUNT(*) as total FROM medicine_distribution WHERE resident_id = $user_id")->fetch_assoc()['total'] ?? 0;
$relief_goods = $conn->query("SELECT COUNT(*) as total FROM relief_distribution WHERE resident_id = $user_id")->fetch_assoc()['total'] ?? 0;
$cash_assistance = $conn->query("SELECT COUNT(*) as total FROM cash_assistance WHERE resident_id = $user_id")->fetch_assoc()['total'] ?? 0;

// Get announcements
$announcements = $conn->query("SELECT * FROM announcements WHERE is_published = 1 AND (target_audience = 'all' OR target_audience = 'residents') ORDER BY created_at DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resident Dashboard - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Olive green colors */
        .bg-olive {
            background-color: #556B2F;
        }

        .bg-olive-light {
            background-color: #6B8E23;
        }

        .bg-olive-soft {
            background-color: #A9BA9D;
        }

        .text-olive {
            color: #556B2F;
        }

        .text-olive-light {
            color: #6B8E23;
        }

        .border-olive {
            border-color: #556B2F;
        }

        .hover\:bg-olive-dark:hover {
            background-color: #3D4F23;
        }

        /* Navigation */
        .nav-olive {
            background-color: #556B2F;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }

        /* Welcome banner */
        .welcome-banner {
            background: linear-gradient(135deg, #556B2F, #6B8E23);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .welcome-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .welcome-banner::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -5%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
        }

        /* Dashboard cards */
        .dashboard-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid #E2E8F0;
            display: block;
            text-decoration: none;
            color: inherit;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
        }

        /* Card header with icon */
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .card-title {
            font-size: 0.875rem;
            font-weight: 500;
            color: #6B7280;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .card-value {
            font-size: 2.25rem;
            font-weight: 800;
            color: #1F2937;
            line-height: 1.2;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }

        /* Card footer link */
        .card-footer {
            margin-top: 1rem;
            font-size: 0.875rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        /* Icon background colors */
        .bg-olive-soft {
            background-color: #A9BA9D;
        }

        .bg-yellow-soft {
            background-color: #FEF3C7;
        }

        .bg-red-soft {
            background-color: #FEE2E2;
        }

        .bg-green-soft {
            background-color: #D1FAE5;
        }

        .bg-blue-soft {
            background-color: #DBEAFE;
        }

        .bg-orange-soft {
            background-color: #FFEDD5;
        }

        .bg-purple-soft {
            background-color: #EDE9FE;
        }

        /* Status badge */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-active {
            background: #D1FAE5;
            color: #065F46;
        }

        .status-inactive {
            background: #FEE2E2;
            color: #991B1B;
        }

        /* Announcement card */
        .announcement-card {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            border-left: 4px solid #556B2F;
            transition: all 0.3s;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .announcement-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 15px -5px rgba(85, 107, 47, 0.1);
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

        /* Buttons */
        .btn-logout {
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(5px);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
        }

        .btn-logout:hover {
            background: rgba(255, 255, 255, 0.3);
        }
    </style>
</head>

<body class="bg-gray-50">

    <!-- Navigation - WITH MOBILE RESPONSIVE MENU -->
    <!-- Navigation - WITH CENTERED MENU -->
    <nav class="nav-olive text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo and Brand (left side) -->
                <div class="flex items-center space-x-2 lg:space-x-3">
                    <img src="../assets/images/logo.jpg" alt="Logo" class="logo-circle w-8 h-8 lg:w-10 lg:h-10">
                    <span class="text-sm lg:text-xl font-extrabold tracking-tight text-white whitespace-nowrap">Barangay San Roque</span>
                </div>

                <!-- Desktop Menu - CENTERED (flex-1 with justify-center) -->
                <div class="hidden md:flex items-center justify-center flex-1 space-x-1 lg:space-x-2 xl:space-x-4">
                    <a href="dashboard.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium text-white border-b-2 border-white whitespace-nowrap">Home</a>
                    <a href="announcements.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium text-white/90 hover:text-white transition whitespace-nowrap">News</a>
                    <a href="services.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium text-white/90 hover:text-white transition whitespace-nowrap">Services</a>
                    <a href="incident_reports.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium text-white/90 hover:text-white transition whitespace-nowrap">Reports</a>
                    <a href="profile.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium text-white/90 hover:text-white transition whitespace-nowrap">Profile</a>
                    <a href="appointments.php" class="px-2 lg:px-3 py-2 text-xs lg:text-sm font-medium text-white/90 hover:text-white transition whitespace-nowrap">Appointments</a>
                </div>

                <!-- Mobile Menu Button (visible on mobile only) -->
                <div class="md:hidden flex items-center">
                    <button id="mobile-menu-button" class="text-white p-2 focus:outline-none">
                        <i class="fas fa-bars text-2xl"></i>
                    </button>
                </div>

                <!-- User Menu (right side) -->
                <div class="hidden lg:flex items-center space-x-4">
                    <div class="text-right">
                        <p class="text-sm font-bold text-white whitespace-nowrap"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                        <p class="text-xs text-white/80 font-medium">Resident</p>
                    </div>
                    <a href="#" onclick="confirmLogout(event)" class="btn-logout text-white flex items-center px-4 py-2 text-sm whitespace-nowrap">
                        <i class="fas fa-sign-out-alt mr-2"></i>
                        <span class="hidden sm:inline font-medium">Logout</span>
                    </a>
                </div>

                <!-- Mobile Logout (visible on mobile only) -->
                <div class="md:hidden">
                    <a href="logout.php" class="text-white p-2">
                        <i class="fas fa-sign-out-alt text-xl"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Mobile Menu Dropdown (hidden by default) -->
        <div id="mobile-menu" class="hidden md:hidden bg-olive-light border-t border-olive/20">
            <div class="max-w-7xl mx-auto px-4 py-3 space-y-2">
                <a href="dashboard.php" class="block py-2 text-white font-medium border-b border-white/20">Dashboard</a>
                <a href="announcements.php" class="block py-2 text-white/90 border-b border-white/20">Announcements</a>
                <a href="services.php" class="block py-2 text-white/90 border-b border-white/20">Services</a>
                <a href="incident_reports.php" class="block py-2 text-white/90 border-b border-white/20">Report Incident</a>
                <a href="profile.php" class="block py-2 text-white/90 border-b border-white/20">Profile</a>
                <a href="appointments.php" class="block py-2 text-white/90">My Appointments</a>

                <!-- User info in mobile menu -->
                <div class="pt-3 mt-2 border-t border-white/20">
                    <p class="text-white font-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                    <p class="text-white/80 text-sm">Resident</p>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

        <!-- Welcome Banner -->
        <div class="welcome-banner mb-8">
            <div class="relative z-10">
                <h1 class="text-3xl font-extrabold mb-2 tracking-tight">Welcome back, <?php echo htmlspecialchars($user['first_name']); ?>! 👋</h1>
                <p class="text-white/90 text-lg font-light">Manage your barangay services and track your requests.</p>
            </div>
        </div>

        <!-- Dashboard Overview Header -->
        <h2 class="text-2xl font-extrabold text-olive mb-6 flex items-center tracking-tight">
            <i class="fas fa-th-large mr-3 text-olive text-3xl"></i>
            Dashboard Overview
        </h2>

        <!-- Cards Grid - Responsive -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <!-- Total Requests Card -->
            <a href="my_requests.php" class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Total Requests</div>
                        <div class="card-value"><?= $total_requests ?></div>
                    </div>
                    <div class="card-icon bg-olive-soft">
                        <i class="fas fa-file-alt text-olive text-2xl"></i>
                    </div>
                </div>
                <div class="card-footer text-olive">
                    View All <i class="fas fa-arrow-right ml-1 text-xs"></i>
                </div>
            </a>

            <!-- Pending Requests Card -->
            <a href="my_requests.php?status=pending" class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Pending Requests</div>
                        <div class="card-value"><?= $pending_requests ?></div>
                    </div>
                    <div class="card-icon bg-yellow-soft">
                        <i class="fas fa-clock text-yellow-600 text-2xl"></i>
                    </div>
                </div>
                <div class="card-footer text-yellow-600">
                    View Pending <i class="fas fa-arrow-right ml-1 text-xs"></i>
                </div>
            </a>

            <!-- My Complaints Card -->
            <a href="incident_reports.php" class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">My Complaints</div>
                        <div class="card-value"><?= $my_complaints ?></div>
                    </div>
                    <div class="card-icon bg-red-soft">
                        <i class="fas fa-exclamation-triangle text-red-600 text-2xl"></i>
                    </div>
                </div>
                <div class="card-footer text-red-600">
                    File Complaint <i class="fas fa-arrow-right ml-1 text-xs"></i>
                </div>
            </a>

            <!-- Book Appointment Card -->
            <a href="book_appointment.php" class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Book Appointment</div>
                        <div class="text-sm font-normal text-gray-600 mt-1">Schedule your document request</div>
                    </div>
                    <div class="card-icon bg-olive-soft">
                        <i class="fas fa-calendar-plus text-olive text-2xl"></i>
                    </div>
                </div>
                <div class="card-footer text-olive">
                    Book Now <i class="fas fa-arrow-right ml-1 text-xs"></i>
                </div>
            </a>
        </div>

        <!-- Bottom Row Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
            <!-- Vaccination Status Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Vaccination Status</div>
                        <div class="card-value"><?= $vaccination_status ? '✅' : '❌' ?></div>
                    </div>
                    <div class="card-icon bg-green-soft">
                        <i class="fas fa-syringe text-green-600 text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2">
                    <span class="status-badge <?= $vaccination_status ? 'status-active' : 'status-inactive' ?>">
                        <?= $vaccination_status ? 'Vaccinated' : 'Not Vaccinated' ?>
                    </span>
                </div>
            </div>

            <!-- Medicine Received Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Medicine Received</div>
                        <div class="card-value"><?= $received_medicine ?></div>
                    </div>
                    <div class="card-icon bg-blue-soft">
                        <i class="fas fa-pills text-blue-600 text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-sm text-blue-600 font-bold">
                    <?= $received_medicine > 0 ? $received_medicine . ' transaction(s)' : 'No records' ?>
                </div>
            </div>

            <!-- Relief Goods Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Relief Goods</div>
                        <div class="card-value"><?= $relief_goods ?></div>
                    </div>
                    <div class="card-icon bg-orange-soft">
                        <i class="fas fa-box text-orange-600 text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-sm text-orange-600 font-bold">
                    <?= $relief_goods > 0 ? $relief_goods . ' package(s)' : 'No records' ?>
                </div>
            </div>

            <!-- Cash Assistance Card -->
            <div class="dashboard-card">
                <div class="card-header">
                    <div>
                        <div class="card-title">Cash Assistance</div>
                        <div class="card-value"><?= $cash_assistance ?></div>
                    </div>
                    <div class="card-icon bg-purple-soft">
                        <i class="fas fa-money-bill text-purple-600 text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2 text-sm text-purple-600 font-bold">
                    <?= $cash_assistance > 0 ? $cash_assistance . ' time(s)' : 'No records' ?>
                </div>
            </div>
        </div>

        <!-- Latest Announcements -->
        <div class="bg-white rounded-xl shadow-md p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-extrabold text-olive flex items-center tracking-tight">
                    <i class="fas fa-bullhorn text-olive mr-3 text-2xl"></i>
                    Latest Announcements
                </h2>
                <a href="announcements.php" class="text-olive hover:text-olive-light font-bold flex items-center">
                    View All <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>

            <?php if ($announcements && $announcements->num_rows > 0): ?>
                <div class="space-y-3">
                    <?php while ($row = $announcements->fetch_assoc()): ?>
                        <div class="announcement-card">
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="flex items-center mb-1">
                                        <span class="text-xs font-bold text-gray-500 bg-gray-100 px-2 py-1 rounded-full">
                                            <i class="far fa-calendar mr-1"></i> <?= date('F j, Y', strtotime($row['created_at'])) ?>
                                        </span>
                                        <?php if ($row['priority'] == 'high'): ?>
                                            <span class="ml-2 bg-red-100 text-red-600 text-xs font-bold px-2 py-1 rounded-full">
                                                Important
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="font-extrabold text-gray-800 mt-2"><?= htmlspecialchars($row['title']) ?></h3>
                                    <p class="text-sm text-gray-600 mt-1 font-light"><?= substr(htmlspecialchars($row['content']), 0, 120) ?>...</p>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-8">
                    <i class="far fa-newspaper text-gray-300 text-5xl mb-3"></i>
                    <p class="text-gray-500 font-light">No announcements yet.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-olive text-white mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-olive-soft text-sm font-light">© <?= date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
        </div>
    </footer>

    <!-- Mobile Menu Toggle Script -->
    <script>
        document.getElementById('mobile-menu-button').addEventListener('click', function() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        });

            function confirmLogout(event) {
                event.preventDefault();
                if (confirm('Are you sure you want to logout?')) {
                    window.location.href = 'logout.php';
                }
            }
    </script>
</body>

</html>