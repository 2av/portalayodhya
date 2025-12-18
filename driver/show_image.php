<?php
require_once '../config/config.php';
requireRole('driver');

$db = getDB();
$userId = $_SESSION['user_id'];

$type = $_GET['type'] ?? '';
$column = null;

switch ($type) {
    case 'profile':
        $column = 'profile_photo';
        break;
    case 'vehicle':
        $column = 'vehicle_photo';
        break;
    case 'rc':
        $column = 'rc_photo';
        break;
    case 'license':
        $column = 'license_photo';
        break;
    default:
        http_response_code(400);
        exit('Invalid image type');
}

$stmt = $db->prepare("
    SELECT d.$column AS photo
    FROM drivers d
    INNER JOIN users u ON d.user_id = u.id
    WHERE u.id = ?
    LIMIT 1
");
$stmt->execute([$userId]);
$row = $stmt->fetch();

if (!$row || empty($row['photo'])) {
    http_response_code(404);
    exit('Image not found');
}

header('Content-Type: image/jpeg');
echo $row['photo'];
exit;


