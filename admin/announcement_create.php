<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if(!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$error = '';

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $content = $_POST['content'];
    $priority = $_POST['priority']; // Matches the name in the HTML
    $target_audience = $_POST['target_audience'];
    $is_published = isset($_POST['is_published']) ? 1 : 0;
    $created_by = $_SESSION['user_id'];
    
    // Using Prepared Statement for safety
    $stmt = $conn->prepare("INSERT INTO announcements (title, content, priority, target_audience, is_published, created_by) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssii", $title, $content, $priority, $target_audience, $is_published, $created_by);
    
    if($stmt->execute()) {
        // Set the alert message
        $_SESSION['success_msg'] = "Announcement created successfully!";
        // Redirect back to the list
        header('Location: announcements.php');
        exit;
    } else {
        $error = "Failed to create announcement.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Announcement - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        
        /* Dark theme colors - matching dashboard */
        :root {
            --bg-dark: #0f1219;
            --bg-card: #1a1f2e;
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
            min-height: 100vh;
        }
        
        /* Back link */
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--text-muted);
            transition: all 0.2s;
            margin-bottom: 16px;
        }
        
        .back-link:hover {
            color: var(--accent);
            transform: translateX(-5px);
        }
        
        /* Main card */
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
        }
        
        /* Card body */
        .card-body {
            padding: 24px;
        }
        
        /* Form labels */
        .form-label {
            display: block;
            color: var(--text-light);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        /* Form inputs */
        .form-input {
            width: 100%;
            padding: 10px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            color: var(--text-light);
            transition: all 0.2s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(85,107,47,0.2);
        }
        
        .form-input::placeholder {
            color: var(--text-muted);
        }
        
        /* Textarea */
        .form-textarea {
            width: 100%;
            padding: 10px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            color: var(--text-light);
            transition: all 0.2s;
            resize: vertical;
        }
        
        .form-textarea:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(85,107,47,0.2);
        }
        
        /* Select dropdown */
        .form-select {
            width: 100%;
            padding: 10px 16px;
            background: var(--bg-input);
            border: 1px solid var(--border-dark);
            border-radius: 8px;
            color: var(--text-light);
            cursor: pointer;
        }
        
        .form-select:focus {
            outline: none;
            border-color: var(--accent);
        }
        
        .form-select option {
            background: var(--bg-card);
            color: var(--text-light);
        }
        
        /* Checkbox */
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--text-light);
            font-size: 14px;
            cursor: pointer;
        }
        
        .checkbox-input {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: var(--accent);
        }
        
        /* Error message */
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid #ef4444;
            color: #fecaca;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .error-message i {
            color: #ef4444;
        }
        
        /* Submit button */
        .submit-btn {
            background: var(--accent);
            color: white;
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.2s;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .submit-btn:hover {
            background: var(--accent-light);
            transform: translateY(-2px);
        }
        
        /* Grid layout */
        .grid-2 {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 16px;
        }
        
        /* Form group */
        .form-group {
            margin-bottom: 20px;
        }
        
        /* Responsive */
        @media (max-width: 640px) {
            .grid-2 {
                grid-template-columns: 1fr;
            }
            
            .card-body {
                padding: 16px;
            }
        }
        
        /* Container */
        .container {
            max-width: 768px;
            margin: 0 auto;
            padding: 32px 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Back Link -->
        <a href="announcements.php" class="back-link">
            <i class="fas fa-arrow-left"></i>
            Back to Announcements
        </a>
        
        <!-- Main Card -->
        <div class="card">
            <!-- Card Header -->
            <div class="card-header">
                <h2>Create New Announcement</h2>
            </div>
            
            <!-- Card Body -->
            <div class="card-body">
                <!-- Error Message -->
                <?php if($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
                <?php endif; ?>
                
                <!-- Form -->
                <form method="POST">
                    <!-- Title Field -->
                    <div class="form-group">
                        <label class="form-label">Title</label>
                        <input type="text" 
                               name="title" 
                               required 
                               class="form-input" 
                               placeholder="Enter announcement title">
                    </div>
                    
                    <!-- Content Field -->
                    <div class="form-group">
                        <label class="form-label">Content</label>
                        <textarea name="content" 
                                  rows="6" 
                                  required 
                                  class="form-textarea" 
                                  placeholder="Enter announcement content..."></textarea>
                    </div>
                    
                    <!-- Priority and Audience Grid -->
                    <div class="grid-2">
                        <!-- Priority -->
                        <div>
                            <label class="form-label">Importance</label>
                            <select name="priority" class="form-select">
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="low">Low</option>
                            </select>
                        </div>
                        
                        <!-- Target Audience -->
                        <div>
                            <label class="form-label">Target Audience</label>
                            <select name="target_audience" class="form-select">
                                <option value="all">All</option>
                                <option value="residents">Residents Only</option>
                                <option value="staff">Staff Only</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Publish Checkbox -->
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" 
                                   name="is_published" 
                                   class="checkbox-input" 
                                   checked>
                            <span>Publish immediately</span>
                        </label>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="submit-btn">
                        <i class="fas fa-save"></i>
                        Create Announcement
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>