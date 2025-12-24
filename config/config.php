<?php
// Application Configuration
if (session_status() === PHP_SESSION_NONE) {
    // Configure session to not expire until manual logout
    // Set session cookie lifetime to 1 year (31536000 seconds)
    // This makes the session persist for 1 year or until browser cookie is cleared
    session_set_cookie_params([
        'lifetime' => 31536000, // 1 year in seconds
        'path' => '/',
        'domain' => '',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    
    // Set session garbage collection max lifetime to 1 year
    ini_set('session.gc_maxlifetime', 31536000);
    ini_set('session.use_strict_mode', 1);
    
    session_start();
}

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Commission percentages
// Note: REFERRAL_COMMISSION_PERCENT (2%) is deducted from ADMIN_COMMISSION_PERCENT
// So Admin gets 8% (10% - 2%), Direct Referrer gets 2%, Second Level Referrer gets 1%, Driver gets 89%
define('ADMIN_COMMISSION_PERCENT', 8);
define('REFERRAL_COMMISSION_PERCENT', 2); // Direct referral commission (first level)
define('SECOND_LEVEL_REFERRAL_COMMISSION_PERCENT', 1); // Referral to referral commission (second level)

// Using OpenStreetMap with Leaflet.js (Free alternative to Google Maps)
// No API key required!

// Base URL (auto-detected so folder name does not need to be hard-coded)
if (!defined('BASE_URL')) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    $scheme = $isHttps ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Calculate base path from config folder location
    // __DIR__ is /path/to/project/config, so dirname(__DIR__) is /path/to/project
    $projectRoot = dirname(__DIR__);
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    
    // Get relative path from document root to project root
    if ($documentRoot && strpos($projectRoot, $documentRoot) === 0) {
        // Project is inside document root
        $relativePath = str_replace('\\', '/', substr($projectRoot, strlen($documentRoot)));
        $basePath = rtrim($relativePath, '/');
    } else {
        // Fallback: extract project folder from any script path
        // Take first directory from SCRIPT_NAME (e.g., "/portalayodhya/driver/trips.php" -> "/portalayodhya")
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
        $parts = array_filter(explode('/', $scriptName));
        if (count($parts) > 0) {
            $basePath = '/' . array_values($parts)[0];
        } else {
            $basePath = '/';
        }
    }

    define('BASE_URL', $scheme . $host . $basePath . '/');
}

// Include database (connection is lazy - only connects when getDB() is called)
require_once __DIR__ . '/database.php';

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function isAdmin() {
    return getUserRole() === 'admin';
}

function isDriver() {
    return getUserRole() === 'driver';
}

function isReferrer() {
    return getUserRole() === 'referrer';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if (getUserRole() !== $role) {
        header('Location: ' . BASE_URL . 'index.php');
        exit;
    }
}

function requireAdmin() {
    requireRole('admin');
}

function formatCurrency($amount) {
    // Handle null, empty, or invalid values
    $amount = $amount ?? 0;
    $amount = is_numeric($amount) ? floatval($amount) : 0;
    return '₹' . number_format($amount, 2);
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('d M Y, h:i A', strtotime($datetime));
}

// Calculate distance between two coordinates using Haversine formula (returns distance in kilometers)
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    if (!$lat1 || !$lon1 || !$lat2 || !$lon2) {
        return null;
    }
    
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    return round($earthRadius * $c, 2); // Distance in kilometers
}
