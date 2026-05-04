<?php
session_start();
session_destroy();
echo "Session cleared. <a href='/barangay_san_roque/public/login.php'>Login again</a>";
?>