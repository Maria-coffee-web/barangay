<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$admin_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submission - Add new slot
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_slot'])) {
    $slot_date = $_POST['slot_date'];
    $slot_time = $_POST['slot_time'];
    $max_appointments = $_POST['max_appointments'] ?? 5;
    
    // Check if slot already exists
    $check = $conn->query("SELECT id FROM available_slots WHERE slot_date = '$slot_date' AND slot_time = '$slot_time'");
    
    if ($check->num_rows > 0) {
        $error = "Slot already exists!";
    } else {
        $insert = $conn->query("INSERT INTO available_slots (slot_date, slot_time, max_appointments, created_by) 
                                VALUES ('$slot_date', '$slot_time', $max_appointments, $admin_id)");
        
        if ($insert) {
            $message = "Slot added successfully!";
        } else {
            $error = "Failed to add slot.";
        }
    }
}

// Handle delete slot
if (isset($_GET['delete'])) {
    $slot_id = $_GET['delete'];
    $delete = $conn->query("DELETE FROM available_slots WHERE id = $slot_id");
    
    if ($delete) {
        $message = "Slot deleted successfully!";
    } else {
        $error = "Failed to delete slot.";
    }
}

// Get current month and year
$current_month = isset($_GET['month']) ? $_GET['month'] : date('m');
$current_year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$prev_month = $current_month - 1;
$prev_year = $current_year;
$next_month = $current_month + 1;
$next_year = $current_year;

if ($prev_month == 0) {
    $prev_month = 12;
    $prev_year = $current_year - 1;
}
if ($next_month == 13) {
    $next_month = 1;
    $next_year = $current_year + 1;
}

// Get all slots for the current month
$slots = $conn->query("SELECT * FROM available_slots 
                       WHERE MONTH(slot_date) = $current_month AND YEAR(slot_date) = $current_year 
                       ORDER BY slot_date ASC, slot_time ASC");

// Group slots by date
$slots_by_date = [];
if ($slots && $slots->num_rows > 0) {
    while ($slot = $slots->fetch_assoc()) {
        $date = $slot['slot_date'];
        if (!isset($slots_by_date[$date])) {
            $slots_by_date[$date] = [];
        }
        $slots_by_date[$date][] = $slot;
    }
}

// Get all upcoming slots (for list view)
$upcoming_slots = $conn->query("SELECT * FROM available_slots 
                                WHERE slot_date >= CURDATE() 
                                ORDER BY slot_date ASC, slot_time ASC 
                                LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Calendar - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Dark theme colors - matching admin */
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --bg-input: #2d3345;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --text-muted: #9ca3af;
            --accent: #556B2F;
            --accent-light: #6B8E23;
        }
        
        body {
            background: linear-gradient(135deg, #0f1219 0%, #1a1f2e 100%);
            min-height: 100vh;
        }
        
        .glass-card {
            background: #1a1f2e;
            border: 1px solid #3a4155;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.5);
        }
        
        .slot-item {
            background: #2d3345;
            border: 1px solid #3a4155;
            border-radius: 12px;
            padding: 0.75rem;
            transition: all 0.3s;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .slot-item:hover {
            border-color: var(--accent);
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: var(--accent);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn-primary:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--accent);
            color: var(--text-light);
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: var(--accent);
            color: white;
        }
        
        .input-field {
            background: #2d3345;
            border: 1px solid #3a4155;
            border-radius: 8px;
            padding: 0.75rem;
            color: var(--text-light);
            width: 100%;
        }
        
        .input-field:focus {
            outline: none;
            border-color: var(--accent);
        }
        
        .date-header {
            color: var(--accent);
            font-weight: bold;
            margin-bottom: 0.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--accent);
        }
    </style>
</head>
<body class="p-4">
    <div class="max-w-7xl mx-auto">
        <!-- Back to Dashboard -->
        <a href="dashboard.php" class="inline-flex items-center text-white/80 hover:text-white mb-4 transition">
            <i class="fas fa-arrow-left mr-2"></i> Back to Dashboard
        </a>
        
        <!-- Header -->
        <div class="glass-card p-6 mb-6">
            <h1 class="text-3xl font-bold text-white flex items-center">
                <i class="fas fa-calendar-alt mr-3 text-accent"></i>
                Appointment Calendar
            </h1>
            <p class="text-white mt-2">Set available dates and times for resident appointments</p>
        </div>
        
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="bg-green-500/20 border border-green-500/30 text-green-400 px-4 py-3 rounded mb-4">
                <i class="fas fa-check-circle mr-2"></i> <?= $message ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="bg-red-500/20 border border-red-500/30 text-red-400 px-4 py-3 rounded mb-4">
                <i class="fas fa-exclamation-circle mr-2"></i> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <!-- Add Slot Form -->
        <div class="glass-card p-6 mb-6">
            <h2 class="text-xl font-bold text-white mb-4 flex items-center">
                <i class="fas fa-plus-circle mr-2 text-accent"></i>
                Add New Available Slot
            </h2>
            
            <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm text-white mb-2">Date</label>
                    <input type="date" name="slot_date" required min="<?= date('Y-m-d') ?>" class="input-field">
                </div>
                <div>
                    <label class="block text-sm text-white mb-2">Time</label>
                    <input type="time" name="slot_time" required class="input-field">
                </div>
                <div>
                    <label class="block text-sm text-white mb-2">Max Appointments</label>
                    <input type="number" name="max_appointments" value="5" min="1" max="20" class="input-field">
                </div>
                <div class="flex items-end">
                    <button type="submit" name="add_slot" class="btn-primary w-full">
                        <i class="fas fa-save mr-2"></i> Add Slot
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Month Navigation -->
        <div class="glass-card p-4 mb-6 flex justify-between items-center">
            <a href="?month=<?= $prev_month ?>&year=<?= $prev_year ?>" class="btn-outline">
                <i class="fas fa-chevron-left mr-2"></i> Previous
            </a>
            <h2 class="text-xl font-bold text-white">
                <?= date('F Y', strtotime("$current_year-$current_month-01")) ?>
            </h2>
            <a href="?month=<?= $next_month ?>&year=<?= $next_year ?>" class="btn-outline">
                Next <i class="fas fa-chevron-right ml-2"></i>
            </a>
        </div>
        
        <!-- Calendar Grid -->
        <div class="glass-card p-6 mb-6">
            <h2 class="text-xl font-bold text-white mb-4">Monthly View</h2>
            
            <?php if (empty($slots_by_date)): ?>
                <div class="text-center py-8">
                    <i class="fas fa-calendar-times text-5xl text-white mb-3"></i>
                    <p class="text-white">No slots set for this month.</p>
                </div>
            <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($slots_by_date as $date => $date_slots): ?>
                        <div class="border border-dark rounded-lg p-4">
                            <div class="date-header">
                                <?= date('F j, Y', strtotime($date)) ?>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-3">
                                <?php foreach ($date_slots as $slot): ?>
                                    <div class="slot-item">
                                        <div>
                                            <span class="text-white font-medium">
                                                <?= date('h:i A', strtotime($slot['slot_time'])) ?>
                                            </span>
                                            <span class="text-xs text-white block">
                                                Max: <?= $slot['max_appointments'] ?> appointments
                                            </span>
                                        </div>
                                        <a href="?delete=<?= $slot['id'] ?>&month=<?= $current_month ?>&year=<?= $current_year ?>" 
                                           class="text-red-400 hover:text-red-300"
                                           onclick="return confirm('Delete this slot?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Upcoming Slots List -->
        <div class="glass-card p-6">
            <h2 class="text-xl font-bold text-white mb-4">Upcoming Available Slots</h2>
            
            <?php if ($upcoming_slots && $upcoming_slots->num_rows > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left text-white border-b border-dark">
                                <th class="pb-2">Date</th>
                                <th class="pb-2">Time</th>
                                <th class="pb-2">Max Appointments</th>
                                <th class="pb-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($slot = $upcoming_slots->fetch_assoc()): ?>
                                <tr class="border-b border-dark">
                                    <td class="py-3 text-white">
                                        <?= date('M d, Y', strtotime($slot['slot_date'])) ?>
                                    </td>
                                    <td class="py-3 text-white">
                                        <?= date('h:i A', strtotime($slot['slot_time'])) ?>
                                    </td>
                                    <td class="py-3 text-white">
                                        <?= $slot['max_appointments'] ?>
                                    </td>
                                    <td class="py-3">
                                        <a href="?delete=<?= $slot['id'] ?>" 
                                           class="text-red-400 hover:text-red-300"
                                           onclick="return confirm('Delete this slot?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-white text-center py-4">No upcoming slots available.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>