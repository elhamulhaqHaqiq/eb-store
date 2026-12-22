<?php
namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\{AdminAuth, Response, Session, View};

abstract class Base extends BaseController
{
    protected array $admin = [];

    protected function guard(string $perm = ''): void
    {
        $this->admin = AdminAuth::guard($perm);
    }

    protected function page(string $view, array $data = []): void
    {
        View::send('admin/' . $view, $data + ['admin' => $this->admin], 'layouts/admin');
    }

    protected function done(string $msgKey, string $to, string $type = 'success'): void
    {
        Session::flash($type, t($msgKey));
        Response::redirect(aurl($to));
    }

    protected function audit(string $action, string $entity = '', ?int $id = null, array $details = []): void
    {
        AdminAuth::audit($action, $entity, $id, $details);
    }

    protected function paged(string $table, string $where, array $params, string $order, int $per = 20): array
    {
        $page = max(1, \App\Core\Request::int('page', 1));
        $total = (int)\App\Core\Db::val("SELECT COUNT(*) FROM $table WHERE $where", $params);
        $pages = max(1, (int)ceil($total / $per));
        $page = min($page, $pages);
        return [$page, $pages, $total, ($page - 1) * $per];
    }
}
