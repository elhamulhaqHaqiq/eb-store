<?php
namespace App\Controllers;

use App\Core\{Db, RateLimiter, Request, Response, Validator};
use App\Services\{Catalog, Currency};

/** JSON API v1 — the contract the future Flutter / native mobile app will consume. */
final class ApiController extends BaseController
{
    private function product(array $p, bool $full = false): array
    {
        $d = [
            'id' => (int)$p['id'], 'slug' => $p['slug'], 'sku' => $p['sku'],
            'name' => ['fa' => $p['name_fa'], 'en' => $p['name_en']],
            'price_usd' => (float)$p['price_usd'],
            'compare_usd' => $p['compare_usd'] !== null ? (float)$p['compare_usd'] : null,
            'price' => ['AFN' => round(Currency::convert((float)$p['price_usd'], 'AFN')), 'USD' => (float)$p['price_usd']],
            'discount_percent' => Catalog::discountPercent($p),
            'in_stock' => (int)$p['stock'] > 0, 'stock' => (int)$p['stock'],
            'rating' => (float)$p['rating_avg'], 'rating_count' => (int)$p['rating_count'],
            'category' => $p['cat_slug'] ?? null,
            'image' => absolute_upload($p['image'] ?? null),
        ];
        if ($full) {
            $d['description'] = ['fa' => $p['desc_fa'], 'en' => $p['desc_en']];
            $d['images'] = array_map(fn($i) => absolute_upload($i['path']), Catalog::images((int)$p['id']));
        }
        return $d;
    }

    public function products(): void
    {
        $res = Catalog::search([
            'q' => Request::str('q'), 'category' => Request::str('category') ?: null,
            'sort' => Request::str('sort', 'new'), 'page' => Request::int('page', 1),
            'sale' => Request::str('sale'), 'stock' => Request::str('stock'),
        ], min(50, max(1, Request::int('per_page', 20))));
        $this->json([
            'ok' => true, 'page' => $res['page'], 'pages' => $res['pages'], 'total' => $res['total'],
            'items' => array_map(fn($p) => $this->product($p), $res['items']),
        ]);
    }

    public function productShow(string $slug): void
    {
        $p = Catalog::find($slug);
        if (!$p) {
            $this->json(['ok' => false, 'error' => 'not_found'], 404);
        }
        $this->json(['ok' => true, 'item' => $this->product($p, true)]);
    }

    public function categories(): void
    {
        $this->json(['ok' => true, 'items' => array_map(fn($c) => [
            'id' => (int)$c['id'], 'slug' => $c['slug'], 'icon' => $c['icon'],
            'name' => ['fa' => $c['name_fa'], 'en' => $c['name_en']], 'count' => (int)$c['product_count'],
        ], Catalog::categories())]);
    }

    private function token(int $uid, string $name): string
    {
        $raw = bin2hex(random_bytes(32));
        Db::insert('api_tokens', [
            'user_id' => $uid, 'token_hash' => hash('sha256', $raw), 'name' => mb_substr($name, 0, 80),
            'expires_at' => date('Y-m-d H:i:s', time() + 86400 * 90),
        ]);
        return $raw;
    }

    public function login(): void
    {
        $b = Request::json();
        $id = trim((string)($b['identifier'] ?? ''));
        $key = strtolower($id) . '|' . Request::ip();
        if (RateLimiter::tooMany('api_login', $key)) {
            $this->json(['ok' => false, 'error' => 'too_many_attempts'], 429);
        }
        $u = strpos($id, '@') !== false
            ? Db::one('SELECT * FROM users WHERE email=?', [Validator::email($id) ?? ''])
            : Db::one('SELECT * FROM users WHERE phone=?', [Validator::phone($id) ?? '']);
        if (!$u || !password_verify((string)($b['password'] ?? ''), $u['password_hash']) || $u['status'] !== 'active') {
            RateLimiter::hit('api_login', $key);
            $this->json(['ok' => false, 'error' => 'invalid_credentials'], 401);
        }
        RateLimiter::clear('api_login', $key);
        $this->json(['ok' => true, 'token' => $this->token((int)$u['id'], (string)($b['device'] ?? 'mobile')), 'user' => $this->userOut($u)]);
    }

    private function userOut(array $u): array
    {
        return ['id' => (int)$u['id'], 'first_name' => $u['first_name'], 'last_name' => $u['last_name'], 'phone' => $u['phone'], 'email' => $u['email']];
    }

    private function authed(): array
    {
        $t = Request::bearer();
        $row = $t ? Db::one(
            "SELECT u.* FROM api_tokens a JOIN users u ON u.id=a.user_id
             WHERE a.token_hash=? AND a.expires_at > NOW() AND u.status='active'",
            [hash('sha256', $t)]
        ) : null;
        if (!$row) {
            $this->json(['ok' => false, 'error' => 'unauthorized'], 401);
        }
        return $row;
    }

    public function me(): void
    {
        $this->json(['ok' => true, 'user' => $this->userOut($this->authed())]);
    }

    public function orders(): void
    {
        $u = $this->authed();
        $rows = Db::all('SELECT order_number, status, payment_status, payment_method, currency, total_usd, created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50', [$u['id']]);
        $this->json(['ok' => true, 'items' => $rows]);
    }
}
