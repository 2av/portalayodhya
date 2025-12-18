<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ayodharefferal_db');

class Database {
    private static $instance = null;
    private $conn;
    private static $connectionError = null;

    private function __construct() {
        // Don't connect here - lazy connection
    }

    private function connect() {
        if ($this->conn === null) {
            try {
                $this->conn = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                    DB_USER,
                    DB_PASS,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false
                    ]
                );
                self::$connectionError = null;
            } catch(PDOException $e) {
                self::$connectionError = $e->getMessage();
                // Don't die here - let the calling code handle it
                throw $e;
            }
        }
        return $this->conn;
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connect();
    }

    public static function getConnectionError() {
        return self::$connectionError;
    }
}

function getDB() {
    try {
        return Database::getInstance()->getConnection();
    } catch(PDOException $e) {
        // Return null or throw - let calling code handle
        throw $e;
    }
}
?>

