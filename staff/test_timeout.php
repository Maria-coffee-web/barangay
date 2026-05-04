<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

echo "<h2>Timeout Test - Simple</h2>";

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    echo "You are not logged in. <a href='/barangay_san_roque/public/login.php'>Login first</a>";
    exit;
}

echo "User ID: " . $_SESSION['user_id'] . "<br>";
echo "Current session last_activity: " . ($_SESSION['last_activity'] ?? 'NOT SET') . "<br>";
echo "Current server time: " . time() . "<br>";

// Calculate if timeout would trigger
if (isset($_SESSION['last_activity'])) {
    $elapsed = time() - $_SESSION['last_activity'];
    echo "Time elapsed since last activity: " . $elapsed . " seconds<br>";
    
    if ($elapsed > 120) { // 2 minutes
        echo "<span style='color: red'>⚠️ TIMEOUT SHOULD HAVE TRIGGERED! (More than 2 minutes passed)</span><br>";
        
        // Manually record timeout
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->query("UPDATE users SET last_login = NOW() WHERE id = " . $_SESSION['user_id']);
        echo "✅ Manually recorded timeout time to database.<br>";
        $conn->close();
        
        // Destroy session
        session_destroy();
        echo "<br>Session destroyed. <a href='/barangay_san_roque/public/login.php'>Login again to see the recorded timeout time</a>";
    } else {
        echo "<span style='color: green'>✓ Still within timeout period. Wait " . (120 - $elapsed) . " more seconds.</span><br>";
        echo "<br><a href='test_timeout.php'>Refresh page</a> - keep refreshing every few seconds";
    }
}

// Button to simulate timeout
echo "<hr>";
echo "<a href='test_timeout.php?force=1'>Click here to manually trigger timeout recording</a>";
?>