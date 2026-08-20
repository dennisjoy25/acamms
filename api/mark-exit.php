<?php
/**
 * ACAMMS - Mark Visitor Exit API
 * POST endpoint for marking visitor departures
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'User.php';
require_once 'Visitor.php';
require_once 'AuditLog.php';

// Set security headers
Security::setSecurityHeaders();
header('Content-Type: application/json');

// Require authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    Security::jsonResponse(false, 'Unauthorized', [], 401);
}

// Only allow POST requests
if (!Security::isPostRequest()) {
    http_response_code(405);
    Security::jsonResponse(false, 'Method not allowed', [], 405);
}

try {
    // Get POST data
    $post_data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate CSRF token
    $security = new Security();
    if (isset($post_data['csrf_token'])) {
        if (!$security->validateCSRFToken($post_data['csrf_token'], $_SESSION['user_id'] ?? null)) {
            http_response_code(403);
            Security::jsonResponse(false, 'Invalid security token', [], 403);
        }
    }

    // Validate required fields
    if (empty($post_data['visitor_id']) && empty($post_data['reference_number'])) {
        http_response_code(400);
        Security::jsonResponse(false, 'Visitor ID or Reference Number is required', [], 400);
    }

    // Initialize classes
    $visitor_mgr = new Visitor();
    $audit = new AuditLog();

    // Get visitor
    $visitor = null;
    if (isset($post_data['reference_number'])) {
        $visitor = $visitor_mgr->getByReference($post_data['reference_number']);
    } elseif (isset($post_data['visitor_id'])) {
        $visitor = $visitor_mgr->getById($post_data['visitor_id']);
    }

    if (!$visitor) {
        http_response_code(404);
        Security::jsonResponse(false, 'Visitor not found', [], 404);
    }

    // Check if visitor is already exited
    if ($visitor['visitor_status'] === 'exited') {
        Security::jsonResponse(false, 'Visitor has already exited', ['reference' => $visitor['reference_number']], 200);
        exit;
    }

    // Mark exit
    $security_officer_id = $_SESSION['user_id'] ?? null;
    $remarks = $post_data['remarks'] ?? '';

    if (!$visitor_mgr->markExit($visitor['id'], $security_officer_id, $remarks)) {
        http_response_code(500);
        Security::jsonResponse(false, 'Failed to mark visitor exit', [], 500);
    }

    // Get updated visitor data
    $updated_visitor = $visitor_mgr->getById($visitor['id']);

    // Calculate duration
    $arrival = new DateTime($updated_visitor['arrival_time']);
    $departure = new DateTime($updated_visitor['departure_time']);
    $duration = $departure->diff($arrival);
    $duration_minutes = ($duration->h * 60) + $duration->i;

    // Prepare response
    $response_data = [
        'reference_number' => $updated_visitor['reference_number'],
        'visitor_name' => $updated_visitor['full_name'],
        'company' => $updated_visitor['company'],
        'arrival_time' => $updated_visitor['arrival_time'],
        'departure_time' => $updated_visitor['departure_time'],
        'duration_minutes' => $duration_minutes,
        'duration_formatted' => sprintf('%d hrs %d mins', floor($duration_minutes / 60), $duration_minutes % 60),
        'status' => $updated_visitor['visitor_status']
    ];

    // Log exit in audit trail
    $audit->logVisitorActivity('visitor_exit_marked', $visitor['id'], 'Visitor exit marked by ' . ($_SESSION['username'] ?? 'Officer'), [
        'duration' => $duration_minutes,
        'remarks' => $remarks
    ]);

    // Send success response
    Security::jsonResponse(true, 'Visitor exit recorded successfully', $response_data, 200);

} catch (Exception $e) {
    error_log('Mark Exit Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'An error occurred. Please try again.', [], 500);
}

?>