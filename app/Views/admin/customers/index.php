<?php use App\Core\Lang; use App\Services\Currency; ?>
<div class="toolbar"><form method="get" class="search-bar"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.search_customers')) ?>"></form><span class="muted"><?= e(Lang::digits((string)$total)) ?></span></div>
<section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('admin.customer')) ?></th><th><?= e(t('auth.phone')) ?></th><th><?= e(t('account.orders')) ?></th><th><?= e(t('account.spent')) ?></th><th><?= e(t('order.date')) ?></th><th><?= e(t('order.status')) ?></th></tr></thead><tbody>
<?php foreach ($items as $u): ?><tr>
  <td data-label="<?= e(t('admin.customer')) ?>"><a href="<?= e(aurl('customers/' . $u['id'])) ?>"><b><?= e($u['first_name'] . ' ' . $u['last_name']) ?></b></a><small dir="ltr"><?= e($u['email'] ?? '') ?></small></td>
  <td data-label="<?= e(t('auth.phone')) ?>" dir="ltr"><?= e($u['phone']) ?></td>
  <td data-label="<?= e(t('account.orders')) ?>"><?= e(Lang::digits((string)$u['orders_n'])) ?></td>
  <td data-label="<?= e(t('account.spent')) ?>"><?= e(money((float)$u['spent'])) ?></td>
  <td data-label="<?= e(t('order.date')) ?>"><?= e(fdate($u['created_at'])) ?></td>
  <td data-label="<?= e(t('order.status')) ?>"><?= $u['status'] === 'active' ? '<span class="badge st-delivered">' . e(t('admin.active')) . '</span>' : '<span class="badge st-cancelled">' . e(t('admin.blocked')) . '</span>' ?></td></tr>
<?php endforeach; if (!$items): ?><tr><td colspan="6" class="muted center"><?= e(t('admin.empty')) ?></td></tr><?php endif; ?>
</tbody></table></div></section>
<?= paginate_links($page, $pages, $query) ?>
