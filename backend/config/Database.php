<?php
/**
 * Database Configuration Class
 * Handles database connection for NaVe Pavtibook
 */

class Database
{
    // Database credentials
    private $host = '127.0.0.1';
    private $db_name = 'u441114691_pavtibook';
    private $username = 'u441114691_pavtibook';
    private $password = 'Aarya@20211234567890';
    private $charset = 'utf8mb4';

    private $conn;

    /**
     * Database connection method
     */
    public function connect()
    {
        try {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=' . $this->charset;

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->conn = new PDO($dsn, $this->username, $this->password, $options);

            return $this->conn;
        } catch (PDOException $e) {
            die(json_encode([
                'success' => false,
                'message' => 'Database Connection Error: ' . $e->getMessage()
            ]));
        }
    }

    /**
     * Get connection instance
     */
    public function getConnection()
    {
        return $this->conn ? $this->conn : $this->connect();
    }
}
?>