<?php use App\Core\Lang; ?>
<div class="toolbar">
  <form method="get" class="search-bar"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.search_products')) ?>"><?php if (!empty($_GET['stock'])): ?><input type="hidden" name="stock" value="low"><?php endif; ?></form>
  <a class="btn btn-primary" href="<?= e(aurl('products/new')) ?>"><?= icon('plus') ?><?= e(t('admin.new_product')) ?></a>
</div>
<section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th></th><th><?= e(t('admin.product')) ?></th><th>SKU</th><th><?= e(t('admin.price_usd')) ?></th><th><?= e(t('admin.stock')) ?></th><th><?= e(t('order.status')) ?></th><th></th></tr></thead><tbody>
<?php foreach ($items as $p): ?><tr>
  <td class="thumb"><img src="<?= e(upload_url($p['image'])) ?>" alt="" width="44" height="44"></td>
  <td data-label="<?= e(t('admin.product')) ?>"><a href="<?= e(aurl('products/' . $p['id'] . '/edit')) ?>"><b><?= e(loc($p, 'name')) ?></b></a><?php if ($p['is_featured']): ?> <span class="badge st-confirmed"><?= e(t('admin.featured')) ?></span><?php endif; ?></td>
  <td data-label="SKU" dir="ltr"><?= e($p['sku'] ?? '—') ?></td>
  <td data-label="USD" dir="ltr">$<?= e(number_format((float)$p['price_usd'], 2)) ?></td>
  <td data-label="<?= e(t('admin.stock')) ?>"><span class="<?= (int)$p['stock'] <= (int)$p['low_stock_alert'] ? 'text-warn' : '' ?>"><?= e(Lang::digits((string)$p['stock'])) ?></span></td>
  <td data-label="<?= e(t('order.status')) ?>"><?= $p['is_active'] ? '<span class="badge st-delivered">' . e(t('admin.active')) . '</span>' : '<span class="badge st-cancelled">' . e(t('admin.inactive')) . '</span>' ?></td>
  <td class="acts"><a class="icon-btn" href="<?= e(aurl('products/' . $p['id'] . '/edit')) ?>" aria-label="<?= e(t('common.edit')) ?>"><?= icon('edit') ?></a>
    <form method="post" action="<?= e(aurl('products/' . $p['id'] . '/delete')) ?>" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="icon-btn danger" aria-label="<?= e(t('common.delete')) ?>"><?= icon('trash') ?></button></form></td></tr>
<?php endforeach; if (!$items): ?><tr><td colspan="7" class="muted center"><?= e(t('admin.empty')) ?></td></tr><?php endif; ?>
</tbody></table></div></section>
<?= paginate_links($page, $pages, $query) ?>
