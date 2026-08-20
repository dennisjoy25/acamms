<?php
/**
 * ACAMMS - Security Utilities Class
 * Handles CSRF tokens, XSS prevention, input validation, rate limiting
 */

require_once 'config.php';
require_once 'db.php';

class Security {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Generate CSRF token
     * @param int $user_id User ID (optional, for user-specific tokens)
     * @return string CSRF token
     */
    public function generateCSRFToken($user_id = null) {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', time() + CSRF_TOKEN_EXPIRY);
        
        try {
            $this->db->insert('csrf_tokens', [
                'user_id' => $user_id,
                'token' => $token,
                'expires_at' => $expires
            ]);
        } catch (Exception $e) {
            error_log('CSRF Token Generation Error: ' . $e->getMessage());
        }
        
        return $token;
    }

    /**
     * Validate CSRF token
     * @param string $token Token to validate
     * @param int $user_id User ID (optional)
     * @return bool True if valid
     */
    public function validateCSRFToken($token, $user_id = null) {
        if (empty($token)) {
            return false;
        }

        $query = 'SELECT id FROM csrf_tokens WHERE token = ? AND expires_at > NOW()';
        $params = [$token];
        
        if ($user_id) {
            $query .= ' AND user_id = ?';
            $params[] = $user_id;
        }

        $result = $this->db->selectOne($query, $params);
        
        if ($result) {
            // Token is valid, delete it (one-time use)
            $this->db->delete('csrf_tokens', ['id' => $result['id']]);
            return true;
        }

        return false;
    }

    /**
     * Clean up expired CSRF tokens
     */
    public function cleanExpiredCSRFTokens() {
        $this->db->delete('csrf_tokens', []);
        $this->db->execute('DELETE FROM csrf_tokens WHERE expires_at < NOW()', []);
    }

    /**
     * Escape output for XSS prevention
     * @param string $str String to escape
     * @return string Escaped string
     */
    public static function escapeOutput($str) {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Escape HTML entities
     * @param string $str String to escape
     * @return string Escaped string
     */
    public static function escapeHTML($str) {
        return htmlentities($str, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Validate input - whitelist approach
     * @param string $input Input to validate
     * @param string $type Type of validation (email, phone, name, number, date, text)
     * @return bool True if valid
     */
    public static function validateInput($input, $type = 'text') {
        $input = trim($input);

        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_VALIDATE_EMAIL) !== false;
            
            case 'phone':
                // Simple phone validation (10-20 digits, +, spaces, dashes)
                return preg_match('/^[\+]?[(]?[0-9]{1,4}[)]?[-\s\.]?[(]?[0-9]{1,4}[)]?[-\s\.]?[0-9]{1,9}$/', $input);
            
            case 'name':
                // Allow letters, spaces, hyphens
                return preg_match('/^[a-zA-Z\s\-\']{2,255}$/', $input);
            
            case 'company':
                // Allow letters, numbers, spaces, special chars
                return preg_match('/^[a-zA-Z0-9\s\-\.&,()]{2,255}$/', $input);
            
            case 'number':
                return is_numeric($input) || preg_match('/^[0-9]+$/', $input);
            
            case 'date':
                return preg_match('/^\d{4}-\d{2}-\d{2}$/', $input) && strtotime($input) !== false;
            
            case 'time':
                return preg_match('/^\d{2}:\d{2}$/', $input);
            
            case 'url':
                return filter_var($input, FILTER_VALIDATE_URL) !== false;
            
            case 'text':
                // Allow text with common punctuation
                return preg_match('/^[a-zA-Z0-9\s\-\.,!?&()\'"\/@#$%^*;:]{1,}$/', $input);
            
            case 'alphanumeric':
                return preg_match('/^[a-zA-Z0-9\-_]{1,}$/', $input);
            
            default:
                return !empty($input) && strlen($input) <= 255;
        }
    }

    /**
     * Sanitize input
     * @param string $input Input to sanitize
     * @param string $type Type of sanitization
     * @return string Sanitized input
     */
    public static function sanitizeInput($input, $type = 'text') {
        $input = trim($input);

        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_SANITIZE_EMAIL);
            
            case 'phone':
                return preg_replace('/[^0-9\+\-\(\)\s]/', '', $input);
            
            case 'name':
                return preg_replace('/[^a-zA-Z\s\-\']/', '', $input);
            
            case 'number':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
            
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
            
            case 'text':
                return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
            
            default:
                return filter_var($input, FILTER_SANITIZE_STRING);
        }
    }

    /**
     * Hash password using bcrypt
     * @param string $password Password to hash
     * @return string Hashed password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => PASSWORD_HASH_COST]);
    }

    /**
     * Verify password
     * @param string $password Password to verify
     * @param string $hash Hash to verify against
     * @return bool True if password matches
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }

    /**
     * Check rate limit for IP
     * @param string $action Action identifier
     * @param string $ip IP address
     * @return array ['limited' => bool, 'remaining' => int, 'reset_time' => timestamp]
     */
    public function checkRateLimit($action, $ip) {
        if (!RATE_LIMIT_ENABLED) {
            return ['limited' => false, 'remaining' => RATE_LIMIT_REQUESTS];
        }

        $key = 'ratelimit_' . $action . '_' . $ip;
        $cache_file = CACHE_PATH . $key . '.tmp';
        
        $now = time();
        $window_start = $now - RATE_LIMIT_WINDOW;

        $attempts = [];
        if (file_exists($cache_file)) {
            $data = json_decode(file_get_contents($cache_file), true);
            $attempts = array_filter($data['attempts'], function($t) use ($window_start) {
                return $t > $window_start;
            });
        }

        $attempts[] = $now;
        $count = count($attempts);
        $limited = $count > RATE_LIMIT_REQUESTS;
        $remaining = max(0, RATE_LIMIT_REQUESTS - $count);
        $reset_time = min($attempts) + RATE_LIMIT_WINDOW;

        file_put_contents($cache_file, json_encode(['attempts' => $attempts]));

        return [
            'limited' => $limited,
            'remaining' => $remaining,
            'reset_time' => $reset_time
        ];
    }

    /**
     * Get client IP address
     * @return string IP address
     */
    public static function getClientIP() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        }

        // Validate IP
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }

        return '0.0.0.0';
    }

    /**
     * Get user agent
     * @return string User agent
     */
    public static function getUserAgent() {
        return substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 500);
    }

    /**
     * Set secure headers
     */
    public static function setSecurityHeaders() {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
            header('Content-Security-Policy: default-src \'self\'; script-src \'self\' \'unsafe-inline\' cdnjs.cloudflare.com; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data: https:;');
        }
    }

    /**
     * Generate secure random token
     * @param int $length Length of token
     * @return string Random token
     */
    public static function generateRandomToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }

    /**
     * Check if request is AJAX
     * @return bool
     */
    public static function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    /**
     * Check if request is POST
     * @return bool
     */
    public static function isPostRequest() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    /**
     * Check if request is GET
     * @return bool
     */
    public static function isGetRequest() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }

    /**
     * Prevent clickjacking
     */
    public static function preventClickjacking() {
        if (!headers_sent()) {
            header('X-Frame-Options: DENY');
        }
    }

    /**
     * Enable CORS headers (if needed for API)
     * @param string $origin Allowed origin
     */
    public static function enableCORS($origin = '*') {
        if (!headers_sent()) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
            header('Access-Control-Max-Age: 3600');
        }
    }

    /**
     * Create JSON response
     * @param bool $success Success flag
     * @param string $message Message
     * @param array $data Data payload
     * @param int $code HTTP status code
     * @return void (outputs JSON)
     */
    public static function jsonResponse($success = true, $message = '', $data = [], $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        exit;
    }

    /**
     * Log security event
     * @param string $action Action name
     * @param string $status success | failure | warning
     * @param string $message Message
     * @param array $additional Additional data
     */
    public static function logSecurityEvent($action, $status = 'success', $message = '', $additional = []) {
        $log_entry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'action' => $action,
            'status' => $status,
            'message' => $message,
            'ip' => self::getClientIP(),
            'user_agent' => self::getUserAgent(),
            'additional' => $additional
        ];

        $log_file = LOG_FILE_PATH . 'security.log';
        file_put_contents($log_file, json_encode($log_entry) . PHP_EOL, FILE_APPEND);
    }
}

?>