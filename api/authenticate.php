<?php
/**
 * ACAMMS - User Authentication API
 * POST endpoint for user login
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'User.php';
require_once 'AuditLog.php';

// Set security headers
Security::setSecurityHeaders();
header('Content-Type: application/json');

// Only allow POST requests
if (!Security::isPostRequest()) {
    http_response_code(405);
    Security::jsonResponse(false, 'Method not allowed', [], 405);
}

try {
    // Get POST data
    $post_data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate required fields
    if (empty($post_data['username']) || empty($post_data['password'])) {
        http_response_code(400);
        Security::jsonResponse(false, 'Username and password are required', [], 400);
    }

    // Rate limiting check
    $security = new Security();
    $ip = Security::getClientIP();
    $username = $post_data['username'];
    
    $rate_limit = $security->checkRateLimit('login_' . $username, $ip);
    if ($rate_limit['limited']) {
        http_response_code(429);
        Security::jsonResponse(false, 'Too many login attempts. Please try again later.', [
            'reset_time' => $rate_limit['reset_time']
        ], 429);
    }

    // Authenticate user
    $user = new User();
    $authenticated_user = $user->authenticate($post_data['username'], $post_data['password']);

    if (!$authenticated_user) {
        http_response_code(401);
        Security::jsonResponse(false, 'Invalid username or password', [], 401);
    }

    // Store session data
    $_SESSION['user_id'] = $authenticated_user['id'];
    $_SESSION['username'] = $authenticated_user['username'];
    $_SESSION['role'] = $authenticated_user['role'];
    $_SESSION['logged_in'] = true;

    // Prepare response (without sensitive data)
    $response_data = [
        'id' => $authenticated_user['id'],
        'username' => $authenticated_user['username'],
        'full_name' => $authenticated_user['full_name'],
        'email' => $authenticated_user['email'],
        'role' => $authenticated_user['role'],
        'session_token' => $authenticated_user['session_token'] ?? null,
        'permissions' => ROLE_PERMISSIONS[$authenticated_user['role']] ?? []
    ];

    // Generate CSRF token for session
    $csrf_token = $security->generateCSRFToken($authenticated_user['id']);

    $response_data['csrf_token'] = $csrf_token;

    // Send success response
    Security::jsonResponse(true, 'Login successful', $response_data, 200);

} catch (Exception $e) {
    error_log('Authentication Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'An error occurred during authentication', [], 500);
}

?>