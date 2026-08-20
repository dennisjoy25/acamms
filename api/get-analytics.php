<?php
/**
 * ACAMMS - Analytics API
 * GET endpoint for analytics data (charts, trends, statistics)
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

// Check permission
$user = new User();
if (!$user->hasPermission('view_analytics')) {
    http_response_code(403);
    Security::jsonResponse(false, 'Access denied', [], 403);
}

// Set security headers
Security::setSecurityHeaders();
header('Content-Type: application/json');

try {
    $metric = $_GET['metric'] ?? 'overview'; // overview, hourly, daily, weekly, monthly, purpose, company, vehicle_type
    $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-30 days'));
    $date_to = $_GET['date_to'] ?? date('Y-m-d');

    $db = Database::getInstance();
    $visitor = new Visitor();
    $vehicle = new Vehicle();

    $analytics = [];

    // Overview statistics
    if ($metric === 'overview' || $metric === 'all') {
        $total_visitors = $db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ?",
            [$date_from, $date_to]
        );
        
        $total_exited = $db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? AND visitor_status = 'exited'",
            [$date_from, $date_to]
        );
        
        $avg_duration = $visitor->getAverageDuration($date_from);
        
        $total_companies = $db->selectOne(
            "SELECT COUNT(DISTINCT company) as count FROM visitors WHERE visit_date BETWEEN ? AND ?",
            [$date_from, $date_to]
        );

        $analytics['overview'] = [
            'total_visitors' => $total_visitors['count'] ?? 0,
            'total_exited' => $total_exited['count'] ?? 0,
            'avg_duration_minutes' => $avg_duration,
            'unique_companies' => $total_companies['count'] ?? 0,
            'period' => $date_from . ' to ' . $date_to
        ];
    }

    // Hourly breakdown
    if ($metric === 'hourly' || $metric === 'all') {
        $hourly_data = $db->select(
            "SELECT HOUR(arrival_time) as hour, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY HOUR(arrival_time) ORDER BY hour",
            [$date_from, $date_to]
        );

        $hourly_array = array_fill(0, 24, 0);
        foreach ($hourly_data as $data) {
            $hourly_array[$data['hour']] = $data['count'];
        }

        $analytics['hourly'] = [
            'labels' => array_map(fn($h) => sprintf('%02d:00', $h), range(0, 23)),
            'data' => array_values($hourly_array)
        ];
    }

    // Daily breakdown
    if ($metric === 'daily' || $metric === 'all') {
        $daily_data = $db->select(
            "SELECT DATE(visit_date) as date, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY DATE(visit_date) ORDER BY date",
            [$date_from, $date_to]
        );

        $analytics['daily'] = [
            'labels' => array_map(fn($d) => $d['date'], $daily_data),
            'data' => array_map(fn($d) => $d['count'], $daily_data)
        ];
    }

    // Weekly breakdown
    if ($metric === 'weekly' || $metric === 'all') {
        $weekly_data = $db->select(
            "SELECT WEEK(visit_date) as week, YEAR(visit_date) as year, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY WEEK(visit_date), YEAR(visit_date) ORDER BY year, week",
            [$date_from, $date_to]
        );

        $analytics['weekly'] = [
            'labels' => array_map(fn($d) => 'W' . $d['week'] . '-' . $d['year'], $weekly_data),
            'data' => array_map(fn($d) => $d['count'], $weekly_data)
        ];
    }

    // Purpose breakdown
    if ($metric === 'purpose' || $metric === 'all') {
        $purpose_data = $db->select(
            "SELECT purpose, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY purpose ORDER BY count DESC",
            [$date_from, $date_to]
        );

        $analytics['purpose'] = [
            'labels' => array_map(fn($d) => $d['purpose'], $purpose_data),
            'data' => array_map(fn($d) => $d['count'], $purpose_data)
        ];
    }

    // Top companies
    if ($metric === 'company' || $metric === 'all') {
        $company_data = $db->select(
            "SELECT company, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY company ORDER BY count DESC LIMIT 10",
            [$date_from, $date_to]
        );

        $analytics['top_companies'] = [
            'labels' => array_map(fn($d) => $d['company'], $company_data),
            'data' => array_map(fn($d) => $d['count'], $company_data)
        ];
    }

    // Vehicle type breakdown
    if ($metric === 'vehicle_type' || $metric === 'all') {
        $vehicle_data = $db->select(
            "SELECT vehicle_type, COUNT(*) as count FROM vehicles WHERE DATE(entry_time) BETWEEN ? AND ? GROUP BY vehicle_type ORDER BY count DESC",
            [$date_from, $date_to]
        );

        $analytics['vehicle_types'] = [
            'labels' => array_map(fn($d) => $d['vehicle_type'], $vehicle_data),
            'data' => array_map(fn($d) => $d['count'], $vehicle_data)
        ];
    }

    // Peak hours
    if ($metric === 'all') {
        $peak_hour = $db->selectOne(
            "SELECT HOUR(arrival_time) as hour, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY HOUR(arrival_time) ORDER BY count DESC LIMIT 1",
            [$date_from, $date_to]
        );

        $analytics['peak_hour'] = $peak_hour ? [
            'hour' => sprintf('%02d:00', $peak_hour['hour']),
            'visitors' => $peak_hour['count']
        ] : null;
    }

    Security::jsonResponse(true, 'Analytics data retrieved', $analytics, 200);

} catch (Exception $e) {
    error_log('Analytics Error: ' . $e->getMessage());
    http_response_code(500);
    Security::jsonResponse(false, 'Failed to retrieve analytics', [], 500);
}

?>