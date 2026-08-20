<?php
/**
 * ACAMMS - Audit Logging Class
 * Tracks all system activities for security and compliance
 */

require_once 'config.php';
require_once 'db.php';

class AuditLog {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Log an action
     * @param string $action Action name (login, logout, user_create, visitor_register, etc.)
     * @param string $status success | failure | warning
     * @param string $description Description of action
     * @param array $additional Additional context data
     * @param int $entity_id Entity ID being affected
     * @param string $entity_type Entity type (user, visitor, vehicle, etc.)
     * @return bool True if logged
     */
    public function log($action, $status = 'success', $description = '', $additional = [], $entity_id = null, $entity_type = null) {
        try {
            $user_id = $_SESSION['user_id'] ?? null;
            
            // Get client info
            $ip = $this->getClientIP();
            $user_agent = substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 500);

            // Prepare additional context as JSON
            $additional_json = !empty($additional) ? json_encode($additional) : null;

            $this->db->insert('audit_logs', [
                'user_id' => $user_id,
                'action' => $action,
                'entity_type' => $entity_type,
                'entity_id' => $entity_id,
                'description' => $description,
                'ip_address' => $ip,
                'user_agent' => $user_agent,
                'status' => $status,
                'old_value' => $additional['old_value'] ?? null,
                'new_value' => $additional['new_value'] ?? null,
                'error_message' => $additional['error'] ?? null
            ]);

            return true;
        } catch (Exception $e) {
            error_log('Audit Log Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log visitor activity
     * @param string $action Action (register, exit, correction, etc.)
     * @param int $visitor_id Visitor ID
     * @param string $description Description
     * @param array $additional Additional data
     */
    public function logVisitorActivity($action, $visitor_id, $description = '', $additional = []) {
        $this->log($action, 'success', $description, $additional, $visitor_id, 'visitor');
    }

    /**
     * Log user activity
     * @param string $action Action (create, update, delete, etc.)
     * @param int $user_id User ID
     * @param string $description Description
     * @param array $changes Old/new values
     */
    public function logUserActivity($action, $user_id, $description = '', $changes = []) {
        $this->log($action, 'success', $description, $changes, $user_id, 'user');
    }

    /**
     * Get logs with filters
     * @param array $filters Filters (user_id, action, entity_type, status, date_from, date_to)
     * @param int $page Page number
     * @param int $limit Items per page
     * @return array Logs
     */
    public function getLogs($filters = [], $page = 1, $limit = ITEMS_PER_PAGE) {
        $query = 'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE 1=1';
        $params = [];

        // Apply filters
        if (isset($filters['user_id']) && !empty($filters['user_id'])) {
            $query .= ' AND a.user_id = ?';
            $params[] = $filters['user_id'];
        }

        if (isset($filters['action']) && !empty($filters['action'])) {
            $query .= ' AND a.action = ?';
            $params[] = $filters['action'];
        }

        if (isset($filters['entity_type']) && !empty($filters['entity_type'])) {
            $query .= ' AND a.entity_type = ?';
            $params[] = $filters['entity_type'];
        }

        if (isset($filters['status']) && !empty($filters['status'])) {
            $query .= ' AND a.status = ?';
            $params[] = $filters['status'];
        }

        if (isset($filters['date_from']) && !empty($filters['date_from'])) {
            $query .= ' AND DATE(a.created_at) >= ?';
            $params[] = $filters['date_from'];
        }

        if (isset($filters['date_to']) && !empty($filters['date_to'])) {
            $query .= ' AND DATE(a.created_at) <= ?';
            $params[] = $filters['date_to'];
        }

        // Add sorting and pagination
        $query .= ' ORDER BY a.created_at DESC LIMIT ? OFFSET ?';
        $offset = ($page - 1) * $limit;
        $params[] = $limit;
        $params[] = $offset;

        return $this->db->select($query, $params);
    }

    /**
     * Count logs with filters
     * @param array $filters Filters
     * @return int Total count
     */
    public function countLogs($filters = []) {
        $query = 'SELECT COUNT(*) as count FROM audit_logs WHERE 1=1';
        $params = [];

        if (isset($filters['user_id']) && !empty($filters['user_id'])) {
            $query .= ' AND user_id = ?';
            $params[] = $filters['user_id'];
        }

        if (isset($filters['action']) && !empty($filters['action'])) {
            $query .= ' AND action = ?';
            $params[] = $filters['action'];
        }

        if (isset($filters['entity_type']) && !empty($filters['entity_type'])) {
            $query .= ' AND entity_type = ?';
            $params[] = $filters['entity_type'];
        }

        if (isset($filters['status']) && !empty($filters['status'])) {
            $query .= ' AND status = ?';
            $params[] = $filters['status'];
        }

        $result = $this->db->selectOne($query, $params);
        return $result['count'] ?? 0;
    }

    /**
     * Get recent logs
     * @param int $limit Number of logs to fetch
     * @return array Recent logs
     */
    public function getRecent($limit = 50) {
        $query = 'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id ORDER BY a.created_at DESC LIMIT ?';
        return $this->db->select($query, [$limit]);
    }

    /**
     * Get user's activity
     * @param int $user_id User ID
     * @param int $days Days to look back
     * @return array User's logs
     */
    public function getUserActivity($user_id, $days = 7) {
        $query = 'SELECT * FROM audit_logs WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY) ORDER BY created_at DESC';
        return $this->db->select($query, [$user_id, $days]);
    }

    /**
     * Get activity for specific entity
     * @param string $entity_type Entity type
     * @param int $entity_id Entity ID
     * @return array Activity logs
     */
    public function getEntityActivity($entity_type, $entity_id) {
        $query = 'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE a.entity_type = ? AND a.entity_id = ? ORDER BY a.created_at DESC';
        return $this->db->select($query, [$entity_type, $entity_id]);
    }

    /**
     * Get suspicious activities
     * @param int $hours Hours to look back
     * @return array Failed actions
     */
    public function getSuspiciousActivity($hours = 24) {
        $query = 'SELECT a.*, u.username FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE a.status = "failure" AND a.created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR) ORDER BY a.created_at DESC';
        return $this->db->select($query, [$hours]);
    }

    /**
     * Count actions by type
     * @param string $action Action name
     * @param int $days Days to look back
     * @return int Count
     */
    public function countAction($action, $days = 1) {
        $query = 'SELECT COUNT(*) as count FROM audit_logs WHERE action = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)';
        $result = $this->db->selectOne($query, [$action, $days]);
        return $result['count'] ?? 0;
    }

    /**
     * Export logs to CSV
     * @param array $filters Filters
     * @return string CSV data
     */
    public function exportToCSV($filters = []) {
        $logs = $this->getLogs($filters, 1, 10000);
        
        $csv = "Timestamp,User,Action,Entity Type,Entity ID,Status,IP Address,Description\n";
        
        foreach ($logs as $log) {
            $csv .= '"' . $log['created_at'] . '","' . $log['username'] . '","' . $log['action'] . '","' . $log['entity_type'] . '","' . $log['entity_id'] . '","' . $log['status'] . '","' . $log['ip_address'] . '","' . str_replace('"', '""', $log['description']) . "\"\n";
        }

        return $csv;
    }

    /**
     * Clean old logs
     * @param int $days Days to keep
     * @return bool
     */
    public function cleanOldLogs($days = 90) {
        try {
            $this->db->execute('DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)', [$days]);
            return true;
        } catch (Exception $e) {
            error_log('Clean Logs Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get client IP
     * @return string
     */
    private function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

?>