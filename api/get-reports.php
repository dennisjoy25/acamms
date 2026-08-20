<?php
/**
 * ACAMMS - Reports API
 * GET endpoint for generating reports (PDF, Excel, CSV)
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
    die('Unauthorized');
}

// Check permission
$user = new User();
if (!$user->hasPermission('generate_reports')) {
    http_response_code(403);
    die('Access denied');
}

try {
    $report_type = $_GET['type'] ?? 'daily'; // daily, weekly, monthly
    $date_from = $_GET['date_from'] ?? date('Y-m-d', strtotime('-1 day'));
    $date_to = $_GET['date_to'] ?? date('Y-m-d');
    $format = $_GET['format'] ?? 'pdf'; // pdf, excel, csv

    $visitor = new Visitor();
    $vehicle = new Vehicle();
    $db = Database::getInstance();

    // Validate dates
    if (strtotime($date_from) > strtotime($date_to)) {
        $temp = $date_from;
        $date_from = $date_to;
        $date_to = $temp;
    }

    // Get data
    $filters = [
        'date_from' => $date_from,
        'date_to' => $date_to
    ];

    $visitors_data = $visitor->filter($filters, 1, 10000);
    $vehicles_data = $vehicle->exportToCSV($filters);

    // Calculate statistics
    $total_visitors = count($visitors_data);
    $total_exits = count(array_filter($visitors_data, fn($v) => $v['visitor_status'] === 'exited'));
    $avg_duration = $visitor->getAverageDuration();

    // Get breakdown by purpose
    $purpose_breakdown = $db->select(
        "SELECT purpose, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY purpose ORDER BY count DESC",
        [$date_from, $date_to]
    );

    // Get breakdown by company (top 10)
    $company_breakdown = $db->select(
        "SELECT company, COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? GROUP BY company ORDER BY count DESC LIMIT 10",
        [$date_from, $date_to]
    );

    if ($format === 'csv') {
        // CSV Export
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="acamms_report_' . $date_from . '_' . $date_to . '.csv"');
        
        // Output CSV
        echo "ACAMMS - Access Control & Asset Movement Management System\n";
        echo "Report Generated: " . date('Y-m-d H:i:s') . "\n";
        echo "Period: " . $date_from . " to " . $date_to . "\n\n";
        
        echo "SUMMARY STATISTICS\n";
        echo "Total Visitors Arrived," . $total_visitors . "\n";
        echo "Total Visitors Exited," . $total_exits . "\n";
        echo "Average Duration (minutes)," . $avg_duration . "\n\n";
        
        echo "BREAKDOWN BY PURPOSE\n";
        echo "Purpose,Count\n";
        foreach ($purpose_breakdown as $row) {
            echo $row['purpose'] . "," . $row['count'] . "\n";
        }
        
        echo "\nBREAKDOWN BY COMPANY (TOP 10)\n";
        echo "Company,Count\n";
        foreach ($company_breakdown as $row) {
            echo $row['company'] . "," . $row['count'] . "\n";
        }
        
        echo "\nVISITOR DETAILS\n";
        echo "Reference,Name,Phone,Company,Purpose,Date,Arrival Time,Departure Time,Duration (min),Status\n";
        
        foreach ($visitors_data as $v) {
            $duration = '';
            if ($v['departure_time']) {
                $duration = round((strtotime($v['departure_time']) - strtotime($v['arrival_time'])) / 60);
            }
            echo '"' . $v['reference_number'] . '","' . $v['full_name'] . '","' . $v['phone'] . '","' . $v['company'] . '","' . $v['purpose'] . '","' . $v['visit_date'] . '","' . $v['arrival_time'] . '","' . $v['departure_time'] . '","' . $duration . '","' . $v['visitor_status'] . "\"\n";
        }
        
        exit;

    } elseif ($format === 'excel') {
        // Excel Export (simple HTML table that Excel can read)
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="acamms_report_' . $date_from . '_' . $date_to . '.xls"');
        
        echo '<html><head><meta charset="UTF-8"></head><body>';
        echo '<h2>ACAMMS Report - ' . $date_from . ' to ' . $date_to . '</h2>';
        
        echo '<h3>Summary</h3>';
        echo '<table border="1">';
        echo '<tr><td>Total Visitors</td><td>' . $total_visitors . '</td></tr>';
        echo '<tr><td>Total Exited</td><td>' . $total_exits . '</td></tr>';
        echo '<tr><td>Average Duration (min)</td><td>' . $avg_duration . '</td></tr>';
        echo '</table>';
        
        echo '<h3>By Purpose</h3>';
        echo '<table border="1"><tr><th>Purpose</th><th>Count</th></tr>';
        foreach ($purpose_breakdown as $row) {
            echo '<tr><td>' . $row['purpose'] . '</td><td>' . $row['count'] . '</td></tr>';
        }
        echo '</table>';
        
        echo '<h3>Visitor Details</h3>';
        echo '<table border="1">';
        echo '<tr><th>Reference</th><th>Name</th><th>Company</th><th>Purpose</th><th>Arrival</th><th>Departure</th><th>Status</th></tr>';
        
        foreach ($visitors_data as $v) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($v['reference_number']) . '</td>';
            echo '<td>' . htmlspecialchars($v['full_name']) . '</td>';
            echo '<td>' . htmlspecialchars($v['company']) . '</td>';
            echo '<td>' . htmlspecialchars($v['purpose']) . '</td>';
            echo '<td>' . $v['arrival_time'] . '</td>';
            echo '<td>' . $v['departure_time'] . '</td>';
            echo '<td>' . $v['visitor_status'] . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
        echo '</body></html>';
        
        exit;

    } else {
        // PDF Response (return data - frontend will generate PDF)
        $report_data = [
            'title' => 'ACAMMS - Access Control Report',
            'period' => $date_from . ' to ' . $date_to,
            'generated_at' => date('Y-m-d H:i:s'),
            'summary' => [
                'total_visitors' => $total_visitors,
                'total_exited' => $total_exits,
                'avg_duration' => $avg_duration
            ],
            'purpose_breakdown' => $purpose_breakdown,
            'company_breakdown' => $company_breakdown,
            'visitors' => array_slice(array_map(function($v) {
                return [
                    'reference' => $v['reference_number'],
                    'name' => $v['full_name'],
                    'company' => $v['company'],
                    'purpose' => $v['purpose'],
                    'arrival' => $v['arrival_time'],
                    'departure' => $v['departure_time'],
                    'status' => $v['visitor_status']
                ];
            }, $visitors_data), 0, 100) // Limit to first 100 for preview
        ];

        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Report data retrieved',
            'data' => $report_data
        ]);
        exit;
    }

} catch (Exception $e) {
    error_log('Report Generation Error: ' . $e->getMessage());
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to generate report']);
    exit;
}

?>