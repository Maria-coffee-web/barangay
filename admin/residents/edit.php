<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Admin Check
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$error = '';
$success = '';

// 1. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $status = $conn->real_escape_string($_POST['status']);

    $conn->begin_transaction();

    try {
        // Update users table
        $stmt1 = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ?, status = ? WHERE id = ? AND role = 'resident'");
        $stmt1->bind_param("ssssi", $first_name, $last_name, $email, $status, $id);
        $stmt1->execute();

        // Update or Insert into resident_profiles (Phone)
        $stmt2 = $conn->prepare("INSERT INTO resident_profiles (user_id, phone) VALUES (?, ?) 
                                ON DUPLICATE KEY UPDATE phone = VALUES(phone)");
        $stmt2->bind_param("is", $id, $phone);
        $stmt2->execute();

        $conn->commit();
        $success = "Resident profile updated successfully!";
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Update failed: " . $e->getMessage();
    }
}

// 2. Fetch Current Data
$query = "SELECT u.*, rp.phone FROM users u 
          LEFT JOIN resident_profiles rp ON u.id = rp.user_id 
          WHERE u.id = ? AND u.role = 'resident'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$resident = $stmt->get_result()->fetch_assoc();

if (!$resident) {
    die("Resident not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Resident - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
            --bg-input: #2d3345;
            --border-dark: #3a4155;
            --text-light: #e5e7eb;
            --accent: #556B2F;
        }
        body { background: var(--bg-dark); color: var(--text-light); font-family: 'Inter', sans-serif; }
        .card { background: var(--bg-card); border: 1px solid var(--border-dark); border-radius: 16px; }
        .input-field {
            width: 100%; padding: 12px; background: var(--bg-input); 
            border: 1px solid var(--border-dark); border-radius: 8px; color: white;
        }
        .btn-save { background: var(--accent); transition: 0.2s; }
        .btn-save:hover { background: #6B8E23; transform: translateY(-1px); }
    </style>
</head>
<body class="p-8">
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <a href="index.php" class="text-gray-400 hover:text-white transition flex items-center gap-2">
                <i class="fas fa-arrow-left"></i> Back to List
            </a>
        </div>

        <div class="card p-8">
            <h1 class="text-2xl font-bold mb-6">Edit Resident Profile</h1>

            <?php if($error): ?>
                <div class="bg-red-500/10 border border-red-500 text-red-500 p-4 rounded-lg mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="bg-green-500/10 border border-green-500 text-green-500 p-4 rounded-lg mb-6">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">First Name</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($resident['first_name']); ?>" class="input-field" required>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Last Name</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($resident['last_name']); ?>" class="input-field" required>
                    </div>
                </div>

                <div>
                    <label class="block text-sm text-gray-400 mb-2">Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($resident['email']); ?>" class="input-field" required>
                </div>

                <div>
                    <label class="block text-sm text-gray-400 mb-2">Phone Number</label>
                    <input type="text" name="phone" value="<?php echo htmlspecialchars($resident['phone'] ?? ''); ?>" class="input-field" placeholder="e.g. 09123456789">
                </div>

                <div>
                    <label class="block text-sm text-gray-400 mb-2">Account Status</label>
                    <select name="status" class="input-field cursor-pointer">
                        <option value="active" <?php echo $resident['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="pending" <?php echo $resident['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="inactive" <?php echo $resident['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <div class="pt-4">
                    <button type="submit" class="btn-save w-full py-3 rounded-lg font-bold">
                        <i class="fas fa-save mr-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>