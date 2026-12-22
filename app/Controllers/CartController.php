<?php
namespace App\Controllers;

use App\Core\{Request, Response, Session};
use App\Services\{Cart, Orders};

final class CartController extends BaseController
{
    public function show(): void
    {
        $cart = Cart::detailed();
        $coupon = null;
        $discount = 0.0;
        if ($code = Session::get('coupon')) {
            $q = Orders::quoteCoupon($code, $cart['subtotal']);
            if ($q['ok']) {
                $coupon = $q['coupon'];
                $discount = $q['discount'];
            } else {
                Session::forget('coupon');
            }
        }
        $this->view('shop/cart', ['title' => t('cart.title'), 'cart' => $cart, 'coupon' => $coupon, 'discount' => $discount]);
    }

    private function summary(): array
    {
        $c = Cart::detailed();
        return ['count' => $c['count'], 'subtotal' => money($c['subtotal'])];
    }

    public function add(): void
    {
        $r = Cart::add(Request::int('product_id'), max(1, Request::int('qty', 1)));
        if (Request::wantsJson()) {
            $this->json($r + $this->summary() + ['message' => $r['ok'] ? t('cart.added') : t($r['error'])], $r['ok'] ? 200 : 422);
        }
        Session::flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('cart.added') : t($r['error']));
        if (Request::str('buy_now') === '1' && $r['ok']) {
            Response::redirect('/checkout');
        }
        Response::back('/cart');
    }

    public function update(): void
    {
        foreach (Request::arr('qty') as $pid => $qty) {
            Cart::set((int)$pid, (int)$qty);
        }
        if (Request::wantsJson()) {
            $this->json(['ok' => true] + $this->summary());
        }
        Response::redirect('/cart');
    }

    public function remove(string $id): void
    {
        Cart::remove((int)$id);
        Response::redirect('/cart');
    }

    public function coupon(): void
    {
        if (Request::str('remove') === '1') {
            Session::forget('coupon');
            Response::redirect('/cart');
        }
        $code = strtoupper(Request::str('code'));
        $q = Orders::quoteCoupon($code, Cart::detailed()['subtotal']);
        if ($q['ok']) {
            Session::set('coupon', $code);
            Session::flash('success', t('coupon.applied'));
        } else {
            Session::flash('error', t($q['error']));
        }
        Response::redirect('/cart');
    }
}
