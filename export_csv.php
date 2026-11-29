<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$assignedInst = $_SESSION['assigned_institution'] ?? null;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=ComplaintCare_Report_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fputcsv($output, ['Tracking ID', 'Complainant Name', 'Email', 'Category', 'Institution', 'Subject', 'Priority', 'Status', 'Admin Remark', 'Rating', 'Upvotes', 'Date Lodged']);

if (!empty($assignedInst)) {
    $stmt = $conn->prepare("SELECT complaint_id, user_name, user_email, institution_type, institution_name, title, priority, status, admin_remark, rating, upvotes, created_at FROM complaints WHERE institution_name = ? ORDER BY id DESC");
    $stmt->bind_param("s", $assignedInst);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $res = $conn->query("SELECT complaint_id, user_name, user_email, institution_type, institution_name, title, priority, status, admin_remark, rating, upvotes, created_at FROM complaints ORDER BY id DESC");
}

while ($row = $res->fetch_assoc()) {
    fputcsv($output, $row);
}
fclose($output);
exit();
?>