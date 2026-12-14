<?php


require_once __DIR__ . '/LoadConfig.php';

/**
 * DatabaseConnection
 *
 * Reads settings from the project's .env file and gives out one shared
 * PDO connection to MySQL.
 *
 * Expected .env keys:
 *   DB_HOST (default 127.0.0.1)
 *   DB_PORT (default 3306)
 *   DB_NAME
 *   DB_USER
 *   DB_PASS (default empty)
 */
class DatabaseConnection
{
    private static ?PDO $pdo = null;
    private static ?array $config = null;

    /** Get the shared PDO connection (created on first call). */
    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $env = new LoadConfig();
        // echo env('DB_HOST');

        $host = env('DB_HOST');
        $port = env('DB_PORT');
        $name = env('DB_NAME');
        $user = env('DB_USER');
        $pass = env('DB_PASSWORD');

        if (!$name || !$user) {
            throw new RuntimeException('DB_NAME and DB_USER must be set in .env');
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

        self::$pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return self::$pdo;
    }
}
