<?php
/**
 * ACAMMS - User Management Class
 * Handles user authentication, session management, and user operations
 */

require_once 'config.php';
require_once 'db.php';
require_once 'Security.php';
require_once 'AuditLog.php';

class User {
    private $db;
    private $security;
    private $audit;
    private $user_id = null;
    private $user_data = null;

    public function __construct() {
        $this->db = Database::getInstance();
        $this->security = new Security();
        $this->audit = new AuditLog();
    }

    /**
     * Authenticate user with username and password
     * @param string $username Username
     * @param string $password Password
     * @return array|false User data if success, false if failed
     */
    public function authenticate($username, $password) {
        $username = Security::sanitizeInput($username, 'alphanumeric');
        
        if (empty($username) || empty($password)) {
            $this->audit->log('login_attempt', 'failure', 'Empty credentials', ['username' => $username]);
            return false;
        }

        // Check rate limiting
        $ip = Security::getClientIP();
        $rate_limit = $this->security->checkRateLimit('login_' . $username, $ip);
        
        if ($rate_limit['limited']) {
            $this->audit->log('login_attempt', 'failure', 'Rate limit exceeded', ['username' => $username]);
            return false;
        }

        // Get user
        $user = $this->db->selectOne('SELECT * FROM users WHERE username = ?', [$username]);
        
        if (!$user) {
            $this->audit->log('login_attempt', 'failure', 'User not found', ['username' => $username]);
            return false;
        }

        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            $this->audit->log('login_attempt', 'failure', 'Account locked', ['user_id' => $user['id']]);
            return false;
        }

        // Check if account is active
        if ($user['status'] !== 'active') {
            $this->audit->log('login_attempt', 'failure', 'Account inactive', ['user_id' => $user['id']]);
            return false;
        }

        // Verify password
        if (!Security::verifyPassword($password, $user['password_hash'])) {
            // Increment failed attempts
            $login_attempts = $user['login_attempts'] + 1;
            
            if ($login_attempts >= LOGIN_ATTEMPTS_LIMIT) {
                $locked_until = date('Y-m-d H:i:s', time() + LOGIN_LOCKOUT_DURATION);
                $this->db->update('users', 
                    ['login_attempts' => $login_attempts, 'locked_until' => $locked_until],
                    ['id' => $user['id']]
                );
                $this->audit->log('login_attempt', 'failure', 'Account locked after failed attempts', ['user_id' => $user['id']]);
            } else {
                $this->db->update('users', 
                    ['login_attempts' => $login_attempts],
                    ['id' => $user['id']]
                );
            }

            $this->audit->log('login_attempt', 'failure', 'Invalid password', ['user_id' => $user['id']]);
            return false;
        }

        // Reset login attempts and lock status
        $this->db->update('users',
            ['login_attempts' => 0, 'locked_until' => null, 'last_login' => date('Y-m-d H:i:s')],
            ['id' => $user['id']]
        );

        // Create session
        $session_token = $this->createSession($user['id']);
        
        $this->audit->log('login', 'success', 'User logged in', ['user_id' => $user['id']]);

        // Return user data (without password)
        unset($user['password_hash']);
        $user['session_token'] = $session_token;
        
        return $user;
    }

    /**
     * Create user session
     * @param int $user_id User ID
     * @return string Session token
     */
    private function createSession($user_id) {
        $token = Security::generateRandomToken(64);
        $expires_at = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);

        $this->db->insert('sessions', [
            'user_id' => $user_id,
            'session_token' => $token,
            'ip_address' => Security::getClientIP(),
            'user_agent' => Security::getUserAgent(),
            'expires_at' => $expires_at
        ]);

        // Store in session
        $_SESSION['user_id'] = $user_id;
        $_SESSION['session_token'] = $token;
        $_SESSION['logged_in'] = true;

        return $token;
    }

    /**
     * Validate session token
     * @param int $user_id User ID
     * @param string $token Session token
     * @return bool True if valid
     */
    public function validateSession($user_id, $token) {
        $session = $this->db->selectOne(
            'SELECT * FROM sessions WHERE user_id = ? AND session_token = ? AND expires_at > NOW()',
            [$user_id, $token]
        );

        if (!$session) {
            return false;
        }

        // Update last activity
        $this->db->update('sessions',
            ['last_activity' => date('Y-m-d H:i:s')],
            ['id' => $session['id']]
        );

        return true;
    }

    /**
     * Get current logged-in user
     * @return array|null User data or null
     */
    public function getCurrentUser() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $user_id = $_SESSION['user_id'];
        $token = $_SESSION['session_token'] ?? null;

        if (!$token || !$this->validateSession($user_id, $token)) {
            $this->logout();
            return null;
        }

        return $this->getById($user_id);
    }

    /**
     * Get user by ID
     * @param int $id User ID
     * @return array|null User data
     */
    public function getById($id) {
        return $this->db->selectOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    /**
     * Get user by username
     * @param string $username Username
     * @return array|null User data
     */
    public function getByUsername($username) {
        return $this->db->selectOne('SELECT * FROM users WHERE username = ?', [$username]);
    }

    /**
     * Create new user
     * @param array $data User data
     * @return int|false User ID or false
     */
    public function create($data) {
        $required = ['username', 'password', 'full_name', 'email', 'role'];
        
        foreach ($required as $field) {
            if (empty($data[$field])) {
                $this->audit->log('user_create', 'failure', 'Missing required field: ' . $field);
                return false;
            }
        }

        // Validate username is unique
        if ($this->getByUsername($data['username'])) {
            $this->audit->log('user_create', 'failure', 'Username already exists', ['username' => $data['username']]);
            return false;
        }

        // Validate email
        if (!Security::validateInput($data['email'], 'email')) {
            $this->audit->log('user_create', 'failure', 'Invalid email', ['email' => $data['email']]);
            return false;
        }

        // Validate role
        $valid_roles = ['security_officer', 'supervisor', 'operations_manager', 'administrator', 'managing_director'];
        if (!in_array($data['role'], $valid_roles)) {
            $this->audit->log('user_create', 'failure', 'Invalid role', ['role' => $data['role']]);
            return false;
        }

        try {
            $user_id = $this->db->insert('users', [
                'username' => Security::sanitizeInput($data['username'], 'alphanumeric'),
                'password_hash' => Security::hashPassword($data['password']),
                'full_name' => Security::sanitizeInput($data['full_name'], 'name'),
                'email' => Security::sanitizeInput($data['email'], 'email'),
                'phone' => $data['phone'] ?? null,
                'role' => $data['role'],
                'status' => $data['status'] ?? 'active',
                'created_by' => $_SESSION['user_id'] ?? null
            ]);

            $this->audit->log('user_create', 'success', 'User created', ['user_id' => $user_id, 'username' => $data['username']]);
            
            return $user_id;
        } catch (Exception $e) {
            $this->audit->log('user_create', 'failure', $e->getMessage());
            return false;
        }
    }

    /**
     * Update user
     * @param int $id User ID
     * @param array $data Update data
     * @return bool True if successful
     */
    public function update($id, $data) {
        if (empty($id)) {
            return false;
        }

        $update_data = [];

        if (isset($data['full_name'])) {
            $update_data['full_name'] = Security::sanitizeInput($data['full_name'], 'name');
        }

        if (isset($data['email'])) {
            if (!Security::validateInput($data['email'], 'email')) {
                return false;
            }
            $update_data['email'] = Security::sanitizeInput($data['email'], 'email');
        }

        if (isset($data['phone'])) {
            $update_data['phone'] = Security::sanitizeInput($data['phone'], 'phone');
        }

        if (isset($data['role'])) {
            $valid_roles = ['security_officer', 'supervisor', 'operations_manager', 'administrator', 'managing_director'];
            if (!in_array($data['role'], $valid_roles)) {
                return false;
            }
            $update_data['role'] = $data['role'];
        }

        if (isset($data['status'])) {
            $valid_statuses = ['active', 'inactive', 'suspended'];
            if (!in_array($data['status'], $valid_statuses)) {
                return false;
            }
            $update_data['status'] = $data['status'];
        }

        if (isset($data['password']) && !empty($data['password'])) {
            $update_data['password_hash'] = Security::hashPassword($data['password']);
        }

        if (empty($update_data)) {
            return false;
        }

        $update_data['updated_by'] = $_SESSION['user_id'] ?? null;

        try {
            $this->db->update('users', $update_data, ['id' => $id]);
            $this->audit->log('user_update', 'success', 'User updated', ['user_id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->audit->log('user_update', 'failure', $e->getMessage(), ['user_id' => $id]);
            return false;
        }
    }

    /**
     * Delete user
     * @param int $id User ID
     * @return bool True if successful
     */
    public function delete($id) {
        if (empty($id)) {
            return false;
        }

        try {
            $this->db->delete('users', ['id' => $id]);
            $this->audit->log('user_delete', 'success', 'User deleted', ['user_id' => $id]);
            return true;
        } catch (Exception $e) {
            $this->audit->log('user_delete', 'failure', $e->getMessage(), ['user_id' => $id]);
            return false;
        }
    }

    /**
     * Get all users (with pagination)
     * @param int $page Page number
     * @param int $limit Items per page
     * @return array Users list
     */
    public function getAll($page = 1, $limit = ITEMS_PER_PAGE) {
        $offset = ($page - 1) * $limit;
        
        $users = $this->db->query('users',
            ['id', 'username', 'full_name', 'email', 'phone', 'role', 'status', 'last_login', 'created_at'],
            [],
            ['created_at DESC'],
            $limit,
            $offset
        );

        return $users;
    }

    /**
     * Count all users
     * @return int Total users
     */
    public function countAll() {
        return $this->db->count('users');
    }

    /**
     * Check if user has permission
     * @param string $permission Permission to check
     * @return bool True if has permission
     */
    public function hasPermission($permission) {
        $user = $this->getCurrentUser();
        
        if (!$user) {
            return false;
        }

        $role = $user['role'];
        $permissions = ROLE_PERMISSIONS[$role] ?? [];
        
        return isset($permissions[$permission]) && $permissions[$permission] === true;
    }

    /**
     * Check if user is admin
     * @return bool True if admin
     */
    public function isAdmin() {
        $user = $this->getCurrentUser();
        return $user && in_array($user['role'], ['administrator', 'managing_director']);
    }

    /**
     * Check if user is managing director
     * @return bool
     */
    public function isManagingDirector() {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === 'managing_director';
    }

    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $this->audit->log('logout', 'success', 'User logged out', ['user_id' => $_SESSION['user_id']]);
            
            // Delete session from database
            $this->db->delete('sessions', ['user_id' => $_SESSION['user_id']]);
        }

        session_destroy();
    }

    /**
     * Require authentication
     * Redirect to login if not authenticated
     */
    public static function requireAuth() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
            header('Location: ' . APP_URL . '/login.html');
            exit;
        }
    }

    /**
     * Require specific role
     * @param string|array $roles Required role(s)
     */
    public static function requireRole($roles) {
        self::requireAuth();

        if (!isset($_SESSION['role'])) {
            header('Location: ' . APP_URL . '/login.html');
            exit;
        }

        $required = is_array($roles) ? $roles : [$roles];

        if (!in_array($_SESSION['role'], $required)) {
            http_response_code(403);
            echo json_encode(['error' => 'Access denied']);
            exit;
        }
    }
}

?>