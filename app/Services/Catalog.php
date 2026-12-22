<?php
namespace App\Services;

use App\Core\{Auth, Db};

final class Catalog
{
    private const SELECT = "SELECT p.*, c.slug AS cat_slug, c.name_fa AS cat_name_fa, c.name_en AS cat_name_en,
        (SELECT path FROM product_images i WHERE i.product_id=p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image
        FROM products p LEFT JOIN categories c ON c.id=p.category_id";

    private static ?array $wish = null;

    public static function categories(bool $onlyTop = false): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id AND p.is_active=1) AS product_count
                FROM categories c WHERE c.is_active=1' . ($onlyTop ? ' AND c.parent_id IS NULL' : '') . ' ORDER BY c.sort_order, c.id';
        return Db::all($sql);
    }

    private static function categoryIds(string $slug): array
    {
        $cat = Db::one('SELECT id FROM categories WHERE slug=? AND is_active=1', [$slug]);
        if (!$cat) {
            return [];
        }
        $ids = [(int)$cat['id']];
        foreach (Db::all('SELECT id FROM categories WHERE parent_id=?', [$cat['id']]) as $c) {
            $ids[] = (int)$c['id'];
        }
        return $ids;
    }

    /** @return array{items:array,total:int,pages:int,page:int} */
    public static function search(array $f, int $perPage = 12): array
    {
        $where = ['p.is_active=1'];
        $params = [];
        if (!empty($f['q'])) {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(p.name_fa LIKE ? OR p.name_en LIKE ? OR p.brand LIKE ? OR p.sku = ?)';
            array_push($params, $like, $like, $like, $f['q']);
        }
        if (!empty($f['category'])) {
            $ids = self::categoryIds($f['category']);
            if (!$ids) {
                return ['items' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
            }
            $where[] = 'p.category_id IN (' . Db::in($ids) . ')';
            $params = array_merge($params, $ids);
        }
        if (!empty($f['min'])) {
            $where[] = 'p.price_usd >= ?';
            $params[] = round(Currency::toUsd((float)$f['min']), 2);
        }
        if (!empty($f['max'])) {
            $where[] = 'p.price_usd <= ?';
            $params[] = round(Currency::toUsd((float)$f['max']), 2);
        }
        if (!empty($f['sale'])) {
            $where[] = 'p.compare_usd IS NOT NULL AND p.compare_usd > p.price_usd';
        }
        if (!empty($f['stock'])) {
            $where[] = 'p.stock > 0';
        }
        $order = match ($f['sort'] ?? 'new') {
            'price_asc' => 'p.price_usd ASC',
            'price_desc' => 'p.price_usd DESC',
            'popular' => 'p.sold DESC, p.views DESC',
            'rating' => 'p.rating_avg DESC, p.rating_count DESC',
            default => 'p.id DESC',
        };
        $w = implode(' AND ', $where);
        $total = (int)Db::val("SELECT COUNT(*) FROM products p WHERE $w", $params);
        $pages = max(1, (int)ceil($total / $perPage));
        $page = min(max(1, (int)($f['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;
        $items = Db::all(self::SELECT . " WHERE $w ORDER BY $order LIMIT " . (int)$perPage . ' OFFSET ' . (int)$offset, $params);
        return compact('items', 'total', 'pages', 'page');
    }

    public static function featured(int $n = 8): array
    {
        return Db::all(self::SELECT . ' WHERE p.is_active=1 AND p.is_featured=1 ORDER BY p.id DESC LIMIT ' . (int)$n);
    }

    public static function latest(int $n = 8): array
    {
        return Db::all(self::SELECT . ' WHERE p.is_active=1 ORDER BY p.id DESC LIMIT ' . (int)$n);
    }

    public static function deals(int $n = 8): array
    {
        return Db::all(self::SELECT . ' WHERE p.is_active=1 AND p.compare_usd > p.price_usd
            ORDER BY (p.compare_usd - p.price_usd) / p.compare_usd DESC LIMIT ' . (int)$n);
    }

    public static function related(array $p, int $n = 4): array
    {
        return Db::all(
            self::SELECT . ' WHERE p.is_active=1 AND p.id<>? AND p.category_id<=>? ORDER BY p.sold DESC, p.id DESC LIMIT ' . (int)$n,
            [$p['id'], $p['category_id']]
        );
    }

    public static function find(string $slug): ?array
    {
        return Db::one(self::SELECT . ' WHERE p.slug=? AND p.is_active=1', [$slug]);
    }

    public static function images(int $productId): array
    {
        return Db::all('SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order, id', [$productId]);
    }

    public static function reviews(int $productId): array
    {
        return Db::all(
            "SELECT r.*, CONCAT(u.first_name,' ',LEFT(u.last_name,1),'.') AS author
             FROM reviews r JOIN users u ON u.id=r.user_id
             WHERE r.product_id=? AND r.status='published' ORDER BY r.id DESC LIMIT 30",
            [$productId]
        );
    }

    public static function wishlistIds(): array
    {
        if (self::$wish === null) {
            self::$wish = [];
            if ($uid = Auth::id()) {
                foreach (Db::all('SELECT product_id FROM wishlists WHERE user_id=?', [$uid]) as $r) {
                    self::$wish[(int)$r['product_id']] = true;
                }
            }
        }
        return self::$wish;
    }

    public static function discountPercent(array $p): int
    {
        if (empty($p['compare_usd']) || (float)$p['compare_usd'] <= (float)$p['price_usd']) {
            return 0;
        }
        return (int)round((1 - $p['price_usd'] / $p['compare_usd']) * 100);
    }

    public static function recalcRating(int $productId): void
    {
        Db::run(
            "UPDATE products SET
               rating_avg=COALESCE((SELECT AVG(rating) FROM reviews WHERE product_id=? AND status='published'),0),
               rating_count=(SELECT COUNT(*) FROM reviews WHERE product_id=? AND status='published')
             WHERE id=?",
            [$productId, $productId, $productId]
        );
    }
}
