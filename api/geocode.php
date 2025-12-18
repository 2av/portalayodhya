<?php
// Geocoding proxy endpoint for Nominatim (OpenStreetMap)
// This handles CORS and adds required User-Agent header

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$action = $_GET['action'] ?? 'reverse';
$lat = floatval($_GET['lat'] ?? 0);
$lng = floatval($_GET['lng'] ?? 0);
$query = $_GET['q'] ?? '';

if ($action === 'reverse') {
    // Reverse geocoding: coordinates to address
    if (!$lat || !$lng) {
        echo json_encode(['error' => 'Latitude and longitude required']);
        exit;
    }
    
    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}&zoom=18&addressdetails=1";
    
} elseif ($action === 'search') {
    // Forward geocoding: address to coordinates
    if (!$query) {
        echo json_encode(['error' => 'Search query required']);
        exit;
    }
    
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($query) . "&limit=5&addressdetails=1";
    
} else {
    echo json_encode(['error' => 'Invalid action']);
    exit;
}

// Make request with proper User-Agent (required by Nominatim)
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_USERAGENT, 'AyodhyaKashiYatra/1.0 (Contact: info@ayodhyakashiyatra.com)');
curl_setopt($ch, CURLOPT_REFERER, $_SERVER['HTTP_REFERER'] ?? '');
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode === 200 && $response) {
    echo $response;
} else {
    echo json_encode(['error' => 'Geocoding service unavailable', 'code' => $httpCode]);
}

