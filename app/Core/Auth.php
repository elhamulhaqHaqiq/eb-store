<?php
namespace App\Core;

use App\Services\Cart;

/** Storefront customer authentication. */
final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int)($_SESSION['uid'] ?? 0);
            if ($id > 0) {
                $u = Db::one("SELECT * FROM users WHERE id=? AND status='active'", [$id]);
                if ($u) {
                    self::$user = $u;
                } else {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$user;
    }

    public static function id(): int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : 0;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$user['id'];
        self::$user = $user;
        self::$loaded = true;
        Db::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id=?', [$user['id']]);
        Cart::mergeOnLogin($user);
    }

    public static function logout(): void
    {
        unset($_SESSION['uid'], $_SESSION['cart']);
        session_regenerate_id(true);
        self::$user = null;
        self::$loaded = false;
    }

    public static function requireUser(): array
    {
        $u = self::user();
        if (!$u) {
            Session::flash('info', t('auth.login_required'));
            Response::redirect('/login?next=' . rawurlencode(Request::path()));
        }
        return $u;
    }

    /** Only allow same-site relative redirect targets. */
    public static function safeNext(?string $next): string
    {
        if ($next && $next[0] === '/' && strpos($next, '//') !== 0 && strpos($next, '\\') === false) {
            return $next;
        }
        return '/account';
    }
}
