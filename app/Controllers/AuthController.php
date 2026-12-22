<?php
namespace App\Controllers;

use App\Core\{Auth, Db, Mailer, RateLimiter, Request, Response, Session, Validator, View};

final class AuthController extends BaseController
{
    private function absUrl(string $path): string
    {
        $base = rtrim((string)env('APP_URL', ''), '/');
        if ($base === '') {
            $base = (Request::isHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . Request::base();
        } else {
            $base .= '';
        }
        return $base . '/' . ltrim($path, '/');
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            Response::redirect('/account');
        }
        $this->view('auth/login', ['title' => t('auth.login'), 'next' => Request::str('next')]);
    }

    public function login(): void
    {
        $id = Request::str('identifier');
        $pw = (string)Request::input('password', '');
        $next = Request::str('next');
        Session::withInput(['identifier' => $id]);
        $key = strtolower($id) . '|' . Request::ip();
        $back = '/login' . ($next !== '' ? '?next=' . rawurlencode($next) : '');
        if (RateLimiter::tooMany('login', $key)) {
            $this->fail('auth.too_many', $back);
        }
        $user = null;
        if (strpos($id, '@') !== false) {
            $email = Validator::email($id);
            $user = $email ? Db::one('SELECT * FROM users WHERE email=?', [$email]) : null;
        } else {
            $phone = Validator::phone($id);
            $user = $phone ? Db::one('SELECT * FROM users WHERE phone=?', [$phone]) : null;
        }
        // Always run a hash check so response time does not reveal whether the account exists.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
        $ok = password_verify($pw, $hash) && $user;
        if (!$ok) {
            RateLimiter::hit('login', $key);
            $this->fail('auth.bad_credentials', $back);
        }
        if ($user['status'] !== 'active') {
            $this->fail('auth.blocked', $back);
        }
        RateLimiter::clear('login', $key);
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            Db::update('users', ['password_hash' => password_hash($pw, PASSWORD_DEFAULT)], 'id=?', [$user['id']]);
        }
        unset($_SESSION['_old']);
        Auth::login($user);
        Response::redirect(Auth::safeNext($next));
    }

    public function registerForm(): void
    {
        if (Auth::check()) {
            Response::redirect('/account');
        }
        $this->view('auth/register', ['title' => t('auth.register')]);
    }

    public function register(): void
    {
        if (Request::str('website') !== '') { // honeypot
            Response::redirect('/');
        }
        Session::withInput($_POST);
        $first = mb_substr(Request::str('first_name'), 0, 80);
        $last = mb_substr(Request::str('last_name'), 0, 80);
        $phone = Validator::phone(Request::str('phone'));
        $emailRaw = Request::str('email');
        $email = $emailRaw === '' ? null : Validator::email($emailRaw);
        $pw = (string)Request::input('password', '');
        $pw2 = (string)Request::input('password_confirm', '');
        $province = Request::str('province');
        $errors = [];
        if ($first === '' || $last === '') {
            $errors[] = t('val.name_required');
        }
        if (!$phone) {
            $errors[] = t('val.phone_invalid');
        }
        if ($emailRaw !== '' && !$email) {
            $errors[] = t('val.email_invalid');
        }
        foreach (Validator::passwordIssues($pw) as $k) {
            $errors[] = t($k);
        }
        if ($pw !== $pw2) {
            $errors[] = t('val.pw_match');
        }
        if ($province !== '' && !isset(afghan_provinces()[$province])) {
            $province = '';
        }
        if (Request::str('accept_terms') !== '1') {
            $errors[] = t('val.terms');
        }
        if (!$errors && $phone && Db::val('SELECT 1 FROM users WHERE phone=?', [$phone])) {
            $errors[] = t('val.phone_taken');
        }
        if (!$errors && $email && Db::val('SELECT 1 FROM users WHERE email=?', [$email])) {
            $errors[] = t('val.email_taken');
        }
        if (!$errors && RateLimiter::tooMany('register', Request::ip(), 6, 60)) {
            $errors[] = t('auth.too_many');
        }
        if ($errors) {
            Session::flash('error', implode("\n", $errors));
            Response::redirect('/register');
        }
        RateLimiter::hit('register', Request::ip());
        $id = Db::insert('users', [
            'first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'email' => $email,
            'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
            'province' => $province ?: null,
            'lang' => \App\Core\Lang::code(),
            'marketing_opt_in' => Request::str('marketing') === '1' ? 1 : 0,
        ]);
        unset($_SESSION['_old']);
        Auth::login(Db::one('SELECT * FROM users WHERE id=?', [$id]));
        Session::flash('success', t('auth.welcome', ['name' => $first]));
        Response::redirect(Auth::safeNext(Request::str('next') ?: '/account'));
    }

    public function logout(): void
    {
        Auth::logout();
        Response::redirect('/');
    }

    public function forgotForm(): void
    {
        $this->view('auth/forgot', ['title' => t('auth.forgot')]);
    }

    public function forgot(): void
    {
        $email = Validator::email(Request::str('email'));
        if ($email && !RateLimiter::tooMany('forgot', Request::ip(), 5, 60)) {
            RateLimiter::hit('forgot', Request::ip());
            $u = Db::one("SELECT * FROM users WHERE email=? AND status='active'", [$email]);
            if ($u) {
                $token = bin2hex(random_bytes(32));
                Db::update('users', [
                    'reset_token_hash' => hash('sha256', $token),
                    'reset_expires_at' => date('Y-m-d H:i:s', time() + 3600),
                ], 'id=?', [$u['id']]);
                $link = $this->absUrl('reset-password/' . $token);
                Mailer::send($email, t('mail.reset_subject'), '<p>' . e(t('mail.reset_body')) . '</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>');
            }
        }
        Session::flash('success', t('auth.reset_sent'));
        Response::redirect('/forgot-password');
    }

    private function userByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Db::one('SELECT * FROM users WHERE reset_token_hash=? AND reset_expires_at > NOW()', [hash('sha256', $token)]);
    }

    public function resetForm(string $token): void
    {
        if (!$this->userByToken($token)) {
            $this->fail('auth.reset_invalid', '/forgot-password');
        }
        $this->view('auth/reset', ['title' => t('auth.reset_title'), 'token' => $token]);
    }

    public function reset(string $token): void
    {
        $u = $this->userByToken($token);
        if (!$u) {
            $this->fail('auth.reset_invalid', '/forgot-password');
        }
        $pw = (string)Request::input('password', '');
        $issues = Validator::passwordIssues($pw);
        if ($issues || $pw !== (string)Request::input('password_confirm', '')) {
            $this->fail($issues ? $issues[0] : 'val.pw_match', '/reset-password/' . $token);
        }
        Db::update('users', [
            'password_hash' => password_hash($pw, PASSWORD_DEFAULT),
            'reset_token_hash' => null, 'reset_expires_at' => null,
        ], 'id=?', [$u['id']]);
        Session::flash('success', t('auth.reset_done'));
        Response::redirect('/login');
    }
}
