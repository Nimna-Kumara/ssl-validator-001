<?php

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
    private static bool $envLoaded = false;

    /** Load KEY=VALUE pairs from .env (project root by default). */
    public static function loadEnv(?string $path = null): void
    {
        if (self::$envLoaded) {
            return;
        }

        $path = $path ?? dirname(__DIR__) . '/.env';
        if (!is_file($path)) {
            throw new RuntimeException('.env file not found at ' . $path);
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);

            // skip comments and lines without "="
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);

            // strip matching surrounding quotes
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && substr($value, -1) === $value[0]) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$key] = $value;
            putenv($key . '=' . $value);
        }

        self::$envLoaded = true;
    }

    /** Read one env value. */
    public static function env(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? getenv($key);
        return ($value === false || $value === null) ? $default : (string) $value;
    }

    /** Get the shared PDO connection (created on first call). */
    public static function getConnection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        self::loadEnv();

        $host = self::env('DB_HOST', '127.0.0.1');
        $port = self::env('DB_PORT', '3306');
        $name = self::env('DB_NAME');
        $user = self::env('DB_USER');
        $pass = self::env('DB_PASSWORD', '');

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