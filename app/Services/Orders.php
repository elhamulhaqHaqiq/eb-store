<?php
namespace App\Services;

use App\Core\{Db, Request, Settings};

final class Orders
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];
    public const PAYMENTS = ['cod', 'pickup', 'bank_transfer'];

    /** @return array{ok:bool,discount?:float,coupon?:array,error?:string} */
    public static function quoteCoupon(string $code, float $subtotal, bool $lock = false): array
    {
        $c = Db::one('SELECT * FROM coupons WHERE code=? AND is_active=1' . ($lock ? ' FOR UPDATE' : ''), [strtoupper(trim($code))]);
        $now = date('Y-m-d H:i:s');
        if (!$c) {
            return ['ok' => false, 'error' => 'coupon.invalid'];
        }
        if (($c['starts_at'] && $c['starts_at'] > $now) || ($c['expires_at'] && $c['expires_at'] < $now)) {
            return ['ok' => false, 'error' => 'coupon.expired'];
        }
        if ($c['max_uses'] !== null && (int)$c['used_count'] >= (int)$c['max_uses']) {
            return ['ok' => false, 'error' => 'coupon.used_up'];
        }
        if ($subtotal < (float)$c['min_order_usd']) {
            return ['ok' => false, 'error' => 'coupon.min_order'];
        }
        $d = $c['type'] === 'percent' ? $subtotal * (float)$c['value'] / 100 : (float)$c['value'];
        return ['ok' => true, 'discount' => round(min($d, $subtotal), 2), 'coupon' => $c];
    }

    public static function shippingFor(string $province, float $subtotalAfterDiscount): float
    {
        $free = (float)Settings::get('free_shipping_usd', 0);
        if ($free > 0 && $subtotalAfterDiscount >= $free) {
            return 0.0;
        }
        $zone = Db::one('SELECT fee_usd FROM shipping_zones WHERE province=? AND is_active=1', [$province]);
        return $zone ? (float)$zone['fee_usd'] : (float)Settings::get('shipping_default_usd', 3);
    }

    /** @return array{ok:bool,order_id?:int,number?:string,error?:string} */
    public static function place(array $user, array $in): array
    {
        try {
            return Db::tx(function () use ($user, $in) {
                $cart = Cart::raw();
                if (!$cart) {
                    throw new \DomainException('cart.empty');
                }
                $ids = array_map('intval', array_keys($cart));
                $rows = Db::all(
                    'SELECT id, sku, name_fa, name_en, price_usd, stock, is_active,
                        (SELECT path FROM product_images i WHERE i.product_id=products.id ORDER BY i.sort_order, i.id LIMIT 1) AS image
                     FROM products WHERE id IN (' . Db::in($ids) . ') FOR UPDATE',
                    $ids
                );
                $byId = [];
                foreach ($rows as $r) {
                    $byId[(int)$r['id']] = $r;
                }
                $items = [];
                $subtotal = 0.0;
                foreach ($cart as $pid => $qty) {
                    $p = $byId[(int)$pid] ?? null;
                    if (!$p || !(int)$p['is_active'] || (int)$p['stock'] < (int)$qty) {
                        throw new \DomainException('checkout.stock_changed');
                    }
                    $line = round((float)$p['price_usd'] * (int)$qty, 2);
                    $subtotal += $line;
                    $items[] = [$p, (int)$qty, $line];
                }
                $subtotal = round($subtotal, 2);

                $discount = 0.0;
                $couponCode = null;
                $couponRow = null;
                if (!empty($in['coupon'])) {
                    $q = self::quoteCoupon($in['coupon'], $subtotal, true);
                    if (!$q['ok']) {
                        throw new \DomainException($q['error']);
                    }
                    $discount = $q['discount'];
                    $couponRow = $q['coupon'];
                    $couponCode = $couponRow['code'];
                }
                $shipping = $in['payment_method'] === 'pickup' ? 0.0 : self::shippingFor($in['province'], $subtotal - $discount);
                $total = round($subtotal - $discount + $shipping, 2);

                $cur = Currency::current();
                $number = 'EB-' . date('ymd') . '-' . random_int(10000, 99999);
                $orderId = Db::insert('orders', [
                    'order_number' => $number,
                    'user_id' => $user['id'],
                    'status' => 'pending',
                    'payment_method' => $in['payment_method'],
                    'payment_status' => 'unpaid',
                    'currency' => $cur,
                    'rate_usd_afn' => Currency::afnPer('USD'),
                    'rate_cur_afn' => Currency::afnPer($cur),
                    'subtotal_usd' => $subtotal,
                    'discount_usd' => $discount,
                    'shipping_usd' => $shipping,
                    'total_usd' => $total,
                    'coupon_code' => $couponCode,
                    'recipient_name' => $in['recipient_name'],
                    'phone' => $in['phone'],
                    'province' => $in['province'],
                    'city' => $in['city'],
                    'address_line' => $in['address_line'],
                    'notes' => $in['notes'] ?: null,
                    'ip' => Request::ip(),
                ]);
                foreach ($items as [$p, $qty, $line]) {
                    Db::insert('order_items', [
                        'order_id' => $orderId,
                        'product_id' => $p['id'],
                        'name_fa' => $p['name_fa'],
                        'name_en' => $p['name_en'],
                        'sku' => $p['sku'],
                        'image' => $p['image'],
                        'unit_usd' => $p['price_usd'],
                        'qty' => $qty,
                        'total_usd' => $line,
                    ]);
                    Db::run('UPDATE products SET stock=stock-?, sold=sold+? WHERE id=?', [$qty, $qty, $p['id']]);
                }
                if ($couponRow) {
                    Db::run('UPDATE coupons SET used_count=used_count+1 WHERE id=?', [$couponRow['id']]);
                }
                Db::insert('order_events', ['order_id' => $orderId, 'status' => 'pending', 'note' => null]);
                return ['ok' => true, 'order_id' => $orderId, 'number' => $number];
            });
        } catch (\DomainException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /** Change status; cancelling restores stock. Cancelled orders are final. */
    public static function setStatus(int $orderId, string $status, ?string $note, ?int $adminId): bool
    {
        if (!in_array($status, self::STATUSES, true)) {
            return false;
        }
        return (bool)Db::tx(function () use ($orderId, $status, $note, $adminId) {
            $o = Db::one('SELECT * FROM orders WHERE id=? FOR UPDATE', [$orderId]);
            if (!$o || $o['status'] === 'cancelled' || $o['status'] === $status) {
                return false;
            }
            $upd = ['status' => $status];
            if ($status === 'cancelled') {
                foreach (Db::all('SELECT product_id, qty FROM order_items WHERE order_id=?', [$orderId]) as $it) {
                    if ($it['product_id']) {
                        Db::run('UPDATE products SET stock=stock+?, sold=GREATEST(0,sold-?) WHERE id=?', [$it['qty'], $it['qty'], $it['product_id']]);
                    }
                }
                if ($o['payment_status'] === 'paid') {
                    $upd['payment_status'] = 'refunded';
                }
            }
            if ($status === 'delivered' && $o['payment_status'] === 'unpaid' && $o['payment_method'] !== 'bank_transfer') {
                $upd['payment_status'] = 'paid';
            }
            Db::update('orders', $upd, 'id=?', [$orderId]);
            Db::insert('order_events', ['order_id' => $orderId, 'status' => $status, 'note' => $note ?: null, 'admin_id' => $adminId]);
            return true;
        });
    }
}
