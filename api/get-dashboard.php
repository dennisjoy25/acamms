<?php
/**
 * ACAMMS - Dashboard API
 * GET endpoint for real-time dashboard data
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'User.php';
require_once 'Visitor.php';
require_once 'Vehicle.php';

// Require authentication
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    Security::jsonResponse(false, 'Unauthorized', [], 401);
}

// Set security headers
Security::setSecurityHeaders();
header('Content-Type: application/json');

try {
    // Initialize classes
    $visitor = new Visitor();
    $vehicle = new Vehicle();
    $db = Database::getInstance();

    // Get statistics
    $today = date('Y-m-d');
    
    // Visitor stats
    $visitor_stats = $visitor->getTodayStats();
    $current_occupancy = $visitor->getCurrentOccupancy();
    
    // Vehicle stats
    $vehicle_stats = $vehicle->getTodayStats();
    $vehicle_occupancy = $vehicle->getCurrentOnsite();

    // Get active visitors (real-time occupancy)
    $active_visitors = $db->select(
        "SELECT id, reference_number, full_name, company, purpose, arrival_time FROM visitors WHERE visitor_status = 'active' AND departure_time IS NULL ORDER BY arrival_time DESC LIMIT 20",
        []
    );

    // Get recent activities (last 50 actions)
    $recent_activities = $db->select(
        "SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE DATE(a.created_at) = ? ORDER BY a.created_at DESC LIMIT 50",
        [$today]
    );

    // Get peak hours data
    $peak_hours = $db->select(
        "SELECT HOUR(arrival_time) as hour, COUNT(*) as count FROM visitors WHERE DATE(visit_date) = ? GROUP BY HOUR(arrival_time) ORDER BY hour",
        [$today]
    );

    // Get purpose breakdown
    $purpose_breakdown = $db->select(
        "SELECT purpose, COUNT(*) as count FROM visitors WHERE DATE(visit_date) = ? GROUP BY purpose ORDER BY count DESC",
        [$today]
    );

    // Get company breakdown (top 10)
    $top_companies = $db->select(
        "SELECT company, COUNT(*) as count FROM visitors WHERE DATE(visit_date) = ? GROUP BY company ORDER BY count DESC LIMIT 10",
        [$today]
    );

    // Prepare dashboard data
    $dashboard_data = [
        'today' => $today,
        'current_time' => date('Y-m-d H:i:s'),
        'occupancy' => [
            'visitors_total_arrived' => $visitor_stats['total_arrivals'],
            'visitors_total_exited' => $visitor_stats['total_exits'],
            'visitors_currently_active' => $current_occupancy,
            'vehicles_total_entered' => $vehicle_stats['total_entries'],
            'vehicles_total_exited' => $vehicle_stats['total_exits'],
            'vehicles_currently_onsite' => $vehicle_occupancy
        ],
        'active_visitors' => array_map(function($v) {
            return [
                'id' => $v['id'],
                'reference' => $v['reference_number'],
                'name' => $v['full_name'],
                'company' => $v['company'],
                'purpose' => $v['purpose'],
                'arrival_time' => $v['arrival_time'],
                'duration_minutes' => round((time() - strtotime($v['arrival_time'])) / 60)
            ];
        }, $active_visitors),
        'recent_activities' => array_map(function($a) {
            return [
                'id' => $a['id'],
                'timestamp' => $a['created_at'],
                'user' => $a['username'],
                'action' => $a['action'],
                'status' => $a['status'],
                'description' => $a['description']
            ];
        }, $recent_activities),
        'peak_hours' => $peak_hours,
        'purpose_breakdown' => $purpose_breakdown,
        'top_companies' => $top_companies,
        'permissions' => ROLE_PERMISSIONS[$_SESSION['role']] ?? []
    ];

    // Send response
    Security::jsonResponse(true, 'Dashboard data retrieved', $dashboard_data, 200);

} catch (Exception $e) {
    error_log('Dashboard Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'Failed to retrieve dashboard data', [], 500);
}

?>