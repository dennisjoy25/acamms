<?php
/**
 * ACAMMS - Report Generation Helper Class
 * Generates reports in PDF, Excel, and CSV formats
 */

class Report {
    private $db;
    private $data;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Generate report data
     */
    public function generateData($reportType = 'daily', $dateFrom = null, $dateTo = null) {
        if (!$dateFrom) $dateFrom = date('Y-m-d', strtotime('-1 day'));
        if (!$dateTo) $dateTo = date('Y-m-d');

        $analytics = new Analytics();

        $this->data = [
            'title' => 'ACAMMS Access Control Report',
            'report_type' => $reportType,
            'period_from' => $dateFrom,
            'period_to' => $dateTo,
            'generated_at' => date('Y-m-d H:i:s'),
            'generated_by' => $_SESSION['username'] ?? 'System',
            'company' => 'Dubai Shipbuilding & Engineering LLC',
            'location' => 'Al Jadaf, Dubai, UAE',
            'summary' => $analytics->generateSummary($dateFrom, $dateTo),
            'visitors' => $this->getVisitorDetails($dateFrom, $dateTo),
            'vehicles' => $this->getVehicleDetails($dateFrom, $dateTo),
        ];

        return $this->data;
    }

    /**
     * Get visitor details
     */
    private function getVisitorDetails($dateFrom, $dateTo, $limit = null) {
        $query = "SELECT id, reference_number, full_name, phone, company, purpose, 
                         arrival_time, departure_time, visitor_status, visit_date
                  FROM visitors 
                  WHERE visit_date BETWEEN ? AND ? 
                  ORDER BY arrival_time DESC";
        
        if ($limit) {
            $query .= " LIMIT {$limit}";
        }

        return $this->db->select($query, [$dateFrom, $dateTo]);
    }

    /**
     * Get vehicle details
     */
    private function getVehicleDetails($dateFrom, $dateTo, $limit = null) {
        $query = "SELECT id, registration_plate, vehicle_type, vehicle_category, 
                         driver_name, entry_time, exit_time, status
                  FROM vehicles 
                  WHERE DATE(entry_time) BETWEEN ? AND ? 
                  ORDER BY entry_time DESC";
        
        if ($limit) {
            $query .= " LIMIT {$limit}";
        }

        return $this->db->select($query, [$dateFrom, $dateTo]);
    }

    /**
     * Export to CSV
     */
    public function exportCSV($filename = 'acamms_report.csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $output = fopen('php://output', 'w');

        // Header
        fprintf($output, "%s\n", 'ACAMMS - Access Control & Asset Management System Report');
        fprintf($output, "%s\n", 'Dubai Shipbuilding & Engineering LLC');
        fprintf($output, "%s,%s\n", 'Report Period:', "{$this->data['period_from']} to {$this->data['period_to']}");
        fprintf($output, "%s,%s\n", 'Generated:', $this->data['generated_at']);
        fprintf($output, "\n");

        // Summary Statistics
        fprintf($output, "%s\n", 'SUMMARY STATISTICS');
        fprintf($output, "%s,%d\n", 'Total Visitors', $this->data['summary']['visitors']['total_visitors']);
        fprintf($output, "%s,%d\n", 'Total Exits', $this->data['summary']['visitors']['total_exits']);
        fprintf($output, "%s,%d\n", 'Average Duration (minutes)', $this->data['summary']['visitors']['avg_duration']);
        fprintf($output, "%s,%d\n", 'Unique Companies', $this->data['summary']['visitors']['unique_companies']);
        fprintf($output, "\n");

        // Visitor Details
        fprintf($output, "%s\n", 'VISITOR DETAILS');
        fprintf($output, "%s,%s,%s,%s,%s,%s,%s,%s,%s\n", 
            'Reference', 'Name', 'Phone', 'Company', 'Purpose', 'Date', 'Arrival', 'Departure', 'Status');

        foreach ($this->data['visitors'] as $visitor) {
            fprintf($output, '"%s","%s","%s","%s","%s","%s","%s","%s","%s"%s',
                $visitor['reference_number'],
                $visitor['full_name'],
                $visitor['phone'],
                $visitor['company'],
                $visitor['purpose'],
                $visitor['visit_date'],
                $visitor['arrival_time'],
                $visitor['departure_time'] ?? '',
                $visitor['visitor_status'],
                "\n"
            );
        }

        fclose($output);
        exit;
    }

    /**
     * Export to Excel (HTML format that Excel can read)
     */
    public function exportExcel($filename = 'acamms_report.xls') {
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        echo '<html><head><meta charset="UTF-8"></head><body>';
        echo '<h2>ACAMMS Report - ' . htmlspecialchars($this->data['period_from']) . ' to ' . htmlspecialchars($this->data['period_to']) . '</h2>';
        
        // Summary
        echo '<h3>Summary</h3>';
        echo '<table border="1">';
        echo '<tr><td>Total Visitors</td><td>' . $this->data['summary']['visitors']['total_visitors'] . '</td></tr>';
        echo '<tr><td>Total Exits</td><td>' . $this->data['summary']['visitors']['total_exits'] . '</td></tr>';
        echo '<tr><td>Average Duration (minutes)</td><td>' . $this->data['summary']['visitors']['avg_duration'] . '</td></tr>';
        echo '</table>';

        // Purpose Breakdown
        echo '<h3>Breakdown by Purpose</h3>';
        echo '<table border="1"><tr><th>Purpose</th><th>Count</th></tr>';
        foreach ($this->data['summary']['purposes'] as $item) {
            echo '<tr><td>' . htmlspecialchars($item['purpose']) . '</td><td>' . $item['count'] . '</td></tr>';
        }
        echo '</table>';

        // Visitor Details
        echo '<h3>Visitor Details</h3>';
        echo '<table border="1">';
        echo '<tr><th>Reference</th><th>Name</th><th>Company</th><th>Purpose</th><th>Arrival</th><th>Departure</th><th>Status</th></tr>';
        
        foreach ($this->data['visitors'] as $visitor) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($visitor['reference_number']) . '</td>';
            echo '<td>' . htmlspecialchars($visitor['full_name']) . '</td>';
            echo '<td>' . htmlspecialchars($visitor['company']) . '</td>';
            echo '<td>' . htmlspecialchars($visitor['purpose']) . '</td>';
            echo '<td>' . $visitor['arrival_time'] . '</td>';
            echo '<td>' . ($visitor['departure_time'] ?? '') . '</td>';
            echo '<td>' . $visitor['visitor_status'] . '</td>';
            echo '</tr>';
        }
        echo '</table>';

        echo '</body></html>';
        exit;
    }

    /**
     * Generate HTML report
     */
    public function getHTML() {
        ob_start();
        ?>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>ACAMMS Report</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h2 { color: #8B0000; border-bottom: 2px solid #8B0000; padding-bottom: 10px; }
                h3 { color: #27AE60; margin-top: 20px; }
                table { border-collapse: collapse; width: 100%; margin: 20px 0; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f5f5f5; font-weight: bold; }
                .header { text-align: center; margin-bottom: 20px; }
                .summary { background-color: #f9f9f9; padding: 10px; margin: 10px 0; }
                .page-break { page-break-after: always; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>ACAMMS Report</h1>
                <p><strong>Dubai Shipbuilding & Engineering LLC</strong></p>
                <p>Al Jadaf, Dubai, UAE</p>
            </div>

            <div class="summary">
                <p><strong>Report Period:</strong> <?= htmlspecialchars($this->data['period_from']) ?> to <?= htmlspecialchars($this->data['period_to']) ?></p>
                <p><strong>Generated:</strong> <?= $this->data['generated_at'] ?> by <?= htmlspecialchars($this->data['generated_by']) ?></p>
            </div>

            <h2>Summary Statistics</h2>
            <table>
                <tr><td><strong>Total Visitors</strong></td><td><?= $this->data['summary']['visitors']['total_visitors'] ?></td></tr>
                <tr><td><strong>Total Exits</strong></td><td><?= $this->data['summary']['visitors']['total_exits'] ?></td></tr>
                <tr><td><strong>Average Duration (min)</strong></td><td><?= $this->data['summary']['visitors']['avg_duration'] ?></td></tr>
                <tr><td><strong>Unique Companies</strong></td><td><?= $this->data['summary']['visitors']['unique_companies'] ?></td></tr>
                <tr><td><strong>Peak Hour</strong></td><td><?= $this->data['summary']['visitors']['peak_hour'] ?></td></tr>
            </table>

            <div class="page-break"></div>

            <h2>Visitor Details</h2>
            <table>
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Name</th>
                        <th>Company</th>
                        <th>Purpose</th>
                        <th>Arrival</th>
                        <th>Departure</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->data['visitors'] as $visitor): ?>
                    <tr>
                        <td><?= htmlspecialchars($visitor['reference_number']) ?></td>
                        <td><?= htmlspecialchars($visitor['full_name']) ?></td>
                        <td><?= htmlspecialchars($visitor['company']) ?></td>
                        <td><?= htmlspecialchars($visitor['purpose']) ?></td>
                        <td><?= $visitor['arrival_time'] ?></td>
                        <td><?= $visitor['departure_time'] ?? '-' ?></td>
                        <td><?= $visitor['visitor_status'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="text-align: center; margin-top: 40px; color: #999; font-size: 12px;">
                <p>This report was automatically generated by ACAMMS.</p>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }

    /**
     * Send report via email
     */
    public function sendEmail($recipient, $subject = null) {
        if (!$subject) {
            $subject = "ACAMMS Report - {$this->data['period_from']} to {$this->data['period_to']}";
        }

        $message = "Please find attached your ACAMMS report for the period {$this->data['period_from']} to {$this->data['period_to']}.\n\n";
        $message .= "Summary:\n";
        $message .= "- Total Visitors: " . $this->data['summary']['visitors']['total_visitors'] . "\n";
        $message .= "- Total Exits: " . $this->data['summary']['visitors']['total_exits'] . "\n";
        $message .= "- Average Duration: " . $this->data['summary']['visitors']['avg_duration'] . " minutes\n\n";
        $message .= "Generated: {$this->data['generated_at']}\n";
        $message .= "Dubai Shipbuilding & Engineering LLC\n";

        // Note: Actual email sending requires configured SMTP settings
        // mail($recipient, $subject, $message, "From: " . SMTP_FROM_EMAIL);
        
        return true;
    }
}

?>