<?php
session_start();
require_once __DIR__ . '/../includes/config.php';

$user_id = $_SESSION['user_id'] ?? null;

echo "<h2>LOGOUT TEST</h2>";
echo "User ID from session: " . ($user_id ?? 'No user logged in') . "<br>";

if ($user_id) {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check bago mag-update
    $result = $conn->query("SELECT last_login FROM users WHERE id = $user_id");
    $before = $result->fetch_assoc();
    echo "BEFORE update: last_login = " . ($before['last_login'] ?? 'NULL') . "<br>";
    
    // I-update
    $conn->query("UPDATE users SET last_login = NOW() WHERE id = $user_id");
    
    // Check pagkatapos
    $result = $conn->query("SELECT last_login FROM users WHERE id = $user_id");
    $after = $result->fetch_assoc();
    echo "AFTER update: last_login = " . ($after['last_login'] ?? 'NULL') . "<br>";
    
    $conn->close();
} else {
    echo "Please login first before running this test.";
}
?>