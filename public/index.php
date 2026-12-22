<?php
require __DIR__ . '/../app/bootstrap.php';

use App\Core\{AdminAuth, Csrf, Lang, Request, Response, Router, Session};
use App\Services\Currency;

if (!is_file(STORAGE . '/installed.lock')) {
    header('Location: ' . Request::base() . '/install.php');
    exit;
}

set_exception_handler(function (\Throwable $e): void {
    error_log((string)$e);
    if (env('APP_DEBUG', 'false') === 'true') {
        http_response_code(500);
        echo '<pre style="padding:20px;direction:ltr">' . htmlspecialchars((string)$e) . '</pre>';
        exit;
    }
    try {
        Response::abort(500);
    } catch (\Throwable $e2) {
        http_response_code(500);
        echo 'Server error';
    }
    exit;
});

$path = Request::path();
$isApi = strpos($path, '/api/') === 0;
$adminPrefix = AdminAuth::prefix();
$isAdmin = $path === $adminPrefix || strpos($path, $adminPrefix . '/') === 0;

// ---- security headers ----
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: blob:; connect-src 'self'; manifest-src 'self'; worker-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
if (Request::isHttps()) {
    header('Strict-Transport-Security: max-age=31536000');
}
if ($isAdmin) {
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
}

if (!$isApi) {
    Session::start($isAdmin ? 'ebadm' : 'ebsid');
    Session::ageInput();
}
Lang::init();
if (!$isApi) {
    Csrf::check();
}

$router = new Router();
require APP_PATH . '/routes.php';

// Refresh bank rates after the response has been sent (only possible under PHP-FPM; otherwise use cron).
if (!$isAdmin && !$isApi && Request::method() === 'GET' && function_exists('fastcgi_finish_request') && Currency::stale()) {
    register_shutdown_function(function (): void {
        fastcgi_finish_request();
        try {
            Currency::refresh();
        } catch (\Throwable $e) {
            error_log('rates refresh: ' . $e->getMessage());
        }
    });
}

$router->dispatch();
