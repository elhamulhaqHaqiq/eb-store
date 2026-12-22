<?php use App\Core\Lang; use App\Services\Currency; ?>
<div class="container acc">
  <?php App\Core\View::partial('account/_nav', ['u' => $u, 'tab' => $tab]); ?>
  <section class="acc-main">
    <h1><?= e(t('account.hello', ['name' => $u['first_name']])) ?></h1>
    <div class="stat-row">
      <div class="stat"><small><?= e(t('account.orders')) ?></small><b><?= e(Lang::digits((string)$stats['orders'])) ?></b></div>
      <div class="stat"><small><?= e(t('account.spent')) ?></small><b><?= e(money((float)$stats['spent'])) ?></b></div>
      <div class="stat"><small><?= e(t('account.wishlist')) ?></small><b><?= e(Lang::digits((string)$stats['wishlist'])) ?></b></div>
    </div>
    <div class="panel"><div class="section-head"><h2><?= e(t('account.recent_orders')) ?></h2><a class="more" href="<?= e(url('account/orders')) ?>"><?= e(t('common.view_all')) ?></a></div>
      <?php if ($recent): foreach ($recent as $o): ?>
        <a class="order-row" href="<?= e(url('account/orders/' . $o['order_number'])) ?>"><span><b dir="ltr"><?= e($o['order_number']) ?></b><small><?= e(fdate($o['created_at'])) ?></small></span><?= status_badge($o['status']) ?><b><?= e(Currency::fmtOrder((float)$o['total_usd'], $o)) ?></b></a>
      <?php endforeach; else: ?><p class="muted"><?= e(t('account.no_orders')) ?></p><?php endif; ?></div>
  </section>
</div>
