<?php
require_once __DIR__ . '/../includes/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$new_password = 'staff123';
$hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

$email = 'dumperna14@gmail.com';
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$stmt->bind_param("ss", $hashed_password, $email);

if ($stmt->execute()) {
    echo "Password updated successfully for $email!<br>";
    echo "New hashed password: " . $hashed_password;
} else {
    echo "Error: " . $conn->error;
}
?>