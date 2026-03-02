<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    http_response_code(403);
    exit;
}

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';

$query = "SELECT ir.*, u.first_name, u.last_name, u.email 
          FROM incident_reports ir 
          JOIN users u ON ir.complainant_id = u.id 
          WHERE 1=1";

if (!empty($search)) {
    $search = $conn->real_escape_string($search);
    $query .= " AND (u.first_name LIKE '%$search%' OR u.last_name LIKE '%$search%' OR ir.incident_type LIKE '%$search%' OR ir.case_number LIKE '%$search%')";
}

if (!empty($status)) {
    $status = $conn->real_escape_string($status);
    $query .= " AND ir.status = '$status'";
}

$query .= " ORDER BY ir.created_at DESC";
$result = $conn->query($query);

header('Content-Type: text/html; charset=utf-8');

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        ?>
        <tr>
            <td class="font-mono"><?= htmlspecialchars($row['case_number'] ?? 'N/A') ?></td>
            <td>
                <?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>
                <div class="text-xs text-muted"><?= htmlspecialchars($row['email']) ?></div>
            </td>
            <td><?= htmlspecialchars($row['incident_type']) ?></td>
            <td>
                <?= date('M d, Y', strtotime($row['incident_date'])) ?>
                <div class="text-xs text-muted"><?= date('h:i A', strtotime($row['incident_time'])) ?></div>
            </td>
            <td><?= htmlspecialchars($row['location']) ?></td>
            <td>
                <span class="status-badge status-<?= $row['status'] ?>">
                    <?= ucfirst($row['status']) ?>
                </span>
            </td>
            <td>
                <a href="view_incident.php?id=<?= $row['id'] ?>" class="action-btn" title="View">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
        <?php
    }
} else {
    ?>
    <tr>
        <td colspan="7" class="text-center py-8 text-muted">
            <i class="fas fa-inbox text-4xl mb-2"></i><br>
            No incidents found
        </td>
    </tr>
    <?php
}
?>