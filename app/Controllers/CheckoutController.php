<?php
namespace App\Controllers;

use App\Core\{Auth, Db, Request, Response, Session, Validator};
use App\Services\{Cart, Currency, Orders};

final class CheckoutController extends BaseController
{
    public function show(): void
    {
        $user = Auth::requireUser();
        $cart = Cart::detailed();
        if (!$cart['lines']) {
            $this->fail('cart.empty', '/cart');
        }
        $coupon = null;
        $discount = 0.0;
        if ($code = Session::get('coupon')) {
            $q = Orders::quoteCoupon($code, $cart['subtotal']);
            if ($q['ok']) {
                $coupon = $q['coupon'];
                $discount = $q['discount'];
            }
        }
        $addresses = Db::all('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC, id DESC', [$user['id']]);
        $zones = [];
        foreach (Db::all('SELECT province, fee_usd, eta_days FROM shipping_zones WHERE is_active=1') as $z) {
            $zones[$z['province']] = $z;
        }
        $this->view('shop/checkout', [
            'title' => t('checkout.title'),
            'user' => $user,
            'cart' => $cart,
            'coupon' => $coupon,
            'discount' => $discount,
            'addresses' => $addresses,
            'zones' => $zones,
        ]);
    }

    public function place(): void
    {
        $user = Auth::requireUser();
        Session::withInput($_POST);
        $provinces = afghan_provinces();
        $in = [
            'recipient_name' => mb_substr(Request::str('recipient_name'), 0, 120),
            'phone' => Validator::phone(Request::str('phone')),
            'province' => Request::str('province'),
            'city' => mb_substr(Request::str('city'), 0, 100),
            'address_line' => mb_substr(Request::str('address_line'), 0, 400),
            'notes' => mb_substr(Request::str('notes'), 0, 500),
            'payment_method' => Request::str('payment_method'),
            'coupon' => Session::get('coupon'),
        ];
        if ($in['recipient_name'] === '' || !$in['phone'] || !isset($provinces[$in['province']])
            || $in['city'] === '' || mb_strlen($in['address_line']) < 5) {
            $this->fail('checkout.invalid', '/checkout');
        }
        if (!in_array($in['payment_method'], Orders::PAYMENTS, true)) {
            $this->fail('checkout.invalid', '/checkout');
        }
        if (Request::str('accept_terms') !== '1') {
            $this->fail('checkout.accept_terms', '/checkout');
        }
        $r = Orders::place($user, $in);
        if (!$r['ok']) {
            $this->fail($r['error'], '/cart');
        }
        if (Request::str('save_address') === '1') {
            Db::insert('addresses', [
                'user_id' => $user['id'], 'label' => t('addr.default_label'), 'recipient_name' => $in['recipient_name'],
                'phone' => $in['phone'], 'province' => $in['province'], 'city' => $in['city'],
                'address_line' => $in['address_line'], 'is_default' => 0,
            ]);
        }
        Cart::clear();
        unset($_SESSION['_old']);
        Session::set('last_order', $r['number']);
        Response::redirect('/order/success/' . $r['number']);
    }

    public function success(string $number): void
    {
        $user = Auth::requireUser();
        $order = Db::one('SELECT * FROM orders WHERE order_number=? AND user_id=?', [$number, $user['id']]);
        if (!$order) {
            Response::abort(404);
        }
        $items = Db::all('SELECT * FROM order_items WHERE order_id=?', [$order['id']]);
        $this->view('shop/order-success', ['title' => t('checkout.success_title'), 'order' => $order, 'items' => $items]);
    }
}
