<?php
declare(strict_types=1);

namespace MediaBelajar;

final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
            (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        );

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function applyPageHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    }

    public static function applyApiHeaders(): void
    {
        if (headers_sent()) {
            return;
        }
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }

    public static function getCsrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::startSession();
        if ($token === null || $token === '' || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Simple sliding-window rate limiter per session + client IP.
     * Returns ['allowed' => bool, 'retry_after' => int, 'remaining' => int]
     */
    public static function checkRateLimit(string $bucket, int $maxRequests, int $windowSeconds, ?int $now = null): array
    {
        self::startSession();
        $currentTime = $now ?? time();
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        $ip = is_string($forwarded) && $forwarded !== ''
            ? trim(explode(',', $forwarded)[0])
            : ($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $clientKey = $bucket . ':' . $ip;

        if (!isset($_SESSION['rate_limits'][$clientKey]) || !is_array($_SESSION['rate_limits'][$clientKey])) {
            $_SESSION['rate_limits'][$clientKey] = [];
        }

        $timestamps = array_values(array_filter(
            $_SESSION['rate_limits'][$clientKey],
            static fn ($ts): bool => is_int($ts) && ($currentTime - $ts) < $windowSeconds
        ));

        if (count($timestamps) >= $maxRequests) {
            $_SESSION['rate_limits'][$clientKey] = $timestamps;
            $oldest = $timestamps[0];
            $retryAfter = max(1, $windowSeconds - ($currentTime - $oldest));
            return [
                'allowed' => false,
                'retry_after' => $retryAfter,
                'remaining' => 0,
            ];
        }

        $timestamps[] = $currentTime;
        $_SESSION['rate_limits'][$clientKey] = $timestamps;

        return [
            'allowed' => true,
            'retry_after' => 0,
            'remaining' => max(0, $maxRequests - count($timestamps)),
        ];
    }
}
