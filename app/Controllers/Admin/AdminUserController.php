<?php
namespace App\Controllers\Admin;

use App\Core\{AdminAuth, Db, Request, Response, Session, Validator};

/** Manage back-office staff accounts and their permissions. */
final class AdminUserController extends Base
{
    public function index(): void
    {
        $this->guard('admins');
        $this->page('admins/index', [
            'title' => t('admin.admins'),
            'items' => Db::all('SELECT a.*, c.username AS creator FROM admins a LEFT JOIN admins c ON c.id=a.created_by ORDER BY a.id'),
        ]);
    }

    public function form(?string $id = null): void
    {
        $this->guard('admins');
        $a = null;
        if ($id !== null) {
            $a = Db::one('SELECT * FROM admins WHERE id=?', [(int)$id]);
            if (!$a) {
                Response::abort(404);
            }
            if ($a['role'] === 'super_admin' && !AdminAuth::isSuper()) {
                Response::abort(403);
            }
            $a['perm_list'] = $a['role'] === 'super_admin' ? AdminAuth::PERMISSIONS : (json_decode((string)$a['permissions'], true) ?: []);
        }
        $this->page('admins/form', ['title' => $a ? t('admin.edit_admin') : t('admin.new_admin'), 'a' => $a]);
    }

    public function save(): void
    {
        $this->guard('admins');
        $id = Request::int('id');
        $username = strtolower(preg_replace('/[^A-Za-z0-9_.-]/', '', Request::str('username')));
        $name = mb_substr(Request::str('name'), 0, 120);
        $email = Validator::email(Request::str('email'));
        $role = Request::str('role');
        $pw = (string)Request::input('password', '');
        $back = $id ? "admins/$id/edit" : 'admins/new';
        Session::withInput($_POST);

        if (!isset(AdminAuth::ROLES[$role]) || strlen($username) < 3 || $name === '' || !$email) {
            $this->done('checkout.invalid', $back, 'error');
        }
        if ($role === 'super_admin' && !AdminAuth::isSuper()) {
            Response::abort(403);
        }
        $existing = $id ? Db::one('SELECT * FROM admins WHERE id=?', [$id]) : null;
        if ($id && !$existing) {
            Response::abort(404);
        }
        if ($existing && $existing['role'] === 'super_admin' && !AdminAuth::isSuper()) {
            Response::abort(403);
        }
        if (Db::val('SELECT 1 FROM admins WHERE (username=? OR email=?) AND id<>?', [$username, $email, $id])) {
            $this->done('admin.admin_taken', $back, 'error');
        }
        if (!$id || $pw !== '') {
            $issues = Validator::passwordIssues($pw);
            if ($issues) {
                $this->done($issues[0], $back, 'error');
            }
        }
        // Delegation rule: you can only grant permissions that you hold yourself.
        $requested = array_values(array_intersect(Request::arr('perms'), AdminAuth::PERMISSIONS));
        $granted = AdminAuth::isSuper() ? $requested : array_values(array_intersect($requested, $this->admin['perms']));
        if ($role === 'super_admin') {
            $granted = AdminAuth::PERMISSIONS;
        }
        // Never demote the last super admin.
        if ($existing && $existing['role'] === 'super_admin' && $role !== 'super_admin'
            && (int)Db::val("SELECT COUNT(*) FROM admins WHERE role='super_admin' AND status='active'") <= 1) {
            $this->done('admin.last_super', $back, 'error');
        }
        $data = [
            'username' => $username, 'name' => $name, 'email' => $email,
            'role' => $role, 'permissions' => json_encode($granted),
        ];
        if ($pw !== '') {
            $data['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
        }
        if ($id) {
            Db::update('admins', $data, 'id=?', [$id]);
            $this->audit('admin.update', 'admin', $id, ['role' => $role, 'perms' => $granted]);
        } else {
            $data['created_by'] = $this->admin['id'];
            $id = Db::insert('admins', $data);
            $this->audit('admin.create', 'admin', $id, ['role' => $role, 'perms' => $granted]);
        }
        unset($_SESSION['_old']);
        $this->done('admin.saved', 'admins');
    }

    public function toggle(string $id): void
    {
        $this->guard('admins');
        $a = Db::one('SELECT * FROM admins WHERE id=?', [(int)$id]);
        if (!$a || (int)$a['id'] === (int)$this->admin['id']) {
            $this->done('admin.cannot_self', 'admins', 'error');
        }
        if ($a['role'] === 'super_admin' && !AdminAuth::isSuper()) {
            Response::abort(403);
        }
        $new = $a['status'] === 'active' ? 'disabled' : 'active';
        if ($new === 'disabled' && $a['role'] === 'super_admin'
            && (int)Db::val("SELECT COUNT(*) FROM admins WHERE role='super_admin' AND status='active'") <= 1) {
            $this->done('admin.last_super', 'admins', 'error');
        }
        Db::update('admins', ['status' => $new], 'id=?', [$a['id']]);
        $this->audit('admin.' . $new, 'admin', (int)$a['id']);
        $this->done('admin.saved', 'admins');
    }

    public function delete(string $id): void
    {
        $this->guard('admins');
        $a = Db::one('SELECT * FROM admins WHERE id=?', [(int)$id]);
        if (!$a || (int)$a['id'] === (int)$this->admin['id'] || $a['role'] === 'super_admin') {
            $this->done('admin.cannot_delete', 'admins', 'error');
        }
        Db::run('DELETE FROM admins WHERE id=?', [$a['id']]);
        $this->audit('admin.delete', 'admin', (int)$a['id'], ['username' => $a['username']]);
        $this->done('admin.deleted', 'admins');
    }

    // ----- own profile / password -----
    public function profile(): void
    {
        $this->guard();
        $this->page('profile', ['title' => t('admin.my_account')]);
    }

    public function profileSave(): void
    {
        $this->guard();
        $name = mb_substr(Request::str('name'), 0, 120);
        $new = (string)Request::input('password', '');
        if (!password_verify((string)Request::input('current_password', ''), $this->admin['password_hash'])) {
            $this->done('account.bad_current', 'profile', 'error');
        }
        $data = ['name' => $name ?: $this->admin['name']];
        if ($new !== '') {
            $issues = Validator::passwordIssues($new);
            if ($issues || $new !== (string)Request::input('password_confirm', '')) {
                $this->done($issues ? $issues[0] : 'val.pw_match', 'profile', 'error');
            }
            $data['password_hash'] = password_hash($new, PASSWORD_DEFAULT);
        }
        Db::update('admins', $data, 'id=?', [$this->admin['id']]);
        if ($new !== '') {
            session_regenerate_id(true);
        }
        $this->audit('admin.profile', 'admin', (int)$this->admin['id']);
        $this->done('admin.saved', 'profile');
    }
}
