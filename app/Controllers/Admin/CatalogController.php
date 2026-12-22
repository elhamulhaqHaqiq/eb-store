<?php
namespace App\Controllers\Admin;

use App\Core\{Db, Request, Response, Upload, Validator};

final class CatalogController extends Base
{
    // ---------- Products ----------
    public function products(): void
    {
        $this->guard('products');
        $q = Request::str('q');
        $where = '1=1';
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where .= ' AND (name_fa LIKE ? OR name_en LIKE ? OR sku LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if (Request::str('stock') === 'low') {
            $where .= ' AND stock <= low_stock_alert';
        }
        [$page, $pages, $total, $off] = $this->paged('products', $where, $params, 'id');
        $items = Db::all(
            "SELECT p.*, (SELECT path FROM product_images i WHERE i.product_id=p.id ORDER BY i.sort_order,i.id LIMIT 1) AS image
             FROM products p WHERE $where ORDER BY id DESC LIMIT 20 OFFSET $off",
            $params
        );
        $this->page('products/index', [
            'title' => t('admin.products'), 'items' => $items, 'q' => $q, 'page' => $page, 'pages' => $pages, 'total' => $total,
            'query' => http_build_query(array_filter(['q' => $q, 'stock' => Request::str('stock')])),
        ]);
    }

    public function productForm(?string $id = null): void
    {
        $this->guard('products');
        $p = null;
        $images = [];
        if ($id !== null) {
            $p = Db::one('SELECT * FROM products WHERE id=?', [(int)$id]);
            if (!$p) {
                Response::abort(404);
            }
            $images = Db::all('SELECT * FROM product_images WHERE product_id=? ORDER BY sort_order,id', [$p['id']]);
        }
        $this->page('products/form', [
            'title' => $p ? t('admin.edit_product') : t('admin.new_product'),
            'p' => $p, 'images' => $images,
            'categories' => Db::all('SELECT * FROM categories ORDER BY sort_order, id'),
        ]);
    }

    private function uniqueSlug(string $table, string $base, int $exceptId): string
    {
        $slug = Validator::slug($base);
        $try = $slug;
        $i = 2;
        while (Db::val("SELECT 1 FROM `$table` WHERE slug=? AND id<>?", [$try, $exceptId])) {
            $try = $slug . '-' . $i++;
        }
        return $try;
    }

    public function productSave(): void
    {
        $this->guard('products');
        $id = Request::int('id');
        $fa = Request::str('name_fa');
        $en = Request::str('name_en');
        if ($fa === '' && $en === '') {
            $this->done('admin.name_required', $id ? "products/$id/edit" : 'products/new', 'error');
        }
        $fa = $fa ?: $en;
        $en = $en ?: $fa;
        $price = max(0, Request::float('price_usd'));
        $compare = Request::str('compare_usd') === '' ? null : max(0, Request::float('compare_usd'));
        $cat = Request::int('category_id');
        $sku = Request::str('sku');
        if ($sku !== '' && Db::val('SELECT 1 FROM products WHERE sku=? AND id<>?', [$sku, $id])) {
            $this->done('admin.sku_taken', $id ? "products/$id/edit" : 'products/new', 'error');
        }
        $data = [
            'category_id' => $cat ?: null,
            'sku' => $sku ?: null,
            'name_fa' => mb_substr($fa, 0, 200), 'name_en' => mb_substr($en, 0, 200),
            'short_fa' => mb_substr(Request::str('short_fa'), 0, 300) ?: null,
            'short_en' => mb_substr(Request::str('short_en'), 0, 300) ?: null,
            'desc_fa' => Request::str('desc_fa') ?: null, 'desc_en' => Request::str('desc_en') ?: null,
            'brand' => mb_substr(Request::str('brand'), 0, 80) ?: null,
            'price_usd' => $price, 'compare_usd' => $compare,
            'stock' => max(0, Request::int('stock')),
            'low_stock_alert' => max(0, Request::int('low_stock_alert', 3)),
            'is_active' => Request::str('is_active') === '1' ? 1 : 0,
            'is_featured' => Request::str('is_featured') === '1' ? 1 : 0,
        ];
        if ($id) {
            if (!Db::val('SELECT 1 FROM products WHERE id=?', [$id])) {
                Response::abort(404);
            }
            Db::update('products', $data, 'id=?', [$id]);
            $this->audit('product.update', 'product', $id);
        } else {
            $data['slug'] = $this->uniqueSlug('products', $en, 0);
            $id = Db::insert('products', $data);
            $this->audit('product.create', 'product', $id);
        }
        $this->storeImages($id);
        $this->done('admin.saved', "products/$id/edit");
    }

    private function storeImages(int $productId): void
    {
        if (empty($_FILES['images']['name']) || !is_array($_FILES['images']['name'])) {
            return;
        }
        $next = (int)Db::val('SELECT COALESCE(MAX(sort_order),-1)+1 FROM product_images WHERE product_id=?', [$productId]);
        foreach ($_FILES['images']['name'] as $i => $n) {
            $file = [
                'name' => $n, 'tmp_name' => $_FILES['images']['tmp_name'][$i], 'error' => $_FILES['images']['error'][$i],
                'size' => $_FILES['images']['size'][$i], 'type' => $_FILES['images']['type'][$i],
            ];
            if ($path = Upload::image($file, 'products')) {
                Db::insert('product_images', ['product_id' => $productId, 'path' => $path, 'sort_order' => $next++]);
            }
        }
    }

    public function imageDelete(string $id): void
    {
        $this->guard('products');
        $img = Db::one('SELECT * FROM product_images WHERE id=?', [(int)$id]);
        if ($img) {
            Upload::delete($img['path']);
            Db::run('DELETE FROM product_images WHERE id=?', [$img['id']]);
        }
        Response::redirect(aurl('products/' . ($img['product_id'] ?? 0) . '/edit'));
    }

    public function imagePrimary(string $id): void
    {
        $this->guard('products');
        $img = Db::one('SELECT * FROM product_images WHERE id=?', [(int)$id]);
        if ($img) {
            Db::run('UPDATE product_images SET sort_order=sort_order+1 WHERE product_id=?', [$img['product_id']]);
            Db::run('UPDATE product_images SET sort_order=0 WHERE id=?', [$img['id']]);
        }
        Response::redirect(aurl('products/' . ($img['product_id'] ?? 0) . '/edit'));
    }

    public function productDelete(string $id): void
    {
        $this->guard('products');
        $id = (int)$id;
        $used = Db::val('SELECT 1 FROM order_items WHERE product_id=? LIMIT 1', [$id]);
        if ($used) { // keep history: archive instead of deleting
            Db::update('products', ['is_active' => 0], 'id=?', [$id]);
            $this->audit('product.archive', 'product', $id);
            $this->done('admin.archived', 'products');
        }
        foreach (Db::all('SELECT path FROM product_images WHERE product_id=?', [$id]) as $i) {
            Upload::delete($i['path']);
        }
        Db::run('DELETE FROM products WHERE id=?', [$id]);
        $this->audit('product.delete', 'product', $id);
        $this->done('admin.deleted', 'products');
    }

    // ---------- Categories ----------
    public function categories(): void
    {
        $this->guard('categories');
        $edit = Request::int('edit') ? Db::one('SELECT * FROM categories WHERE id=?', [Request::int('edit')]) : null;
        $this->page('categories', [
            'title' => t('admin.categories'), 'edit' => $edit,
            'items' => Db::all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS n FROM categories c ORDER BY sort_order, id'),
            'icons' => ['phone', 'shirt', 'home', 'sparkles', 'ball', 'baby', 'book', 'tag'],
        ]);
    }

    public function categorySave(): void
    {
        $this->guard('categories');
        $id = Request::int('id');
        $fa = Request::str('name_fa');
        $en = Request::str('name_en') ?: $fa;
        if ($fa === '') {
            $this->done('admin.name_required', 'categories', 'error');
        }
        $parent = Request::int('parent_id');
        $data = [
            'name_fa' => $fa, 'name_en' => $en,
            'icon' => Request::str('icon') ?: 'tag',
            'parent_id' => ($parent && $parent !== $id) ? $parent : null,
            'sort_order' => Request::int('sort_order'),
            'is_active' => Request::str('is_active') === '1' ? 1 : 0,
        ];
        if ($id) {
            Db::update('categories', $data, 'id=?', [$id]);
        } else {
            $data['slug'] = $this->uniqueSlug('categories', $en, 0);
            $id = Db::insert('categories', $data);
        }
        $this->audit('category.save', 'category', $id);
        $this->done('admin.saved', 'categories');
    }

    public function categoryDelete(string $id): void
    {
        $this->guard('categories');
        Db::run('UPDATE categories SET parent_id=NULL WHERE parent_id=?', [(int)$id]);
        Db::run('DELETE FROM categories WHERE id=?', [(int)$id]); // products.category_id -> SET NULL
        $this->audit('category.delete', 'category', (int)$id);
        $this->done('admin.deleted', 'categories');
    }
}
