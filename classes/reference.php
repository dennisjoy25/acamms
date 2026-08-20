<?php
/**
 * ACAMMS - Reference Number Generator
 * Generates unique, collision-proof reference numbers in format: DSBE-YYYYMMDD-HHMMSS-XXXX
 */

require_once 'config.php';
require_once 'db.php';

class Reference {
    private $db;
    private $prefix = REFERENCE_PREFIX; // DSBE

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Generate a new unique reference number
     * Format: DSBE-YYYYMMDD-HHMMSS-XXXX
     * Where XXXX is a sequential counter (0001-9999) reset daily
     * 
     * @return string Unique reference number
     * @throws Exception If unable to generate after 9999 attempts
     */
    public function generate() {
        $max_attempts = 10000; // 0000-9999 gives us 10000 possible values per second
        $attempt = 0;

        while ($attempt < $max_attempts) {
            $reference = $this->buildReference($attempt);

            // Check if reference exists
            if (!$this->exists($reference)) {
                return $reference;
            }

            $attempt++;
        }

        throw new Exception('Unable to generate unique reference number after ' . $max_attempts . ' attempts');
    }

    /**
     * Build reference number with attempt counter
     * @param int $counter Sequential counter (0-9999)
     * @return string Reference number
     */
    private function buildReference($counter = 0) {
        $date_part = date('Ymd'); // YYYYMMDD
        $time_part = date('His'); // HHMMSS
        $counter_part = str_pad($counter, 4, '0', STR_PAD_LEFT); // XXXX (0001-9999)

        return sprintf('%s-%s-%s-%s', $this->prefix, $date_part, $time_part, $counter_part);
    }

    /**
     * Check if reference exists in database
     * @param string $reference Reference number
     * @return bool True if exists
     */
    private function exists($reference) {
        $result = $this->db->selectOne(
            'SELECT id FROM visitors WHERE reference_number = ?',
            [$reference]
        );
        return $result !== null;
    }

    /**
     * Validate reference number format
     * @param string $reference Reference to validate
     * @return bool True if valid format
     */
    public static function validate($reference) {
        // Format: DSBE-YYYYMMDD-HHMMSS-XXXX
        $pattern = '/^DSBE-\d{8}-\d{6}-\d{4}$/';
        return preg_match($pattern, $reference) === 1;
    }

    /**
     * Parse reference number
     * @param string $reference Reference number
     * @return array|false Parsed components or false if invalid
     */
    public static function parse($reference) {
        if (!self::validate($reference)) {
            return false;
        }

        $parts = explode('-', $reference);
        
        return [
            'prefix' => $parts[0],      // DSBE
            'date' => $parts[1],        // YYYYMMDD
            'time' => $parts[2],        // HHMMSS
            'sequence' => $parts[3],    // XXXX
            'full' => $reference
        ];
    }

    /**
     * Get reference date
     * @param string $reference Reference number
     * @return string|false Date in format YYYY-MM-DD or false
     */
    public static function getDate($reference) {
        $parsed = self::parse($reference);
        if (!$parsed) {
            return false;
        }

        $date = $parsed['date'];
        return substr($date, 0, 4) . '-' . substr($date, 4, 2) . '-' . substr($date, 6, 2);
    }

    /**
     * Get reference time
     * @param string $reference Reference number
     * @return string|false Time in format HH:MM:SS or false
     */
    public static function getTime($reference) {
        $parsed = self::parse($reference);
        if (!$parsed) {
            return false;
        }

        $time = $parsed['time'];
        return substr($time, 0, 2) . ':' . substr($time, 2, 2) . ':' . substr($time, 4, 2);
    }

    /**
     * Get total references generated today
     * @return int Count
     */
    public function getTodayCount() {
        $today = date('Ymd');
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE DATE_FORMAT(visit_date, '%Y%m%d') = ?",
            [$today]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get total references generated in date range
     * @param string $date_from Date from (YYYY-MM-DD)
     * @param string $date_to Date to (YYYY-MM-DD)
     * @return int Count
     */
    public function countInRange($date_from, $date_to) {
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE visit_date BETWEEN ? AND ?",
            [$date_from, $date_to]
        );
        return $result['count'] ?? 0;
    }

    /**
     * Get peak hour for reference generation
     * @param string $date Date (YYYY-MM-DD)
     * @return array|null Hour with most references generated
     */
    public function getPeakHour($date) {
        $result = $this->db->selectOne(
            "SELECT HOUR(arrival_time) as hour, COUNT(*) as count FROM visitors WHERE DATE(visit_date) = ? GROUP BY HOUR(arrival_time) ORDER BY count DESC LIMIT 1",
            [$date]
        );
        return $result;
    }

    /**
     * Generate QR code data for reference
     * @param string $reference Reference number
     * @return string QR code data (can be encoded to QR)
     */
    public function getQRData($reference) {
        // Return reference number - can be encoded to QR code
        return $reference;
    }

    /**
     * Export references in date range
     * @param string $date_from Date from (YYYY-MM-DD)
     * @param string $date_to Date to (YYYY-MM-DD)
     * @return array References
     */
    public function exportReferences($date_from, $date_to) {
        return $this->db->select(
            "SELECT reference_number, full_name, company, visit_date, arrival_time FROM visitors WHERE visit_date BETWEEN ? AND ? ORDER BY visit_date DESC, arrival_time DESC",
            [$date_from, $date_to]
        );
    }

    /**
     * Check reference by number
     * @param string $reference Reference number
     * @return array|null Visitor data or null
     */
    public function lookup($reference) {
        if (!self::validate($reference)) {
            return null;
        }

        return $this->db->selectOne(
            "SELECT * FROM visitors WHERE reference_number = ?",
            [$reference]
        );
    }

    /**
     * Get sequential count for time
     * Get how many references with same YYYYMMDD-HHMMSS exist
     * @return int Next sequential number
     */
    public function getNextSequence() {
        $now = date('Ymd-His'); // YYYYMMDD-HHMMSS
        $result = $this->db->selectOne(
            "SELECT COUNT(*) as count FROM visitors WHERE CONCAT(DATE_FORMAT(visit_date, '%Y%m%d'), '-', DATE_FORMAT(arrival_time, '%H%i%S')) = ?",
            [$now]
        );
        
        $count = ($result['count'] ?? 0) + 1;
        return min($count, 9999); // Cap at 9999
    }

    /**
     * Regenerate reference (if needed for correction window)
     * Old reference should be documented in audit trail
     * @param string $old_reference Old reference
     * @return string New reference
     */
    public function regenerate($old_reference) {
        // This should only happen within the 1-minute correction window
        return $this->generate();
    }
}

?>