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

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';
$success = '';
$show_confirm = false;
$confirm_data = [];

// Handle form initial submission (show confirmation)
if (isset($_POST['pre_submit'])) {
    $show_confirm = true;
    $school = $_POST['school'] ?? '';
    $course = $_POST['course'] ?? '';
    $year_graduated = $_POST['year_graduated'] ?? '';
    $confirm_data = [
        'school' => $school,
        'course' => $course,
        'year_graduated' => $year_graduated
    ];
}

// Handle confirmed submission
if (isset($_POST['confirm_submit'])) {
    $user_id = $_SESSION['user_id'];
    $school = $conn->real_escape_string($_POST['school']);
    $course = $conn->real_escape_string($_POST['course']);
    $year_graduated = $conn->real_escape_string($_POST['year_graduated']);
    $purpose = "First-Time Job Seeker Certificate - Graduate of $course from $school ($year_graduated)";
    $certificate_type = 'First-Time Job Seeker';
    
    // Generate tracking code
    $tracking_code = 'FTJ-' . date('Ymd') . '-' . rand(1000, 9999);
    
    $query = "INSERT INTO certificate_requests (user_id, certificate_type, purpose, tracking_code) 
              VALUES ($user_id, '$certificate_type', '$purpose', '$tracking_code')";
    
    if ($conn->query($query)) {
        $success = "First-Time Job Seeker request submitted! Tracking code: $tracking_code";
    } else {
        $error = "Failed to submit request. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>First-Time Job Seeker - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .text-olive { color: #556B2F; }
        .border-olive { border-color: #556B2F; }
        
        /* Modal styles (same as above) */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 20px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .modal-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        
        .modal-title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 15px;
            color: #333;
        }
        
        .modal-message {
            color: #666;
            margin-bottom: 25px;
            line-height: 1.6;
        }
        
        .modal-button {
            background-color: #556B2F;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin: 0 5px;
        }
        
        .modal-button:hover {
            background-color: #6B8E23;
            transform: translateY(-2px);
        }
        
        .modal-button.cancel {
            background-color: #6b7280;
        }
        
        .modal-button.cancel:hover {
            background-color: #4b5563;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Confirmation Modal -->
    <div id="confirmModal" class="modal" style="display: <?php echo $show_confirm ? 'flex' : 'none'; ?>;">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-question-circle text-olive"></i>
            </div>
            <h3 class="modal-title">Confirm Request</h3>
            <p class="modal-message">
                Are you sure you want to request a <strong>First-Time Job Seeker Certificate</strong>?<br>
                Processing time: 1-2 weeks
            </p>
            <div class="flex justify-center gap-4">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="confirm_submit" value="1">
                    <input type="hidden" name="school" value="<?php echo htmlspecialchars($confirm_data['school'] ?? ''); ?>">
                    <input type="hidden" name="course" value="<?php echo htmlspecialchars($confirm_data['course'] ?? ''); ?>">
                    <input type="hidden" name="year_graduated" value="<?php echo htmlspecialchars($confirm_data['year_graduated'] ?? ''); ?>">
                    <button type="submit" class="modal-button">Continue</button>
                </form>
                <a href="request_first_time_job.php" class="modal-button cancel">Cancel</a>
            </div>
        </div>
    </div>

    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-4">
            <a href="services.php" class="text-olive hover:underline">
                <i class="fas fa-arrow-left mr-2"></i>Back to Services
            </a>
        </div>
        
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-olive text-white px-6 py-4">
                <h2 class="text-xl font-bold">First-Time Job Seeker Certificate</h2>
            </div>
            
            <div class="p-6">
                <div class="mb-4 p-4 bg-blue-50 rounded-lg">
                    <h3 class="font-semibold text-blue-800 mb-2">Requirements:</h3>
                    <ul class="list-disc list-inside text-sm text-blue-700">
                        <li>Valid ID</li>
                        <li>Proof of Residency</li>
                        <li>PSA Birth Certificate</li>
                    </ul>
                </div>
                
                <div class="mb-4 p-4 bg-yellow-50 rounded-lg">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        Processing time: <strong>1-2 weeks</strong>. Please bring requirements to barangay hall.
                    </p>
                </div>
                
                <?php if ($error): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="pre_submit" value="1">
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">School/University</label>
                        <input type="text" name="school" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive" placeholder="Enter school name">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Course/Strand</label>
                        <input type="text" name="course" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive" placeholder="Enter course or strand">
                    </div>
                    
                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Year Graduated</label>
                        <input type="number" name="year_graduated" min="1950" max="2026" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive" placeholder="YYYY">
                    </div>
                    
                    <div class="flex space-x-4">
                        <button type="submit" class="bg-olive text-white px-6 py-2 rounded-lg hover:bg-olive-light transition">
                            <i class="fas fa-paper-plane mr-2"></i>Submit Request
                        </button>
                        <a href="services.php" class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Auto-show modal if PHP set it
    <?php if ($show_confirm): ?>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('confirmModal').style.display = 'flex';
    });
    <?php endif; ?>
    </script>
</body>
</html>