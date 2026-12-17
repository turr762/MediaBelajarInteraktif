<?php
declare(strict_types=1);

namespace MediaBelajar;

final class Config
{
    private static bool $loaded = false;
    private static array $env = [];

    public static function load(?string $baseDir = null): void
    {
        if (self::$loaded) {
            return;
        }

        $root = $baseDir ?? dirname(__DIR__);
        $envFile = $root . DIRECTORY_SEPARATOR . '.env';

        if (is_file($envFile) && is_readable($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $trimmed = trim($line);
                    if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                        continue;
                    }
                    $pos = strpos($trimmed, '=');
                    if ($pos === false) {
                        continue;
                    }
                    $key = trim(substr($trimmed, 0, $pos));
                    $val = trim(substr($trimmed, $pos + 1));
                    if (
                        (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                        (str_starts_with($val, "'") && str_ends_with($val, "'"))
                    ) {
                        $val = substr($val, 1, -1);
                    }
                    if ($key !== '') {
                        self::$env[$key] = $val;
                    }
                }
            }
        }

        self::$loaded = true;
    }

    public static function get(string $key, string $default = ''): string
    {
        self::load();

        $fromEnv = $_ENV[$key] ?? getenv($key);
        if (is_string($fromEnv) && $fromEnv !== '') {
            return $fromEnv;
        }

        if (isset(self::$env[$key]) && self::$env[$key] !== '') {
            return self::$env[$key];
        }

        return $default;
    }

    public static function getInt(string $key, int $default): int
    {
        $val = self::get($key, (string) $default);
        return is_numeric($val) ? (int) $val : $default;
    }
}
