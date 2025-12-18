<?php
require_once '../config/config.php';
requireAdmin();

$db = getDB();
$driverId = intval($_GET['driver_id'] ?? 0);
$type = $_GET['type'] ?? '';

if (!$driverId || !$type) {
    http_response_code(400);
    exit('Invalid parameters');
}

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
    WHERE u.id = ? AND u.role = 'driver'
    LIMIT 1
");
$stmt->execute([$driverId]);
$row = $stmt->fetch();

if (!$row || empty($row['photo'])) {
    http_response_code(404);
    exit('Image not found');
}

header('Content-Type: image/jpeg');
header('Cache-Control: public, max-age=3600');
echo $row['photo'];
exit;

