<?php
namespace App\Controllers\Admin;

use App\Core\{AdminAuth, Db, RateLimiter, Request, Response, Session, View};

final class AuthController extends Base
{
    public function root(): void
    {
        Response::redirect(AdminAuth::admin() ? aurl('dashboard') : aurl('login'));
    }

    public function loginForm(): void
    {
        if (AdminAuth::admin()) {
            Response::redirect(aurl('dashboard'));
        }
        View::send('admin/login', ['title' => t('admin.login')], null);
    }

    public function login(): void
    {
        $u = strtolower(Request::str('username'));
        $pw = (string)Request::input('password', '');
        $key = $u . '|' . Request::ip();
        Session::withInput(['username' => $u]);
        if (RateLimiter::tooMany('admin', $key, 5, 15)) {
            $this->done('auth.too_many', 'login', 'error');
        }
        $a = Db::one('SELECT * FROM admins WHERE username=? OR email=?', [$u, $u]);
        $hash = $a['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        if (!password_verify($pw, $hash) || !$a || $a['status'] !== 'active') {
            RateLimiter::hit('admin', $key);
            $this->done('auth.bad_credentials', 'login', 'error');
        }
        RateLimiter::clear('admin', $key);
        if (password_needs_rehash($a['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('admins', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], 'id=?', [$a['id']]);
        }
        unset($_SESSION['_old']);
        AdminAuth::login($a);
        $_SESSION['aid'] = (int)$a['id'];
        $this->audit('login', 'admin', (int)$a['id']);
        Response::redirect(aurl('dashboard'));
    }

    public function logout(): void
    {
        AdminAuth::logout();
        Response::redirect(aurl('login'));
    }
}
