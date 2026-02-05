<?php
namespace QuizApp;

use PDO;
use PDOException;
use Dotenv\Dotenv;

class Database {
    private static ?PDO $instance = null;
    
    private function __construct() {}
    
    public static function getInstance(): PDO {
        date_default_timezone_set('Europe/Sofia');
        if (self::$instance === null) {
            try {
                $dotenv = Dotenv::createImmutable(__DIR__ . '/..');
                $dotenv->load();
            } catch (\Exception $e) {
                throw new \Exception("Error loading configuration: " . $e->getMessage());
            }

            $host = $_ENV['DB_HOST'];
            $db   = $_ENV['DB_NAME'];
            $user = $_ENV['DB_USER'];
            $pass = $_ENV['DB_PASSWORD'];
            $charset = $_ENV['DB_CHARSET'] ?? 'utf8mb4';

            $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
                self::$instance->exec("SET time_zone = '+02:00'"); 
                
                // Automatically cleanup expired unverified accounts
                self::cleanupExpiredAccounts();
                
            } catch (PDOException $e) {
                throw new \Exception("Database connection error: " . $e->getMessage());
            }
        }
        
        return self::$instance;
    }
    
    /**
     * Automatically cleanup expired unverified accounts
     * Runs silently on every database connection
     */
    private static function cleanupExpiredAccounts(): void {
        try {
            // Delete unverified users whose verification token has expired
            $stmt = self::$instance->prepare("
                DELETE FROM users 
                WHERE is_verified = 0 
                AND verification_expires IS NOT NULL 
                AND verification_expires < NOW()
            ");
            $stmt->execute();
            
            // Optionally log cleanup (disable in production for performance)
            // if ($stmt->rowCount() > 0) {
            //     error_log("Cleaned up {$stmt->rowCount()} expired account(s)");
            // }
        } catch (\Exception $e) {
            // Silently fail - cleanup is not critical
            // error_log("Cleanup error: " . $e->getMessage());
        }
    }
}