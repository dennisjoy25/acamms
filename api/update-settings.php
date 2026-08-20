<?php
/**
 * ACAMMS - Update System Settings API Endpoint
 * 
 * Purpose: Update system settings for the ACAMMS application
 * Access: Administrator role only (manage_settings permission required)
 * Method: POST
 * Input: JSON object with setting updates
 * Returns: JSON response with update status
 */

session_start();

require_once '../classes/config.php';
require_once '../classes/db.php';
require_once '../classes/Security.php';
require_once '../classes/User.php';
require_once '../classes/AuditLog.php';

header('Content-Type: application/json');

try {
    $security = new Security();
    $db = Database::getInstance();
    $user = new User();
    $auditLog = new AuditLog();
    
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
    if (!$user->hasPermission('manage_settings')) {
        http_response_code(403);
        echo json_encode([
            'status' => 'error',
            'message' => 'Access denied. Administrator role required.',
            'code' => 'PERMISSION_DENIED'
        ]);
        exit;
    }
    
    // Get POST data
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid JSON data provided',
            'code' => 'INVALID_JSON'
        ]);
        exit;
    }
    
    // Verify CSRF token
    if (!$security->validateCSRFToken($input['csrf_token'] ?? '')) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'Invalid security token.',
            'code' => 'CSRF_INVALID'
        ]);
        exit;
    }
    
    // Get settings to update
    $settings = $input['settings'] ?? [];
    
    if (empty($settings)) {
        http_response_code(400);
        echo json_encode([
            'status' => 'error',
            'message' => 'No settings provided to update',
            'code' => 'NO_SETTINGS'
        ]);
        exit;
    }
    
    // Whitelist of allowed settings
    $allowedSettings = [
        'company_name', 'company_location', 'company_phone', 'company_email',
        'timezone', 'language', 'session_timeout', 'correction_window',
        'failed_login_attempts', 'lockout_duration', 'password_min_length',
        'enforce_https', 'rate_limit_enabled', 'smtp_host', 'smtp_port',
        'smtp_username', 'smtp_password', 'from_email', 'from_name',
        'enable_visitor_registration', 'enable_vehicle_tracking', 'enable_qr_codes',
        'enable_visitor_feedback', 'enable_analytics', 'enable_reports'
    ];
    
    // Start transaction
    $db->beginTransaction();
    
    $updatedCount = 0;
    $errors = [];
    
    // Process each setting
    foreach ($settings as $key => $value) {
        // Validate setting key
        if (!in_array($key, $allowedSettings)) {
            $errors[] = "Setting '$key' is not allowed to be modified";
            continue;
        }
        
        // Sanitize input
        $value = $security->sanitizeInput($value);
        
        // Validate setting
        $validationError = validateSetting($key, $value);
        if ($validationError) {
            $errors[] = $validationError;
            continue;
        }
        
        // Update in database
        $updateQuery = "UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?";
        $updateStmt = $db->prepare($updateQuery);
        
        if ($updateStmt->execute([$value, $key])) {
            $updatedCount++;
            
            // Log change
            $auditLog->log(
                $_SESSION['user_id'] ?? 0,
                'SETTINGS_UPDATE',
                "Updated setting: $key",
                'success'
            );
        } else {
            $errors[] = "Failed to update setting: $key";
            $db->rollBack();
            throw new Exception("Database update failed for setting: $key");
        }
    }
    
    // Commit transaction
    $db->commit();
    
    // Prepare response
    $response = [
        'status' => count($errors) === 0 ? 'success' : 'partial',
        'message' => count($errors) === 0 ? 'All settings updated successfully' : 'Some settings could not be updated',
        'updated_count' => $updatedCount,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    if (!empty($errors)) {
        $response['errors'] = $errors;
    }
    
    http_response_code(200);
    echo json_encode($response);
    exit;
    
} catch (Exception $e) {
    // Rollback on error
    try {
        $db->rollBack();
    } catch (Exception $rollbackError) {
        // Rollback failed
    }
    
    error_log('UPDATE-SETTINGS ERROR: ' . $e->getMessage());
    
    // Log audit entry
    if (isset($auditLog) && isset($_SESSION['user_id'])) {
        $auditLog->log(
            $_SESSION['user_id'],
            'SETTINGS_UPDATE_FAILED',
            'Failed to update settings',
            'error'
        );
    }
    
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to update settings',
        'code' => 'SERVER_ERROR'
    ]);
    exit;
}

/**
 * Validate individual setting values
 */
function validateSetting($key, $value) {
    switch ($key) {
        case 'company_name':
            if (empty($value) || strlen($value) > 100) {
                return 'Company name must be 1-100 characters';
            }
            break;
            
        case 'company_location':
            if (strlen($value) > 200) {
                return 'Company location must not exceed 200 characters';
            }
            break;
            
        case 'company_phone':
            if (!preg_match('/^\+?[\d\s\-\(\)]+$/', $value)) {
                return 'Invalid phone number format';
            }
            break;
            
        case 'company_email':
            if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                return 'Invalid email address';
            }
            break;
            
        case 'timezone':
            if (!in_array($value, timezone_identifiers_list())) {
                return 'Invalid timezone';
            }
            break;
            
        case 'session_timeout':
        case 'correction_window':
        case 'failed_login_attempts':
        case 'lockout_duration':
        case 'password_min_length':
        case 'smtp_port':
            if (!is_numeric($value) || $value < 1) {
                return ucfirst(str_replace('_', ' ', $key)) . ' must be a positive number';
            }
            break;
            
        case 'enforce_https':
        case 'rate_limit_enabled':
        case 'enable_visitor_registration':
        case 'enable_vehicle_tracking':
        case 'enable_qr_codes':
        case 'enable_visitor_feedback':
        case 'enable_analytics':
        case 'enable_reports':
            if (!in_array($value, ['true', 'false', '1', '0', true, false])) {
                return ucfirst(str_replace('_', ' ', $key)) . ' must be true or false';
            }
            break;
            
        case 'smtp_host':
            if (empty($value) || strlen($value) > 255) {
                return 'SMTP host must be 1-255 characters';
            }
            break;
            
        case 'smtp_username':
        case 'from_email':
            if (!filter_var($value, FILTER_VALIDATE_EMAIL) && !empty($value)) {
                return 'Invalid email format';
            }
            break;
            
        case 'smtp_password':
        case 'from_name':
            if (strlen($value) > 255) {
                return ucfirst(str_replace('_', ' ', $key)) . ' must not exceed 255 characters';
            }
            break;
            
        case 'language':
            if (!in_array($value, ['en', 'ar', 'fr', 'es', 'de'])) {
                return 'Invalid language code';
            }
            break;
    }
    
    return null;
}
?>