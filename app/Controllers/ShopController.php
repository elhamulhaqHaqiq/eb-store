<?php
namespace App\Controllers;

use App\Core\{Auth, Db, Lang, Mailer, RateLimiter, Request, Response, Session, Settings};
use App\Services\{Catalog, Currency};

final class ShopController extends BaseController
{
    public function home(): void
    {
        $this->view('shop/home', [
            'title' => '',
            'categories' => Catalog::categories(true),
            'featured' => Catalog::featured(8),
            'deals' => Catalog::deals(4),
            'latest' => Catalog::latest(8),
        ]);
    }

    public function catalog(?string $slug = null): void
    {
        $cat = null;
        if ($slug !== null) {
            $cat = Db::one('SELECT * FROM categories WHERE slug=? AND is_active=1', [$slug]);
            if (!$cat) {
                Response::abort(404);
            }
        }
        $f = [
            'q' => Request::str('q'),
            'category' => $slug,
            'min' => Request::str('min'),
            'max' => Request::str('max'),
            'sort' => Request::str('sort', 'new'),
            'sale' => Request::str('sale'),
            'stock' => Request::str('stock'),
            'page' => Request::int('page', 1),
        ];
        $res = Catalog::search($f);
        $q = $_GET;
        unset($q['page']);
        $this->view('shop/catalog', [
            'title' => $cat ? loc($cat, 'name') : ($f['q'] !== '' ? t('catalog.search_for', ['q' => $f['q']]) : t('nav.all_products')),
            'cat' => $cat,
            'f' => $f,
            'res' => $res,
            'categories' => Catalog::categories(true),
            'baseQuery' => http_build_query($q),
        ]);
    }

    public function product(string $slug): void
    {
        $p = Catalog::find($slug);
        if (!$p) {
            Response::abort(404);
        }
        Db::run('UPDATE products SET views=views+1 WHERE id=?', [$p['id']]);
        $canReview = false;
        if ($uid = Auth::id()) {
            $canReview = !Db::val('SELECT 1 FROM reviews WHERE user_id=? AND product_id=?', [$uid, $p['id']]);
        }
        $this->view('shop/product', [
            'title' => loc($p, 'name'),
            'metaDesc' => mb_substr(strip_tags(loc($p, 'short') ?: loc($p, 'desc')), 0, 160),
            'p' => $p,
            'images' => Catalog::images((int)$p['id']),
            'reviews' => Catalog::reviews((int)$p['id']),
            'related' => Catalog::related($p),
            'canReview' => $canReview,
        ]);
    }

    public function review(string $slug): void
    {
        $user = Auth::requireUser();
        $p = Catalog::find($slug);
        if (!$p) {
            Response::abort(404);
        }
        $rating = Request::int('rating');
        $body = mb_substr(Request::str('body'), 0, 1500);
        if ($rating < 1 || $rating > 5 || mb_strlen($body) < 5) {
            $this->fail('review.invalid', '/product/' . $slug . '#reviews');
        }
        if (!Db::val('SELECT 1 FROM reviews WHERE user_id=? AND product_id=?', [$user['id'], $p['id']])) {
            Db::insert('reviews', [
                'product_id' => $p['id'], 'user_id' => $user['id'], 'rating' => $rating,
                'title' => mb_substr(Request::str('title'), 0, 120) ?: null, 'body' => $body, 'status' => 'pending',
            ]);
        }
        Session::flash('success', t('review.thanks'));
        Response::redirect('/product/' . $slug . '#reviews');
    }

    public function suggest(): void
    {
        $q = Request::str('q');
        if (mb_strlen($q) < 2) {
            $this->json(['items' => []]);
        }
        $res = Catalog::search(['q' => $q], 6);
        $items = array_map(fn($p) => [
            'name' => loc($p, 'name'),
            'url' => url('product/' . $p['slug']),
            'price' => money((float)$p['price_usd']),
            'image' => upload_url($p['image']),
        ], $res['items']);
        $this->json(['items' => $items, 'all' => url('shop?q=' . rawurlencode($q))]);
    }

    public function rates(): void
    {
        $this->view('shop/rates', ['title' => t('rates.title')]);
    }

    public function ratesJson(): void
    {
        $out = [];
        foreach (Currency::rates() as $r) {
            $out[] = [
                'code' => $r['code'], 'buy' => (float)$r['afn_buy'], 'sell' => (float)$r['afn_sell'],
                'source' => $r['source'], 'updated_at' => $r['fetched_at'],
            ];
        }
        $this->json(['base' => 'AFN', 'rates' => $out]);
    }

    public function page(string $slug): void
    {
        if (!in_array($slug, ['about', 'shipping', 'returns', 'privacy', 'terms'], true)) {
            Response::abort(404);
        }
        $this->view('shop/page', ['title' => t("page.$slug.title"), 'slug' => $slug]);
    }

    public function contactForm(): void
    {
        $this->view('shop/contact', ['title' => t('nav.contact')]);
    }

    public function contactSend(): void
    {
        if (Request::str('website') !== '') { // honeypot
            Response::redirect('/contact');
        }
        $name = mb_substr(Request::str('name'), 0, 120);
        $contact = mb_substr(Request::str('contact'), 0, 190);
        $msg = mb_substr(Request::str('message'), 0, 3000);
        Session::withInput($_POST);
        if ($name === '' || $contact === '' || mb_strlen($msg) < 10) {
            $this->fail('contact.invalid', '/contact');
        }
        if (RateLimiter::tooMany('contact', Request::ip(), 5, 60)) {
            Response::abort(429);
        }
        RateLimiter::hit('contact', Request::ip());
        Db::insert('contact_messages', ['name' => $name, 'contact' => $contact, 'message' => $msg, 'ip' => Request::ip()]);
        Session::flash('success', t('contact.sent'));
        Response::redirect('/contact');
    }

    public function setLang(string $code): void
    {
        if (isset(Lang::SUPPORTED[$code])) {
            setcookie('lang', $code, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => Request::isHttps()]);
        }
        Response::back('/');
    }

    public function setCurrency(string $code): void
    {
        $code = strtoupper($code);
        if (isset(Currency::enabled()[$code])) {
            setcookie('cur', $code, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => Request::isHttps()]);
        }
        Response::back('/');
    }

    public function offline(): void
    {
        $this->view('shop/offline', ['title' => t('offline.title')]);
    }
}
