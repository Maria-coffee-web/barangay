<?php
/**
 * dashboard_ajax.php
 * Place this file in the SAME folder as dashboard.php (e.g. /staff/dashboard_ajax.php)
 * It returns fresh JSON data every time the dashboard polls it (every 30 seconds).
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Only staff may access
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'staff') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    echo json_encode(['error' => 'DB connection failed']);
    exit;
}

$action = $_GET['action'] ?? 'stats';

if ($action === 'stats') {
    $out = [];

    // Totals
    $out['totalResidents']  = (int)$conn->query("SELECT COUNT(*) as t FROM users WHERE role='resident'")->fetch_assoc()['t'];
    $out['totalRequests']   = (int)$conn->query("SELECT COUNT(*) as t FROM certificate_requests")->fetch_assoc()['t'];
    $out['approved']        = (int)$conn->query("SELECT COUNT(*) as t FROM certificate_requests WHERE status='approved'")->fetch_assoc()['t'];
    $out['pendingReq']      = (int)$conn->query("SELECT COUNT(*) as t FROM certificate_requests WHERE appointment_status='pending'")->fetch_assoc()['t'];
    $out['totalIncidents']  = (int)$conn->query("SELECT COUNT(*) as t FROM incident_reports")->fetch_assoc()['t'];
    $out['resolved']        = (int)$conn->query("SELECT COUNT(*) as t FROM incident_reports WHERE status='resolved'")->fetch_assoc()['t'];
    $out['pendingInc']      = (int)$conn->query("SELECT COUNT(*) as t FROM incident_reports WHERE status='pending'")->fetch_assoc()['t'];

    // Blotter
    $bl = $conn->query("SHOW TABLES LIKE 'blotter_reports'");
    $out['blotter'] = ($bl && $bl->num_rows > 0) ? (int)$conn->query("SELECT COUNT(*) as t FROM blotter_reports")->fetch_assoc()['t'] : 0;

    // Gender
    $out['male']   = (int)$conn->query("SELECT COUNT(*) as t FROM users u INNER JOIN resident_profiles rp ON u.id=rp.user_id WHERE u.role='resident' AND rp.gender='Male'")->fetch_assoc()['t'];
    $out['female'] = (int)$conn->query("SELECT COUNT(*) as t FROM users u INNER JOIN resident_profiles rp ON u.id=rp.user_id WHERE u.role='resident' AND rp.gender='Female'")->fetch_assoc()['t'];

    // Age groups
    $out['senior'] = 0; $out['teenager'] = 0;
    $tc = $conn->query("SHOW TABLES LIKE 'resident_profiles'");
    if ($tc && $tc->num_rows > 0) {
        $cc = $conn->query("SHOW COLUMNS FROM resident_profiles LIKE 'birthdate'");
        if ($cc && $cc->num_rows > 0) {
            $out['senior']   = (int)$conn->query("SELECT COUNT(*) as t FROM resident_profiles WHERE TIMESTAMPDIFF(YEAR,birthdate,CURDATE())>=60")->fetch_assoc()['t'];
            $out['teenager'] = (int)$conn->query("SELECT COUNT(*) as t FROM resident_profiles WHERE TIMESTAMPDIFF(YEAR,birthdate,CURDATE()) BETWEEN 13 AND 19")->fetch_assoc()['t'];
        }
    }

    // Services
    $out['vaccinated'] = 0; $out['medicine'] = 0; $out['relief'] = 0; $out['cash'] = 0;
    $tc = $conn->query("SHOW TABLES LIKE 'resident_profiles'");
    if ($tc && $tc->num_rows > 0) {
        $cc = $conn->query("SHOW COLUMNS FROM resident_profiles LIKE 'vaccination_status'");
        if ($cc && $cc->num_rows > 0)
            $out['vaccinated'] = (int)$conn->query("SELECT COUNT(DISTINCT user_id) as t FROM resident_profiles WHERE vaccination_status=1")->fetch_assoc()['t'];
    }
    $tc = $conn->query("SHOW TABLES LIKE 'medicine_distribution'");
    if ($tc && $tc->num_rows > 0) $out['medicine'] = (int)$conn->query("SELECT COUNT(DISTINCT resident_id) as t FROM medicine_distribution")->fetch_assoc()['t'];
    $tc = $conn->query("SHOW TABLES LIKE 'relief_distribution'");
    if ($tc && $tc->num_rows > 0) $out['relief'] = (int)$conn->query("SELECT COUNT(DISTINCT resident_id) as t FROM relief_distribution")->fetch_assoc()['t'];
    $tc = $conn->query("SHOW TABLES LIKE 'cash_assistance'");
    if ($tc && $tc->num_rows > 0) $out['cash'] = (int)$conn->query("SELECT COUNT(DISTINCT resident_id) as t FROM cash_assistance")->fetch_assoc()['t'];
    $out['totalAssistance'] = $out['medicine'] + $out['relief'] + $out['cash'];

    // Certificate types breakdown
    $ct = $conn->query("SELECT appointment_type, COUNT(*) as total FROM certificate_requests GROUP BY appointment_type ORDER BY total DESC LIMIT 6");
    $out['certLabels'] = []; $out['certTypes'] = [];
    while ($row = $ct->fetch_assoc()) { $out['certLabels'][] = $row['appointment_type']; $out['certTypes'][] = (int)$row['total']; }

    // Monthly trends (last 6 months)
    $out['monthlyReqLabels'] = []; $out['monthlyReqData'] = []; $out['monthlyIncData'] = [];
    for ($i = 5; $i >= 0; $i--) {
        $label = date('M', strtotime("-{$i} months"));
        $ym    = date('Y-m', strtotime("-{$i} months"));
        $out['monthlyReqLabels'][] = $label;
        $out['monthlyReqData'][]   = (int)$conn->query("SELECT COUNT(*) as t FROM certificate_requests WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetch_assoc()['t'];
        $out['monthlyIncData'][]   = (int)$conn->query("SELECT COUNT(*) as t FROM incident_reports WHERE DATE_FORMAT(created_at,'%Y-%m')='$ym'")->fetch_assoc()['t'];
    }

    // Weekly registration & success (current month)
    $out['weeklyReg'] = []; $out['weeklySuccess'] = [];
    $month = date('m'); $year = date('Y');
    for ($w = 1; $w <= 4; $w++) {
        $s = ($w-1)*7+1; $e = $w*7;
        $out['weeklyReg'][]     = (int)$conn->query("SELECT COUNT(*) as t FROM users WHERE role='resident' AND MONTH(created_at)=$month AND YEAR(created_at)=$year AND DAY(created_at) BETWEEN $s AND $e")->fetch_assoc()['t'];
        $out['weeklySuccess'][] = (int)$conn->query("SELECT COUNT(*) as t FROM certificate_requests WHERE status IN ('approved','released') AND MONTH(created_at)=$month AND YEAR(created_at)=$year AND DAY(created_at) BETWEEN $s AND $e")->fetch_assoc()['t'];
    }

    echo json_encode($out);
    exit;
}

echo json_encode(['error' => 'Unknown action']);
