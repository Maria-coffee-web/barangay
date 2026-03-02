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
$error = '';
$success = '';

// Get resident details
$query = "SELECT u.*, rp.* FROM users u 
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
          WHERE u.id = $user_id AND u.role = 'resident'";
$result = $conn->query($query);

if($result->num_rows == 0) {
    header('Location: index.php');
    exit;
}

$resident = $result->fetch_assoc();

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $middle_name = $conn->real_escape_string($_POST['middle_name'] ?? '');
    $suffix = $conn->real_escape_string($_POST['suffix'] ?? '');
    $gender = $conn->real_escape_string($_POST['gender']);
    $birth_date = $conn->real_escape_string($_POST['birth_date']);
    $civil_status = $conn->real_escape_string($_POST['civil_status']);
    $occupation = $conn->real_escape_string($_POST['occupation']);
    $address = $conn->real_escape_string($_POST['address']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $status = $conn->real_escape_string($_POST['status']);
    
    // Update users table
    $conn->query("UPDATE users SET 
                  first_name = '$first_name',
                  last_name = '$last_name',
                  status = '$status'
                  WHERE id = $user_id");
    
    // Update or insert resident profile
    if($resident['user_id']) {
        // Update existing profile
        $conn->query("UPDATE resident_profiles SET 
                      middle_name = '$middle_name',
                      suffix = '$suffix',
                      gender = '$gender',
                      birth_date = '$birth_date',
                      civil_status = '$civil_status',
                      occupation = '$occupation',
                      address = '$address',
                      phone = '$phone'
                      WHERE user_id = $user_id");
    } else {
        // Insert new profile
        $conn->query("INSERT INTO resident_profiles 
                      (user_id, middle_name, suffix, gender, birth_date, civil_status, occupation, address, phone) 
                      VALUES ($user_id, '$middle_name', '$suffix', '$gender', '$birth_date', '$civil_status', '$occupation', '$address', '$phone')");
    }
    
    $_SESSION['success'] = "Resident updated successfully";
    header("Location: view.php?id=$user_id");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resident - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-olive { background-color: #556B2F; }
        .text-olive { color: #556B2F; }
        .border-olive { border-color: #556B2F; }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <div class="w-64 bg-olive text-white">
            <div class="p-4">
                <img src="../../assets/images/logo.jpg" alt="Logo" class="w-12 h-12 rounded-full mx-auto mb-2 object-cover">
                <h2 class="text-lg font-bold text-center">Barangay San Roque</h2>
                <p class="text-xs text-center opacity-75">Admin Panel</p>
            </div>
            
            <nav class="mt-4">
                <a href="../dashboard.php" class="block py-2 px-4 hover:bg-olive-light transition">📊 Dashboard</a>
                <a href="index.php" class="block py-2 px-4 bg-olive-light">👥 Residents</a>
                <a href="../staff/index.php" class="block py-2 px-4 hover:bg-olive-light transition">👤 Staff</a>
                <a href="../announcements.php" class="block py-2 px-4 hover:bg-olive-light transition">📢 Announcements</a>
                <a href="../logout.php" class="block py-2 px-4 hover:bg-olive-light transition mt-8">🚪 Logout</a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <div class="p-8">
                <div class="mb-6">
                    <a href="view.php?id=<?php echo $resident['id']; ?>" class="text-olive hover:underline">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Resident Details
                    </a>
                </div>
                
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <!-- Header -->
                    <div class="bg-olive text-white px-6 py-4">
                        <h2 class="text-xl font-bold">Edit Resident</h2>
                    </div>
                    
                    <!-- Form -->
                    <form method="POST" class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Personal Information -->
                            <div class="space-y-4">
                                <h3 class="font-semibold text-gray-700">Personal Information</h3>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($resident['first_name']); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive" required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                                    <input type="text" name="middle_name" value="<?php echo htmlspecialchars($resident['middle_name'] ?? ''); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($resident['last_name']); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive" required>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Suffix</label>
                                    <select name="suffix" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                        <option value="">None</option>
                                        <option value="Jr." <?php echo ($resident['suffix'] ?? '') == 'Jr.' ? 'selected' : ''; ?>>Jr.</option>
                                        <option value="Sr." <?php echo ($resident['suffix'] ?? '') == 'Sr.' ? 'selected' : ''; ?>>Sr.</option>
                                        <option value="II" <?php echo ($resident['suffix'] ?? '') == 'II' ? 'selected' : ''; ?>>II</option>
                                        <option value="III" <?php echo ($resident['suffix'] ?? '') == 'III' ? 'selected' : ''; ?>>III</option>
                                        <option value="IV" <?php echo ($resident['suffix'] ?? '') == 'IV' ? 'selected' : ''; ?>>IV</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                                    <select name="gender" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive" required>
                                        <option value="">Select Gender</option>
                                        <option value="male" <?php echo ($resident['gender'] ?? '') == 'male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="female" <?php echo ($resident['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="other" <?php echo ($resident['gender'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Birth Date</label>
                                    <input type="date" name="birth_date" value="<?php echo htmlspecialchars($resident['birth_date'] ?? ''); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Civil Status</label>
                                    <select name="civil_status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                        <option value="">Select</option>
                                        <option value="single" <?php echo ($resident['civil_status'] ?? '') == 'single' ? 'selected' : ''; ?>>Single</option>
                                        <option value="married" <?php echo ($resident['civil_status'] ?? '') == 'married' ? 'selected' : ''; ?>>Married</option>
                                        <option value="widowed" <?php echo ($resident['civil_status'] ?? '') == 'widowed' ? 'selected' : ''; ?>>Widowed</option>
                                        <option value="separated" <?php echo ($resident['civil_status'] ?? '') == 'separated' ? 'selected' : ''; ?>>Separated</option>
                                    </select>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Occupation</label>
                                    <input type="text" name="occupation" value="<?php echo htmlspecialchars($resident['occupation'] ?? ''); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>
                            </div>
                            
                            <!-- Contact Information -->
                            <div class="space-y-4">
                                <h3 class="font-semibold text-gray-700">Contact Information</h3>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                    <input type="email" value="<?php echo htmlspecialchars($resident['email']); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-100" readonly>
                                    <p class="text-xs text-gray-500 mt-1">Email cannot be changed</p>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Phone Number</label>
                                    <input type="text" name="phone" value="<?php echo htmlspecialchars($resident['phone'] ?? ''); ?>" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive">
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                    <textarea name="address" rows="3" 
                                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive"><?php echo htmlspecialchars($resident['address'] ?? ''); ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Account Status</label>
                                    <select name="status" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:border-olive" required>
                                        <option value="active" <?php echo $resident['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                        <option value="pending" <?php echo $resident['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="inactive" <?php echo $resident['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <div class="mt-8 flex space-x-4">
                            <button type="submit" class="bg-olive text-white px-6 py-2 rounded-lg hover:bg-olive-light transition">
                                <i class="fas fa-save mr-2"></i>Save Changes
                            </button>
                            <a href="view.php?id=<?php echo $resident['id']; ?>" 
                               class="bg-gray-500 text-white px-6 py-2 rounded-lg hover:bg-gray-600 transition">
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>