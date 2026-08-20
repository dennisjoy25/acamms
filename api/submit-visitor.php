<?php
/**
 * ACAMMS - Visitor Registration API
 * POST endpoint for registering new visitors
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'Visitor.php';
require_once 'Vehicle.php';
require_once 'QRCode.php';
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

    // Rate limiting check
    $security = new Security();
    $ip = Security::getClientIP();
    $rate_limit = $security->checkRateLimit('visitor_registration', $ip);

    if ($rate_limit['limited']) {
        http_response_code(429);
        Security::jsonResponse(false, 'Too many requests. Please try again later.', [], 429);
    }

    // Validate CSRF token if provided
    if (isset($post_data['csrf_token'])) {
        if (!$security->validateCSRFToken($post_data['csrf_token'])) {
            http_response_code(403);
            Security::jsonResponse(false, 'Invalid security token', [], 403);
        }
    }

    // Initialize classes
    $visitor = new Visitor();
    $qrcode = new QRCode();
    $audit = new AuditLog();

    // Prepare visitor data
    $visitor_data = [
        'full_name' => $post_data['full_name'] ?? '',
        'phone' => $post_data['phone'] ?? '',
        'email' => $post_data['email'] ?? '',
        'nationality' => $post_data['nationality'] ?? '',
        'company' => $post_data['company'] ?? '',
        'purpose' => $post_data['purpose'] ?? '',
        'destination' => $post_data['destination'] ?? '',
        'arrival_mode' => $post_data['arrival_mode'] ?? '',
        'expected_duration' => $post_data['expected_duration'] ?? null,
        'host_employee' => $post_data['host_employee'] ?? '',
        'visit_date' => $post_data['visit_date'] ?? date('Y-m-d')
    ];

    // Register visitor
    $registered_visitor = $visitor->register($visitor_data);

    if (!$registered_visitor) {
        http_response_code(400);
        Security::jsonResponse(false, 'Failed to register visitor. Please check your information and try again.', [], 400);
    }

    // Register vehicle if provided
    $vehicle_data = null;
    if (isset($post_data['vehicle_type']) && !empty($post_data['vehicle_type'])) {
        $vehicle = new Vehicle();
        $vehicle_info = [
            'vehicle_type' => $post_data['vehicle_type'],
            'registration_plate' => $post_data['registration_plate'] ?? '',
            'driver_name' => $post_data['driver_name'] ?? '',
            'driver_license' => $post_data['driver_license'] ?? '',
            'visitor_category' => $post_data['visitor_category'] ?? 'visitor',
            'expected_duration' => $post_data['expected_duration'] ?? null,
            'host_employee' => $post_data['host_employee'] ?? '',
            'remarks' => $post_data['vehicle_remarks'] ?? ''
        ];

        if (isset($post_data['gps_latitude']) && isset($post_data['gps_longitude'])) {
            $vehicle_info['gps_latitude'] = $post_data['gps_latitude'];
            $vehicle_info['gps_longitude'] = $post_data['gps_longitude'];
        }

        $vehicle_id = $vehicle->register($registered_visitor['id'], $vehicle_info);
        if ($vehicle_id) {
            $vehicle_data = ['id' => $vehicle_id, 'type' => $post_data['vehicle_type']];
        }
    }

    // Generate QR code
    $qr_html = '';
    if (QR_CODE_ENABLED) {
        $qr_html = $qrcode->getHTML($registered_visitor['reference_number'], 150);
    }

    // Prepare response
    $response_data = [
        'reference_number' => $registered_visitor['reference_number'],
        'full_name' => $registered_visitor['full_name'],
        'company' => $registered_visitor['company'],
        'purpose' => $registered_visitor['purpose'],
        'arrival_time' => $registered_visitor['arrival_time'],
        'correction_window_expires' => $registered_visitor['correction_window_expires'],
        'qr_code' => $qr_html,
        'qr_url' => $qrcode->getURL($registered_visitor['reference_number'], 150),
        'vehicle' => $vehicle_data,
        'message' => 'Please save this reference number. You have 1 minute to correct any information.'
    ];

    // Log successful registration
    $audit->logVisitorActivity('visitor_registered', $registered_visitor['id'], 'Visitor successfully registered', [
        'reference' => $registered_visitor['reference_number'],
        'ip_address' => $ip
    ]);

    // Send success response
    Security::jsonResponse(true, 'Visitor registered successfully', $response_data, 200);

} catch (Exception $e) {
    error_log('Visitor Registration Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'An error occurred. Please try again later.', [], 500);
}

?>