<?php
namespace MiniMvc\Core;

use PDO;
use PDOException;

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(array $config = []): PDO {
        if (self::$instance === null) {
            $host = $config['host'] ?? 'localhost';
            $db   = $config['database'] ?? 'test';
            $user = $config['username'] ?? 'root';
            $pass = $config['password'] ?? '';
            $port = $config['port'] ?? '3306';
            $charset = $config['charset'] ?? 'utf8mb4';

            $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                throw new \RuntimeException("Database connection failed: " . $e->getMessage());
            }
        }
        return self::$instance;
    }
}