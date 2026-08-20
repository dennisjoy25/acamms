<?php
/**
 * ACAMMS - Delete User API
 * POST endpoint for deleting users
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
    $current_user_id = $_SESSION['user_id'] ?? null;

    // Prevent self-deletion
    if ($user_id === $current_user_id) {
        http_response_code(400);
        Security::jsonResponse(false, 'You cannot delete your own account', [], 400);
    }

    // Check if user exists
    $target_user = $user_mgr->getById($user_id);
    if (!$target_user) {
        http_response_code(404);
        Security::jsonResponse(false, 'User not found', [], 404);
    }

    // Delete user
    if (!$user_mgr->delete($user_id)) {
        http_response_code(500);
        Security::jsonResponse(false, 'Failed to delete user', [], 500);
    }

    $response_data = [
        'deleted_user_id' => $user_id,
        'deleted_username' => $target_user['username'],
        'message' => 'User deleted successfully'
    ];

    Security::jsonResponse(true, 'User deleted', $response_data, 200);

} catch (Exception $e) {
    error_log('Delete User Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'An error occurred', [], 500);
}

?>