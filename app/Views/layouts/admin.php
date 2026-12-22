<?php
use App\Core\{AdminAuth, Lang, Request, Session};
$flashes = Session::flashes();
$path = Request::path();
$prefix = AdminAuth::prefix();
$nav = [
    ['dashboard', 'chart', 'admin.dashboard', ''],
    ['orders', 'package', 'admin.orders', 'orders'],
    ['products', 'tag', 'admin.products', 'products'],
    ['categories', 'grid', 'admin.categories', 'categories'],
    ['customers', 'users', 'admin.customers', 'customers'],
    ['coupons', 'percent', 'admin.coupons', 'coupons'],
    ['reviews', 'star', 'admin.reviews', 'reviews'],
    ['messages', 'message', 'admin.messages', 'messages'],
    ['rates', 'trend-up', 'admin.rates', 'rates'],
    ['shipping', 'truck', 'admin.shipping', 'shipping'],
    ['admins', 'lock', 'admin.admins', 'admins'],
    ['settings', 'settings', 'admin.settings', 'settings'],
    ['logs', 'clock', 'admin.logs', 'logs'],
];
$otherLang = Lang::isFa() ? 'en' : 'fa';
$title = $title ?? '';
?><!doctype html>
<html lang="<?= e(Lang::code()) ?>" dir="<?= e(Lang::dir()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<title><?= e(($title !== '' ? $title . ' — ' : '') . t('admin.panel') . ' · ' . store_name()) ?></title>
<link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@300;400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="lang-<?= e(Lang::code()) ?>">
<?php include APP_PATH . '/Views/partials/icons.php'; ?>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <div class="sb-head"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="34" height="34"><div><b><?= e(store_name()) ?></b><small><?= e(t('admin.panel')) ?></small></div>
      <button class="icon-btn only-mobile" type="button" data-sb-close aria-label="<?= e(t('common.close')) ?>"><?= icon('x') ?></button></div>
    <nav>
      <?php foreach ($nav as [$href, $ic, $lbl, $perm]): if ($perm !== '' && !can($perm)) continue; ?>
        <a href="<?= e(aurl($href)) ?>" class="<?= strpos($path, $prefix . '/' . $href) === 0 ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e(t($lbl)) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="sb-foot">
      <a href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('store') ?><span><?= e(t('admin.view_store')) ?></span></a>
      <a href="<?= e(url('lang/' . $otherLang)) ?>"><?= icon('globe') ?><span><?= e(Lang::SUPPORTED[$otherLang]['name']) ?></span></a>
    </div>
  </aside>
  <div class="sb-backdrop" data-sb-close></div>
  <div class="content">
    <header class="topbar">
      <button class="icon-btn only-mobile" type="button" data-sb-open aria-label="<?= e(t('nav.menu')) ?>"><?= icon('menu') ?></button>
      <h1><?= e($title) ?></h1>
      <div class="tb-right">
        <a class="me" href="<?= e(aurl('profile')) ?>"><span class="avatar"><?= e(mb_strtoupper(mb_substr($admin['name'], 0, 1))) ?></span><span class="me-txt"><b><?= e($admin['name']) ?></b><small><?= e(t('role.' . $admin['role'])) ?></small></span></a>
        <form method="post" action="<?= e(aurl('logout')) ?>"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="<?= e(t('auth.logout')) ?>" title="<?= e(t('auth.logout')) ?>"><?= icon('logout') ?></button></form>
      </div>
    </header>
    <?php if ($flashes): ?><div class="flashes"><?php foreach ($flashes as $f): ?><div class="flash flash-<?= e($f['type']) ?>"><?= icon($f['type'] === 'success' ? 'check' : 'bell') ?><span><?= nl2br(e($f['msg'])) ?></span></div><?php endforeach; ?></div><?php endif; ?>
    <main class="page"><?= $content ?></main>
  </div>
</div>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
