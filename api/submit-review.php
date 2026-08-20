<?php
/**
 * ACAMMS - Review Submission API
 * POST endpoint for visitor feedback
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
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
    // Rate limiting
    $security = new Security();
    $ip = Security::getClientIP();
    $rate_limit = $security->checkRateLimit('submit_review', $ip);

    if ($rate_limit['limited']) {
        http_response_code(429);
        Security::jsonResponse(false, 'Too many submissions. Please try again later.', [], 429);
    }

    // Get POST data
    $post_data = json_decode(file_get_contents('php://input'), true) ?: $_POST;

    // Validate inputs
    if (empty($post_data['overall_rating']) || !is_numeric($post_data['overall_rating'])) {
        http_response_code(400);
        Security::jsonResponse(false, 'Overall rating is required', [], 400);
    }

    $overall_rating = intval($post_data['overall_rating']);
    if ($overall_rating < 1 || $overall_rating > 5) {
        http_response_code(400);
        Security::jsonResponse(false, 'Rating must be between 1 and 5', [], 400);
    }

    // Prepare review data
    $db = Database::getInstance();
    $audit = new AuditLog();

    $review_data = [
        'reference_number' => $post_data['reference_number'] ?? null,
        'visitor_email' => $post_data['visitor_email'] ?? null,
        'overall_rating' => $overall_rating,
        'facilities_rating' => intval($post_data['facilities_rating'] ?? 3),
        'safety_rating' => intval($post_data['safety_rating'] ?? 3),
        'staff_rating' => intval($post_data['staff_rating'] ?? 3),
        'process_rating' => intval($post_data['process_rating'] ?? 3),
        'communication_rating' => intval($post_data['communication_rating'] ?? 3),
        'comments' => isset($post_data['comments']) ? substr($post_data['comments'], 0, 2000) : null,
        'review_status' => 'pending'
    ];

    // Validate email if provided
    if ($review_data['visitor_email'] && !Security::validateInput($review_data['visitor_email'], 'email')) {
        http_response_code(400);
        Security::jsonResponse(false, 'Invalid email address', [], 400);
    }

    // Validate ratings
    $rating_fields = ['facilities_rating', 'safety_rating', 'staff_rating', 'process_rating', 'communication_rating'];
    foreach ($rating_fields as $field) {
        $rating = intval($post_data[$field] ?? 3);
        if ($rating < 1 || $rating > 5) {
            $review_data[$field] = max(1, min($rating, 5));
        }
    }

    // Insert review
    $review_id = $db->insert('reviews', $review_data);

    if (!$review_id) {
        http_response_code(500);
        Security::jsonResponse(false, 'Failed to submit review', [], 500);
    }

    // Log review submission
    $audit->log('review_submitted', 'success', 'Review submitted', [
        'review_id' => $review_id,
        'rating' => $overall_rating,
        'ip_address' => $ip
    ]);

    // Prepare response
    $response_data = [
        'review_id' => $review_id,
        'status' => 'pending',
        'message' => 'Thank you for your feedback! Your review will be published after moderation.',
        'submission_time' => date('Y-m-d H:i:s')
    ];

    Security::jsonResponse(true, 'Review submitted successfully', $response_data, 201);

} catch (Exception $e) {
    error_log('Review Submission Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'An error occurred. Please try again later.', [], 500);
}

?>