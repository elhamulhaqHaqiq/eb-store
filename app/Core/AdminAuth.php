<?php
namespace App\Core;

/** Back-office authentication, completely separate from customer accounts. */
final class AdminAuth
{
    public const PERMISSIONS = [
        'products', 'categories', 'orders', 'customers', 'coupons',
        'reviews', 'messages', 'rates', 'shipping', 'settings', 'admins', 'logs',
    ];

    public const ROLES = [
        'super_admin' => self::PERMISSIONS,
        'admin' => ['products', 'categories', 'orders', 'customers', 'coupons', 'reviews', 'messages', 'rates', 'shipping'],
        'manager' => ['products', 'categories', 'orders', 'coupons', 'reviews'],
        'support' => ['orders', 'customers', 'messages', 'reviews'],
    ];

    private const IDLE_SECONDS = 3600;
    private static ?array $admin = null;
    private static bool $loaded = false;

    public static function prefix(): string
    {
        return '/' . trim((string)Settings::get('admin_path', 'admin-panel'), '/');
    }

    public static function url(string $path = ''): string
    {
        return url(self::prefix() . ($path !== '' ? '/' . ltrim($path, '/') : ''));
    }

    public static function admin(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = (int)($_SESSION['aid'] ?? 0);
            if ($id > 0) {
                $last = (int)($_SESSION['alast'] ?? 0);
                if ($last && time() - $last > self::IDLE_SECONDS) {
                    unset($_SESSION['aid'], $_SESSION['alast']);
                } else {
                    $a = Db::one("SELECT * FROM admins WHERE id=? AND status='active'", [$id]);
                    if ($a) {
                        $a['perms'] = $a['role'] === 'super_admin'
                            ? self::PERMISSIONS
                            : (json_decode((string)$a['permissions'], true) ?: []);
                        self::$admin = $a;
                        $_SESSION['alast'] = time();
                    } else {
                        unset($_SESSION['aid']);
                    }
                }
            }
        }
        return self::$admin;
    }

    public static function login(array $a): void
    {
        session_regenerate_id(true);
        $_SESSION['aid'] = (int)$a['id'];
        $_SESSION['alast'] = time();
        Db::update('admins', ['last_login_at' => date('Y-m-d H:i:s'), 'last_login_ip' => Request::ip()], 'id=?', [$a['id']]);
        self::$loaded = false;
    }

    public static function logout(): void
    {
        unset($_SESSION['aid'], $_SESSION['alast']);
        session_regenerate_id(true);
        self::$admin = null;
        self::$loaded = false;
    }

    public static function can(string $perm): bool
    {
        $a = self::admin();
        return $a !== null && in_array($perm, $a['perms'], true);
    }

    public static function isSuper(): bool
    {
        $a = self::admin();
        return $a !== null && $a['role'] === 'super_admin';
    }

    /** Pass '' to only require a signed-in admin. */
    public static function guard(string $perm = ''): array
    {
        $a = self::admin();
        if (!$a) {
            Response::redirect(self::url('login'));
        }
        if ($perm !== '' && !in_array($perm, $a['perms'], true)) {
            Response::abort(403);
        }
        return $a;
    }

    public static function audit(string $action, string $entity = '', ?int $entityId = null, array $details = []): void
    {
        Db::insert('audit_logs', [
            'admin_id' => $_SESSION['aid'] ?? null,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
            'ip' => Request::ip(),
        ]);
    }
}
