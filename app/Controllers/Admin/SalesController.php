<?php
namespace App\Controllers\Admin;

use App\Core\{Db, Request, Response};
use App\Services\Orders;

final class SalesController extends Base
{
    // ---------- Orders ----------
    public function orders(): void
    {
        $this->guard('orders');
        $status = Request::str('status');
        $q = Request::str('q');
        $where = '1=1';
        $params = [];
        if (in_array($status, Orders::STATUSES, true)) {
            $where .= ' AND status=?';
            $params[] = $status;
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (order_number LIKE ? OR recipient_name LIKE ? OR phone LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        [$page, $pages, $total, $off] = $this->paged('orders', $where, $params, 'id');
        $counts = [];
        foreach (Db::all('SELECT status, COUNT(*) n FROM orders GROUP BY status') as $r) {
            $counts[$r['status']] = (int)$r['n'];
        }
        $this->page('orders/index', [
            'title' => t('admin.orders'),
            'items' => Db::all("SELECT * FROM orders WHERE $where ORDER BY id DESC LIMIT 20 OFFSET $off", $params),
            'status' => $status, 'q' => $q, 'page' => $page, 'pages' => $pages, 'total' => $total, 'counts' => $counts,
            'query' => http_build_query(array_filter(['status' => $status, 'q' => $q])),
        ]);
    }

    public function orderShow(string $id): void
    {
        $this->guard('orders');
        $o = Db::one('SELECT o.*, u.first_name, u.last_name, u.email FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?', [(int)$id]);
        if (!$o) {
            Response::abort(404);
        }
        $this->page('orders/show', [
            'title' => $o['order_number'], 'o' => $o,
            'items' => Db::all('SELECT * FROM order_items WHERE order_id=?', [$o['id']]),
            'events' => Db::all('SELECT e.*, a.name AS admin_name FROM order_events e LEFT JOIN admins a ON a.id=e.admin_id WHERE e.order_id=? ORDER BY e.id DESC', [$o['id']]),
        ]);
    }

    public function orderStatus(string $id): void
    {
        $this->guard('orders');
        $ok = Orders::setStatus((int)$id, Request::str('status'), Request::str('note'), (int)$this->admin['id']);
        $this->audit('order.status', 'order', (int)$id, ['status' => Request::str('status')]);
        $this->done($ok ? 'admin.saved' : 'admin.status_unchanged', "orders/$id", $ok ? 'success' : 'error');
    }

    public function orderPayment(string $id): void
    {
        $this->guard('orders');
        $ps = Request::str('payment_status');
        if (in_array($ps, ['unpaid', 'paid', 'refunded'], true)) {
            Db::update('orders', ['payment_status' => $ps, 'admin_note' => Request::str('admin_note') ?: null], 'id=?', [(int)$id]);
            $this->audit('order.payment', 'order', (int)$id, ['payment_status' => $ps]);
        }
        $this->done('admin.saved', "orders/$id");
    }

    // ---------- Customers ----------
    public function customers(): void
    {
        $this->guard('customers');
        $q = Request::str('q');
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        [$page, $pages, $total, $off] = $this->paged('users', $where, $params, 'id');
        $this->page('customers/index', [
            'title' => t('admin.customers'), 'q' => $q, 'page' => $page, 'pages' => $pages, 'total' => $total,
            'items' => Db::all(
                "SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) AS orders_n,
                        (SELECT COALESCE(SUM(total_usd),0) FROM orders o WHERE o.user_id=u.id AND o.status<>'cancelled') AS spent
                 FROM users u WHERE $where ORDER BY id DESC LIMIT 20 OFFSET $off",
                $params
            ),
            'query' => http_build_query(array_filter(['q' => $q])),
        ]);
    }

    public function customerShow(string $id): void
    {
        $this->guard('customers');
        $u = Db::one('SELECT * FROM users WHERE id=?', [(int)$id]);
        if (!$u) {
            Response::abort(404);
        }
        $this->page('customers/show', [
            'title' => $u['first_name'] . ' ' . $u['last_name'], 'u' => $u,
            'orders' => Db::all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 20', [$u['id']]),
            'addresses' => Db::all('SELECT * FROM addresses WHERE user_id=?', [$u['id']]),
        ]);
    }

    public function customerToggle(string $id): void
    {
        $this->guard('customers');
        Db::run("UPDATE users SET status=IF(status='active','blocked','active') WHERE id=?", [(int)$id]);
        $this->audit('customer.toggle', 'user', (int)$id);
        $this->done('admin.saved', "customers/$id");
    }

    // ---------- Coupons ----------
    public function coupons(): void
    {
        $this->guard('coupons');
        $edit = Request::int('edit') ? Db::one('SELECT * FROM coupons WHERE id=?', [Request::int('edit')]) : null;
        $this->page('coupons', [
            'title' => t('admin.coupons'), 'edit' => $edit,
            'items' => Db::all('SELECT * FROM coupons ORDER BY id DESC'),
        ]);
    }

    public function couponSave(): void
    {
        $this->guard('coupons');
        $id = Request::int('id');
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', Request::str('code')));
        $type = Request::str('type') === 'fixed' ? 'fixed' : 'percent';
        $value = Request::float('value');
        if ($code === '' || $value <= 0 || ($type === 'percent' && $value > 100)) {
            $this->done('checkout.invalid', 'coupons', 'error');
        }
        if (Db::val('SELECT 1 FROM coupons WHERE code=? AND id<>?', [$code, $id])) {
            $this->done('admin.code_taken', 'coupons', 'error');
        }
        $date = fn(string $k) => Request::str($k) !== '' ? date('Y-m-d H:i:s', strtotime(Request::str($k))) : null;
        $data = [
            'code' => $code, 'type' => $type, 'value' => $value,
            'min_order_usd' => max(0, Request::float('min_order_usd')),
            'max_uses' => Request::str('max_uses') === '' ? null : max(1, Request::int('max_uses')),
            'starts_at' => $date('starts_at'), 'expires_at' => $date('expires_at'),
            'is_active' => Request::str('is_active') === '1' ? 1 : 0,
        ];
        $id ? Db::update('coupons', $data, 'id=?', [$id]) : ($id = Db::insert('coupons', $data));
        $this->audit('coupon.save', 'coupon', $id);
        $this->done('admin.saved', 'coupons');
    }

    public function couponDelete(string $id): void
    {
        $this->guard('coupons');
        Db::run('DELETE FROM coupons WHERE id=?', [(int)$id]);
        $this->audit('coupon.delete', 'coupon', (int)$id);
        $this->done('admin.deleted', 'coupons');
    }
}
