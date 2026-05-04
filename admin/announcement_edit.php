<!-- annopuncement_edit -->
<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $priority = $_POST['priority'];
    $target_audience = $_POST['target_audience'];
    $is_published = isset($_POST['is_published']) ? 1 : 0;

    $stmt = $conn->prepare("UPDATE announcements SET title=?, content=?, priority=?, target_audience=?, is_published=? WHERE id=?");
    $stmt->bind_param("ssssii", $title, $content, $priority, $target_audience, $is_published, $id);

    if ($stmt->execute()) {
        $_SESSION['success_msg'] = "Announcement updated successfully!";
        header('Location: announcements.php');
        exit;
    } else {
        $error = "Update failed: " . $conn->error;
    }
}

$stmt = $conn->prepare("SELECT * FROM announcements WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$announcement = $stmt->get_result()->fetch_assoc();

if (!$announcement) {
    die("Announcement not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Announcement - Barangay San Roque</title>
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
    <div class="max-w-3xl mx-auto">
        <div class="mb-6">
            <a href="announcements.php" class="text-gray-400 hover:text-white transition flex items-center gap-2">
                <i class="fas fa-arrow-left"></i> Back to Announcements
            </a>
        </div>

        <div class="card p-8">
            <h1 class="text-2xl font-bold mb-6">Edit Announcement</h1>

            <?php if($error): ?>
                <div class="bg-red-500/10 border border-red-500 text-red-500 p-4 rounded-lg mb-6">
                    <i class="fas fa-exclamation-circle mr-2"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="bg-green-500/10 border border-green-500 text-green-500 p-4 rounded-lg mb-6">
                    <i class="fas fa-check-circle mr-2"></i> <?= $success ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm text-gray-400 mb-2">Announcement Title</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($announcement['title']) ?>" class="input-field" required>
                </div>

                <div>
                    <label class="block text-sm text-gray-400 mb-2">Content</label>
                    <textarea name="content" rows="6" class="input-field" required><?= htmlspecialchars($announcement['content']) ?></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Priority</label>
                        <select name="priority" class="input-field">
                            <option value="normal" <?= $announcement['priority'] == 'normal' ? 'selected' : '' ?>>Normal</option>
                            <option value="high" <?= $announcement['priority'] == 'high' ? 'selected' : '' ?>>High</option>
                            <option value="low" <?= $announcement['priority'] == 'low' ? 'selected' : '' ?>>Low</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm text-gray-400 mb-2">Target Audience</label>
                        <select name="target_audience" class="input-field">
                            <option value="all" <?= $announcement['target_audience'] == 'all' ? 'selected' : '' ?>>All</option>
                            <option value="residents" <?= $announcement['target_audience'] == 'residents' ? 'selected' : '' ?>>Residents Only</option>
                            <option value="staff" <?= $announcement['target_audience'] == 'staff' ? 'selected' : '' ?>>Staff Only</option>
                        </select>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <input type="checkbox" name="is_published" id="pub" class="w-5 h-5 accent-[#556B2F]" <?= $announcement['is_published'] ? 'checked' : '' ?>>
                    <label for="pub" class="text-sm cursor-pointer text-gray-300">Published (Visible to users)</label>
                </div>

                <div class="pt-4">
                    <button type="submit" class="btn-save w-full py-3 rounded-lg font-bold text-white">
                        <i class="fas fa-save mr-2"></i> Update Announcement
                    </button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>