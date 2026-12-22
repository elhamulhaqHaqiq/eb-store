<?php
use App\Core\{Auth, Lang, Request, Session, Settings};
use App\Services\{Cart, Catalog, Currency};

$cartCount = Cart::count();
$user = Auth::user();
$flashes = Session::flashes();
$navCats = Catalog::categories(true);
$curRows = Currency::enabled();
$curNow = Currency::current();
$ticker = Currency::ticker();
$otherLang = Lang::isFa() ? 'en' : 'fa';
$path = Request::path();
$tagline = (string)Settings::get('store_tagline_' . Lang::code(), '');
$title = $title ?? '';
$metaDesc = $metaDesc ?? $tagline;
$active = function (string $p) use ($path): string {
    return ($p === '/' ? $path === '/' : strpos($path, $p) === 0) ? ' active' : '';
};
$cfg = [
    'base' => Request::base(), 'csrf' => App\Core\Csrf::token(), 'lang' => Lang::code(), 'cur' => $curNow,
    'i18n' => [
        'added' => t('cart.added'), 'error' => t('err.generic'), 'login' => t('auth.login_required'),
        'strength' => [t('pw.weak'), t('pw.fair'), t('pw.good'), t('pw.strong')],
        'copied' => t('common.copied'), 'offline' => t('offline.banner'), 'noResults' => t('search.none'), 'all' => t('search.all'),
    ],
];
?><!doctype html>
<html lang="<?= e(Lang::code()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($title !== '' ? $title . ' — ' : '') . store_name()) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="theme-color" content="#101b2d">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?= e(store_name()) ?>">
<meta property="og:title" content="<?= e($title !== '' ? $title : store_name()) ?>">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<meta property="og:type" content="website">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('img/icon-192.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="lang-<?= e(Lang::code()) ?>">
<?php include APP_PATH . '/Views/partials/icons.php'; ?>
<a class="skip" href="#main"><?= e(t('common.skip')) ?></a>

<?php if ($ticker): ?>
<div class="ticker" aria-label="<?= e(t('rates.title')) ?>">
  <a class="ticker-label" href="<?= e(url('rates')) ?>"><?= icon('trend-up') ?><span><?= e(t('rates.title')) ?></span></a>
  <div class="ticker-viewport">
    <div class="ticker-track">
      <?php for ($copy = 0; $copy < 2; $copy++): ?>
        <div class="ticker-set" <?= $copy ? 'aria-hidden="true"' : '' ?>>
          <?php foreach ($ticker as $r): $tr = rate_trend($r); ?>
            <span class="tk"><b><?= e($r['code']) ?></b><span class="num"><?= e(rate_fmt((float)$r['afn_sell'])) ?></span><i class="trend trend-<?= $tr ?>"><?= $tr === 'up' ? '▲' : ($tr === 'down' ? '▼' : '•') ?></i></span>
          <?php endforeach; ?>
          <span class="tk tk-src"><?= e(t('rates.src_' . Currency::sourceKey())) ?></span>
        </div>
      <?php endfor; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<header class="site-header">
  <div class="container hdr">
    <button class="icon-btn only-mobile" type="button" data-drawer-open aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu') ?></button>
    <a class="logo" href="<?= e(url('/')) ?>" aria-label="<?= e(store_name()) ?>">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="38" height="38"><span><?= e(store_name()) ?></span>
    </a>
    <form class="search" action="<?= e(url('shop')) ?>" method="get" role="search" autocomplete="off">
      <?= icon('search', 'ic search-ic') ?>
      <input id="q" name="q" type="search" value="<?= e(Request::str('q')) ?>" placeholder="<?= e(t('search.placeholder')) ?>" aria-label="<?= e(t('search.placeholder')) ?>" enterkeyhint="search">
      <div class="suggest" id="suggest" hidden></div>
    </form>
    <div class="hdr-actions">
      <details class="dd hide-mobile">
        <summary class="chip" aria-label="<?= e(t('footer.currency')) ?>"><?= icon('dollar') ?><span><?= e($curNow) ?></span></summary>
        <div class="dd-menu">
          <?php foreach ($curRows as $r): ?>
            <a href="<?= e(url('currency/' . $r['code'])) ?>" class="<?= $r['code'] === $curNow ? 'sel' : '' ?>"><b><?= e($r['code']) ?></b> <?= e(Lang::isFa() ? $r['name_fa'] : $r['name_en']) ?></a>
          <?php endforeach; ?>
        </div>
      </details>
      <a class="chip hide-mobile" href="<?= e(url('lang/' . $otherLang)) ?>" hreflang="<?= e($otherLang) ?>" lang="<?= e($otherLang) ?>"><?= icon('globe') ?><span><?= e(Lang::SUPPORTED[$otherLang]['name']) ?></span></a>
      <a class="icon-btn hide-mobile" href="<?= e(url($user ? 'account/wishlist' : 'login')) ?>" aria-label="<?= e(t('account.wishlist')) ?>"><?= icon('heart') ?></a>
      <a class="icon-btn hide-mobile" href="<?= e(url($user ? 'account' : 'login')) ?>" aria-label="<?= e(t('nav.account')) ?>"><?= icon('user') ?></a>
      <a class="icon-btn cart-btn" href="<?= e(url('cart')) ?>" aria-label="<?= e(t('nav.cart')) ?>"><?= icon('bag') ?><span class="badge-count" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= e(Lang::digits((string)$cartCount)) ?></span></a>
    </div>
  </div>
  <nav class="cat-nav" aria-label="<?= e(t('nav.categories')) ?>">
    <div class="container cat-scroll">
      <a href="<?= e(url('shop')) ?>" class="cat-pill<?= $path === '/shop' && !Request::str('q') ? ' active' : '' ?>"><?= icon('grid') ?><?= e(t('nav.all_products')) ?></a>
      <?php foreach ($navCats as $c): ?>
        <a href="<?= e(url('category/' . $c['slug'])) ?>" class="cat-pill<?= $path === '/category/' . $c['slug'] ? ' active' : '' ?>"><?= icon($c['icon']) ?><?= e(loc($c, 'name')) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(url('shop?sale=1')) ?>" class="cat-pill hot"><?= icon('percent') ?><?= e(t('nav.deals')) ?></a>
    </div>
  </nav>
</header>

<aside class="drawer" id="drawer" hidden aria-label="<?= e(t('nav.menu')) ?>">
  <div class="drawer-backdrop" data-drawer-close></div>
  <div class="drawer-panel">
    <div class="drawer-head"><a class="logo" href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="34" height="34"><span><?= e(store_name()) ?></span></a>
      <button class="icon-btn" type="button" data-drawer-close aria-label="<?= e(t('common.close')) ?>"><?= icon('x') ?></button></div>
    <div class="drawer-links">
      <a href="<?= e(url('/')) ?>"><?= icon('home') ?><?= e(t('nav.home')) ?></a>
      <a href="<?= e(url('shop')) ?>"><?= icon('grid') ?><?= e(t('nav.all_products')) ?></a>
      <a href="<?= e(url('rates')) ?>"><?= icon('trend-up') ?><?= e(t('rates.title')) ?></a>
      <a href="<?= e(url('account/orders')) ?>"><?= icon('package') ?><?= e(t('account.orders')) ?></a>
      <a href="<?= e(url('account/wishlist')) ?>"><?= icon('heart') ?><?= e(t('account.wishlist')) ?></a>
      <a href="<?= e(url('contact')) ?>"><?= icon('headset') ?><?= e(t('nav.contact')) ?></a>
    </div>
    <div class="drawer-prefs">
      <div><span><?= e(t('footer.language')) ?></span>
        <div class="seg"><?php foreach (Lang::SUPPORTED as $code => $meta): ?><a href="<?= e(url('lang/' . $code)) ?>" class="<?= $code === Lang::code() ? 'on' : '' ?>"><?= e($meta['name']) ?></a><?php endforeach; ?></div></div>
      <div><span><?= e(t('footer.currency')) ?></span>
        <div class="seg"><?php foreach ($curRows as $r): ?><a href="<?= e(url('currency/' . $r['code'])) ?>" class="<?= $r['code'] === $curNow ? 'on' : '' ?>"><?= e($r['code']) ?></a><?php endforeach; ?></div></div>
    </div>
  </div>
</aside>

<?php if ($flashes): ?>
<div class="container flashes" role="status">
  <?php foreach ($flashes as $f): ?>
    <div class="flash flash-<?= e($f['type']) ?>"><?= icon($f['type'] === 'success' ? 'check' : 'bell') ?><span><?= nl2br(e($f['msg'])) ?></span></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main" class="main"><?= $content ?></main>

<footer class="site-footer">
  <div class="container">
    <div class="trust">
      <div><?= icon('truck') ?><b><?= e(t('trust.delivery')) ?></b><small><?= e(t('trust.delivery_d')) ?></small></div>
      <div><?= icon('shield') ?><b><?= e(t('trust.genuine')) ?></b><small><?= e(t('trust.genuine_d')) ?></small></div>
      <div><?= icon('return') ?><b><?= e(t('trust.returns')) ?></b><small><?= e(t('trust.returns_d')) ?></small></div>
      <div><?= icon('headset') ?><b><?= e(t('trust.support')) ?></b><small><?= e(t('trust.support_d')) ?></small></div>
    </div>
    <div class="foot-grid">
      <div class="foot-brand">
        <a class="logo" href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40"><span><?= e(store_name()) ?></span></a>
        <p><?= e($tagline) ?></p>
        <ul class="contact-list">
          <?php if ($v = Settings::get('contact_phone')): ?><li><?= icon('phone') ?><a href="tel:<?= e(preg_replace('/\s+/', '', $v)) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
          <?php if ($v = Settings::get('contact_whatsapp')): ?><li><?= icon('whatsapp') ?><a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $v)) ?>" rel="noopener" target="_blank" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
          <?php if ($v = Settings::get('contact_email')): ?><li><?= icon('mail') ?><a href="mailto:<?= e($v) ?>" dir="ltr"><?= e($v) ?></a></li><?php endif; ?>
          <?php if ($v = Settings::get('address_' . Lang::code())): ?><li><?= icon('pin') ?><span><?= e($v) ?></span></li><?php endif; ?>
        </ul>
        <div class="social">
          <?php foreach (['facebook' => 'facebook_url', 'instagram' => 'instagram_url', 'telegram' => 'telegram_url'] as $ic => $key): if ($u = Settings::get($key)): ?>
            <a href="<?= e($u) ?>" rel="noopener" target="_blank" aria-label="<?= e($ic) ?>"><?= icon($ic === 'telegram' ? 'send' : $ic) ?></a>
          <?php endif; endforeach; ?>
        </div>
      </div>
      <nav class="foot-col" aria-label="<?= e(t('footer.shop')) ?>">
        <h4><?= e(t('footer.shop')) ?></h4>
        <a href="<?= e(url('shop')) ?>"><?= e(t('nav.all_products')) ?></a>
        <?php foreach (array_slice($navCats, 0, 5) as $c): ?><a href="<?= e(url('category/' . $c['slug'])) ?>"><?= e(loc($c, 'name')) ?></a><?php endforeach; ?>
      </nav>
      <nav class="foot-col" aria-label="<?= e(t('footer.help')) ?>">
        <h4><?= e(t('footer.help')) ?></h4>
        <a href="<?= e(url('page/about')) ?>"><?= e(t('page.about.title')) ?></a>
        <a href="<?= e(url('page/shipping')) ?>"><?= e(t('page.shipping.title')) ?></a>
        <a href="<?= e(url('page/returns')) ?>"><?= e(t('page.returns.title')) ?></a>
        <a href="<?= e(url('page/privacy')) ?>"><?= e(t('page.privacy.title')) ?></a>
        <a href="<?= e(url('page/terms')) ?>"><?= e(t('page.terms.title')) ?></a>
        <a href="<?= e(url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
      </nav>
      <div class="foot-rates"><?php App\Core\View::partial('partials/rates-card', ['full' => false]); ?></div>
    </div>
    <div class="foot-bottom">
      <div class="prefs">
        <div class="pref"><?= icon('globe') ?><span><?= e(t('footer.language')) ?></span>
          <div class="seg"><?php foreach (Lang::SUPPORTED as $code => $meta): ?><a href="<?= e(url('lang/' . $code)) ?>" class="<?= $code === Lang::code() ? 'on' : '' ?>" hreflang="<?= e($code) ?>"><?= e($meta['name']) ?></a><?php endforeach; ?></div></div>
        <div class="pref"><?= icon('dollar') ?><span><?= e(t('footer.currency')) ?></span>
          <div class="seg"><?php foreach ($curRows as $r): ?><a href="<?= e(url('currency/' . $r['code'])) ?>" class="<?= $r['code'] === $curNow ? 'on' : '' ?>"><?= e($r['code']) ?></a><?php endforeach; ?></div></div>
      </div>
      <p class="copy">© <?= e(Lang::digits(date('Y'))) ?> <?= e(store_name()) ?> — <?= e(t('footer.rights')) ?></p>
    </div>
  </div>
</footer>

<nav class="bottom-nav" aria-label="<?= e(t('nav.menu')) ?>">
  <a href="<?= e(url('/')) ?>" class="<?= trim($active('/')) ?>"><?= icon('home') ?><span><?= e(t('nav.home')) ?></span></a>
  <a href="<?= e(url('shop')) ?>" class="<?= trim($active('/shop') . $active('/category')) ?>"><?= icon('grid') ?><span><?= e(t('nav.shop')) ?></span></a>
  <a href="<?= e(url('rates')) ?>" class="<?= trim($active('/rates')) ?>"><?= icon('trend-up') ?><span><?= e(t('nav.rates')) ?></span></a>
  <a href="<?= e(url('cart')) ?>" class="<?= trim($active('/cart')) ?>"><?= icon('bag') ?><span><?= e(t('nav.cart')) ?></span><em class="badge-count" data-cart-count <?= $cartCount ? '' : 'hidden' ?>><?= e(Lang::digits((string)$cartCount)) ?></em></a>
  <a href="<?= e(url($user ? 'account' : 'login')) ?>" class="<?= trim($active('/account') . $active('/login')) ?>"><?= icon('user') ?><span><?= e(t($user ? 'nav.account' : 'auth.login')) ?></span></a>
</nav>

<div class="toasts" id="toasts" aria-live="polite"></div>
<div class="offline-banner" id="offline-banner" hidden><?= e(t('offline.banner')) ?></div>
<script type="application/json" id="app-config"><?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
