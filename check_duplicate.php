<?php
require_once __DIR__ . '/config/db.php';
header('Content-Type: application/json');

$inst = trim($_GET['inst'] ?? '');
$title = trim($_GET['title'] ?? '');

// মাত্র ১টি অক্ষর বা শব্দ দিলেই চেক শুরু হবে
if (empty($inst) || strlen($title) < 1) {
    echo json_encode(['found' => false]);
    exit();
}

// ১ বা তার বেশি অক্ষরের যেকোনো শব্দ বের করা
$words = array_filter(explode(' ', preg_replace('/[^a-zA-Z0-9\s]/', '', $title)), function($w) {
    return strlen($w) >= 1;
});

if (empty($words)) {
    echo json_encode(['found' => false]);
    exit();
}

$keywords = array_slice($words, 0, 3);
$likeConditions = [];
$params = [$inst];
$types = "s";

foreach ($keywords as $kw) {
    $likeConditions[] = "(title LIKE ? OR description LIKE ?)";
    $params[] = "%" . $kw . "%";
    $params[] = "%" . $kw . "%";
    $types .= "ss";
}

// Active (Pending / In Progress) কমপ্লেইন খোঁজা
$sql = "SELECT complaint_id, title, status, upvotes FROM complaints 
        WHERE TRIM(institution_name) = ? 
        AND status IN ('Pending', 'In Progress') 
        AND (" . implode(" OR ", $likeConditions) . ") 
        ORDER BY upvotes DESC, id DESC LIMIT 3";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$matches = [];
while ($row = $res->fetch_assoc()) {
    $matches[] = $row;
}

echo json_encode([
    'found' => count($matches) > 0,
    'matches' => $matches
]);