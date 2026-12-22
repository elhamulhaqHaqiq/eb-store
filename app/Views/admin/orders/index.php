<?php use App\Core\Lang; use App\Services\{Currency, Orders}; ?>
<div class="toolbar">
  <div class="tabs"><a class="<?= $status === '' ? 'on' : '' ?>" href="<?= e(aurl('orders')) ?>"><?= e(t('common.all')) ?></a>
    <?php foreach (Orders::STATUSES as $s): ?><a class="<?= $status === $s ? 'on' : '' ?>" href="<?= e(aurl('orders?status=' . $s)) ?>"><?= e(t('status.' . $s)) ?><?php if (!empty($counts[$s])): ?><em><?= e(Lang::digits((string)$counts[$s])) ?></em><?php endif; ?></a><?php endforeach; ?></div>
  <form method="get" class="search-bar"><?= icon('search') ?><input name="q" value="<?= e($q) ?>" placeholder="<?= e(t('admin.search_orders')) ?>"><?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?></form>
</div>
<section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('order.number')) ?></th><th><?= e(t('order.customer')) ?></th><th><?= e(t('checkout.province')) ?></th><th><?= e(t('order.status')) ?></th><th><?= e(t('checkout.payment')) ?></th><th><?= e(t('order.total')) ?></th><th><?= e(t('order.date')) ?></th></tr></thead><tbody>
<?php foreach ($items as $o): ?><tr>
  <td data-label="#"><a href="<?= e(aurl('orders/' . $o['id'])) ?>" dir="ltr"><b><?= e($o['order_number']) ?></b></a></td>
  <td data-label="<?= e(t('order.customer')) ?>"><?= e($o['recipient_name']) ?><small dir="ltr"><?= e($o['phone']) ?></small></td>
  <td data-label="<?= e(t('checkout.province')) ?>"><?= e(province_name($o['province'])) ?></td>
  <td data-label="<?= e(t('order.status')) ?>"><?= status_badge($o['status']) ?></td>
  <td data-label="<?= e(t('checkout.payment')) ?>"><?= e(t('pstatus.' . $o['payment_status'])) ?></td>
  <td data-label="<?= e(t('order.total')) ?>"><b><?= e(Currency::fmtOrder((float)$o['total_usd'], $o)) ?></b></td>
  <td data-label="<?= e(t('order.date')) ?>"><?= e(fdate($o['created_at'], true)) ?></td></tr>
<?php endforeach; if (!$items): ?><tr><td colspan="7" class="muted center"><?= e(t('admin.empty')) ?></td></tr><?php endif; ?>
</tbody></table></div></section>
<?= paginate_links($page, $pages, $query) ?>
