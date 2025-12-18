<?php
// Application Configuration
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Commission percentages
define('ADMIN_COMMISSION_PERCENT', 10);
define('REFERRAL_COMMISSION_PERCENT', 2);

// Base URL
define('BASE_URL', 'http://localhost/ayodharefferal/');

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
    return '₹' . number_format($amount, 2);
}

function formatDate($date) {
    return date('d M Y', strtotime($date));
}

function formatDateTime($datetime) {
    return date('d M Y, h:i A', strtotime($datetime));
}
?>

