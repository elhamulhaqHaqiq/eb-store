<?php
define('ROOT', dirname(__DIR__));
define('APP_PATH', ROOT . '/app');
define('STORAGE', ROOT . '/storage');
define('ASSET_VERSION', '1.0.0');

spl_autoload_register(function (string $class): void {
    if (strpos($class, 'App\\') !== 0) {
        return;
    }
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_PATH . '/Core/helpers.php';
App\Core\Env::load(ROOT . '/.env');

date_default_timezone_set('Asia/Kabul');
mb_internal_encoding('UTF-8');

if (env('APP_DEBUG', 'false') === 'true') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/php-error.log');
