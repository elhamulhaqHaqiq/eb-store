<?php
namespace App\Core;

final class Response
{
    public static function redirect(string $to, int $code = 302): void
    {
        if (!preg_match('#^https?://#i', $to)) {
            $base = Request::base();
            if ($to === '' || $to[0] !== '/') {
                $to = url($to);
            } elseif ($base !== '' && $to !== $base && strpos($to, $base . '/') !== 0) {
                $to = $base . $to; // app-relative path such as "/cart"
            }
        }
        header('Location: ' . $to, true, $code);
        exit;
    }

    /** Redirect to the previous page if it is on this host, otherwise to $fallback. */
    public static function back(string $fallback = '/'): void
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        $refHost = parse_url($ref, PHP_URL_HOST);
        $myHost = explode(':', $_SERVER['HTTP_HOST'] ?? '')[0];
        if ($ref !== '' && $refHost !== null && $refHost === $myHost) {
            self::redirect($ref);
        }
        self::redirect($fallback);
    }

    public static function json($data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    public static function abort(int $code = 404, string $message = ''): void
    {
        http_response_code($code);
        if (Request::wantsJson()) {
            self::json(['ok' => false, 'error' => $message ?: "HTTP $code"], $code);
        }
        $titles = [403 => 'err.403', 404 => 'err.404', 419 => 'err.419', 429 => 'err.429', 500 => 'err.500'];
        echo View::render('shop/error', [
            'code' => $code,
            'title' => t($titles[$code] ?? 'err.500'),
            'message' => $message,
        ]);
        exit;
    }
}
