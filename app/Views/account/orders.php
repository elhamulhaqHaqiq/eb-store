<?php use App\Services\Currency; ?>
<div class="container acc">
  <?php App\Core\View::partial('account/_nav', ['u' => $u, 'tab' => $tab]); ?>
  <section class="acc-main"><h1><?= e(t('account.orders')) ?></h1>
    <?php if ($orders): ?><div class="panel flush"><?php foreach ($orders as $o): ?>
      <a class="order-row" href="<?= e(url('account/orders/' . $o['order_number'])) ?>"><span><b dir="ltr"><?= e($o['order_number']) ?></b><small><?= e(fdate($o['created_at'], true)) ?></small></span><?= status_badge($o['status']) ?><b><?= e(Currency::fmtOrder((float)$o['total_usd'], $o)) ?></b></a>
    <?php endforeach; ?></div><?= paginate_links($page, $pages) ?>
    <?php else: ?><div class="empty"><?= icon('package', 'ic xl') ?><h3><?= e(t('account.no_orders')) ?></h3><a class="btn btn-dark" href="<?= e(url('shop')) ?>"><?= e(t('home.shop_now')) ?></a></div><?php endif; ?>
  </section>
</div>
