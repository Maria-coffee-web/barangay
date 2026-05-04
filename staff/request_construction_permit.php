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
    $certificate_type = 'Construction Permit';
    $project_type = $conn->real_escape_string($_POST['project_type'] ?? '');
    $location = $conn->real_escape_string($_POST['location'] ?? '');
    $estimated_cost = $conn->real_escape_string($_POST['estimated_cost'] ?? '');
    $purpose = $conn->real_escape_string($_POST['purpose'] ?? '');
    
    $full_purpose = "$project_type construction at $location. Estimated cost: ₱$estimated_cost. Purpose: $purpose";
    
    $confirm_data = [
        'type' => $certificate_type,
        'project_type' => $project_type,
        'location' => $location,
        'estimated_cost' => $estimated_cost,
        'purpose' => $purpose
    ];
}

// Handle confirmed submission
if (isset($_POST['confirm_submit'])) {
    $user_id = $_SESSION['user_id'];
    $certificate_type = 'Construction Permit';
    $project_type = $_POST['project_type'];
    $location = $_POST['location'];
    $estimated_cost = $_POST['estimated_cost'];
    $purpose_text = $_POST['purpose'];
    $full_purpose = "$project_type construction at $location. Estimated cost: ₱$estimated_cost. Purpose: $purpose_text";
    $purpose = $conn->real_escape_string($full_purpose);

    // Generate tracking code
    $tracking_code = 'CON-' . date('Ymd') . '-' . rand(1000, 9999);

    $query = "INSERT INTO certificate_requests (user_id, certificate_type, purpose, tracking_code) 
              VALUES ($user_id, '$certificate_type', '$purpose', '$tracking_code')";

    if ($conn->query($query)) {
        $success = "Construction Permit request submitted! Tracking code: $tracking_code";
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
    <title>Construction Permit - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .text-olive { color: #556B2F; }
        .border-olive { border-color: #556B2F; }
        
        /* Modal styles */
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
    <!-- Navigation -->
    <div class="max-w-3xl mx-auto px-4 py-8">
        <div class="mb-4">
            <a href="services.php" class="text-olive hover:underline">
                <i class="fas fa-arrow-left mr-2"></i>Back to Services
            </a>
        </div>

        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="bg-olive text-white px-6 py-4">
                <h2 class="text-xl font-bold">Construction Permit</h2>
            </div>

            <div class="p-6">
                <div class="mb-4 p-4 bg-blue-50 rounded-lg">
                    <h3 class="font-semibold text-blue-800 mb-2">📋 Requirements:</h3>
                    <ul class="list-disc list-inside text-sm text-blue-700">
                        <li>Valid ID</li>
                        <li>Proof of Ownership</li>
                        <li>Construction Plan</li>
                        <li>Barangay Clearance</li>
                    </ul>
                </div>

                <div class="mb-4 p-4 bg-yellow-50 rounded-lg">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-info-circle mr-2"></i>
                        Processing time: 1-2 weeks. Please bring requirements to barangay hall.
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
                        <label class="block text-gray-700 text-sm font-bold mb-2">Type of Construction</label>
                        <select name="project_type" required class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive">
                            <option value="">Select type</option>
                            <option value="Residential">Residential</option>
                            <option value="Commercial">Commercial</option>
                            <option value="Renovation">Renovation</option>
                            <option value="Fencing">Fencing</option>
                            <option value="Others">Others</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Project Location</label>
                        <input type="text" name="location" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive"
                               placeholder="Complete address of construction site">
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Estimated Cost (₱)</label>
                        <input type="number" name="estimated_cost" required 
                               class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive"
                               placeholder="e.g., 500000">
                    </div>

                    <div class="mb-4">
                        <label class="block text-gray-700 text-sm font-bold mb-2">Purpose / Additional Notes</label>
                        <textarea name="purpose" rows="3" required 
                                  class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:border-olive"
                                  placeholder="Describe your construction project"></textarea>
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

    <!-- Confirmation Modal -->
    <div id="confirmModal" class="modal" style="display: <?php echo $show_confirm ? 'flex' : 'none'; ?>;">
        <div class="modal-content">
            <div class="modal-icon">
                <i class="fas fa-question-circle text-olive"></i>
            </div>
            <h3 class="modal-title">Confirm Request</h3>
            <p class="modal-message">
                Are you sure you want to request a <strong>Construction Permit</strong>?
            </p>
            <div class="flex justify-center gap-4">
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="confirm_submit" value="1">
                    <input type="hidden" name="project_type" value="<?php echo htmlspecialchars($confirm_data['project_type'] ?? ''); ?>">
                    <input type="hidden" name="location" value="<?php echo htmlspecialchars($confirm_data['location'] ?? ''); ?>">
                    <input type="hidden" name="estimated_cost" value="<?php echo htmlspecialchars($confirm_data['estimated_cost'] ?? ''); ?>">
                    <input type="hidden" name="purpose" value="<?php echo htmlspecialchars($confirm_data['purpose'] ?? ''); ?>">
                    <button type="submit" class="modal-button">Continue</button>
                </form>
                <a href="request_construction_permit.php" class="modal-button cancel">Cancel</a>
            </div>
        </div>
    </div>

    <script>
    <?php if($show_confirm): ?>
    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('confirmModal').style.display = 'flex';
    });
    <?php endif; ?>
    </script>
</body>
</html>