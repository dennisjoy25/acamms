<?php
/**
 * ACAMMS - Analytics Helper Class
 * Calculations and aggregations for dashboard and reports
 */

class Analytics {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Get visitor statistics for date range
     */
    public function getVisitorStats($dateFrom = null, $dateTo = null) {
        if (!$dateFrom) $dateFrom = date('Y-m-d', strtotime('-30 days'));
        if (!$dateTo) $dateTo = date('Y-m-d');

        return [
            'total_visitors' => $this->countVisitors($dateFrom, $dateTo),
            'total_exits' => $this->countExits($dateFrom, $dateTo),
            'avg_duration' => $this->getAverageDuration($dateFrom, $dateTo),
            'unique_companies' => $this->countUniqueCompanies($dateFrom, $dateTo),
            'peak_hour' => $this->getPeakHour($dateFrom, $dateTo),
            'busiest_day' => $this->getBusiestDay($dateFrom, $dateTo),
        ];
    }

    /**
     * Count total visitors
     */
    private function countVisitors($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ?",
            [$dateFrom, $dateTo]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Count total exits
     */
    private function countExits($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ? AND departure_time IS NOT NULL",
            [$dateFrom, $dateTo]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get average visit duration in minutes
     */
    public function getAverageDuration($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT AVG(TIMESTAMPDIFF(MINUTE, arrival_time, departure_time)) as avg_duration 
             FROM visitors 
             WHERE visit_date BETWEEN ? AND ? AND departure_time IS NOT NULL",
            [$dateFrom, $dateTo]
        );
        return round($result['avg_duration'] ?? 0);
    }

    /**
     * Count unique companies
     */
    private function countUniqueCompanies($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT COUNT(DISTINCT company) as count FROM visitors WHERE visit_date BETWEEN ? AND ?",
            [$dateFrom, $dateTo]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get peak hour
     */
    private function getPeakHour($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT HOUR(arrival_time) as hour, COUNT(*) as count 
             FROM visitors WHERE visit_date BETWEEN ? AND ? 
             GROUP BY HOUR(arrival_time) 
             ORDER BY count DESC LIMIT 1",
            [$dateFrom, $dateTo]
        );
        return $result ? sprintf('%02d:00', $result['hour']) : '-';
    }

    /**
     * Get busiest day
     */
    private function getBusiestDay($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT visit_date, COUNT(*) as count 
             FROM visitors WHERE visit_date BETWEEN ? AND ? 
             GROUP BY visit_date 
             ORDER BY count DESC LIMIT 1",
            [$dateFrom, $dateTo]
        );
        return $result ? $result['visit_date'] : '-';
    }

    /**
     * Get hourly breakdown
     */
    public function getHourlyBreakdown($dateFrom, $dateTo) {
        $data = $this->db->select(
            "SELECT HOUR(arrival_time) as hour, COUNT(*) as count 
             FROM visitors WHERE visit_date BETWEEN ? AND ? 
             GROUP BY HOUR(arrival_time) ORDER BY hour",
            [$dateFrom, $dateTo]
        );

        $hourly = array_fill(0, 24, 0);
        foreach ($data as $row) {
            $hourly[$row['hour']] = $row['count'];
        }

        return $hourly;
    }

    /**
     * Get daily breakdown
     */
    public function getDailyBreakdown($dateFrom, $dateTo) {
        return $this->db->select(
            "SELECT visit_date, COUNT(*) as count FROM visitors 
             WHERE visit_date BETWEEN ? AND ? 
             GROUP BY visit_date ORDER BY visit_date",
            [$dateFrom, $dateTo]
        );
    }

    /**
     * Get purpose breakdown
     */
    public function getPurposeBreakdown($dateFrom, $dateTo) {
        return $this->db->select(
            "SELECT purpose, COUNT(*) as count FROM visitors 
             WHERE visit_date BETWEEN ? AND ? 
             GROUP BY purpose ORDER BY count DESC",
            [$dateFrom, $dateTo]
        );
    }

    /**
     * Get company breakdown
     */
    public function getCompanyBreakdown($dateFrom, $dateTo, $limit = 10) {
        return $this->db->select(
            "SELECT company, COUNT(*) as count FROM visitors 
             WHERE visit_date BETWEEN ? AND ? 
             GROUP BY company ORDER BY count DESC LIMIT ?",
            [$dateFrom, $dateTo, $limit]
        );
    }

    /**
     * Get vehicle statistics
     */
    public function getVehicleStats($dateFrom = null, $dateTo = null) {
        if (!$dateFrom) $dateFrom = date('Y-m-d', strtotime('-30 days'));
        if (!$dateTo) $dateTo = date('Y-m-d');

        return [
            'total_entries' => $this->countVehicleEntries($dateFrom, $dateTo),
            'total_exits' => $this->countVehicleExits($dateFrom, $dateTo),
            'by_type' => $this->getVehicleByType($dateFrom, $dateTo),
            'by_category' => $this->getVehicleByCategory($dateFrom, $dateTo),
        ];
    }

    /**
     * Count vehicle entries
     */
    private function countVehicleEntries($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM vehicles WHERE DATE(entry_time) BETWEEN ? AND ?",
            [$dateFrom, $dateTo]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Count vehicle exits
     */
    private function countVehicleExits($dateFrom, $dateTo) {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM vehicles WHERE DATE(exit_time) BETWEEN ? AND ? AND exit_time IS NOT NULL",
            [$dateFrom, $dateTo]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get vehicles by type
     */
    private function getVehicleByType($dateFrom, $dateTo) {
        return $this->db->select(
            "SELECT vehicle_type, COUNT(*) as count FROM vehicles 
             WHERE DATE(entry_time) BETWEEN ? AND ? 
             GROUP BY vehicle_type ORDER BY count DESC",
            [$dateFrom, $dateTo]
        );
    }

    /**
     * Get vehicles by category
     */
    private function getVehicleByCategory($dateFrom, $dateTo) {
        return $this->db->select(
            "SELECT vehicle_category, COUNT(*) as count FROM vehicles 
             WHERE DATE(entry_time) BETWEEN ? AND ? 
             GROUP BY vehicle_category ORDER BY count DESC",
            [$dateFrom, $dateTo]
        );
    }

    /**
     * Get trend data
     */
    public function getTrendData($metric = 'visitors', $days = 30) {
        $startDate = date('Y-m-d', strtotime("-{$days} days"));
        $endDate = date('Y-m-d');

        if ($metric === 'visitors') {
            return $this->getDailyBreakdown($startDate, $endDate);
        } elseif ($metric === 'vehicles') {
            return $this->db->select(
                "SELECT DATE(entry_time) as date, COUNT(*) as count FROM vehicles 
                 WHERE DATE(entry_time) BETWEEN ? AND ? 
                 GROUP BY DATE(entry_time) ORDER BY date",
                [$startDate, $endDate]
            );
        }

        return [];
    }

    /**
     * Get anomalies or suspicious activity
     */
    public function getAnomalies($limit = 10) {
        return $this->db->select(
            "SELECT * FROM audit_logs 
             WHERE status = 'failure' OR action LIKE '%error%' OR action LIKE '%unauthorized%' 
             ORDER BY created_at DESC LIMIT ?",
            [$limit]
        );
    }

    /**
     * Generate summary report
     */
    public function generateSummary($dateFrom, $dateTo) {
        return [
            'period' => "{$dateFrom} to {$dateTo}",
            'generated_at' => date('Y-m-d H:i:s'),
            'visitors' => $this->getVisitorStats($dateFrom, $dateTo),
            'vehicles' => $this->getVehicleStats($dateFrom, $dateTo),
            'purposes' => $this->getPurposeBreakdown($dateFrom, $dateTo),
            'top_companies' => $this->getCompanyBreakdown($dateFrom, $dateTo, 5),
        ];
    }
}

?>