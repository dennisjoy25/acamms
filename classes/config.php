<?php
/**
 * ACAMMS - Configuration File
 * Dubai Shipbuilding & Engineering LLC
 * 
 * Central configuration for database, security, and application settings
 */

// ============================================================================
// DATABASE CONFIGURATION
// ============================================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'acamms');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// ============================================================================
// APPLICATION CONFIGURATION
// ============================================================================
define('APP_NAME', 'ACAMMS');
define('APP_FULL_NAME', 'Access Control & Asset Movement Management System');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'production'); // development | production
define('APP_DEBUG', false);
define('APP_URL', 'http://localhost/acamms'); // Change in production
define('APP_TIMEZONE', 'Asia/Dubai');

// ============================================================================
// COMPANY CONFIGURATION
// ============================================================================
define('COMPANY_NAME', 'Dubai Shipbuilding & Engineering LLC');
define('COMPANY_PHONE', '+971 4 586 5200');
define('COMPANY_EMAIL_SUPPORT', 'pro@dubaisb.ae');
define('COMPANY_EMAIL_SECURITY', 'security@dubaisb.ae');
define('COMPANY_ADDRESS', 'Al Jadaf, Dubai, United Arab Emirates');
define('COMPANY_LANDMARK', 'Near Mohammed Bin Rashid Library');
define('COMPANY_WEBSITE', 'https://www.dubaishipbuilding.ae');
define('SECURITY_MOTTO', 'Committed to Your Safety and the Security of Your Assets.');

// ============================================================================
// SECURITY CONFIGURATION
// ============================================================================
define('CSRF_TOKEN_NAME', 'csrf_token');
define('CSRF_TOKEN_EXPIRY', 3600); // 1 hour
define('SESSION_NAME', 'acamms_session');
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('LOGIN_ATTEMPTS_LIMIT', 5);
define('LOGIN_LOCKOUT_DURATION', 900); // 15 minutes
define('PASSWORD_MIN_LENGTH', 8);
define('PASSWORD_HASH_COST', 12); // bcrypt cost factor
define('SECURE_COOKIE_HTTPONLY', true);
define('SECURE_COOKIE_SECURE', false); // Set to true in production with HTTPS
define('SECURE_COOKIE_SAMESITE', 'Strict');

// ============================================================================
// APPLICATION FEATURES
// ============================================================================
define('QR_CODE_ENABLED', true);
define('EMAIL_NOTIFICATIONS_ENABLED', true);
define('VISITOR_CORRECTION_WINDOW_MINUTES', 1);
define('MAX_FILE_UPLOAD_SIZE', 5242880); // 5MB
define('ALLOWED_FILE_TYPES', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

// ============================================================================
// REFERENCE NUMBER FORMAT
// ============================================================================
define('REFERENCE_PREFIX', 'DSBE');
define('REFERENCE_FORMAT', 'DSBE-YYYYMMDD-HHMMSS-XXXX'); // Format: DSBE-20260807-142530-0001

// ============================================================================
// EMAIL CONFIGURATION (SMTP)
// ============================================================================
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_ENCRYPTION', 'tls'); // tls | ssl
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_NAME', 'ACAMMS - Dubai Shipbuilding');
define('SMTP_FROM_EMAIL', 'noreply@dubaishipbuilding.ae');

// ============================================================================
// PAGINATION
// ============================================================================
define('ITEMS_PER_PAGE', 50);
define('DASHBOARD_RECENT_LIMIT', 20);

// ============================================================================
// REPORT GENERATION
// ============================================================================
define('REPORT_PAGE_SIZE', 'A4'); // A4 | Letter
define('REPORT_ORIENTATION', 'portrait'); // portrait | landscape
define('REPORT_MARGINS', ['top' => 10, 'right' => 10, 'bottom' => 10, 'left' => 10]);

// ============================================================================
// ROLE-BASED PERMISSIONS
// ============================================================================
define('ROLE_PERMISSIONS', [
    'security_officer' => [
        'view_dashboard' => true,
        'mark_exit' => true,
        'search_visitors' => true,
        'view_audit_logs' => false,
        'generate_reports' => false,
        'manage_users' => false,
        'manage_settings' => false,
    ],
    'supervisor' => [
        'view_dashboard' => true,
        'mark_exit' => true,
        'search_visitors' => true,
        'view_audit_logs' => false,
        'generate_reports' => true,
        'manage_users' => false,
        'manage_settings' => false,
    ],
    'operations_manager' => [
        'view_dashboard' => true,
        'mark_exit' => true,
        'search_visitors' => true,
        'view_audit_logs' => true,
        'generate_reports' => true,
        'manage_users' => false,
        'manage_settings' => false,
        'view_analytics' => true,
    ],
    'administrator' => [
        'view_dashboard' => true,
        'mark_exit' => true,
        'search_visitors' => true,
        'view_audit_logs' => true,
        'generate_reports' => true,
        'manage_users' => true,
        'manage_settings' => true,
        'view_analytics' => true,
    ],
    'managing_director' => [
        'view_dashboard' => true,
        'view_audit_logs' => true,
        'generate_reports' => true,
        'view_analytics' => true,
    ],
]);

// ============================================================================
// LOGGING
// ============================================================================
define('LOG_LEVEL', 'DEBUG'); // ERROR | WARN | INFO | DEBUG
define('LOG_FILE_PATH', dirname(__FILE__) . '/logs/');
define('LOG_MAX_SIZE', 10485760); // 10MB
define('LOG_MAX_FILES', 10);

// ============================================================================
// CACHE CONFIGURATION
// ============================================================================
define('CACHE_ENABLED', true);
define('CACHE_TTL', 3600); // 1 hour
define('CACHE_PATH', dirname(__FILE__) . '/cache/');

// ============================================================================
// API RATE LIMITING
// ============================================================================
define('RATE_LIMIT_ENABLED', true);
define('RATE_LIMIT_REQUESTS', 100); // Requests per window
define('RATE_LIMIT_WINDOW', 3600); // Window in seconds (1 hour)

// ============================================================================
// SETUP & INITIALIZATION
// ============================================================================

// Set default timezone
date_default_timezone_set(APP_TIMEZONE);

// Set error reporting based on environment
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_FILE_PATH . 'php_errors.log');
}

// Create necessary directories if they don't exist
$directories = [
    LOG_FILE_PATH,
    CACHE_PATH,
    dirname(__FILE__) . '/uploads/',
];

foreach ($directories as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Security headers
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_TIMEOUT,
        'path' => '/',
        'domain' => '',
        'secure' => SECURE_COOKIE_SECURE,
        'httponly' => SECURE_COOKIE_HTTPONLY,
        'samesite' => SECURE_COOKIE_SAMESITE,
    ]);
    session_start();
}

// Handle session timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    session_destroy();
    header('Location: ' . APP_URL . '/login.html?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

?>