<?php
require_once '../config/config.php';
requireAdmin();

header('Content-Type: application/json');

$pickupLat = floatval($_GET['lat'] ?? 0);
$pickupLng = floatval($_GET['lng'] ?? 0);
$radius = floatval($_GET['radius'] ?? 10); // Default 10 km radius

if (!$pickupLat || !$pickupLng) {
    echo json_encode(['error' => 'Invalid coordinates']);
    exit;
}

$db = getDB();

// Get all active drivers with location
$drivers = $db->query("
    SELECT u.id, u.full_name, u.username, u.phone,
           d.latitude, d.longitude, d.address, d.preferred_radius_km
    FROM users u
    INNER JOIN drivers d ON u.id = d.user_id
    WHERE u.role = 'driver' 
    AND u.is_active = 1
    AND d.latitude IS NOT NULL 
    AND d.longitude IS NOT NULL
")->fetchAll();

$nearestDrivers = [];

foreach ($drivers as $driver) {
    $distance = calculateDistance($pickupLat, $pickupLng, $driver['latitude'], $driver['longitude']);
    
    if ($distance === null) continue;
    
    // Get driver's preferred radius (0 means unlimited)
    $driverRadius = floatval($driver['preferred_radius_km'] ?? 0);
    
    // Check if trip is within admin's search radius AND driver's preferred radius
    $withinAdminRadius = $distance <= $radius;
    $withinDriverRadius = ($driverRadius == 0) || ($distance <= $driverRadius);
    
    if ($withinAdminRadius && $withinDriverRadius) {
        $nearestDrivers[] = [
            'id' => $driver['id'],
            'full_name' => $driver['full_name'],
            'username' => $driver['username'],
            'phone' => $driver['phone'],
            'address' => $driver['address'],
            'distance' => $distance,
            'preferred_radius' => $driverRadius,
            'radius_status' => $driverRadius == 0 ? 'unlimited' : $driverRadius . ' km max'
        ];
    }
}

// Sort by distance
usort($nearestDrivers, function($a, $b) {
    return $a['distance'] <=> $b['distance'];
});

echo json_encode([
    'drivers' => $nearestDrivers,
    'count' => count($nearestDrivers),
    'radius' => $radius
]);

