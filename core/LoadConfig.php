<?php

class LoadConfig
{
    private static bool $envLoaded = false;
    private array $variables = [];

    public function __construct(?string $path = null)
    {
        self::loadEnv($path);
        $this->variables = $_ENV;
    }

    /**
     * Load .env file into $_ENV and putenv()
     */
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

    /**
     * Return all loaded env variables.
     */
    public function all(): array
    {
        return $this->variables;
    }

    /**
     * Get a single env variable.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $this->variables[$key] ?? $default;
    }

    /**
     * ArrayAccess-like access: $env['DB_HOST']
     */
    public function __get(string $key): mixed
    {
        return $this->variables[$key] ?? null;
    }

    public function __isset(string $key): bool
    {
        return isset($this->variables[$key]);
    }

    /**
     * Invoking the object returns all env vars: $env = LoadConfig(); ... 
     */
    public function __invoke(): array
    {
        return $this->variables;
    }
}

/**
 * Global helper: env("DB_HOST")
 */
function env(string $key, mixed $default = null): mixed
{
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }

    $value = getenv($key);
    if ($value !== false) {
        return $value;
    }

    return $default;
}

?>