<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is resident
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: login.php');
    exit;
}

// Get user details for display
$user_id = $_SESSION['user_id'];
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get updated services from database
$services = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Olive green colors from public/index.php */
        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
            --bg-light: #F8FAFC;
            --text-dark: #1E293B;
            --gray-soft: #E2E8F0;
        }
        
        .bg-olive { background-color: var(--olive); }
        .bg-olive-light { background-color: var(--olive-light); }
        .bg-olive-soft { background-color: var(--olive-soft); }
        .text-olive { color: var(--olive); }
        .text-olive-light { color: var(--olive-light); }
        .border-olive { border-color: var(--olive); }
        .hover\:bg-olive-dark:hover { background-color: #3D4F23; }
        
        /* Navigation - same as resident dashboard */
        .nav-olive {
            background-color: var(--olive);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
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
        
        /* Service cards */
        .service-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--gray-soft);
            height: 100%;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
        }
        .service-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--olive);
        }
        
        /* Service icon */
        .service-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        
        /* Badge styles */
        .badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .badge-scheduling {
            background: #FEF3C7;
            color: #92400E;
        }
        
        .badge-processing {
            background: #D1FAE5;
            color: #065F46;
        }
        
        /* Requirements list */
        .requirements-list {
            background: var(--bg-light);
            border-radius: 12px;
            padding: 1rem;
            margin: 1rem 0;
            border: 1px solid var(--gray-soft);
        }
        
        .requirement-item {
            display: flex;
            align-items: flex-start;
            font-size: 0.75rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        
        .requirement-item i {
            color: var(--olive);
            margin-right: 0.5rem;
            margin-top: 0.125rem;
        }
        
        /* Button styles */
        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            display: block;
            text-align: center;
            margin-top: auto;
        }
        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(85, 107, 47, 0.2);
        }
        
        /* Info notice */
        .info-notice {
            background: #EFF6FF;
            border: 1px solid #BFDBFE;
            border-radius: 16px;
            padding: 1.5rem;
            margin-top: 2rem;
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
        
        <!-- Page Header (matching welcome banner style) -->
        <div class="page-header">
            <div class="relative z-10">
                <h1 class="text-3xl font-extrabold mb-2 tracking-tight flex items-center">
                    <i class="fas fa-cogs mr-3"></i>
                    Barangay Services
                </h1>
                <p class="text-white/90 text-lg font-light">Select a service to request or schedule an appointment.</p>
            </div>
        </div>
        
        <!-- Services Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            
            <!-- Barangay ID (Scheduling only, no PDF) -->
            <div class="service-card">
                <div class="service-icon bg-olive-soft">
                    <i class="fas fa-id-card text-olive text-3xl"></i>
                </div>
                
                <h3 class="text-xl font-extrabold text-gray-800 mb-2 tracking-tight">Barangay ID</h3>
                <p class="text-gray-600 mb-4 font-light">Official identification card for residents (scheduling only)</p>
                
                <div class="mb-4">
                    <span class="badge badge-scheduling">
                        <i class="far fa-calendar-alt"></i> For scheduling only
                    </span>
                </div>
                
                <div class="requirements-list">
                    <p class="text-xs font-bold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clipboard-list mr-2 text-olive"></i>
                        Requirements:
                    </p>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Valid ID</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Proof of Residency</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>1×1 ID Picture</span>
                    </div>
                </div>
                
                <div class="mb-4 bg-yellow-50 rounded-lg p-3 border border-yellow-200">
                    <p class="text-xs text-yellow-800 flex items-center">
                        <i class="fas fa-info-circle mr-2 text-yellow-600"></i>
                        No PDF copy. Please bring requirements to barangay hall.
                    </p>
                </div>
                
                <a href="request_barangay_id.php" class="btn-primary">
                    Schedule Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            
            <!-- Certificate of Indigency -->
            <div class="service-card">
                <div class="service-icon bg-olive-soft">
                    <i class="fas fa-hand-holding-heart text-olive text-3xl"></i>
                </div>
                
                <h3 class="text-xl font-extrabold text-gray-800 mb-2 tracking-tight">Certificate of Indigency</h3>
                <p class="text-gray-600 mb-4 font-light">For residents needing financial assistance</p>
                
                <div class="mb-4">
                    <span class="badge badge-processing">
                        <i class="far fa-clock"></i> Processing: 1-2 weeks
                    </span>
                </div>
                
                <div class="requirements-list">
                    <p class="text-xs font-bold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clipboard-list mr-2 text-olive"></i>
                        Requirements:
                    </p>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Valid ID</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Proof of Residency</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Income Statement</span>
                    </div>
                </div>
                
                <a href="request_indigency.php" class="btn-primary">
                    Request Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            
            <!-- Local Employment -->
            <div class="service-card">
                <div class="service-icon bg-olive-soft">
                    <i class="fas fa-briefcase text-olive text-3xl"></i>
                </div>
                
                <h3 class="text-xl font-extrabold text-gray-800 mb-2 tracking-tight">Local Employment</h3>
                <p class="text-gray-600 mb-4 font-light">Certificate for local employment purposes</p>
                
                <div class="mb-4">
                    <span class="badge badge-processing">
                        <i class="far fa-clock"></i> Processing: 1-2 weeks
                    </span>
                </div>
                
                <div class="requirements-list">
                    <p class="text-xs font-bold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clipboard-list mr-2 text-olive"></i>
                        Requirements:
                    </p>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Valid ID</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Proof of Residency</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Barangay Clearance</span>
                    </div>
                </div>
                
                <a href="request_local_employment.php" class="btn-primary">
                    Request Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            
            <!-- TELECOM -->
            <div class="service-card">
                <div class="service-icon bg-olive-soft">
                    <i class="fas fa-tower-broadcast text-olive text-3xl"></i>
                </div>
                
                <h3 class="text-xl font-extrabold text-gray-800 mb-2 tracking-tight">TELECOM</h3>
                <p class="text-gray-600 mb-4 font-light">Telecommunications permit and clearance</p>
                
                <div class="mb-4">
                    <span class="badge badge-processing">
                        <i class="far fa-clock"></i> Processing: 1-2 weeks
                    </span>
                </div>
                
                <div class="requirements-list">
                    <p class="text-xs font-bold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clipboard-list mr-2 text-olive"></i>
                        Requirements:
                    </p>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Valid ID</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Proof of Residency</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Application Form</span>
                    </div>
                </div>
                
                <a href="request_telecom.php" class="btn-primary">
                    Request Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            
            <!-- First-Time Job Seeker -->
            <div class="service-card">
                <div class="service-icon bg-olive-soft">
                    <i class="fas fa-user-graduate text-olive text-3xl"></i>
                </div>
                
                <h3 class="text-xl font-extrabold text-gray-800 mb-2 tracking-tight">First-Time Job Seeker</h3>
                <p class="text-gray-600 mb-4 font-light">Certificate for first-time job applicants</p>
                
                <div class="mb-4">
                    <span class="badge badge-processing">
                        <i class="far fa-clock"></i> Processing: 1-2 weeks
                    </span>
                </div>
                
                <div class="requirements-list">
                    <p class="text-xs font-bold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clipboard-list mr-2 text-olive"></i>
                        Requirements:
                    </p>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Valid ID</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Proof of Residency</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>PSA Birth Certificate</span>
                    </div>
                </div>
                
                <a href="request_first_time_job.php" class="btn-primary">
                    Request Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            
            <!-- Construction Permit -->
            <div class="service-card">
                <div class="service-icon bg-olive-soft">
                    <i class="fas fa-hard-hat text-olive text-3xl"></i>
                </div>
                
                <h3 class="text-xl font-extrabold text-gray-800 mb-2 tracking-tight">Construction Permit</h3>
                <p class="text-gray-600 mb-4 font-light">Permit for construction and renovation projects</p>
                
                <div class="mb-4">
                    <span class="badge badge-processing">
                        <i class="far fa-clock"></i> Processing: 1-2 weeks
                    </span>
                </div>
                
                <div class="requirements-list">
                    <p class="text-xs font-bold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-clipboard-list mr-2 text-olive"></i>
                        Requirements:
                    </p>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Valid ID</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Proof of Ownership</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Construction Plan</span>
                    </div>
                    <div class="requirement-item">
                        <i class="fas fa-check-circle"></i>
                        <span>Barangay Clearance</span>
                    </div>
                </div>
                
                <a href="request_construction_permit.php" class="btn-primary">
                    Request Now <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
            
        </div>
        
        <!-- Note about processing times -->
        <div class="info-notice">
            <div class="flex items-start">
                <i class="fas fa-info-circle text-blue-600 mr-3 mt-1 text-xl"></i>
                <div>
                    <p class="text-sm font-bold text-blue-800 mb-2">Processing Time Notes:</p>
                    <ul class="text-sm text-blue-700 space-y-1 font-light">
                        <li class="flex items-center">
                            <i class="fas fa-circle mr-2 text-xs"></i>
                            Barangay ID is for scheduling only - no PDF copy will be generated
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-circle mr-2 text-xs"></i>
                            All other services have a processing time of 1-2 weeks
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-circle mr-2 text-xs"></i>
                            Please bring all requirements to the barangay hall
                        </li>
                    </ul>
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