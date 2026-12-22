<?php
namespace App\Core;

final class Request
{
    public static function base(): string
    {
        static $b = null;
        if ($b === null) {
            $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
            if ($b === '.' || $b === '/') {
                $b = '';
            }
        }
        return $b;
    }

    public static function path(): string
    {
        $u = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $u = rawurldecode($u);
        $base = self::base();
        $candidates = [$base];
        if ($base !== '' && substr($base, -7) === '/public') {
            $candidates[] = substr($base, 0, -7); // project opened via root .htaccess
        }
        foreach ($candidates as $c) {
            if ($c !== '' && ($u === $c || strpos($u, $c . '/') === 0)) {
                $u = substr($u, strlen($c));
                break;
            }
        }
        if (strpos($u, '/index.php') === 0) {
            $u = substr($u, 10);
        }
        return '/' . trim($u, '/');
    }

    public static function method(): string
    {
        $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        return $m === 'HEAD' ? 'GET' : $m;
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        return env('TRUST_PROXY', '0') === '1' && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public static function ip(): string
    {
        if (env('TRUST_PROXY', '0') === '1' && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    public static function wantsJson(): bool
    {
        return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest')
            || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
            || strpos(self::path(), '/api/') === 0;
    }

    public static function input(string $key, $default = null)
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public static function str(string $key, string $default = ''): string
    {
        $v = self::input($key, $default);
        return is_string($v) ? trim($v) : $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $v = self::input($key, $default);
        return is_numeric($v) ? (int)$v : $default;
    }

    public static function float(string $key, float $default = 0.0): float
    {
        $v = self::input($key, $default);
        return is_numeric($v) ? (float)$v : $default;
    }

    public static function arr(string $key): array
    {
        $v = self::input($key, []);
        return is_array($v) ? $v : [];
    }

    public static function json(): array
    {
        $raw = file_get_contents('php://input');
        $d = json_decode($raw ?: '[]', true);
        return is_array($d) ? $d : [];
    }

    public static function bearer(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        return preg_match('/^Bearer\s+(\S+)$/i', $h, $m) ? $m[1] : null;
    }
}
