<?php
/**
 * One-time web installer. Creates the database tables, the first Super Admin and the hidden admin URL.
 * It locks itself afterwards (storage/installed.lock). Delete this file after installation.
 */
require __DIR__ . '/../app/bootstrap.php';

use App\Core\{Db, Request};
use App\Services\Seeder;

session_name('ebinstall');
session_start();
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');

if (is_file(STORAGE . '/installed.lock')) {
    http_response_code(404);
    exit('Already installed.');
}
if (empty($_SESSION['t'])) {
    $_SESSION['t'] = bin2hex(random_bytes(16));
}

$checks = [
    'PHP ≥ 8.0' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'mbstring' => extension_loaded('mbstring'),
    'fileinfo' => extension_loaded('fileinfo'),
    'storage/ writable' => is_writable(STORAGE),
    'project root writable (.env)' => is_writable(ROOT),
    'public/uploads writable' => is_writable(__DIR__ . '/uploads') || @mkdir(__DIR__ . '/uploads/products', 0755, true),
];
$optional = ['gd (image resize)' => extension_loaded('gd'), 'curl (bank rates)' => extension_loaded('curl'), 'intl' => extension_loaded('intl')];
$ready = !in_array(false, $checks, true);
$errors = [];
$done = null;
$v = fn(string $k, string $d = '') => isset($_POST[$k]) ? trim((string)$_POST[$k]) : $d;

if (Request::isPost() && $ready) {
    if (!hash_equals($_SESSION['t'], (string)($_POST['t'] ?? ''))) {
        $errors[] = 'Invalid session token — reload the page.';
    }
    $dbHost = $v('db_host', '127.0.0.1');
    $dbPort = $v('db_port', '3306');
    $dbName = $v('db_name');
    $dbUser = $v('db_user');
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $store = $v('store_name', 'EB Sales Center');
    $aName = $v('admin_name');
    $aUser = strtolower($v('admin_user'));
    $aMail = filter_var($v('admin_email'), FILTER_VALIDATE_EMAIL);
    $aPass = (string)($_POST['admin_pass'] ?? '');
    $path = strtolower($v('admin_path'));

    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbName)) $errors[] = 'نام دیتابیس نامعتبر است (فقط حروف انگلیسی، عدد و _).';
    if ($dbUser === '') $errors[] = 'نام کاربری دیتابیس را وارد کنید.';
    if ($aName === '' || !preg_match('/^[a-z0-9_.-]{3,40}$/', $aUser) || !$aMail) $errors[] = 'مشخصات ادمین ناقص یا نامعتبر است.';
    if (strlen($aPass) < 10 || !preg_match('/[A-Za-z]/', $aPass) || !preg_match('/\d/', $aPass)) $errors[] = 'رمز ادمین باید حداقل ۱۰ حرف و شامل حروف و عدد باشد.';
    if (!preg_match('/^[a-z0-9][a-z0-9-]{5,40}$/', $path) || in_array($path, ['api', 'account', 'cart', 'checkout', 'shop', 'assets', 'uploads', 'install', 'admin', 'login'], true)) {
        $errors[] = 'آدرس مخفی پنل باید ۶ تا ۴۱ حرف انگلیسی/عدد/خط تیره باشد و نباید «admin» یا نام‌های رزرو‌شده باشد.';
    }

    if (!$errors) {
        try {
            $pdo0 = new PDO("mysql:host=$dbHost;port=$dbPort;charset=utf8mb4", $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            try {
                $pdo0->exec("CREATE DATABASE IF NOT EXISTS `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (Throwable $e) { /* maybe no privilege; the DB may already exist */ }
            Db::connect($dbHost, $dbPort, $dbName, $dbUser, $dbPass);

            $sql = file_get_contents(ROOT . '/database/schema.sql');
            $sql = preg_replace('/^--.*$/m', '', $sql);
            foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $stmt) {
                Db::pdo()->exec($stmt);
            }
            if ((int)Db::val('SELECT COUNT(*) FROM admins') > 0) {
                throw new RuntimeException('Database already contains an admin. Use an empty database.');
            }
            Seeder::core($path, $store);
            if (!empty($_POST['demo'])) {
                Seeder::demo();
            }
            Db::insert('admins', [
                'username' => $aUser, 'name' => $aName, 'email' => $aMail,
                'password_hash' => password_hash($aPass, PASSWORD_DEFAULT),
                'role' => 'super_admin', 'permissions' => json_encode(App\Core\AdminAuth::PERMISSIONS),
            ]);
            $scheme = Request::isHttps() ? 'https' : 'http';
            $appUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . Request::base();
            $env = "APP_ENV=production\nAPP_DEBUG=false\nAPP_URL=$appUrl\n\nDB_HOST=$dbHost\nDB_PORT=$dbPort\nDB_NAME=$dbName\nDB_USER=$dbUser\nDB_PASS=\"" . addcslashes($dbPass, '"\\') . "\"\n\nTRUST_PROXY=0\nMAIL_FROM=no-reply@" . preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') . "\nMAIL_FROM_NAME=\"" . addcslashes($store, '"') . "\"\n";
            file_put_contents(ROOT . '/.env', $env);
            @chmod(ROOT . '/.env', 0640);
            file_put_contents(STORAGE . '/installed.lock', date('c'));
            $done = ['url' => $appUrl . '/' . $path, 'home' => $appUrl . '/', 'user' => $aUser];
        } catch (Throwable $e) {
            $errors[] = 'خطا: ' . $e->getMessage();
        }
    }
}
$randPath = 'manage-' . bin2hex(random_bytes(4));
?><!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex"><title>نصب EB Sales Center</title>
<link rel="stylesheet" href="<?= e(asset('css/install.css')) ?>"></head>
<body><main class="wrap">
<div class="brand"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="44" height="44"><div><h1>نصب EB Sales Center</h1><p>نصب‌کننده یک‌بارمصرف — در چند دقیقه فروشگاه آماده می‌شود</p></div></div>

<?php if ($done): ?>
  <section class="card ok">
    <h2>✅ نصب با موفقیت انجام شد</h2>
    <p>آدرس <b>مخفی</b> پنل مدیریت (آن را ذخیره کنید؛ در هیچ‌جای فروشگاه نمایش داده نمی‌شود):</p>
    <p class="url" dir="ltr"><?= e($done['url']) ?></p>
    <p>نام کاربری ادمین: <b dir="ltr"><?= e($done['user']) ?></b></p>
    <p class="warn">⚠️ همین حالا فایل <code dir="ltr">public/install.php</code> را حذف کنید.</p>
    <p><a class="btn" href="<?= e($done['url']) ?>">ورود به پنل</a> <a class="btn ghost" href="<?= e($done['home']) ?>">دیدن فروشگاه</a></p>
  </section>
<?php else: ?>
  <section class="card">
    <h2>۱. بررسی سیستم</h2>
    <ul class="checks">
      <?php foreach ($checks as $k => $ok): ?><li class="<?= $ok ? 'y' : 'n' ?>"><?= $ok ? '✔' : '✖' ?> <span dir="ltr"><?= e($k) ?></span></li><?php endforeach; ?>
      <?php foreach ($optional as $k => $ok): ?><li class="<?= $ok ? 'y' : 'o' ?>"><?= $ok ? '✔' : '○' ?> <span dir="ltr"><?= e($k) ?></span> <small>(اختیاری)</small></li><?php endforeach; ?>
    </ul>
  </section>
  <?php if ($errors): ?><section class="card err"><?php foreach ($errors as $er): ?><p><?= e($er) ?></p><?php endforeach; ?></section><?php endif; ?>
  <?php if ($ready): ?>
  <form method="post" class="card" autocomplete="off">
    <input type="hidden" name="t" value="<?= e($_SESSION['t']) ?>">
    <h2>۲. دیتابیس MySQL</h2>
    <div class="grid">
      <label>Host<input name="db_host" dir="ltr" value="<?= e($v('db_host', '127.0.0.1')) ?>" required></label>
      <label>Port<input name="db_port" dir="ltr" value="<?= e($v('db_port', '3306')) ?>" required></label>
      <label>نام دیتابیس<input name="db_name" dir="ltr" value="<?= e($v('db_name', 'eb_store')) ?>" required></label>
      <label>کاربر<input name="db_user" dir="ltr" value="<?= e($v('db_user', 'root')) ?>" required></label>
      <label>رمز<input name="db_pass" type="password" dir="ltr"></label>
    </div>
    <h2>۳. فروشگاه</h2>
    <label>نام فروشگاه<input name="store_name" value="<?= e($v('store_name', 'EB Sales Center')) ?>" required></label>
    <label class="chk"><input type="checkbox" name="demo" value="1" <?= !$_POST || !empty($_POST['demo']) ? 'checked' : '' ?>> بارگذاری محصولات نمونه (بعداً از پنل پاک/ویرایش می‌شوند)</label>
    <h2>۴. حساب ادمین اصلی (Super Admin)</h2>
    <div class="grid">
      <label>نام کامل<input name="admin_name" value="<?= e($v('admin_name')) ?>" required></label>
      <label>نام کاربری<input name="admin_user" dir="ltr" value="<?= e($v('admin_user')) ?>" required></label>
      <label>ایمیل<input name="admin_email" type="email" dir="ltr" value="<?= e($v('admin_email')) ?>" required></label>
      <label>رمز (حداقل ۱۰ حرف، حروف + عدد)<input name="admin_pass" type="password" dir="ltr" minlength="10" required></label>
    </div>
    <label>آدرس مخفی پنل (مشتریان هرگز آن را نمی‌بینند)
      <input name="admin_path" dir="ltr" value="<?= e($v('admin_path', $randPath)) ?>" required>
      <small dir="ltr">example: https://yourshop.com/<?= e($randPath) ?></small></label>
    <button class="btn" type="submit">نصب فروشگاه</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</main></body></html>
