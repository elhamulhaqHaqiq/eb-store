<?php
namespace App\Services;

use App\Core\{Auth, Db, Settings};

/** Session cart (pid => qty), mirrored to users.cart_json for signed-in customers. */
final class Cart
{
    public static function raw(): array
    {
        return is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
    }

    private static function save(array $cart): void
    {
        $_SESSION['cart'] = $cart;
        if ($uid = Auth::id()) {
            Db::update('users', ['cart_json' => json_encode($cart)], 'id=?', [$uid]);
        }
    }

    public static function maxPerLine(): int
    {
        return max(1, (int)Settings::get('max_qty_per_item', 10));
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    /** @return array{ok:bool,error?:string,qty?:int} */
    public static function add(int $pid, int $qty = 1): array
    {
        $p = Db::one('SELECT id, stock FROM products WHERE id=? AND is_active=1', [$pid]);
        if (!$p) {
            return ['ok' => false, 'error' => 'cart.unavailable'];
        }
        if ((int)$p['stock'] < 1) {
            return ['ok' => false, 'error' => 'cart.out_of_stock'];
        }
        $cart = self::raw();
        $new = min(($cart[$pid] ?? 0) + max(1, $qty), (int)$p['stock'], self::maxPerLine());
        $capped = $new < (($cart[$pid] ?? 0) + max(1, $qty));
        $cart[$pid] = $new;
        self::save($cart);
        return ['ok' => true, 'qty' => $new, 'capped' => $capped];
    }

    public static function set(int $pid, int $qty): void
    {
        $cart = self::raw();
        if ($qty <= 0) {
            unset($cart[$pid]);
        } elseif (isset($cart[$pid])) {
            $cart[$pid] = min($qty, self::maxPerLine());
        }
        self::save($cart);
    }

    public static function remove(int $pid): void
    {
        self::set($pid, 0);
    }

    public static function clear(): void
    {
        unset($_SESSION['coupon']);
        self::save([]);
    }

    public static function mergeOnLogin(array $user): void
    {
        $saved = json_decode((string)($user['cart_json'] ?? ''), true);
        $cart = self::raw();
        if (is_array($saved)) {
            foreach ($saved as $pid => $qty) {
                $cart[(int)$pid] = max((int)($cart[(int)$pid] ?? 0), (int)$qty);
            }
        }
        $_SESSION['cart'] = $cart;
        Db::update('users', ['cart_json' => json_encode($cart)], 'id=?', [$user['id']]);
    }

    /** @return array{lines:array,subtotal:float,count:int,changed:bool} */
    public static function detailed(): array
    {
        $raw = self::raw();
        $lines = [];
        $subtotal = 0.0;
        $count = 0;
        $changed = false;
        if ($raw) {
            $ids = array_map('intval', array_keys($raw));
            $rows = Db::all(
                'SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id=p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image
                 FROM products p WHERE p.id IN (' . Db::in($ids) . ') AND p.is_active=1',
                $ids
            );
            $byId = [];
            foreach ($rows as $r) {
                $byId[(int)$r['id']] = $r;
            }
            $clean = [];
            foreach ($raw as $pid => $qty) {
                $pid = (int)$pid;
                $p = $byId[$pid] ?? null;
                if (!$p || (int)$p['stock'] < 1) {
                    $changed = true;
                    continue;
                }
                $q = min((int)$qty, (int)$p['stock'], self::maxPerLine());
                if ($q !== (int)$qty) {
                    $changed = true;
                }
                $total = $q * (float)$p['price_usd'];
                $lines[] = ['p' => $p, 'qty' => $q, 'unit' => (float)$p['price_usd'], 'total' => $total];
                $subtotal += $total;
                $count += $q;
                $clean[$pid] = $q;
            }
            if ($changed) {
                self::save($clean);
            }
        }
        return ['lines' => $lines, 'subtotal' => round($subtotal, 2), 'count' => $count, 'changed' => $changed];
    }
}
