<?php
session_start();
echo "<h2>Session Time Test</h2>";

// Get current session last_activity
if (isset($_SESSION['last_activity'])) {
    echo "Session last_activity: " . $_SESSION['last_activity'] . "<br>";
    echo "Session last_activity as date: " . date('Y-m-d H:i:s', $_SESSION['last_activity']) . "<br>";
} else {
    echo "Session last_activity: NOT SET<br>";
}

// Get current server time
$now = time();
echo "Current time(): " . $now . "<br>";
echo "Current date: " . date('Y-m-d H:i:s', $now) . "<br>";

// Calculate difference
if (isset($_SESSION['last_activity'])) {
    $diff = $now - $_SESSION['last_activity'];
    echo "Difference: " . $diff . " seconds<br>";
    
    if ($diff > 120) {
        echo "<span style='color: red'>⚠️ Session has expired! Should have timed out " . ($diff - 120) . " seconds ago.</span><br>";
        
        // Manually update last_login
        if (isset($_SESSION['user_id'])) {
            require_once __DIR__ . '/../includes/config.php';
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $conn->query("UPDATE users SET last_login = NOW() WHERE id = " . $_SESSION['user_id']);
            echo "<span style='color: green'>✅ Manually recorded timeout in database!</span><br>";
            $conn->close();
        }
    }
}

// Update session last_activity manually
echo "<hr>";
echo "<a href='?update=1'>Click here to manually update session last_activity</a><br>";

if (isset($_GET['update'])) {
    $_SESSION['last_activity'] = time();
    echo "<span style='color: green'>✅ Session last_activity updated to current time!</span>";
}
?>