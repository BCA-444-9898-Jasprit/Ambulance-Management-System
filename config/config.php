<?php
/**
 * Application Configuration
 */

// Site Settings
define('SITE_NAME', 'QuickMed Ambulance');
define('SITE_URL', 'http://localhost/ambu');
define('SITE_EMAIL', 'info@quickmed.com');

// File Upload Settings
define('UPLOAD_PATH', __DIR__ . '/../assets/uploads/');
define('PROFILE_PATH', UPLOAD_PATH . 'profiles/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/jpg']);

// Pagination
define('RECORDS_PER_PAGE', 10);

// Pricing Configuration
define('BASE_FARE', 150);
define('PER_KM_RATE', 15);
define('COMMISSION_RATE', 0.25); // 25%

// Ambulance Type Multipliers
define('MULTIPLIER_BASIC', 1.0);
define('MULTIPLIER_ADVANCED', 1.4);
define('MULTIPLIER_ICU', 1.6);

// Session Settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 for HTTPS
ini_set('session.cookie_samesite', 'Strict');

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Error Reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Helper function to sanitize user input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}
?>
