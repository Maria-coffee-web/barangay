<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

// auth check
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: ../login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$message = '';
$error = '';

// form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $conn->real_escape_string($_POST['first_name']);
    $last_name = $conn->real_escape_string($_POST['last_name']);
    $email = $conn->real_escape_string($_POST['email']);
    $position = $conn->real_escape_string($_POST['position']);
    $department = $conn->real_escape_string($_POST['department']);

    // start ng transaction
    $conn->begin_transaction();

    try {
        // 1. update users table
        $stmt1 = $conn->prepare("UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?");
        $stmt1->bind_param("sssi", $first_name, $last_name, $email, $id);
        $stmt1->execute();

        // 2. Update staff table 
        $stmt2 = $conn->prepare("INSERT INTO staff (user_id, position, department) 
                                VALUES (?, ?, ?) 
                                ON DUPLICATE KEY UPDATE position = VALUES(position), department = VALUES(department)");
        $stmt2->bind_param("iss", $id, $position, $department);
        $stmt2->execute();

        $conn->commit();
        header("Location: index.php?msg=updated");
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        $error = "Failed to update: " . $e->getMessage();
    }
}

// fetch data
$query = "SELECT u.first_name, u.last_name, u.email, s.position, s.department 
          FROM users u 
          LEFT JOIN staff s ON u.id = s.user_id 
          WHERE u.id = ? AND u.role = 'staff'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user) {
    die("Staff member not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Staff - Barangay San Roque</title>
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

        select option {
            background: var(--bg-card);
            color: var(--text-light);
            padding: 10px;
        }
                body { background: var(--bg-dark); color: var(--text-light); font-family: 'Inter', sans-serif; }
        .form-card { background: var(--bg-card); border: 1px solid var(--border-dark); border-radius: 16px; }
        .input-field {
            width: 100%; padding: 12px; background: var(--bg-input); 
            border: 1px solid var(--border-dark); border-radius: 8px; color: white;
        }
        .btn-save { background: var(--accent); transition: 0.2s; }
        .btn-save:hover { background: #6B8E23; }
    </style>
</head>
<body class="p-8">
    <div class="max-w-2xl mx-auto">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold">Edit Staff Member</h1>
            <a href="index.php" class="text-gray-400 hover:text-white"><i class="fas fa-arrow-left"></i> Back</a>
        </div>

        <?php if($error): ?>
            <div class="bg-red-500/20 border border-red-500 text-red-500 p-4 rounded-lg mb-6"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-card p-8">
            <form method="POST">
                <div class="grid grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="block text-sm font-medium mb-2">First Name</label>
                        <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" class="input-field" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Last Name</label>
                        <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" class="input-field" required>
                    </div>
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium mb-2">Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" class="input-field" required>
                </div>

                <div class="grid grid-cols-2 gap-6 mb-8">
                    <div>
                                <label class="block text-sm font-medium mb-2">Position</label>
                                <select name="position" class="input-field cursor-pointer">
                                    <?php
                                    $positions = [
                                        'Administrative Staff',
                                        'Secretary',
                                        'Cashier',
                                        'Front Desk'
                                    ];
                                    
                                    // position from db
                                    $current_pos = $user['position'] ?? '';
                                    
                                    foreach ($positions as $pos): 
                                        $selected = ($current_pos == $pos) ? 'selected' : '';
                                    ?>
                                        <option value="<?php echo $pos; ?>" <?php echo $selected; ?>>
                                            <?php echo $pos; ?>
                                        </option>
                                    <?php endforeach; ?>
                                    
                                    <?php if (!empty($current_pos) && !in_array($current_pos, $positions)): ?>
                                        <option value="<?php echo htmlspecialchars($current_pos); ?>" selected>
                                            <?php echo htmlspecialchars($current_pos); ?> (Current)
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </div>
                    <div>
                        <label class="block text-sm font-medium mb-2">Department</label>
                        <select name="department" class="input-field cursor-pointer">
                            <?php
                            $departments = [
                                'Secretary',
                                'Administration',
                                "Mayor's Office"
                            ];
                            
                            $current_dept = $user['department'] ?? '';
                            
                            foreach ($departments as $dept): 
                                $selected = ($current_dept == $dept) ? 'selected' : '';
                            ?>
                                <option value="<?php echo htmlspecialchars($dept); ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($dept); ?>
                                </option>
                            <?php endforeach; ?>

                            <?php if (!empty($current_dept) && !in_array($current_dept, $departments)): ?>
                                <option value="<?php echo htmlspecialchars($current_dept); ?>" selected>
                                    <?php echo htmlspecialchars($current_dept); ?> (Current)
                                </option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn-save w-full py-3 rounded-lg font-bold">
                    <i class="fas fa-save mr-2"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</body>
</html>