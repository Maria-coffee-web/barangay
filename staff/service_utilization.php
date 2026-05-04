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

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get staff details
$stmt = $conn->prepare("SELECT u.*, s.position, s.department, s.employee_id 
                        FROM users u 
                        LEFT JOIN staff s ON u.id = s.user_id 
                        WHERE u.id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$staff = $stmt->get_result()->fetch_assoc();

// Handle service updates
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['service_type'])) {
    $resident_id = intval($_POST['resident_id']);
    $service_type = $_POST['service_type'];
    
    if ($service_type == 'vaccination') {
        $status = $_POST['vaccination_status'];
        $conn->query("UPDATE resident_profiles SET vaccination_status = '$status' WHERE user_id = $resident_id");
        $success = "Vaccination status updated!";
    } elseif ($service_type == 'medicine') {
        $medicine_name = $conn->real_escape_string($_POST['medicine_name']);
        $quantity = intval($_POST['quantity']);
        $conn->query("INSERT INTO medicine_distribution (resident_id, medicine_name, quantity, distributed_at) 
                      VALUES ($resident_id, '$medicine_name', $quantity, NOW())");
        $success = "Medicine recorded!";
    } elseif ($service_type == 'relief') {
        $package_type = $conn->real_escape_string($_POST['package_type']);
        $items = $conn->real_escape_string($_POST['items']);
        $conn->query("INSERT INTO relief_distribution (resident_id, package_type, items, distributed_at) 
                      VALUES ($resident_id, '$package_type', '$items', NOW())");
        $success = "Relief goods recorded!";
    } elseif ($service_type == 'cash') {
        $amount = floatval($_POST['amount']);
        $purpose = $conn->real_escape_string($_POST['purpose']);
        $conn->query("INSERT INTO cash_assistance (resident_id, amount, purpose, distributed_at) 
                      VALUES ($resident_id, $amount, '$purpose', NOW())");
        $success = "Cash assistance recorded!";
    }
    
    header("Location: service_utilization.php?resident_id=$resident_id&success=1");
    exit;
}

// Get all residents with their service statuses
$residents = $conn->query("
    SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
           rp.vaccination_status,
           (SELECT COUNT(*) FROM medicine_distribution WHERE resident_id = u.id) as medicine_count,
           (SELECT COUNT(*) FROM relief_distribution WHERE resident_id = u.id) as relief_count,
           (SELECT COUNT(*) FROM cash_assistance WHERE resident_id = u.id) as cash_count
    FROM users u
    LEFT JOIN resident_profiles rp ON u.id = rp.user_id
    WHERE u.role = 'resident'
    ORDER BY u.last_name ASC
");

// Get selected resident data for modal
$selected_resident = null;
if (isset($_GET['resident_id'])) {
    $sel_id = intval($_GET['resident_id']);
    $sel_query = $conn->query("
        SELECT u.*, rp.* 
        FROM users u 
        LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
        WHERE u.id = $sel_id AND u.role = 'resident'
    ");
    $selected_resident = $sel_query->fetch_assoc();
    
    $medicines = $conn->query("SELECT * FROM medicine_distribution WHERE resident_id = $sel_id ORDER BY distributed_at DESC LIMIT 5");
    $reliefs = $conn->query("SELECT * FROM relief_distribution WHERE resident_id = $sel_id ORDER BY distributed_at DESC LIMIT 5");
    $cashs = $conn->query("SELECT * FROM cash_assistance WHERE resident_id = $sel_id ORDER BY distributed_at DESC LIMIT 5");
}

// Get statistics
$total_residents = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'resident'")->fetch_assoc();
$vaccinated_count = $conn->query("SELECT COUNT(*) as total FROM resident_profiles WHERE vaccination_status = 1")->fetch_assoc()['total'] ?? 0;
$medicine_count = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM medicine_distribution")->fetch_assoc()['total'] ?? 0;
$relief_count = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM relief_distribution")->fetch_assoc()['total'] ?? 0;
$cash_count = $conn->query("SELECT COUNT(DISTINCT resident_id) as total FROM cash_assistance")->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Utilization - Staff - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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

        .bg-primary-dark { background-color: var(--primary-dark); }
        .bg-primary { background-color: var(--primary); }
        .bg-secondary { background-color: var(--secondary); }
        .bg-accent { background-color: var(--accent); }
        .text-primary-dark { color: var(--primary-dark); }
        .text-primary { color: var(--primary); }

        body {
            background: var(--bg-light);
            color: var(--text-dark);
        }

        .nav-gradient {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
        }

        .welcome-banner {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            border-radius: 24px;
            padding: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .stats-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border-bottom: 4px solid var(--primary);
            transition: all 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(20, 68, 37, 0.15);
        }

        /* Excel-style table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .data-table th {
            background: var(--primary-dark);
            color: white;
            padding: 0.75rem 1rem;
            text-align: left;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .data-table td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid var(--gray-soft);
            vertical-align: middle;
        }
        .data-table tr:hover {
            background-color: rgba(181, 217, 132, 0.1);
        }
        
        .resident-link {
            color: var(--primary-dark);
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }
        .resident-link:hover {
            color: var(--primary);
            text-decoration: underline;
        }
        
        .check-btn {
            background: var(--primary);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .check-btn:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
        }
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-block;
        }
        .status-yes { background: #D1FAE5; color: #065F46; }
        .status-no { background: #FEE2E2; color: #991B1B; }
        
        .service-count {
            font-weight: 600;
            color: var(--primary-dark);
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            backdrop-filter: blur(4px);
        }
        .modal-content {
            background: white;
            margin: 3% auto;
            padding: 2rem;
            border-radius: 24px;
            max-width: 650px;
            width: 90%;
            max-height: 85vh;
            overflow-y: auto;
            position: relative;
        }
        .close-modal {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 24px;
            cursor: pointer;
            color: #9ca3af;
        }
        .close-modal:hover { color: var(--primary-dark); }

        .form-input, .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.2s;
        }
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(70, 149, 61, 0.1);
        }
        .btn-primary {
            background: var(--primary);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .service-tab {
            border-bottom: 2px solid transparent;
            padding-bottom: 0.5rem;
            cursor: pointer;
        }
        .service-tab.active {
            border-bottom-color: var(--primary);
            color: var(--primary);
            font-weight: 600;
        }
        .service-panel { display: none; }
        .service-panel.active { display: block; }
        
        .history-list {
            max-height: 200px;
            overflow-y: auto;
            background: var(--bg-light);
            border-radius: 12px;
            padding: 0.5rem;
        }
        .history-item {
            padding: 0.5rem;
            border-bottom: 1px solid var(--gray-soft);
            font-size: 0.8rem;
        }
        .history-item:last-child { border-bottom: none; }
    </style>
</head>

<body>
    <nav class="nav-gradient text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-2 lg:space-x-3">
                    <div class="bg-white p-1 rounded-full shadow-md">
                        <img src="../assets/images/logo.jpg" alt="Logo" class="w-10 h-10 rounded-full object-cover">
                    </div>
                    <span class="text-xl font-bold text-white">Barangay San Roque</span>
                </div>

                <?php $current_page = basename($_SERVER['PHP_SELF']); ?>

                <div class="hidden md:flex items-center justify-center flex-1 space-x-1 lg:space-x-2 xl:space-x-3">
                    <a href="dashboard.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'dashboard.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Dashboard
                    </a>
                    <a href="announcements.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'announcements.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Announcements
                    </a>
                    <a href="residents.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'residents.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Residents
                    </a>
                    <a href="profile.php" class="px-1.5 lg:px-2 py-2 text-xs lg:text-sm font-medium whitespace-nowrap transition
                        <?php echo ($current_page == 'profile.php') ? 'text-white border-b-2 border-white' : 'text-white/90 hover:text-white'; ?>">
                        Profile
                    </a>
                </div>

                <div class="flex items-center space-x-4">
                    <div class="hidden md:block text-right">
                        <p class="text-sm font-bold text-white whitespace-nowrap"><?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']) ?></p>
                        <p class="text-xs text-white/80 font-medium whitespace-nowrap"><?= htmlspecialchars($staff['position'] ?? 'Staff') ?></p>
                    </div>
                    <a href="logout.php" onclick="return confirm('Are you sure you want to logout?')" class="bg-white/20 hover:bg-white/30 text-white px-4 py-2 rounded-lg transition text-sm font-medium backdrop-blur-sm flex items-center">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Welcome Banner -->
        <div class="welcome-banner mb-8">
            <div class="flex items-center justify-between relative z-10">
                <div>
                    <h1 class="text-3xl font-bold mb-2">📊 Service Utilization</h1>
                    <p class="text-white/90 text-lg">Manage resident services: Vaccination, Medicine, Relief, Cash Assistance</p>
                </div>
                <div class="hidden md:block bg-white/20 backdrop-blur-lg rounded-full p-4">
                    <i class="fas fa-chart-bar text-4xl"></i>
                </div>
            </div>
        </div>

        <!-- Stats Overview -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-6 mb-8">
            <div class="stats-card">
                <p class="text-sm text-gray-500">Total Residents</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $total_residents['total'] ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Vaccinated</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $vaccinated_count ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Medicine Recipients</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $medicine_count ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Relief Recipients</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $relief_count ?></p>
            </div>
            <div class="stats-card">
                <p class="text-sm text-gray-500">Cash Assistance</p>
                <p class="text-3xl font-bold text-primary-dark"><?= $cash_count ?></p>
            </div>
        </div>

        <!-- Excel-style Residents Table -->
        <div class="bg-white rounded-xl shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Resident Name</th>
                            <th>Email</th>
                            <th>Vaccinated</th>
                            <th>Medicine</th>
                            <th>Relief</th>
                            <th>Cash</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($resident = $residents->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <a href="#" onclick="openResidentModal(<?= $resident['id'] ?>); return false;" class="resident-link">
                                        <?= htmlspecialchars($resident['last_name'] . ', ' . $resident['first_name']) ?>
                                    </a>
                                </td>
                                <td><?= htmlspecialchars($resident['email']) ?></td>
                                <td>
                                    <span class="status-badge <?= $resident['vaccination_status'] == 1 ? 'status-yes' : 'status-no' ?>">
                                        <?= $resident['vaccination_status'] == 1 ? '✓ Vaccinated' : '✗ Not Yet' ?>
                                    </span>
                                </td>
                                <td class="service-count"><?= $resident['medicine_count'] ?> time(s)</td>
                                <td class="service-count"><?= $resident['relief_count'] ?> time(s)</td>
                                <td class="service-count"><?= $resident['cash_count'] ?> time(s)</td>
                                <td>
                                    <button onclick="openResidentModal(<?= $resident['id'] ?>)" class="check-btn">
                                        <i class="fas fa-edit mr-1"></i> Manage
                                    </button>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Resident Modal -->
    <div id="residentModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <div id="modalContent">
                <div class="text-center py-8">
                    <i class="fas fa-spinner fa-spin text-2xl text-primary"></i>
                    <p>Loading...</p>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-white border-t mt-10 py-6">
        <div class="max-w-7xl mx-auto px-4 text-center">
            <p class="text-gray-500 text-sm">© <?php echo date('Y'); ?> Barangay San Roque - Staff Portal</p>
        </div>
    </footer>

    <script>
        function openResidentModal(residentId) {
            const modal = document.getElementById('residentModal');
            const modalContent = document.getElementById('modalContent');
            
            modal.style.display = 'block';
            modalContent.innerHTML = '<div class="text-center py-8"><i class="fas fa-spinner fa-spin text-2xl text-primary"></i><p>Loading...</p></div>';
            
            fetch(`get_residents_details.php?id=${residentId}`)
                .then(response => response.text())
                .then(data => {
                    modalContent.innerHTML = data;
                })
                .catch(error => {
                    modalContent.innerHTML = '<div class="text-center py-8 text-red-500">Error loading resident data.</div>';
                });
        }
        
        function closeModal() {
            document.getElementById('residentModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('residentModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        function switchTab(tabName) {
            document.querySelectorAll('.service-panel').forEach(panel => {
                panel.classList.remove('active');
            });
            document.querySelectorAll('.service-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.getElementById(`panel-${tabName}`).classList.add('active');
            document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        }
    </script>
</body>

</html>