<?php
use App\Core\Lang;
use App\Services\Currency;
$max = max(1, max(array_column($series, 'rev')));
$W = 640; $H = 180; $n = count($series); $bw = $W / $n;
?>
<div class="kpis">
  <div class="kpi"><small><?= e(t('admin.revenue_today')) ?></small><b><?= e(money((float)$kpi['revenue_today'])) ?></b><span><?= e(Lang::digits((string)$kpi['orders_today'])) ?> <?= e(t('admin.orders')) ?></span></div>
  <div class="kpi"><small><?= e(t('admin.revenue_30')) ?></small><b><?= e(money((float)$kpi['revenue_30'])) ?></b></div>
  <a class="kpi link" href="<?= e(aurl('orders?status=pending')) ?>"><small><?= e(t('admin.pending_orders')) ?></small><b><?= e(Lang::digits((string)$kpi['pending'])) ?></b></a>
  <div class="kpi"><small><?= e(t('admin.customers')) ?></small><b><?= e(Lang::digits((string)$kpi['customers'])) ?></b></div>
  <a class="kpi link <?= (int)$kpi['low_stock'] ? 'warn' : '' ?>" href="<?= e(aurl('products?stock=low')) ?>"><small><?= e(t('admin.low_stock')) ?></small><b><?= e(Lang::digits((string)$kpi['low_stock'])) ?></b></a>
  <a class="kpi link <?= (int)$kpi['reviews_pending'] + (int)$kpi['unread_messages'] ? 'warn' : '' ?>" href="<?= e(aurl('reviews')) ?>"><small><?= e(t('admin.to_review')) ?></small><b><?= e(Lang::digits((string)((int)$kpi['reviews_pending'] + (int)$kpi['unread_messages']))) ?></b></a>
</div>
<div class="grid-2">
  <section class="card"><h2><?= e(t('admin.sales_14')) ?></h2>
    <div class="chart" dir="ltr"><svg viewBox="0 0 <?= $W ?> <?= $H + 28 ?>" role="img" aria-label="<?= e(t('admin.sales_14')) ?>">
      <?php foreach ($series as $i => $s): $h = max(2, $s['rev'] / $max * $H); $x = $i * $bw + 6; ?>
        <rect x="<?= round($x, 1) ?>" y="<?= round($H - $h, 1) ?>" width="<?= round($bw - 12, 1) ?>" height="<?= round($h, 1) ?>" rx="5" class="bar"><title><?= e($s['d']) ?> — <?= e(money($s['rev'])) ?> (<?= $s['n'] ?>)</title></rect>
        <text x="<?= round($x + ($bw - 12) / 2, 1) ?>" y="<?= $H + 18 ?>" text-anchor="middle" class="ax"><?= e(date('d', strtotime($s['d']))) ?></text>
      <?php endforeach; ?></svg></div></section>
  <section class="card"><h2><?= e(t('admin.top_products')) ?></h2>
    <?php foreach ($top as $p): ?><a class="li" href="<?= e(aurl('products/' . $p['id'] . '/edit')) ?>"><span><?= e(loc($p, 'name')) ?></span><b><?= e(Lang::digits((string)$p['sold'])) ?></b></a><?php endforeach; ?>
    <?php if ($low): ?><h2 class="mt"><?= e(t('admin.low_stock')) ?></h2><?php foreach ($low as $p): ?><a class="li warn" href="<?= e(aurl('products/' . $p['id'] . '/edit')) ?>"><span><?= e(loc($p, 'name')) ?></span><b><?= e(Lang::digits((string)$p['stock'])) ?></b></a><?php endforeach; endif; ?></section>
</div>
<section class="card"><div class="card-head"><h2><?= e(t('admin.recent_orders')) ?></h2><a class="btn btn-soft sm" href="<?= e(aurl('orders')) ?>"><?= e(t('common.view_all')) ?></a></div>
  <div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('order.number')) ?></th><th><?= e(t('order.customer')) ?></th><th><?= e(t('order.status')) ?></th><th><?= e(t('order.total')) ?></th><th><?= e(t('order.date')) ?></th></tr></thead><tbody>
    <?php foreach ($recent as $o): ?><tr><td data-label="#"><a href="<?= e(aurl('orders/' . $o['id'])) ?>" dir="ltr"><b><?= e($o['order_number']) ?></b></a></td><td data-label="<?= e(t('order.customer')) ?>"><?= e($o['recipient_name']) ?></td><td data-label="<?= e(t('order.status')) ?>"><?= status_badge($o['status']) ?></td><td data-label="<?= e(t('order.total')) ?>"><?= e(Currency::fmtOrder((float)$o['total_usd'], $o)) ?></td><td data-label="<?= e(t('order.date')) ?>"><?= e(fdate($o['created_at'], true)) ?></td></tr><?php endforeach; ?>
    <?php if (!$recent): ?><tr><td colspan="5" class="muted center"><?= e(t('admin.empty')) ?></td></tr><?php endif; ?>
  </tbody></table></div></section>
