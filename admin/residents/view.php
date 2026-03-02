<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

if(!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$user_id = intval($_GET['id']);

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Get resident details with profile
$query = "SELECT u.*, rp.* FROM users u 
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
          WHERE u.id = $user_id AND u.role = 'resident'";
$result = $conn->query($query);

if($result->num_rows == 0) {
    header('Location: index.php');
    exit;
}

$resident = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Resident - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Dark theme colors - matching dashboard */
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --bg-sidebar: #1a1f2e;
            --bg-input: #2d3345;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
            --accent-light: #6B8E23;
            --accent-dark: #3D4F23;
        }
        
        body {
            background: var(--bg-dark);
            margin: 0;
            padding: 0;
        }
        
        /* Layout */
        .flex {
            display: flex;
        }
        
        .h-screen {
            height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            background: var(--bg-sidebar);
            color: var(--text-light);
            display: flex;
            flex-direction: column;
            height: 100vh;
            overflow-y: auto;
            width: 256px;
            border-right: 1px solid var(--border-dark);
            flex-shrink: 0;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: var(--border-dark);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: var(--accent);
            border-radius: 4px;
        }
        
        /* Menu items */
        .menu-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            color: var(--text-light);
            transition: all 0.2s;
            margin: 4px 8px;
            border-radius: 8px;
            text-decoration: none;
        }
        
        .menu-item:hover {
            background: var(--bg-input);
        }
        
        .menu-item.active {
            background: var(--accent);
        }
        
        .menu-item i {
            width: 24px;
            margin-right: 12px;
        }
        
        /* Main content */
        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            background: var(--bg-dark);
        }
        
        /* Back link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            transition: all 0.2s;
            margin-bottom: 16px;
            text-decoration: none;
        }
        
        .back-link:hover {
            color: var(--accent);
            transform: translateX(-5px);
        }
        
        /* Card */
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border-dark);
            border-radius: 16px;
            overflow: hidden;
        }
        
        /* Card header */
        .card-header {
            background: var(--accent);
            padding: 16px 24px;
        }
        
        .card-header h2 {
            color: white;
            font-size: 20px;
            font-weight: 700;
            margin: 0;
        }
        
        /* Card body */
        .card-body {
            padding: 24px;
        }
        
        /* Section title */
        .section-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-light);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .section-title i {
            color: var(--accent);
        }
        
        /* Info grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }
        
        /* Info item */
        .info-label {
            font-size: 12px;
            color: var(--text-muted);
            display: block;
            margin-bottom: 4px;
        }
        
        .info-value {
            font-size: 14px;
            color: var(--text-light);
            font-weight: 500;
        }
        
        /* Divider */
        .divider {
            height: 1px;
            background: var(--border-dark);
            margin: 24px 0;
        }
        
        /* Status badge */
        .status-badge {
            padding: 4px 8px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-active {
            background: #166534;
            color: #dcfce7;
        }
        
        .status-pending {
            background: #854d0e;
            color: #fef9c3;
        }
        
        .status-inactive {
            background: #991b1b;
            color: #fee2e2;
        }
        
        /* Action buttons */
        .action-btn {
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        
        .action-btn.edit {
            background: #2563eb;
            color: white;
        }
        
        .action-btn.edit:hover {
            background: #1d4ed8;
            transform: translateY(-2px);
        }
        
        .action-btn.delete {
            background: #dc2626;
            color: white;
        }
        
        .action-btn.delete:hover {
            background: #b91c1c;
            transform: translateY(-2px);
        }
        
        /* Actions container */
        .actions {
            display: flex;
            gap: 16px;
            margin-top: 32px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            
            .main-content {
                padding: 16px;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
        }
        
        /* Space-y utility */
        .space-y-3 > * + * {
            margin-top: 12px;
        }
        
        /* Grid gap */
        .gap-6 {
            gap: 24px;
        }
    </style>
</head>
<body>
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="p-6 text-center border-b" style="border-bottom: 1px solid var(--border-dark);">
                <div class="flex justify-center mb-4">
                    <div class="p-1 rounded-full border-2" style="background: var(--bg-card); border-color: var(--accent);">
                        <img src="../../assets/images/logo.jpg" alt="Logo" class="w-16 h-16 rounded-full object-cover">
                    </div>
                </div>
                <h2 class="text-lg font-bold" style="color: var(--text-light);">Barangay San Roque</h2>
                <p class="text-sm" style="color: var(--text-muted);">Admin Panel</p>
                <div class="rounded-lg p-3 mt-4" style="background: var(--bg-input);">
                    <p class="text-sm" style="color: var(--text-muted);">Welcome,</p>
                    <p class="font-bold truncate" style="color: var(--text-light);"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                    <p class="text-xs" style="color: var(--text-muted);">Administrator</p>
                </div>
            </div>
            
            <nav class="flex-1 py-4">
                <a href="../dashboard.php" class="menu-item">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                
                <a href="index.php" class="menu-item active">
                    <i class="fas fa-users"></i>
                    <span>Residents</span>
                </a>
                
                <a href="../staff/index.php" class="menu-item">
                    <i class="fas fa-user-tie"></i>
                    <span>Staff</span>
                </a>
                
                <a href="../requests.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    <span>Requests</span>
                </a>
                
                <a href="../incidents.php" class="menu-item">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Incidents</span>
                </a>
                
                <a href="../announcements.php" class="menu-item">
                    <i class="fas fa-bullhorn"></i>
                    <span>Announcements</span>
                </a>
                
                <a href="../profile.php" class="menu-item">
                    <i class="fas fa-user-circle"></i>
                    <span>Profile</span>
                </a>
            </nav>
            
            <div class="p-4 border-t" style="border-top: 1px solid var(--border-dark);">
                <a href="../logout.php" class="menu-item" style="color: var(--text-light);">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <!-- Back Link -->
            <a href="index.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Residents
            </a>
            
            <!-- Main Card -->
            <div class="card">
                <!-- Header -->
                <div class="card-header">
                    <h2>Resident Details</h2>
                </div>
                
                <!-- Content -->
                <div class="card-body">
                    <!-- Personal Information Section -->
                    <div class="section-title">
                        <i class="fas fa-user-circle"></i>
                        Personal Information
                    </div>
                    
                    <div class="info-grid">
                        <!-- Left Column -->
                        <div class="space-y-3">
                            <div>
                                <span class="info-label">Full Name</span>
                                <p class="info-value">
                                    <?php 
                                    echo htmlspecialchars($resident['first_name'] . ' ' . 
                                         ($resident['middle_name'] ? $resident['middle_name'] . ' ' : '') . 
                                         $resident['last_name'] . 
                                         ($resident['suffix'] ? ', ' . $resident['suffix'] : '')); 
                                    ?>
                                </p>
                            </div>
                            
                            <div>
                                <span class="info-label">Gender</span>
                                <p class="info-value"><?php echo htmlspecialchars(ucfirst($resident['gender'] ?? 'Not specified')); ?></p>
                            </div>
                            
                            <div>
                                <span class="info-label">Birth Date</span>
                                <p class="info-value">
                                    <?php 
                                    if($resident['birth_date']) {
                                        echo date('F j, Y', strtotime($resident['birth_date']));
                                    } else {
                                        echo 'Not specified';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="space-y-3">
                            <div>
                                <span class="info-label">Civil Status</span>
                                <p class="info-value"><?php echo htmlspecialchars(ucfirst($resident['civil_status'] ?? 'Not specified')); ?></p>
                            </div>
                            
                            <div>
                                <span class="info-label">Occupation</span>
                                <p class="info-value"><?php echo htmlspecialchars($resident['occupation'] ?? 'Not specified'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Divider -->
                    <div class="divider"></div>
                    
                    <!-- Contact Information Section -->
                    <div class="section-title">
                        <i class="fas fa-address-card"></i>
                        Contact Information
                    </div>
                    
                    <div class="info-grid">
                        <!-- Left Column -->
                        <div class="space-y-3">
                            <div>
                                <span class="info-label">Email Address</span>
                                <p class="info-value"><?php echo htmlspecialchars($resident['email']); ?></p>
                            </div>
                            
                            <div>
                                <span class="info-label">Phone Number</span>
                                <p class="info-value"><?php echo htmlspecialchars($resident['phone'] ?? 'Not specified'); ?></p>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="space-y-3">
                            <div>
                                <span class="info-label">Address</span>
                                <p class="info-value"><?php echo htmlspecialchars($resident['address'] ?? 'Not specified'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Divider -->
                    <div class="divider"></div>
                    
                    <!-- Account Information Section -->
                    <div class="section-title">
                        <i class="fas fa-cog"></i>
                        Account Information
                    </div>
                    
                    <div class="info-grid">
                        <!-- Left Column -->
                        <div class="space-y-3">
                            <div>
                                <span class="info-label">Status</span>
                                <p>
                                    <span class="status-badge 
                                        <?php echo $resident['status'] == 'active' ? 'status-active' : 
                                                  ($resident['status'] == 'pending' ? 'status-pending' : 
                                                  'status-inactive'); ?>">
                                        <?php echo ucfirst($resident['status']); ?>
                                    </span>
                                </p>
                            </div>
                            
                            <div>
                                <span class="info-label">Email Verified</span>
                                <p class="info-value"><?php echo $resident['email_verified'] ? 'Yes' : 'No'; ?></p>
                            </div>
                        </div>
                        
                        <!-- Right Column -->
                        <div class="space-y-3">
                            <div>
                                <span class="info-label">Registered On</span>
                                <p class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($resident['created_at'])); ?></p>
                            </div>
                            
                            <?php if($resident['last_login']): ?>
                            <div>
                                <span class="info-label">Last Login</span>
                                <p class="info-value"><?php echo date('F j, Y \a\t g:i A', strtotime($resident['last_login'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Action Buttons -->
                    <div class="actions">
                        <a href="edit.php?id=<?php echo $resident['id']; ?>" 
                           class="action-btn edit">
                            <i class="fas fa-edit"></i>
                            Edit Resident
                        </a>
                        <a href="delete.php?id=<?php echo $resident['id']; ?>" 
                           class="action-btn delete"
                           onclick="return confirm('Are you sure you want to delete this resident?')">
                            <i class="fas fa-trash"></i>
                            Delete Resident
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>