<?php
require_once __DIR__ . '/../includes/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$email = 'comillorosalie@gmail.com';
$otp = '950475'; // yung OTP na nasa screenshot

echo "<h2>OTP Verification Test</h2>";

// Check direct query
$sql = "SELECT * FROM email_verifications 
        WHERE email = '$email' 
        AND otp_code = '$otp' 
        AND purpose = 'login' 
        AND expires_at > NOW() 
        AND is_used = 0";

$result = $conn->query($sql);

if($result && $result->num_rows > 0) {
    echo "<p style='color:green'>✅ OTP is VALID in database!</p>";
    $data = $result->fetch_assoc();
    echo "<pre>";
    print_r($data);
    echo "</pre>";
} else {
    echo "<p style='color:red'>❌ OTP is INVALID in database</p>";
    
    // Show all records for this email
    $all = $conn->query("SELECT * FROM email_verifications WHERE email = '$email' ORDER BY created_at DESC");
    echo "<h3>All records for this email:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>OTP</th><th>Purpose</th><th>Expires</th><th>Is Used</th><th>Created</th></tr>";
    while($row = $all->fetch_assoc()) {
        $expired = (strtotime($row['expires_at']) < time()) ? 'EXPIRED' : 'valid';
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['otp_code']}</td>";
        echo "<td>{$row['purpose']}</td>";
        echo "<td>{$row['expires_at']} ($expired)</td>";
        echo "<td>{$row['is_used']}</td>";
        echo "<td>{$row['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}
?>