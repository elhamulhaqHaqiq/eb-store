<?php use App\Core\Lang; use App\Services\Currency; ?>
<div class="container narrow">
  <div class="success-card">
    <div class="check-big"><?= icon('check') ?></div>
    <h1><?= e(t('checkout.success_title')) ?></h1>
    <p><?= e(t('checkout.success_sub')) ?></p>
    <div class="order-no"><small><?= e(t('order.number')) ?></small><b dir="ltr"><?= e($order['order_number']) ?></b></div>
    <dl class="kv">
      <div><dt><?= e(t('order.total')) ?></dt><dd><?= e(Currency::fmtOrder((float)$order['total_usd'], $order)) ?></dd></div>
      <div><dt><?= e(t('checkout.payment')) ?></dt><dd><?= e(t('pay.' . ($order['payment_method'] === 'bank_transfer' ? 'bank' : $order['payment_method']))) ?></dd></div>
      <div><dt><?= e(t('order.ship_to')) ?></dt><dd><?= e($order['recipient_name']) ?> — <?= e(province_name($order['province'])) ?>، <?= e($order['city']) ?></dd></div>
    </dl>
    <?php if ($order['payment_method'] === 'bank_transfer' && ($b = App\Core\Settings::get('bank_instructions_' . Lang::code()))): ?><p class="note"><?= icon('bell') ?><?= e($b) ?></p><?php endif; ?>
    <div class="hero-cta center"><a class="btn btn-dark" href="<?= e(url('account/orders/' . $order['order_number'])) ?>"><?= e(t('order.track')) ?></a><a class="btn btn-soft" href="<?= e(url('shop')) ?>"><?= e(t('cart.continue')) ?></a></div>
  </div>
</div>
