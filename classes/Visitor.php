<?php
/**
 * ACAMMS - Visitor Management Class
 * Handles visitor registration, tracking, and management
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Reference.php';
require_once 'AuditLog.php';
require_once 'Security.php';

class Visitor {
    private $db;
    private $reference;
    private $audit;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->reference = new Reference();
        $this->audit = new AuditLog();
    }

    /**
     * Register a new visitor
     * @param array $data Visitor data
     * @return array|false Visitor data with reference or false on failure
     */
    public function register($data) {
        // Validate required fields
        $required = ['full_name', 'phone', 'company', 'purpose', 'visit_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $this->audit->log('visitor_register', 'failure', 'Missing required field: ' . $field);
                return false;
            }
        }

        // Validate inputs
        if (!Security::validateInput($data['full_name'], 'name')) {
            $this->audit->log('visitor_register', 'failure', 'Invalid full name');
            return false;
        }

        if (!Security::validateInput($data['phone'], 'phone')) {
            $this->audit->log('visitor_register', 'failure', 'Invalid phone number');
            return false;
        }

        if (!Security::validateInput($data['company'], 'company')) {
            $this->audit->log('visitor_register', 'failure', 'Invalid company name');
            return false;
        }

        // Validate email if provided
        if (!empty($data['email']) && !Security::validateInput($data['email'], 'email')) {
            $this->audit->log('visitor_register', 'failure', 'Invalid email');
            return false;
        }

        // Valid purposes
        $valid_purposes = ['meeting', 'inspection', 'delivery', 'collection', 'workshop', 'slipway_up', 'slipway_down', 'jetty', 'dry_dock', 'emergency', 'maintenance', 'training', 'other'];
        if (!in_array($data['purpose'], $valid_purposes)) {
            $this->audit->log('visitor_register', 'failure', 'Invalid purpose');
            return false;
        }

        try {
            // Generate unique reference number
            $ref_number = $this->reference->generate();

            // Get arrival time
            $arrival_time = $data['arrival_time'] ?? date('Y-m-d H:i:s');

            // Calculate correction window expiry (1 minute from now)
            $correction_window_expires = date('Y-m-d H:i:s', time() + (VISITOR_CORRECTION_WINDOW_MINUTES * 60));

            // Prepare data for insert
            $insert_data = [
                'reference_number' => $ref_number,
                'full_name' => Security::sanitizeInput($data['full_name'], 'name'),
                'phone' => Security::sanitizeInput($data['phone'], 'phone'),
                'email' => isset($data['email']) ? Security::sanitizeInput($data['email'], 'email') : null,
                'nationality' => $data['nationality'] ?? null,
                'company' => Security::sanitizeInput($data['company'], 'company'),
                'purpose' => $data['purpose'],
                'destination' => $data['destination'] ?? null,
                'arrival_mode' => $data['arrival_mode'] ?? null,
                'expected_duration' => isset($data['expected_duration']) ? intval($data['expected_duration']) : null,
                'host_employee' => $data['host_employee'] ?? null,
                'visit_date' => $data['visit_date'],
                'arrival_time' => $arrival_time,
                'visitor_status' => 'active',
                'ip_address' => Security::getClientIP(),
                'correction_window_expires' => $correction_window_expires
            ];

            // Insert visitor
            $visitor_id = $this->db->insert('visitors', $insert_data);

            $this->audit->logVisitorActivity('visitor_register', $visitor_id, 'Visitor registered', ['reference' => $ref_number]);

            // Get inserted visitor data
            $visitor = $this->getById($visitor_id);
            
            return $visitor;

        } catch (Exception $e) {
            $this->audit->log('visitor_register', 'failure', $e->getMessage());
            error_log('Visitor Registration Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get visitor by ID
     * @param int $id Visitor ID
     * @return array|null Visitor data
     */
    public function getById($id) {
        return $this->db->selectOne('SELECT * FROM visitors WHERE id = ?', [$id]);
    }

    /**
     * Get visitor by reference number
     * @param string $reference Reference number
     * @return array|null Visitor data
     */
    public function getByReference($reference) {
        if (!Reference::validate($reference)) {
            return null;
        }
        return $this->db->selectOne('SELECT * FROM visitors WHERE reference_number = ?', [$reference]);
    }

    /**
     * Mark visitor exit
     * @param int $visitor_id Visitor ID
     * @param int $security_officer_id Security officer ID
     * @param string $remarks Exit remarks (optional)
     * @return bool True if successful
     */
    public function markExit($visitor_id, $security_officer_id, $remarks = '') {
        try {
            $now = date('Y-m-d H:i:s');
            
            $update_data = [
                'departure_time' => $now,
                'visitor_status' => 'exited',
                'security_officer_exit' => $security_officer_id,
                'exit_remarks' => $remarks ?: null
            ];

            $this->db->update('visitors', $update_data, ['id' => $visitor_id]);

            $this->audit->logVisitorActivity('visitor_exit', $visitor_id, 'Visitor marked as exited', ['officer_id' => $security_officer_id]);

            return true;

        } catch (Exception $e) {
            $this->audit->log('visitor_exit', 'failure', $e->getMessage());
            return false;
        }
    }

    /**
     * Correct visitor information (within 1-minute window)
     * @param int $visitor_id Visitor ID
     * @param array $corrections Corrections data
     * @return bool True if successful
     */
    public function correct($visitor_id, $corrections) {
        try {
            $visitor = $this->getById($visitor_id);
            
            if (!$visitor) {
                return false;
            }

            // Check if still within correction window
            if (strtotime($visitor['correction_window_expires']) < time()) {
                $this->audit->logVisitorActivity('visitor_correct', $visitor_id, 'Correction window expired', []);
                return false;
            }

            $update_data = [];
            $old_values = [];
            $new_values = [];

            // Only allow certain fields to be corrected
            $allowed_fields = ['full_name', 'phone', 'email', 'company', 'purpose', 'nationality'];

            foreach ($corrections as $field => $value) {
                if (!in_array($field, $allowed_fields)) {
                    continue;
                }

                $old_values[$field] = $visitor[$field];
                
                if ($field === 'full_name') {
                    if (!Security::validateInput($value, 'name')) continue;
                    $update_data[$field] = Security::sanitizeInput($value, 'name');
                } elseif ($field === 'phone') {
                    if (!Security::validateInput($value, 'phone')) continue;
                    $update_data[$field] = Security::sanitizeInput($value, 'phone');
                } elseif ($field === 'email') {
                    if (!empty($value) && !Security::validateInput($value, 'email')) continue;
                    $update_data[$field] = Security::sanitizeInput($value, 'email');
                } elseif ($field === 'company') {
                    if (!Security::validateInput($value, 'company')) continue;
                    $update_data[$field] = Security::sanitizeInput($value, 'company');
                } else {
                    $update_data[$field] = $value;
                }

                $new_values[$field] = $update_data[$field];
            }

            if (empty($update_data)) {
                return false;
            }

            // Increment correction count
            $update_data['corrected_count'] = $visitor['corrected_count'] + 1;

            $this->db->update('visitors', $update_data, ['id' => $visitor_id]);

            // Log each correction
            foreach ($old_values as $field => $old_val) {
                $this->db->insert('visitor_corrections', [
                    'visitor_id' => $visitor_id,
                    'field_name' => $field,
                    'old_value' => $old_val,
                    'new_value' => $new_values[$field] ?? null
                ]);
            }

            $this->audit->logVisitorActivity('visitor_correct', $visitor_id, 'Visitor information corrected', $old_values);

            return true;

        } catch (Exception $e) {
            $this->audit->log('visitor_correct', 'failure', $e->getMessage());
            return false;
        }
    }

    /**
     * Search visitors
     * @param string $query Search query
     * @param string $search_field Field to search (reference, name, phone, company, purpose, etc.)
     * @param int $page Page number
     * @param int $limit Items per page
     * @return array Matching visitors
     */
    public function search($query, $search_field = 'all', $page = 1, $limit = ITEMS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        $query = trim($query);

        $sql = 'SELECT * FROM visitors WHERE 1=1';
        $params = [];

        if ($search_field === 'all') {
            // Search across multiple fields
            $sql .= ' AND (reference_number LIKE ? OR full_name LIKE ? OR phone LIKE ? OR company LIKE ?)';
            $search_param = '%' . $query . '%';
            $params = [$search_param, $search_param, $search_param, $search_param];
        } else {
            // Search specific field
            $sql .= ' AND ' . $search_field . ' LIKE ?';
            $params = ['%' . $query . '%'];
        }

        $sql .= ' ORDER BY arrival_time DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->select($sql, $params);
    }

    /**
     * Filter visitors by criteria
     * @param array $filters Filters (date_from, date_to, status, purpose, company)
     * @param int $page Page number
     * @param int $limit Items per page
     * @return array Visitors
     */
    public function filter($filters = [], $page = 1, $limit = ITEMS_PER_PAGE) {
        $offset = ($page - 1) * $limit;

        $sql = 'SELECT * FROM visitors WHERE 1=1';
        $params = [];

        if (isset($filters['date_from']) && !empty($filters['date_from'])) {
            $sql .= ' AND visit_date >= ?';
            $params[] = $filters['date_from'];
        }

        if (isset($filters['date_to']) && !empty($filters['date_to'])) {
            $sql .= ' AND visit_date <= ?';
            $params[] = $filters['date_to'];
        }

        if (isset($filters['status']) && !empty($filters['status'])) {
            $sql .= ' AND visitor_status = ?';
            $params[] = $filters['status'];
        }

        if (isset($filters['purpose']) && !empty($filters['purpose'])) {
            $sql .= ' AND purpose = ?';
            $params[] = $filters['purpose'];
        }

        if (isset($filters['company']) && !empty($filters['company'])) {
            $sql .= ' AND company LIKE ?';
            $params[] = '%' . $filters['company'] . '%';
        }

        $sql .= ' ORDER BY arrival_time DESC LIMIT ? OFFSET ?';
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->select($sql, $params);
    }

    /**
     * Count filtered visitors
     * @param array $filters Filters
     * @return int Count
     */
    public function countFiltered($filters = []) {
        $sql = 'SELECT COUNT(*) as count FROM visitors WHERE 1=1';
        $params = [];

        if (isset($filters['date_from']) && !empty($filters['date_from'])) {
            $sql .= ' AND visit_date >= ?';
            $params[] = $filters['date_from'];
        }

        if (isset($filters['date_to']) && !empty($filters['date_to'])) {
            $sql .= ' AND visit_date <= ?';
            $params[] = $filters['date_to'];
        }

        if (isset($filters['status']) && !empty($filters['status'])) {
            $sql .= ' AND visitor_status = ?';
            $params[] = $filters['status'];
        }

        if (isset($filters['purpose']) && !empty($filters['purpose'])) {
            $sql .= ' AND purpose = ?';
            $params[] = $filters['purpose'];
        }

        $result = $this->db->selectOne($sql, $params);
        return $result['count'] ?? 0;
    }

    /**
     * Get current occupancy (active visitors)
     * @return int Count of active visitors
     */
    public function getCurrentOccupancy() {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE visitor_status = 'active' AND departure_time IS NULL"
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get today's statistics
     * @return array Statistics
     */
    public function getTodayStats() {
        $today = date('Y-m-d');

        $total_arrivals = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE DATE(visit_date) = ?",
            [$today]
        );

        $total_exits = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE DATE(visit_date) = ? AND visitor_status = 'exited'",
            [$today]
        );

        $current_active = $this->getCurrentOccupancy();

        return [
            'total_arrivals' => $total_arrivals['count'] ?? 0,
            'total_exits' => $total_exits['count'] ?? 0,
            'current_active' => $current_active
        ];
    }

    /**
     * Get visitors by purpose
     * @param string $purpose Purpose
     * @param string $date Date (YYYY-MM-DD)
     * @return int Count
     */
    public function countByPurpose($purpose, $date = null) {
        $sql = "SELECT COUNT(*) as count FROM visitors WHERE purpose = ?";
        $params = [$purpose];

        if ($date) {
            $sql .= " AND DATE(visit_date) = ?";
            $params[] = $date;
        }

        $result = $this->db->selectOne($sql, $params);
        return $result['count'] ?? 0;
    }

    /**
     * Get average visit duration
     * @param string $date Date (YYYY-MM-DD)
     * @return int Average duration in minutes
     */
    public function getAverageDuration($date = null) {
        $sql = "SELECT AVG(TIMESTAMPDIFF(MINUTE, arrival_time, departure_time)) as avg_duration FROM visitors WHERE departure_time IS NOT NULL";
        $params = [];

        if ($date) {
            $sql .= " AND DATE(visit_date) = ?";
            $params[] = $date;
        }

        $result = $this->db->selectOne($sql, $params);
        return $result['avg_duration'] ? round($result['avg_duration']) : 0;
    }

    /**
     * Export visitors to CSV
     * @param array $filters Filters
     * @return string CSV data
     */
    public function exportToCSV($filters = []) {
        $visitors = $this->filter($filters, 1, 10000);
        
        $csv = "Reference,Name,Phone,Email,Company,Purpose,Date,Arrival Time,Departure Time,Duration (min),Status\n";
        
        foreach ($visitors as $v) {
            $duration = '';
            if ($v['departure_time']) {
                $duration = round((strtotime($v['departure_time']) - strtotime($v['arrival_time'])) / 60);
            }

            $csv .= '"' . $v['reference_number'] . '","' . $v['full_name'] . '","' . $v['phone'] . '","' . $v['email'] . '","' . $v['company'] . '","' . $v['purpose'] . '","' . $v['visit_date'] . '","' . $v['arrival_time'] . '","' . $v['departure_time'] . '","' . $duration . '","' . $v['visitor_status'] . "\"\n";
        }

        return $csv;
    }
}

?>