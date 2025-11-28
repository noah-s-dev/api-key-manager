<?php
/**
 * Database Configuration
 * API Key Manager CMS
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_key_manager');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Database connection class
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo;

    /**
     * Get database connection
     */
    public function getConnection() {
        $this->pdo = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ];

            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch(PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage());
            throw new Exception("Database connection failed");
        }

        return $this->pdo;
    }

    /**
     * Test database connection
     */
    public static function testConnection() {
        try {
            $db = new Database();
            $connection = $db->getConnection();
            return $connection !== null;
        } catch(Exception $e) {
            return false;
        }
    }
}

// Initialize database connection for global use
try {
    $database = new Database();
    $pdo = $database->getConnection();
} catch(Exception $e) {
    error_log("Failed to initialize database: " . $e->getMessage());
    die("Database connection failed. Please check your configuration.");
}
?>

