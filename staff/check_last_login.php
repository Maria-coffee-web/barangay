<?php
require_once __DIR__ . '/../includes/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Kunin ang user mo (palitan ang email mo)
$email = 'delightcoffee15@gmail.com'; // PALITAN MO ITO

$result = $conn->query("SELECT id, email, first_name, last_name, last_login, last_activity, created_at FROM users WHERE email = '$email'");
$user = $result->fetch_assoc();

echo "<h2>USER DATABASE RECORD</h2>";
echo "<pre>";
echo "ID: " . $user['id'] . "\n";
echo "Email: " . $user['email'] . "\n";
echo "Name: " . $user['first_name'] . " " . $user['last_name'] . "\n";
echo "last_login: " . ($user['last_login'] ?? 'NULL - never recorded') . "\n";
echo "last_activity: " . ($user['last_activity'] ?? 'NULL') . "\n";
echo "created_at: " . $user['created_at'] . "\n";
echo "</pre>";

echo "<h2>CURRENT SERVER TIME</h2>";
echo date('Y-m-d H:i:s') . "\n";

$conn->close();
?>