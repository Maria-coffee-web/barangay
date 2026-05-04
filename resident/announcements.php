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
$user_id = $_SESSION['user_id'];

// Get all announcements for residents
$announcements = $conn->query("SELECT * FROM announcements 
                               WHERE is_published = 1 
                               AND (target_audience = 'all' OR target_audience = 'residents')
                               ORDER BY 
                                   CASE priority 
                                       WHEN 'high' THEN 1 
                                       WHEN 'normal' THEN 2 
                                       WHEN 'low' THEN 3 
                                   END, 
                                   created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Barangay San Roque</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Olive green colors */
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

        /* Body background */
        body {
            background: linear-gradient(135deg, var(--olive) 0%, var(--olive-light) 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        /* Content card */
        .content-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.43);
            border: 2px solid black; 
            max-width: 1000px;
            margin: 0 auto;
        }

        /* Back button */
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

        /* Title style */
        .page-title {
            font-size: 1.875rem;
            font-weight: 700;
            color: var(--olive);
            margin-bottom: 0.5rem;
        }

        .page-subtitle {
            color: #6B7280;
            margin-bottom: 1.5rem;
        }

        .announcement-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            border: 1px solid #000000; 
            margin-bottom: 1rem;
        }

        .announcement-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(85, 107, 47, 0.15);
        }

        /* Priority left borders */
        .announcement-card.priority-high {
            border-left: 6px solid #EF4444;
        }

        .announcement-card.priority-normal {
            border-left: 6px solid var(--olive);
        }

        .announcement-card.priority-low {
            border-left: 6px solid #9CA3AF;
        }

        /* Priority badges */
        .priority-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .badge-high {
            background: #FEE2E2;
            color: #991B1B;
        }

        .badge-normal {
            background: #A9BA9D;
            color: #3D4F23;
        }

        .badge-low {
            background: #F3F4F6;
            color: #4B5563;
        }

        /* Date badge */
        .date-badge {
            background: var(--gray-soft);
            padding: 0.25rem 0.75rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 500;
            color: var(--text-dark);
            display: inline-flex;
            align-items: center;
        }
    </style>
</head>

<body>
    <div class="max-w-5xl mx-auto">
        <!-- Back Button -->
        <a href="dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i>
            <span>Back to Dashboard</span>
        </a>

        <div class="content-card">
            <div class="mb-8">
                <h1 class="page-title">📢 Announcements</h1>
                <p class="page-subtitle">Stay updated with the latest news and information from your barangay.</p>
            </div>

            <!-- Announcements List -->
            <div class="space-y-4">
                <?php if ($announcements && $announcements->num_rows > 0): ?>
                    <?php while ($row = $announcements->fetch_assoc()): ?>
                        <div class="announcement-card <?php
                                                        echo $row['priority'] == 'high' ? 'priority-high' : ($row['priority'] == 'normal' ? 'priority-normal' : 'priority-low');
                                                        ?>">

                            <!-- Header with title and priority badge -->
                            <div class="flex flex-wrap items-start justify-between gap-4 mb-3">
                                <h2 class="text-xl font-extrabold text-gray-800 tracking-tight">
                                    <?php echo htmlspecialchars($row['title']); ?>
                                </h2>

                                <?php if ($row['priority'] == 'high'): ?>
                                    <span class="priority-badge badge-high">
                                        <i class="fas fa-exclamation-circle mr-1"></i> Important
                                    </span>
                                <?php elseif ($row['priority'] == 'normal'): ?>
                                    <span class="priority-badge badge-normal">
                                        <i class="fas fa-flag mr-1"></i> Normal
                                    </span>
                                <?php else: ?>
                                    <span class="priority-badge badge-low">
                                        <i class="fas fa-info-circle mr-1"></i> Low Priority
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Content -->
                            <div class="text-gray-700 mb-4 font-light leading-relaxed whitespace-pre-line">
                                <?php echo htmlspecialchars($row['content']); ?>
                            </div>

                            <!-- Date and metadata -->
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span class="date-badge">
                                    <i class="far fa-calendar mr-2"></i>
                                    <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                                </span>
                                <span class="date-badge">
                                    <i class="far fa-clock mr-2"></i>
                                    <?php echo date('g:i A', strtotime($row['created_at'])); ?>
                                </span>

                                <?php if ($row['target_audience'] == 'residents'): ?>
                                    <span class="ml-auto text-xs text-olive font-medium">
                                        <i class="fas fa-users mr-1"></i> For Residents
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Additional info if has expiry -->
                            <?php if (!empty($row['expiry_date']) && strtotime($row['expiry_date']) > time()): ?>
                                <div class="mt-3 text-xs text-gray-500 border-t border-gray-100 pt-2">
                                    <i class="far fa-hourglass-half mr-1"></i>
                                    Valid until <?php echo date('F j, Y', strtotime($row['expiry_date'])); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="text-center py-16">
                        <div class="w-24 h-24 bg-olive-soft rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="far fa-newspaper text-olive text-4xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-gray-800 mb-2">No Announcements Yet</h3>
                        <p class="text-gray-500">Check back later for updates from your barangay.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>

</html>