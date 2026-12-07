<?php
/**
 * INABA (إنابة) — Database Connection Class
 * Foundation PDO connection wrapper with strict configuration.
 *
 * Provides a clean, reusable method to access the PDO instance without
 * executing business logic queries in this foundation phase.
 */

class Database
{
    private static ?PDO $instance = null;

    /**
     * Private constructor to prevent direct instantiation.
     */
    private function __construct()
    {
    }

    /**
     * Retrieve the shared PDO connection instance.
     *
     * @return PDO
     * @throws PDOException If connection fails
     */
    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = require __DIR__ . '/../config/database.php';

            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['database'],
                $config['charset'] ?? 'utf8mb4'
            );

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
            ];

            self::$instance = new PDO($dsn, $config['username'], $config['password'], $options);
        }

        return self::$instance;
    }
}
