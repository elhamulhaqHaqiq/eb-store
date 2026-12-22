<?php use App\Core\Lang; ?><!doctype html>
<html lang="<?= e(Lang::code()) ?>" dir="<?= e(Lang::dir()) ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow, noarchive">
<title><?= e(t('admin.login')) ?></title><link rel="icon" href="<?= e(asset('img/logo.svg')) ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>"></head>
<body class="lang-<?= e(Lang::code()) ?> login-body">
<?php include APP_PATH . '/Views/partials/icons.php'; $flashes = App\Core\Session::flashes(); ?>
<main class="login-card">
  <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="56" height="56">
  <h1><?= e(t('admin.login')) ?></h1><p class="muted"><?= e(store_name()) ?></p>
  <?php foreach ($flashes as $f): ?><div class="flash flash-<?= e($f['type']) ?>"><?= icon('bell') ?><span><?= e($f['msg']) ?></span></div><?php endforeach; ?>
  <form method="post" action="<?= e(aurl('login')) ?>" autocomplete="off">
    <?= csrf_field() ?>
    <div class="field"><label for="username"><?= e(t('admin.username')) ?></label><input id="username" name="username" dir="ltr" required autofocus autocomplete="username" value="<?= old('username') ?>"></div>
    <div class="field"><label for="password"><?= e(t('auth.password')) ?></label><input id="password" name="password" type="password" dir="ltr" required autocomplete="current-password"></div>
    <button class="btn btn-primary block" type="submit"><?= icon('lock') ?><?= e(t('auth.login')) ?></button>
  </form>
</main></body></html>
