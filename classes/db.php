<?php
/**
 * ACAMMS - Database Connection Class
 * Dubai Shipbuilding & Engineering LLC
 * 
 * PDO-based database abstraction layer
 */

require_once 'config.php';

class Database {
    private static $instance = null;
    private $connection = null;
    private $last_query = '';
    private $last_error = '';

    /**
     * Singleton pattern - get database instance
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor - establish database connection
     */
    private function __construct() {
        $this->connect();
    }

    /**
     * Establish PDO connection
     */
    private function connect() {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            
            $this->connection = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            
            // Set MySQL to use strict mode
            $this->connection->exec("SET sql_mode='STRICT_TRANS_TABLES'");
            
        } catch (PDOException $e) {
            $this->last_error = $e->getMessage();
            error_log('Database Connection Error: ' . $e->getMessage());
            
            if (APP_DEBUG) {
                die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
            } else {
                die('Database connection failed. Please try again later.');
            }
        }
    }

    /**
     * Execute a prepared statement
     * 
     * @param string $query SQL query with placeholders
     * @param array $params Parameters to bind
     * @return PDOStatement|false
     */
    public function prepare($query, $params = []) {
        try {
            $this->last_query = $query;
            $statement = $this->connection->prepare($query);
            
            if (!empty($params)) {
                $statement->execute($params);
            }
            
            return $statement;
        } catch (PDOException $e) {
            $this->last_error = $e->getMessage();
            error_log('Database Query Error: ' . $e->getMessage() . ' | Query: ' . $query);
            return false;
        }
    }

    /**
     * Execute a SELECT query and return all results
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @return array Results array
     */
    public function select($query, $params = []) {
        $statement = $this->prepare($query, $params);
        if ($statement) {
            return $statement->fetchAll();
        }
        return [];
    }

    /**
     * Execute a SELECT query and return single row
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @return array|null Single row or null
     */
    public function selectOne($query, $params = []) {
        $statement = $this->prepare($query, $params);
        if ($statement) {
            return $statement->fetch();
        }
        return null;
    }

    /**
     * Execute an INSERT/UPDATE/DELETE query
     * 
     * @param string $query SQL query
     * @param array $params Parameters
     * @return int Affected rows or 0
     */
    public function execute($query, $params = []) {
        $statement = $this->prepare($query, $params);
        if ($statement) {
            return $statement->rowCount();
        }
        return 0;
    }

    /**
     * Get last inserted ID
     * 
     * @return string Last insert ID
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }

    /**
     * Begin a transaction
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    /**
     * Commit a transaction
     */
    public function commit() {
        return $this->connection->commit();
    }

    /**
     * Rollback a transaction
     */
    public function rollback() {
        return $this->connection->rollBack();
    }

    /**
     * Execute a query within a transaction
     * 
     * @param callable $callback Function to execute
     * @return mixed Result of callback
     */
    public function transaction($callback) {
        try {
            $this->beginTransaction();
            $result = $callback($this);
            $this->commit();
            return $result;
        } catch (Exception $e) {
            $this->rollback();
            throw $e;
        }
    }

    /**
     * Quote a string for safe SQL use
     * 
     * @param string $str String to quote
     * @return string Quoted string
     */
    public function quote($str) {
        return $this->connection->quote($str);
    }

    /**
     * Get last query executed
     * 
     * @return string
     */
    public function getLastQuery() {
        return $this->last_query;
    }

    /**
     * Get last error
     * 
     * @return string
     */
    public function getLastError() {
        return $this->last_error;
    }

    /**
     * Check if connected
     * 
     * @return bool
     */
    public function isConnected() {
        return $this->connection !== null;
    }

    /**
     * Close connection
     */
    public function close() {
        $this->connection = null;
    }

    /**
     * Get raw PDO connection (use with caution)
     * 
     * @return PDO
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Build a SELECT query with WHERE, ORDER, and LIMIT
     * 
     * @param string $table Table name
     * @param array $columns Columns to select
     * @param array $where WHERE conditions
     * @param array $order ORDER BY
     * @param int $limit LIMIT
     * @param int $offset OFFSET
     * @return array Results
     */
    public function query($table, $columns = ['*'], $where = [], $order = [], $limit = null, $offset = null) {
        $sql = 'SELECT ' . implode(', ', $columns) . ' FROM ' . $table;
        $params = [];
        
        if (!empty($where)) {
            $conditions = [];
            foreach ($where as $column => $value) {
                $conditions[] = $column . ' = ?';
                $params[] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        
        if (!empty($order)) {
            $sql .= ' ORDER BY ' . implode(', ', $order);
        }
        
        if ($limit !== null) {
            $sql .= ' LIMIT ' . intval($limit);
            if ($offset !== null) {
                $sql .= ' OFFSET ' . intval($offset);
            }
        }
        
        return $this->select($sql, $params);
    }

    /**
     * Insert a record
     * 
     * @param string $table Table name
     * @param array $data Data to insert
     * @return int Insert ID or 0
     */
    public function insert($table, $data) {
        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        
        $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $placeholders) . ')';
        $this->execute($sql, array_values($data));
        
        return $this->lastInsertId();
    }

    /**
     * Update a record
     * 
     * @param string $table Table name
     * @param array $data Data to update
     * @param array $where WHERE conditions
     * @return int Affected rows
     */
    public function update($table, $data, $where) {
        $set_parts = [];
        $params = [];
        
        foreach ($data as $column => $value) {
            $set_parts[] = $column . ' = ?';
            $params[] = $value;
        }
        
        foreach ($where as $value) {
            $params[] = $value;
        }
        
        $where_parts = [];
        foreach ($where as $column => $value) {
            $where_parts[] = $column . ' = ?';
        }
        
        $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $set_parts) . ' WHERE ' . implode(' AND ', $where_parts);
        
        return $this->execute($sql, $params);
    }

    /**
     * Delete a record
     * 
     * @param string $table Table name
     * @param array $where WHERE conditions
     * @return int Affected rows
     */
    public function delete($table, $where) {
        $where_parts = [];
        $params = [];
        
        foreach ($where as $column => $value) {
            $where_parts[] = $column . ' = ?';
            $params[] = $value;
        }
        
        $sql = 'DELETE FROM ' . $table . ' WHERE ' . implode(' AND ', $where_parts);
        
        return $this->execute($sql, $params);
    }

    /**
     * Count records
     * 
     * @param string $table Table name
     * @param array $where WHERE conditions
     * @return int
     */
    public function count($table, $where = []) {
        $sql = 'SELECT COUNT(*) as count FROM ' . $table;
        $params = [];
        
        if (!empty($where)) {
            $conditions = [];
            foreach ($where as $column => $value) {
                $conditions[] = $column . ' = ?';
                $params[] = $value;
            }
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        
        $result = $this->selectOne($sql, $params);
        return $result ? intval($result['count']) : 0;
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new Exception('Cannot unserialize singleton');
    }
}

// Create global database instance
$db = Database::getInstance();

?>