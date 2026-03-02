<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in and is resident
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'resident') {
    header('Location: ../public/login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get available document types (pwedeng i-store sa database or array lang)
$document_types = [
    'Barangay Clearance',
    'Certificate of Indigency', 
    'Barangay ID',
    'Residency Certificate',
    'Local Employment',
    'First-Time Job Seeker'
];

// Get available slots from database
$available_slots = $conn->query("
    SELECT * FROM available_slots 
    WHERE slot_date >= CURDATE() 
    ORDER BY slot_date ASC, slot_time ASC
");

// Group slots by date
$slots_by_date = [];
if ($available_slots && $available_slots->num_rows > 0) {
    while ($slot = $available_slots->fetch_assoc()) {
        $date = $slot['slot_date'];
        if (!isset($slots_by_date[$date])) {
            $slots_by_date[$date] = [];
        }
        $slots_by_date[$date][] = $slot;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $document_type = $_POST['document_type'];
    $preferred_date = $_POST['preferred_date'];
    $preferred_time = $_POST['preferred_time'];
    $notes = $_POST['notes'] ?? '';
    
    // Generate unique transaction code
    $transaction_code = 'BRGY-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
    
    // Insert into certificate_requests
    $stmt = $conn->prepare("
        INSERT INTO certificate_requests 
        (user_id, transaction_code, appointment_type, notes, preferred_date, preferred_time, appointment_status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    $stmt->bind_param("isssss", $user_id, $transaction_code, $document_type, $notes, $preferred_date, $preferred_time);
    
    if ($stmt->execute()) {
        $success = "Appointment booked successfully! Your transaction code is: <strong>$transaction_code</strong>";
        // Store transaction code in session para ipakita sa success page
        $_SESSION['last_transaction'] = $transaction_code;
    } else {
        $error = "Failed to book appointment. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        :root {
            --olive: #556B2F;
            --olive-light: #6B8E23;
            --olive-soft: #A9BA9D;
        }
        
        body {
            background: linear-gradient(135deg, #667a4c 0%, #556B2F 100%);
            min-height: 100vh;
        }
        
        .glass-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        
        .slot-btn {
            padding: 0.5rem 1rem;
            border: 2px solid var(--olive);
            border-radius: 8px;
            color: var(--olive);
            font-weight: 500;
            transition: all 0.3s;
            cursor: pointer;
            width: 100%;
            text-align: center;
        }
        
        .slot-btn:hover {
            background: var(--olive);
            color: white;
            transform: translateY(-2px);
        }
        
        .slot-btn.selected {
            background: var(--olive);
            color: white;
        }
        
        .date-group {
            background: white;
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid #e5e7eb;
        }
        
        .date-header {
            font-weight: bold;
            color: var(--olive);
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--olive-soft);
        }
    </style>
</head>
<body class="p-4">
    <div class="max-w-4xl mx-auto">
        <!-- Back -->
        <a href="appointments.php" class="inline-flex items-center text-white mb-4 hover:text-white/80">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
        
        <!-- Main Card -->
        <div class="glass-card p-8">
            <h1 class="text-3xl font-bold text-olive mb-2">📅 Book an Appointment</h1>
            <p class="text-gray-600 mb-8">Select your document and preferred schedule</p>
            
            <?php if ($error): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    <i class="fas fa-check-circle mr-2"></i> <?= $success ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="appointmentForm">
                <!-- Document Type Selection -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-file-alt text-olive mr-2"></i> Select Document
                    </label>
                    <select name="document_type" required class="w-full p-3 border border-gray-300 rounded-lg focus:border-olive focus:ring focus:ring-olive/20">
                        <option value="">Choose document type...</option>
                        <?php foreach ($document_types as $doc): ?>
                            <option value="<?= $doc ?>"><?= $doc ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Available Slots -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-calendar-alt text-olive mr-2"></i> Available Schedule
                    </label>
                    
                    <?php if (empty($slots_by_date)): ?>
                        <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 p-4 rounded text-center">
                            <i class="fas fa-info-circle mr-2"></i> No available slots at the moment. Please check back later.
                        </div>
                    <?php else: ?>
                        <div id="slotsContainer" class="space-y-4">
                            <?php foreach ($slots_by_date as $date => $slots): ?>
                                <div class="date-group">
                                    <div class="date-header">
                                        <?= date('F j, Y', strtotime($date)) ?>
                                    </div>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                        <?php foreach ($slots as $slot): ?>
                                            <button type="button" 
                                                    class="slot-btn" 
                                                    data-date="<?= $slot['slot_date'] ?>" 
                                                    data-time="<?= $slot['slot_time'] ?>"
                                                    onclick="selectSlot(this)">
                                                <?= date('h:i A', strtotime($slot['slot_time'])) ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Hidden inputs for selected date and time -->
                        <input type="hidden" name="preferred_date" id="selectedDate" required>
                        <input type="hidden" name="preferred_time" id="selectedTime" required>
                    <?php endif; ?>
                </div>
                
                <!-- Notes (Optional) -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-pen text-olive mr-2"></i> Additional Notes (Optional)
                    </label>
                    <textarea name="notes" rows="3" class="w-full p-3 border border-gray-300 rounded-lg focus:border-olive focus:ring focus:ring-olive/20" placeholder="Any specific concerns or requests..."></textarea>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="w-full bg-olive text-black py-3 rounded-lg font-bold hover:bg-olive-light transition transform hover:scale-105">
                    <i class="fas fa-calendar-check mr-2"></i> Book Appointment
                </button>
            </form>
        </div>
    </div>
    
    <script>
        function selectSlot(button) {
            // Remove selected class from all slot buttons
            document.querySelectorAll('.slot-btn').forEach(btn => {
                btn.classList.remove('selected');
            });
            
            // Add selected class to clicked button
            button.classList.add('selected');
            
            // Set hidden inputs
            document.getElementById('selectedDate').value = button.dataset.date;
            document.getElementById('selectedTime').value = button.dataset.time;
        }
    </script>
</body>
</html>