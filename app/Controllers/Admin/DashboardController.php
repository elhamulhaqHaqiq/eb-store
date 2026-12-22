<?php
namespace App\Controllers\Admin;

use App\Core\Db;

final class DashboardController extends Base
{
    public function index(): void
    {
        $this->guard();
        $kpi = Db::one(
            "SELECT
               (SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()) AS orders_today,
               (SELECT COALESCE(SUM(total_usd),0) FROM orders WHERE DATE(created_at)=CURDATE() AND status<>'cancelled') AS revenue_today,
               (SELECT COALESCE(SUM(total_usd),0) FROM orders WHERE created_at >= (NOW() - INTERVAL 30 DAY) AND status<>'cancelled') AS revenue_30,
               (SELECT COUNT(*) FROM orders WHERE status='pending') AS pending,
               (SELECT COUNT(*) FROM users) AS customers,
               (SELECT COUNT(*) FROM products WHERE is_active=1 AND stock <= low_stock_alert) AS low_stock,
               (SELECT COUNT(*) FROM reviews WHERE status='pending') AS reviews_pending,
               (SELECT COUNT(*) FROM contact_messages WHERE read_at IS NULL) AS unread_messages"
        );
        $series = [];
        $rows = Db::all(
            "SELECT DATE(created_at) AS d, COUNT(*) AS n, COALESCE(SUM(total_usd),0) AS rev
             FROM orders WHERE created_at >= (CURDATE() - INTERVAL 13 DAY) AND status<>'cancelled' GROUP BY DATE(created_at)"
        );
        $by = [];
        foreach ($rows as $r) {
            $by[$r['d']] = $r;
        }
        for ($i = 13; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $series[] = ['d' => $d, 'n' => (int)($by[$d]['n'] ?? 0), 'rev' => (float)($by[$d]['rev'] ?? 0)];
        }
        $this->page('dashboard', [
            'title' => t('admin.dashboard'),
            'kpi' => $kpi,
            'series' => $series,
            'recent' => Db::all('SELECT * FROM orders ORDER BY id DESC LIMIT 8'),
            'top' => Db::all('SELECT id, name_fa, name_en, sold, stock FROM products ORDER BY sold DESC LIMIT 5'),
            'low' => Db::all('SELECT id, name_fa, name_en, stock FROM products WHERE is_active=1 AND stock <= low_stock_alert ORDER BY stock LIMIT 6'),
        ]);
    }
}
