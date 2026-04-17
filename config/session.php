<?php
/**
 * Session Management & Helper Functions
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Get current user role
 */
function getUserRole() {
    return $_SESSION['role'] ?? null;
}

/**
 * Get current user ID
 */
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Require login - redirect to login if not authenticated
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

/**
 * Require specific role(s)
 */
function requireRole($allowed_roles) {
    if (!is_array($allowed_roles)) {
        $allowed_roles = [$allowed_roles];
    }
    
    if (!isLoggedIn() || !in_array(getUserRole(), $allowed_roles)) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

/**
 * Redirect to appropriate dashboard based on role
 */
function redirectToDashboard() {
    $role = getUserRole();
    
    switch ($role) {
        case 'patient':
            header('Location: ' . SITE_URL . '/patient/dashboard.php');
            break;
        case 'driver':
            header('Location: ' . SITE_URL . '/driver/dashboard.php');
            break;
        case 'hospital':
            header('Location: ' . SITE_URL . '/hospital/dashboard.php');
            break;
        case 'admin':
            header('Location: ' . SITE_URL . '/admin/dashboard.php');
            break;
        default:
            header('Location: ' . SITE_URL . '/login.php');
    }
    exit;
}

/**
 * Generate CSRF Token
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF Token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '₹' . number_format($amount, 2);
}

/**
 * Time ago format
 */
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    $diff = time() - $timestamp;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' mins ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    
    return date('d M Y', $timestamp);
}

/**
 * Generate booking number
 */
function generateBookingNumber() {
    return 'AMB' . date('Ymd') . strtoupper(substr(uniqid(), -6));
}

/**
 * Generate ticket number
 */
function generateTicketNumber() {
    return 'TKT' . date('Ymd') . strtoupper(substr(uniqid(), -6));
}

/**
 * Flash message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
