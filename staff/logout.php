<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

$auth = new Auth();
$auth->logout();

header('Location: /barangay_san_roque/public/login.php?logout=1');
exit;
?>