<?php
namespace App\Controllers\Admin;

use App\Core\{Db, Request};
use App\Services\Catalog;

final class ContentController extends Base
{
    public function reviews(): void
    {
        $this->guard('reviews');
        $status = Request::str('status', 'pending');
        $this->page('reviews', [
            'title' => t('admin.reviews'), 'status' => $status,
            'items' => Db::all(
                "SELECT r.*, p.name_fa, p.name_en, p.slug, CONCAT(u.first_name,' ',u.last_name) AS author
                 FROM reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id
                 WHERE r.status=? ORDER BY r.id DESC LIMIT 100",
                [in_array($status, ['pending', 'published', 'hidden'], true) ? $status : 'pending']
            ),
        ]);
    }

    public function reviewAction(string $id, string $action): void
    {
        $this->guard('reviews');
        $r = Db::one('SELECT * FROM reviews WHERE id=?', [(int)$id]);
        if ($r) {
            if ($action === 'delete') {
                Db::run('DELETE FROM reviews WHERE id=?', [$r['id']]);
            } elseif (in_array($action, ['published', 'hidden'], true)) {
                Db::update('reviews', ['status' => $action], 'id=?', [$r['id']]);
            }
            Catalog::recalcRating((int)$r['product_id']);
            $this->audit('review.' . $action, 'review', (int)$r['id']);
        }
        $this->done('admin.saved', 'reviews');
    }

    public function messages(): void
    {
        $this->guard('messages');
        $this->page('messages', [
            'title' => t('admin.messages'),
            'items' => Db::all('SELECT * FROM contact_messages ORDER BY read_at IS NULL DESC, id DESC LIMIT 100'),
        ]);
    }

    public function messageAction(string $id, string $action): void
    {
        $this->guard('messages');
        if ($action === 'read') {
            Db::run('UPDATE contact_messages SET read_at=NOW() WHERE id=?', [(int)$id]);
        } elseif ($action === 'delete') {
            Db::run('DELETE FROM contact_messages WHERE id=?', [(int)$id]);
        }
        $this->done('admin.saved', 'messages');
    }

    public function logs(): void
    {
        $this->guard('logs');
        [$page, $pages, $total, $off] = $this->paged('audit_logs', '1=1', [], 'id', 30);
        $this->page('logs', [
            'title' => t('admin.logs'), 'page' => $page, 'pages' => $pages, 'total' => $total,
            'items' => Db::all("SELECT l.*, a.username FROM audit_logs l LEFT JOIN admins a ON a.id=l.admin_id ORDER BY l.id DESC LIMIT 30 OFFSET $off"),
        ]);
    }
}
