<?php
/**
 * ACAMMS - Vehicle Management Class
 * Handles vehicle registration and tracking
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'AuditLog.php';

class Vehicle {
    private $db;
    private $audit;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->audit = new AuditLog();
    }

    /**
     * Register a vehicle
     * @param int $visitor_id Visitor ID
     * @param array $data Vehicle data
     * @return int|false Vehicle ID or false on failure
     */
    public function register($visitor_id, $data) {
        // Validate required fields
        $required = ['vehicle_type'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }

        // Valid vehicle types
        $valid_types = ['car', 'suv', 'pickup', 'truck', 'bus', 'motorcycle', 'forklift', 'crane', 'trailer', 'other'];
        if (!in_array($data['vehicle_type'], $valid_types)) {
            return false;
        }

        // Valid visitor categories
        $valid_categories = ['employee', 'contractor', 'supplier', 'visitor'];
        if (isset($data['visitor_category']) && !in_array($data['visitor_category'], $valid_categories)) {
            return false;
        }

        try {
            $insert_data = [
                'visitor_id' => $visitor_id,
                'vehicle_type' => $data['vehicle_type'],
                'registration_plate' => $data['registration_plate'] ?? null,
                'driver_name' => $data['driver_name'] ?? null,
                'driver_license' => $data['driver_license'] ?? null,
                'visitor_category' => $data['visitor_category'] ?? 'visitor',
                'expected_duration' => isset($data['expected_duration']) ? intval($data['expected_duration']) : null,
                'host_employee' => $data['host_employee'] ?? null,
                'gps_latitude' => isset($data['gps_latitude']) ? floatval($data['gps_latitude']) : null,
                'gps_longitude' => isset($data['gps_longitude']) ? floatval($data['gps_longitude']) : null,
                'entry_time' => date('Y-m-d H:i:s'),
                'vehicle_status' => 'entered',
                'remarks' => $data['remarks'] ?? null
            ];

            $vehicle_id = $this->db->insert('vehicles', $insert_data);
            $this->audit->log('vehicle_register', 'success', 'Vehicle registered', ['visitor_id' => $visitor_id, 'vehicle_id' => $vehicle_id]);

            return $vehicle_id;

        } catch (Exception $e) {
            $this->audit->log('vehicle_register', 'failure', $e->getMessage(), ['visitor_id' => $visitor_id]);
            return false;
        }
    }

    /**
     * Get vehicle by ID
     * @param int $id Vehicle ID
     * @return array|null Vehicle data
     */
    public function getById($id) {
        return $this->db->selectOne('SELECT * FROM vehicles WHERE id = ?', [$id]);
    }

    /**
     * Get vehicles for visitor
     * @param int $visitor_id Visitor ID
     * @return array Vehicles
     */
    public function getByVisitor($visitor_id) {
        return $this->db->select('SELECT * FROM vehicles WHERE visitor_id = ? ORDER BY entry_time DESC', [$visitor_id]);
    }

    /**
     * Mark vehicle exit
     * @param int $vehicle_id Vehicle ID
     * @param string $remarks Exit remarks (optional)
     * @return bool True if successful
     */
    public function markExit($vehicle_id, $remarks = '') {
        try {
            $update_data = [
                'exit_time' => date('Y-m-d H:i:s'),
                'vehicle_status' => 'exited',
                'remarks' => $remarks ?: null
            ];

            $this->db->update('vehicles', $update_data, ['id' => $vehicle_id]);
            $this->audit->log('vehicle_exit', 'success', 'Vehicle marked as exited', ['vehicle_id' => $vehicle_id]);

            return true;

        } catch (Exception $e) {
            $this->audit->log('vehicle_exit', 'failure', $e->getMessage());
            return false;
        }
    }

    /**
     * Get current vehicles on-site
     * @return int Count
     */
    public function getCurrentOnsite() {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM vehicles WHERE vehicle_status = 'entered' AND exit_time IS NULL"
        );
        return $result['count'] ?? 0;
    }

    /**
     * Search vehicles
     * @param string $query Search query
     * @param string $search_field Field to search
     * @return array Matching vehicles
     */
    public function search($query, $search_field = 'all') {
        $query = trim($query);

        if ($search_field === 'all') {
            $sql = 'SELECT v.*, vis.reference_number, vis.full_name FROM vehicles v JOIN visitors vis ON v.visitor_id = vis.id WHERE v.registration_plate LIKE ? OR v.driver_name LIKE ? OR vis.full_name LIKE ?';
            $params = ['%' . $query . '%', '%' . $query . '%', '%' . $query . '%'];
        } else {
            $sql = 'SELECT v.*, vis.reference_number, vis.full_name FROM vehicles v JOIN visitors vis ON v.visitor_id = vis.id WHERE v.' . $search_field . ' LIKE ?';
            $params = ['%' . $query . '%'];
        }

        $sql .= ' ORDER BY v.entry_time DESC LIMIT 100';
        return $this->db->select($sql, $params);
    }

    /**
     * Get vehicles by type
     * @param string $type Vehicle type
     * @param string $date Date filter (optional)
     * @return int Count
     */
    public function countByType($type, $date = null) {
        $sql = "SELECT COUNT(*) as count FROM vehicles WHERE vehicle_type = ?";
        $params = [$type];

        if ($date) {
            $sql .= " AND DATE(entry_time) = ?";
            $params[] = $date;
        }

        $result = $this->db->selectOne($sql, $params);
        return $result['count'] ?? 0;
    }

    /**
     * Get vehicles by category
     * @param string $category Visitor category
     * @param string $date Date filter (optional)
     * @return int Count
     */
    public function countByCategory($category, $date = null) {
        $sql = "SELECT COUNT(*) as count FROM vehicles WHERE visitor_category = ?";
        $params = [$category];

        if ($date) {
            $sql .= " AND DATE(entry_time) = ?";
            $params[] = $date;
        }

        $result = $this->db->selectOne($sql, $params);
        return $result['count'] ?? 0;
    }

    /**
     * Get today's vehicle statistics
     * @return array Statistics
     */
    public function getTodayStats() {
        $today = date('Y-m-d');

        $total_entries = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM vehicles WHERE DATE(entry_time) = ?",
            [$today]
        );

        $total_exits = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM vehicles WHERE DATE(entry_time) = ? AND vehicle_status = 'exited'",
            [$today]
        );

        $current_onsite = $this->getCurrentOnsite();

        return [
            'total_entries' => $total_entries['count'] ?? 0,
            'total_exits' => $total_exits['count'] ?? 0,
            'current_onsite' => $current_onsite
        ];
    }

    /**
     * Export vehicles to CSV
     * @param array $filters Filters (date_from, date_to, type, status)
     * @return string CSV data
     */
    public function exportToCSV($filters = []) {
        $sql = 'SELECT v.*, vis.reference_number, vis.full_name FROM vehicles v JOIN visitors vis ON v.visitor_id = vis.id WHERE 1=1';
        $params = [];

        if (isset($filters['date_from'])) {
            $sql .= ' AND DATE(v.entry_time) >= ?';
            $params[] = $filters['date_from'];
        }

        if (isset($filters['date_to'])) {
            $sql .= ' AND DATE(v.entry_time) <= ?';
            $params[] = $filters['date_to'];
        }

        if (isset($filters['type'])) {
            $sql .= ' AND v.vehicle_type = ?';
            $params[] = $filters['type'];
        }

        if (isset($filters['status'])) {
            $sql .= ' AND v.vehicle_status = ?';
            $params[] = $filters['status'];
        }

        $sql .= ' ORDER BY v.entry_time DESC';
        $vehicles = $this->db->select($sql, $params);

        $csv = "Reference,Visitor,Vehicle Type,Registration,Driver,Category,Entry Time,Exit Time,Status\n";

        foreach ($vehicles as $v) {
            $csv .= '"' . $v['reference_number'] . '","' . $v['full_name'] . '","' . $v['vehicle_type'] . '","' . $v['registration_plate'] . '","' . $v['driver_name'] . '","' . $v['visitor_category'] . '","' . $v['entry_time'] . '","' . $v['exit_time'] . '","' . $v['vehicle_status'] . "\"\n";
        }

        return $csv;
    }

    /**
     * Flag suspicious vehicle
     * @param int $vehicle_id Vehicle ID
     * @param string $reason Reason for flagging
     * @return bool
     */
    public function flag($vehicle_id, $reason = '') {
        try {
            $this->db->update('vehicles',
                ['vehicle_status' => 'flagged', 'remarks' => $reason ?: null],
                ['id' => $vehicle_id]
            );
            $this->audit->log('vehicle_flag', 'warning', 'Vehicle flagged', ['vehicle_id' => $vehicle_id, 'reason' => $reason]);
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

?>