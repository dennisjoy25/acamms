<?php
/**
 * ACAMMS - Logout API
 * POST endpoint for user logout
 */

require_once 'config.php';
require_once 'db.php';
require_once 'User.php';

// Set security headers
Security::setSecurityHeaders();
header('Content-Type: application/json');

try {
    $user = new User();
    $user->logout();
    
    Security::jsonResponse(true, 'Logged out successfully', [], 200);
    
} catch (Exception $e) {
    error_log('Logout Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'Logout failed', [], 500);
}

?>