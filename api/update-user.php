<?php
/**
 * ACAMMS - Update User API
 * POST endpoint for updating user information
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'User.php';

// Require authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    Security::jsonResponse(false, 'Unauthorized', [], 401);
}

// Check permission
$user_mgr = new User();
if (!$user_mgr->hasPermission('manage_users')) {
    http_response_code(403);
    Security::jsonResponse(false, 'Access denied', [], 403);
}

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

    // Validate user ID
    if (empty($post_data['user_id'])) {
        http_response_code(400);
        Security::jsonResponse(false, 'User ID is required', [], 400);
    }

    $user_id = intval($post_data['user_id']);

    // Get current user (for audit trail)
    $target_user = $user_mgr->getById($user_id);
    if (!$target_user) {
        http_response_code(404);
        Security::jsonResponse(false, 'User not found', [], 404);
    }

    // Prepare update data
    $update_data = [];

    if (isset($post_data['full_name'])) {
        if (!Security::validateInput($post_data['full_name'], 'name')) {
            http_response_code(400);
            Security::jsonResponse(false, 'Invalid full name', [], 400);
        }
        $update_data['full_name'] = Security::sanitizeInput($post_data['full_name'], 'name');
    }

    if (isset($post_data['email'])) {
        if (!Security::validateInput($post_data['email'], 'email')) {
            http_response_code(400);
            Security::jsonResponse(false, 'Invalid email', [], 400);
        }
        $update_data['email'] = Security::sanitizeInput($post_data['email'], 'email');
    }

    if (isset($post_data['phone'])) {
        if ($post_data['phone'] && !Security::validateInput($post_data['phone'], 'phone')) {
            http_response_code(400);
            Security::jsonResponse(false, 'Invalid phone', [], 400);
        }
        $update_data['phone'] = Security::sanitizeInput($post_data['phone'], 'phone');
    }

    if (isset($post_data['role'])) {
        $valid_roles = ['security_officer', 'supervisor', 'operations_manager', 'administrator', 'managing_director'];
        if (!in_array($post_data['role'], $valid_roles)) {
            http_response_code(400);
            Security::jsonResponse(false, 'Invalid role', [], 400);
        }
        $update_data['role'] = $post_data['role'];
    }

    if (isset($post_data['status'])) {
        $valid_statuses = ['active', 'inactive', 'suspended'];
        if (!in_array($post_data['status'], $valid_statuses)) {
            http_response_code(400);
            Security::jsonResponse(false, 'Invalid status', [], 400);
        }
        $update_data['status'] = $post_data['status'];
    }

    if (isset($post_data['password']) && !empty($post_data['password'])) {
        if (strlen($post_data['password']) < PASSWORD_MIN_LENGTH) {
            http_response_code(400);
            Security::jsonResponse(false, 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters', [], 400);
        }
        $update_data['password'] = $post_data['password'];
    }

    if (empty($update_data)) {
        http_response_code(400);
        Security::jsonResponse(false, 'No data to update', [], 400);
    }

    // Update user
    if (!$user_mgr->update($user_id, $update_data)) {
        http_response_code(500);
        Security::jsonResponse(false, 'Failed to update user', [], 500);
    }

    // Get updated user
    $updated_user = $user_mgr->getById($user_id);

    $response_data = [
        'id' => $updated_user['id'],
        'username' => $updated_user['username'],
        'full_name' => $updated_user['full_name'],
        'email' => $updated_user['email'],
        'phone' => $updated_user['phone'],
        'role' => $updated_user['role'],
        'status' => $updated_user['status']
    ];

    Security::jsonResponse(true, 'User updated successfully', $response_data, 200);

} catch (Exception $e) {
    error_log('Update User Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'An error occurred', [], 500);
}

?>