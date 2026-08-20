<?php
/**
 * ACAMMS - Users List API
 * GET endpoint for retrieving users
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

try {
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? ITEMS_PER_PAGE);
    $search = trim($_GET['q'] ?? '');

    // Clamp values
    $page = max(1, $page);
    $limit = max(1, min($limit, 100));

    $db = Database::getInstance();

    // Get users
    if (!empty($search)) {
        // Search mode
        $search_param = '%' . $search . '%';
        $users = $db->select(
            "SELECT id, username, full_name, email, phone, role, status, last_login, created_at FROM users WHERE username LIKE ? OR full_name LIKE ? OR email LIKE ? ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$search_param, $search_param, $search_param, $limit, ($page - 1) * $limit]
        );

        $count_result = $db->selectOne(
            "SELECT COUNT(*) as count FROM users WHERE username LIKE ? OR full_name LIKE ? OR email LIKE ?",
            [$search_param, $search_param, $search_param]
        );
    } else {
        // Normal pagination
        $users = $db->query('users',
            ['id', 'username', 'full_name', 'email', 'phone', 'role', 'status', 'last_login', 'created_at'],
            [],
            ['created_at DESC'],
            $limit,
            ($page - 1) * $limit
        );

        $count_result = $db->selectOne("SELECT COUNT(*) as count FROM users");
    }

    $total_count = $count_result['count'] ?? 0;
    $total_pages = ceil($total_count / $limit);

    // Format users
    $formatted_users = array_map(function($u) {
        return [
            'id' => $u['id'],
            'username' => $u['username'],
            'full_name' => $u['full_name'],
            'email' => $u['email'],
            'phone' => $u['phone'],
            'role' => $u['role'],
            'status' => $u['status'],
            'last_login' => $u['last_login'],
            'created_at' => $u['created_at']
        ];
    }, $users);

    $response_data = [
        'users' => $formatted_users,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total_items' => $total_count,
            'total_pages' => $total_pages
        ]
    ];

    Security::jsonResponse(true, 'Users retrieved', $response_data, 200);

} catch (Exception $e) {
    error_log('Get Users Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'Failed to retrieve users', [], 500);
}

?>