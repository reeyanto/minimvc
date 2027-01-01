<?php
namespace MiniMvc\Cores;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            // Dipasang sebagai dependensi composer (vendor/<vendor>/<pkg>/app/cores):
            // config mengarah ke root proyek pemakai; fallback untuk skeleton standalone.
            $configPath = null;
            foreach ([
                __DIR__ . '/../../../../../app/config/database.php',
                __DIR__ . '/../config/database.php',
            ] as $candidate) {
                if (file_exists($candidate)) { $configPath = $candidate; break; }
            }
            $config = $configPath ? require $configPath : [
                'host' => 'localhost',
                'port' => '3306',
                'database' => 'test',
                'username' => 'root',
                'password' => '',
                'charset' => 'utf8mb4'
            ];

            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $config['username'], $config['password'], $options);
            } catch (PDOException $e) {
                $logFile = __DIR__ . '/../../mini.log';
                $msg = "[" . date('Y-m-d H:i:s') . "] Database Connection Error: " . $e->getMessage() . "\n";
                file_put_contents($logFile, $msg, FILE_APPEND);
                throw new \RuntimeException("Database connection failed. Check mini.log for details.");
            }
        }
        return self::$instance;
    }
}
