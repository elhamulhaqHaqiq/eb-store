<?php
namespace App\Controllers;

use App\Core\{Auth, Db, Request, Response, Session, Validator};
use App\Services\{Catalog, Orders};

final class AccountController extends BaseController
{
    public function index(): void
    {
        $u = Auth::requireUser();
        $stats = Db::one(
            "SELECT COUNT(*) AS orders, COALESCE(SUM(CASE WHEN status<>'cancelled' THEN total_usd END),0) AS spent
             FROM orders WHERE user_id=?",
            [$u['id']]
        );
        $stats['wishlist'] = (int)Db::val('SELECT COUNT(*) FROM wishlists WHERE user_id=?', [$u['id']]);
        $recent = Db::all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 3', [$u['id']]);
        $this->view('account/index', ['title' => t('account.title'), 'u' => $u, 'stats' => $stats, 'recent' => $recent, 'tab' => 'index']);
    }

    public function profile(): void
    {
        $u = Auth::requireUser();
        $this->view('account/profile', ['title' => t('account.profile'), 'u' => $u, 'tab' => 'profile']);
    }

    public function updateProfile(): void
    {
        $u = Auth::requireUser();
        $first = mb_substr(Request::str('first_name'), 0, 80);
        $last = mb_substr(Request::str('last_name'), 0, 80);
        $phone = Validator::phone(Request::str('phone'));
        $emailRaw = Request::str('email');
        $email = $emailRaw === '' ? null : Validator::email($emailRaw);
        if ($first === '' || $last === '' || !$phone || ($emailRaw !== '' && !$email)) {
            $this->fail('checkout.invalid', '/account/profile');
        }
        if (Db::val('SELECT 1 FROM users WHERE phone=? AND id<>?', [$phone, $u['id']])) {
            $this->fail('val.phone_taken', '/account/profile');
        }
        if ($email && Db::val('SELECT 1 FROM users WHERE email=? AND id<>?', [$email, $u['id']])) {
            $this->fail('val.email_taken', '/account/profile');
        }
        $province = Request::str('province');
        Db::update('users', [
            'first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'email' => $email,
            'province' => isset(afghan_provinces()[$province]) ? $province : null,
            'marketing_opt_in' => Request::str('marketing') === '1' ? 1 : 0,
        ], 'id=?', [$u['id']]);
        Session::flash('success', t('account.saved'));
        Response::redirect('/account/profile');
    }

    public function updatePassword(): void
    {
        $u = Auth::requireUser();
        $cur = (string)Request::input('current_password', '');
        $new = (string)Request::input('password', '');
        if (!password_verify($cur, $u['password_hash'])) {
            $this->fail('account.bad_current', '/account/profile');
        }
        $issues = Validator::passwordIssues($new);
        if ($issues) {
            $this->fail($issues[0], '/account/profile');
        }
        if ($new !== (string)Request::input('password_confirm', '')) {
            $this->fail('val.pw_match', '/account/profile');
        }
        Db::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id=?', [$u['id']]);
        session_regenerate_id(true);
        Session::flash('success', t('account.pw_changed'));
        Response::redirect('/account/profile');
    }

    public function orders(): void
    {
        $u = Auth::requireUser();
        $page = max(1, Request::int('page', 1));
        $total = (int)Db::val('SELECT COUNT(*) FROM orders WHERE user_id=?', [$u['id']]);
        $pages = max(1, (int)ceil($total / 10));
        $page = min($page, $pages);
        $orders = Db::all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 10 OFFSET ' . (($page - 1) * 10), [$u['id']]);
        $this->view('account/orders', ['title' => t('account.orders'), 'u' => $u, 'orders' => $orders, 'page' => $page, 'pages' => $pages, 'tab' => 'orders']);
    }

    public function order(string $number): void
    {
        $u = Auth::requireUser();
        $order = Db::one('SELECT * FROM orders WHERE order_number=? AND user_id=?', [$number, $u['id']]);
        if (!$order) {
            Response::abort(404);
        }
        $this->view('account/order', [
            'title' => $order['order_number'], 'u' => $u, 'tab' => 'orders', 'order' => $order,
            'items' => Db::all('SELECT * FROM order_items WHERE order_id=?', [$order['id']]),
            'events' => Db::all('SELECT * FROM order_events WHERE order_id=? ORDER BY id', [$order['id']]),
        ]);
    }

    public function cancelOrder(string $number): void
    {
        $u = Auth::requireUser();
        $o = Db::one('SELECT * FROM orders WHERE order_number=? AND user_id=?', [$number, $u['id']]);
        if (!$o || $o['status'] !== 'pending') {
            $this->fail('account.cannot_cancel', '/account/orders');
        }
        Orders::setStatus((int)$o['id'], 'cancelled', t('account.cancelled_by_customer'), null);
        Session::flash('success', t('account.order_cancelled'));
        Response::redirect('/account/orders/' . $number);
    }

    public function addresses(): void
    {
        $u = Auth::requireUser();
        $this->view('account/addresses', [
            'title' => t('account.addresses'), 'u' => $u, 'tab' => 'addresses',
            'addresses' => Db::all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC, id DESC', [$u['id']]),
        ]);
    }

    public function addAddress(): void
    {
        $u = Auth::requireUser();
        $phone = Validator::phone(Request::str('phone'));
        $province = Request::str('province');
        $d = [
            'user_id' => $u['id'],
            'label' => mb_substr(Request::str('label'), 0, 60) ?: t('addr.default_label'),
            'recipient_name' => mb_substr(Request::str('recipient_name'), 0, 120),
            'phone' => $phone, 'province' => $province,
            'city' => mb_substr(Request::str('city'), 0, 100),
            'address_line' => mb_substr(Request::str('address_line'), 0, 400),
        ];
        if ($d['recipient_name'] === '' || !$phone || !isset(afghan_provinces()[$province]) || $d['city'] === '' || mb_strlen($d['address_line']) < 5) {
            $this->fail('checkout.invalid', '/account/addresses');
        }
        $isFirst = !Db::val('SELECT 1 FROM addresses WHERE user_id=?', [$u['id']]);
        $d['is_default'] = $isFirst || Request::str('is_default') === '1' ? 1 : 0;
        if ($d['is_default']) {
            Db::run('UPDATE addresses SET is_default=0 WHERE user_id=?', [$u['id']]);
        }
        Db::insert('addresses', $d);
        Session::flash('success', t('account.saved'));
        Response::redirect('/account/addresses');
    }

    public function deleteAddress(string $id): void
    {
        $u = Auth::requireUser();
        Db::run('DELETE FROM addresses WHERE id=? AND user_id=?', [(int)$id, $u['id']]);
        Response::redirect('/account/addresses');
    }

    public function defaultAddress(string $id): void
    {
        $u = Auth::requireUser();
        Db::run('UPDATE addresses SET is_default=0 WHERE user_id=?', [$u['id']]);
        Db::run('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?', [(int)$id, $u['id']]);
        Response::redirect('/account/addresses');
    }

    public function wishlist(): void
    {
        $u = Auth::requireUser();
        $items = Db::all(
            'SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id=p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image
             FROM wishlists w JOIN products p ON p.id=w.product_id WHERE w.user_id=? AND p.is_active=1 ORDER BY w.created_at DESC',
            [$u['id']]
        );
        $this->view('account/wishlist', ['title' => t('account.wishlist'), 'u' => $u, 'tab' => 'wishlist', 'items' => $items]);
    }

    public function toggleWishlist(): void
    {
        $uid = Auth::id();
        if (!$uid) {
            if (Request::wantsJson()) {
                $this->json(['ok' => false, 'login' => url('login')], 401);
            }
            Auth::requireUser();
        }
        $pid = Request::int('product_id');
        if (!Db::val('SELECT 1 FROM products WHERE id=?', [$pid])) {
            $this->json(['ok' => false], 404);
        }
        $exists = Db::val('SELECT 1 FROM wishlists WHERE user_id=? AND product_id=?', [$uid, $pid]);
        if ($exists) {
            Db::run('DELETE FROM wishlists WHERE user_id=? AND product_id=?', [$uid, $pid]);
        } else {
            Db::run('INSERT IGNORE INTO wishlists(user_id, product_id) VALUES(?,?)', [$uid, $pid]);
        }
        if (Request::wantsJson()) {
            $this->json(['ok' => true, 'active' => !$exists, 'message' => t($exists ? 'wish.removed' : 'wish.added')]);
        }
        Response::back('/account/wishlist');
    }
}
