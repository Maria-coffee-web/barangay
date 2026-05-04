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
$transaction_code = '';

// Get user details for display
$stmt = $conn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get available document types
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
    $document_type = $_POST['document_type'] ?? '';
    $preferred_date = $_POST['preferred_date'] ?? '';
    $preferred_time = $_POST['preferred_time'] ?? '';
    $notes = $_POST['notes'] ?? '';
    
    // Validate required fields
    if (empty($document_type)) {
        $error = "Please select a document type.";
    } elseif (empty($preferred_date) || empty($preferred_time)) {
        $error = "Please select a preferred date and time from the available slots.";
    } else {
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
            $_SESSION['last_transaction'] = $transaction_code;
        } else {
            $error = "Failed to book appointment. Please try again.";
        }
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
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Olive green colors - SAME AS dashboard.php */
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

        /* Body background - SAME gradient as dashboard welcome banner */
        body {
            background: linear-gradient(135deg, var(--olive) 0%, var(--olive-light) 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        /* Content card - same as appointments.php */
        .content-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            max-width: 800px;
            margin: 0 auto;
        }

        /* Section header - SAME as dashboard.php */
        .section-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }

        .section-header .indicator {
            width: 6px;
            height: 28px;
            background: var(--olive);
            border-radius: 3px;
            margin-right: 12px;
        }

        /* Form input styles */
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--olive);
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.1);
        }

        .form-select {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid var(--gray-soft);
            border-radius: 12px;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            background-color: white;
        }

        .form-select:focus {
            outline: none;
            border-color: var(--olive);
            box-shadow: 0 0 0 3px rgba(85, 107, 47, 0.1);
        }

        textarea.form-input {
            resize: vertical;
        }

        /* Slot button styles */
        .slot-btn {
            padding: 0.6rem 1rem;
            border: 2px solid var(--olive);
            border-radius: 12px;
            color: var(--olive);
            font-weight: 600;
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
            text-align: center;
            background: white;
            font-size: 0.85rem;
        }

        .slot-btn:hover {
            background: var(--olive);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(85, 107, 47, 0.2);
        }

        .slot-btn.selected {
            background: var(--olive);
            color: white;
            border-color: var(--olive);
            transform: scale(0.98);
        }

        /* Date group container */
        .date-group {
            background: var(--bg-light);
            border-radius: 16px;
            padding: 1rem;
            margin-bottom: 1rem;
            border: 1px solid var(--gray-soft);
        }

        .date-header {
            font-weight: 700;
            color: var(--olive);
            margin-bottom: 0.75rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--olive-soft);
            font-size: 1rem;
        }

        /* Back button - SAME as appointments.php */
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: white;
            color: var(--olive);
            padding: 0.5rem 1.25rem;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 1.5rem;
        }

        .btn-back:hover {
            background: var(--olive-soft);
            color: white;
            transform: translateX(-5px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
        }

        /* Primary button - SAME as dashboard.php */
        .btn-primary {
            background: var(--olive);
            color: white;
            padding: 0.875rem 1.5rem;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            font-size: 1rem;
            cursor: pointer;
            border: none;
        }

        .btn-primary:hover {
            background: var(--olive-light);
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -5px rgba(85, 107, 47, 0.3);
        }

        /* Alert messages */
        .alert-error {
            background: #FEE2E2;
            border: 1px solid #FCA5A5;
            color: #991B1B;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .alert-success {
            background: #D1FAE5;
            border: 1px solid #6EE7B7;
            color: #065F46;
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Label styles */
        .form-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }

        .form-label i {
            color: var(--olive);
            width: 20px;
        }
    </style>
</head>
<body>
    <div class="max-w-4xl mx-auto">
        <!-- Back Button -->
        <a href="appointments.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> 
            <span>Back to Appointments</span>
        </a>

        <!-- Main Content Card -->
        <div class="content-card">
            <!-- Header with indicator -->
            <div class="section-header">
                <span class="indicator"></span>
                <h1 class="text-2xl font-bold text-olive">📅 Book an Appointment</h1>
            </div>
            <p class="text-gray-500 mb-6 ml-[18px]">Select your document and preferred schedule</p>
            
            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle text-lg"></i> 
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Success Alert -->
            <?php if ($success): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle text-lg"></i> 
                    <span><?= $success ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" id="appointmentForm">
                <!-- Document Type Selection -->
                <div class="mb-6">
                    <label class="form-label">
                        <i class="fas fa-file-alt"></i> Select Document
                    </label>
                    <select name="document_type" required class="form-select">
                        <option value="">Choose document type...</option>
                        <?php foreach ($document_types as $doc): ?>
                            <option value="<?= $doc ?>"><?= $doc ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Available Slots -->
                <div class="mb-6">
                    <label class="form-label">
                        <i class="fas fa-calendar-alt"></i> Available Schedule
                    </label>
                    
                    <?php if (empty($slots_by_date)): ?>
                        <div class="bg-yellow-50 border border-yellow-200 text-yellow-700 p-4 rounded-xl text-center">
                            <i class="fas fa-info-circle mr-2"></i> No available slots at the moment. Please check back later.
                        </div>
                    <?php else: ?>
                        <div id="slotsContainer" class="space-y-3 max-h-96 overflow-y-auto">
                            <?php foreach ($slots_by_date as $date => $slots): ?>
                                <div class="date-group">
                                    <div class="date-header">
                                        <i class="far fa-calendar-alt mr-2"></i>
                                        <?= date('F j, Y', strtotime($date)) ?>
                                    </div>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                                        <?php foreach ($slots as $slot): ?>
                                            <button type="button" 
                                                    class="slot-btn" 
                                                    data-date="<?= $slot['slot_date'] ?>" 
                                                    data-time="<?= $slot['slot_time'] ?>"
                                                    onclick="selectSlot(this)">
                                                <i class="far fa-clock mr-1"></i>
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
                    <label class="form-label">
                        <i class="fas fa-pen"></i> Additional Notes (Optional)
                    </label>
                    <textarea name="notes" rows="3" class="form-input" placeholder="Any specific concerns or requests..."></textarea>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn-primary">
                    <i class="fas fa-calendar-check"></i> Book Appointment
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
        
        // Form validation before submit
        document.getElementById('appointmentForm').addEventListener('submit', function(e) {
            const date = document.getElementById('selectedDate').value;
            const time = document.getElementById('selectedTime').value;
            const docType = document.querySelector('select[name="document_type"]').value;
            
            if (!docType) {
                e.preventDefault();
                alert('Please select a document type.');
            } else if (!date || !time) {
                e.preventDefault();
                alert('Please select a preferred date and time from the available slots.');
            }
        });
    </script>
</body>
</html>