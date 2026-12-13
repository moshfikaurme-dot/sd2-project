<?php
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    header("Location: login.php");
    exit();
}

$file = $_GET['file'] ?? '';
$fileName = basename($file);
$filePath = __DIR__ . '/uploads/' . $fileName;

if (empty($fileName) || !file_exists($filePath)) {
    require_once __DIR__ . '/includes/header.php';
    echo "<div class='alert alert-danger text-center my-5'>Evidence file not found on server.</div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$role = $_SESSION['role'] ?? 'user';
$uid = (int)$_SESSION['user_id'];
$isAuthorized = false;

if ($role === 'admin') {
    // Institution Admins and Super Admin can view evidence
    $isAuthorized = true;
} else {
    // Regular user can ONLY view evidence belonging to their own submitted complaint
    $searchPattern = '%' . $fileName;
    $chkStmt = $conn->prepare("SELECT id FROM complaints WHERE user_id = ? AND evidence LIKE ?");
    $chkStmt->bind_param("is", $uid, $searchPattern);
    $chkStmt->execute();
    if ($chkStmt->get_result()->num_rows > 0) {
        $isAuthorized = true;
    }
}

if (!$isAuthorized) {
    http_response_code(403);
    require_once __DIR__ . '/includes/header.php';
    echo "
    <div class='row justify-content-center my-5'>
        <div class='col-md-6'>
            <div class='card card-custom p-5 text-center border-danger border-opacity-25'>
                <i class='fa-solid fa-shield-halved text-danger fs-1 mb-3'></i>
                <h4 class='fw-bold text-dark'>Restricted Evidence Access</h4>
                <p class='text-muted small'>You are not authorized to view evidence attached to another user's grievance.</p>
                <a href='javascript:history.back()' class='btn btn-brand-primary mt-2'>Go Back</a>
            </div>
        </div>
    </div>";
    require_once __DIR__ . '/includes/footer.php';
    exit();
}

$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mimeTypes = [
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'webp' => 'image/webp',
    'pdf' => 'application/pdf'
];

header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: inline; filename="' . $fileName . '"');
header('Content-Length: ' . filesize($filePath));
readfile($filePath);
exit();
?>