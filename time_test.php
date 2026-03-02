<?php
date_default_timezone_set('Asia/Manila');
echo "PHP Time: " . date('Y-m-d H:i:s') . "<br>";

$conn = new mysqli('localhost', 'root', '', 'barangay_san_roque');
$result = $conn->query("SELECT NOW() as mysql_time");
$row = $result->fetch_assoc();
echo "MySQL Time: " . $row['mysql_time'];
?>