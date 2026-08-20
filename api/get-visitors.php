<?php
/**
 * ACAMMS - Visitors API
 * GET endpoint for searching and filtering visitors
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'Visitor.php';

// Require authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    Security::jsonResponse(false, 'Unauthorized', [], 401);
}

// Set security headers
Security::setSecurityHeaders();
header('Content-Type: application/json');

try {
    // Get query parameters
    $query = trim($_GET['q'] ?? '');
    $search_field = $_GET['field'] ?? 'all';
    $filter_type = $_GET['type'] ?? 'search'; // search, filter
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? ITEMS_PER_PAGE);
    
    // Clamp page and limit
    $page = max(1, $page);
    $limit = max(1, min($limit, 100));

    $visitor = new Visitor();
    $results = [];
    $total_count = 0;

    if ($filter_type === 'search' && !empty($query)) {
        // Search mode
        $results = $visitor->search($query, $search_field, $page, $limit);
        
        // Count total results for pagination
        $db = Database::getInstance();
        if ($search_field === 'all') {
            $search_param = '%' . $query . '%';
            $count_result = $db->selectOne(
                'SELECT COUNT(*) as count FROM visitors WHERE reference_number LIKE ? OR full_name LIKE ? OR phone LIKE ? OR company LIKE ?',
                [$search_param, $search_param, $search_param, $search_param]
            );
        } else {
            $count_result = $db->selectOne(
                'SELECT COUNT(*) as count FROM visitors WHERE ' . $search_field . ' LIKE ?',
                ['%' . $query . '%']
            );
        }
        $total_count = $count_result['count'] ?? 0;

    } elseif ($filter_type === 'filter') {
        // Filter mode
        $filters = [
            'date_from' => $_GET['date_from'] ?? null,
            'date_to' => $_GET['date_to'] ?? null,
            'status' => $_GET['status'] ?? null,
            'purpose' => $_GET['purpose'] ?? null,
            'company' => $_GET['company'] ?? null
        ];

        $results = $visitor->filter($filters, $page, $limit);
        $total_count = $visitor->countFiltered($filters);

    } else {
        // No search or filter - return recent visitors
        $results = $visitor->filter([], $page, $limit);
        $total_count = $visitor->countFiltered([]);
    }

    // Format results
    $formatted_results = array_map(function($v) {
        $duration = '';
        if ($v['departure_time']) {
            $duration = round((strtotime($v['departure_time']) - strtotime($v['arrival_time'])) / 60);
        } else {
            $duration = round((time() - strtotime($v['arrival_time'])) / 60);
        }

        return [
            'id' => $v['id'],
            'reference' => $v['reference_number'],
            'name' => $v['full_name'],
            'phone' => $v['phone'],
            'company' => $v['company'],
            'purpose' => $v['purpose'],
            'arrival_time' => $v['arrival_time'],
            'departure_time' => $v['departure_time'],
            'duration_minutes' => $duration,
            'status' => $v['visitor_status'],
            'date' => $v['visit_date']
        ];
    }, $results);

    // Calculate pagination
    $total_pages = ceil($total_count / $limit);

    $response_data = [
        'visitors' => $formatted_results,
        'pagination' => [
            'current_page' => $page,
            'per_page' => $limit,
            'total_items' => $total_count,
            'total_pages' => $total_pages
        ],
        'search_query' => $query,
        'filter_type' => $filter_type
    ];

    Security::jsonResponse(true, 'Visitors retrieved', $response_data, 200);

} catch (Exception $e) {
    error_log('Get Visitors Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'Failed to retrieve visitors', [], 500);
}

?>