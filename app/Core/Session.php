<?php
namespace App\Core;

final class Session
{
    public static function start(string $name = 'ebsid'): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = STORAGE . '/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '86400');
        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => Request::isHttps(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
    }

    public static function flashes(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    public static function withInput(array $data): void
    {
        unset($data['password'], $data['password_confirm'], $data['current_password'], $data['_csrf']);
        $_SESSION['_old'] = $data;
    }

    public static function old(string $key, $default = '')
    {
        return $_SESSION['_old_now'][$key] ?? $default;
    }

    /** Move flashed input into a request-scoped slot so it survives exactly one page view. */
    public static function ageInput(): void
    {
        $_SESSION['_old_now'] = $_SESSION['_old'] ?? [];
        unset($_SESSION['_old']);
    }
}
