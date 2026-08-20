<?php
/**
 * ACAMMS - Get System Settings API Endpoint
 * 
 * Purpose: Retrieve all system settings for the administrator dashboard
 * Access: Administrator role only
 * Method: GET
 * Returns: JSON object with system settings
 */

session_start();

require_once '../classes/config.php';
require_once '../classes/db.php';
require_once '../classes/Security.php';
require_once '../classes/User.php';

header('Content-Type: application/json');

try {
    $security = new Security();
    $db = Database::getInstance();
    $user = new User();
    
    // Verify authentication
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'message' => 'Unauthorized access. Please login.',
            'code' => 'AUTH_REQUIRED'
        ]);
        exit;
    }
    
    // Verify permission
    if (!$user->hasPermission('view_settings') && !$user->hasPermission('manage_settings')) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'Access denied. Administrator role required.',
            'code' => 'PERMISSION_DENIED'
        ]);
        exit;
    }
    
    // Verify CSRF token
    if (!$security->validateCSRFToken($_GET['csrf_token'] ?? '')) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid security token.',
            'code' => 'CSRF_INVALID'
        ]);
        exit;
    }
    
    // Query settings from database
    $query = "SELECT 
                setting_key,
                setting_value,
                setting_type,
                description,
                updated_at
              FROM settings
              ORDER BY setting_key ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    // Organize settings by category
    $settings = [
        'general' => [],
        'security' => [],
        'email' => [],
        'features' => [],
        'other' => []
    ];
    
    $categories = [
        'company_name' => 'general',
        'company_location' => 'general',
        'company_phone' => 'general',
        'company_email' => 'general',
        'timezone' => 'general',
        'language' => 'general',
        'session_timeout' => 'security',
        'correction_window' => 'security',
        'failed_login_attempts' => 'security',
        'lockout_duration' => 'security',
        'password_min_length' => 'security',
        'enforce_https' => 'security',
        'rate_limit_enabled' => 'security',
        'smtp_host' => 'email',
        'smtp_port' => 'email',
        'smtp_username' => 'email',
        'smtp_password' => 'email',
        'from_email' => 'email',
        'from_name' => 'email',
        'enable_visitor_registration' => 'features',
        'enable_vehicle_tracking' => 'features',
        'enable_qr_codes' => 'features',
        'enable_visitor_feedback' => 'features',
        'enable_analytics' => 'features',
        'enable_reports' => 'features'
    ];
    
    // Process settings
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $setting = [
            'key' => $row['setting_key'],
            'value' => $row['setting_value'],
            'type' => $row['setting_type'],
            'description' => $row['description'],
            'updated_at' => $row['updated_at']
        ];
        
        $category = $categories[$row['setting_key']] ?? 'other';
        $settings[$category][] = $setting;
    }
    
    // Return success
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'message' => 'Settings retrieved successfully',
        'data' => $settings,
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    exit;
    
} catch (Exception $e) {
    error_log('GET-SETTINGS ERROR: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to retrieve settings',
        'code' => 'SERVER_ERROR'
    ]);
    exit;
}
?>