<?php
// config/database.php
declare(strict_types=1);

class Database {
    private static ?PDO $instance = null;

    private static string $host = '127.0.0.1';
    private static string $port = '3306';
    private static string $dbname = 'glossify';
    private static string $username = 'root';
    private static string $password = '';

    public static function getConnection(): PDO {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . self::$host . ";port=" . self::$port . ";dbname=" . self::$dbname . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            try {
                self::$instance = new PDO($dsn, self::$username, self::$password, $options);
            } catch (PDOException $e) {
                // If database doesn't exist, try to run setup
                try {
                    require_once __DIR__ . '/../database/setup.php';
                    self::$instance = new PDO($dsn, self::$username, self::$password, $options);
                } catch (Exception $setupEx) {
                    die("Database connection failed: " . $e->getMessage());
                }
            }
        }

        return self::$instance;
    }
}

/**
 * Global helper for database PDO instance
 */
function db(): PDO {
    return Database::getConnection();
}
