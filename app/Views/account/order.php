<?php use App\Core\Lang; use App\Services\Currency; ?>
<div class="container acc">
  <?php App\Core\View::partial('account/_nav', ['u' => $u, 'tab' => $tab]); ?>
  <section class="acc-main">
    <div class="row-between"><h1><span dir="ltr"><?= e($order['order_number']) ?></span></h1><?= status_badge($order['status']) ?></div>
    <div class="panel"><h2><?= e(t('order.timeline')) ?></h2>
      <ol class="timeline"><?php foreach ($events as $ev): ?><li><i></i><div><b><?= e(t('status.' . $ev['status'])) ?></b><small><?= e(fdate($ev['created_at'], true)) ?></small><?php if ($ev['note']): ?><p><?= e($ev['note']) ?></p><?php endif; ?></div></li><?php endforeach; ?></ol></div>
    <div class="panel"><h2><?= e(t('order.items')) ?></h2>
      <?php foreach ($items as $it): ?><div class="oi"><img src="<?= e(upload_url($it['image'])) ?>" alt="" width="56" height="56"><span><?= e(loc($it, 'name')) ?><small>× <?= e(Lang::digits((string)$it['qty'])) ?></small></span><b><?= e(Currency::fmtOrder((float)$it['total_usd'], $order)) ?></b></div><?php endforeach; ?>
      <dl class="totals"><div><dt><?= e(t('cart.subtotal')) ?></dt><dd><?= e(Currency::fmtOrder((float)$order['subtotal_usd'], $order)) ?></dd></div>
        <?php if ((float)$order['discount_usd'] > 0): ?><div><dt><?= e(t('cart.discount')) ?></dt><dd>−<?= e(Currency::fmtOrder((float)$order['discount_usd'], $order)) ?></dd></div><?php endif; ?>
        <div><dt><?= e(t('cart.shipping')) ?></dt><dd><?= (float)$order['shipping_usd'] > 0 ? e(Currency::fmtOrder((float)$order['shipping_usd'], $order)) : e(t('checkout.free')) ?></dd></div>
        <div class="grand"><dt><?= e(t('cart.total')) ?></dt><dd><?= e(Currency::fmtOrder((float)$order['total_usd'], $order)) ?></dd></div></dl></div>
    <div class="panel two"><div><h2><?= e(t('order.ship_to')) ?></h2><p><b><?= e($order['recipient_name']) ?></b><br><span dir="ltr"><?= e($order['phone']) ?></span><br><?= e(province_name($order['province'])) ?>، <?= e($order['city']) ?><br><?= e($order['address_line']) ?></p></div>
      <div><h2><?= e(t('checkout.payment')) ?></h2><p><?= e(t('pay.' . ($order['payment_method'] === 'bank_transfer' ? 'bank' : $order['payment_method']))) ?><br><?= e(t('pstatus.' . $order['payment_status'])) ?></p></div></div>
    <?php if ($order['status'] === 'pending'): ?><form method="post" action="<?= e(url('account/orders/' . $order['order_number'] . '/cancel')) ?>" data-confirm="<?= e(t('account.confirm_cancel')) ?>"><?= csrf_field() ?><button class="btn btn-soft danger" type="submit"><?= e(t('account.cancel_order')) ?></button></form><?php endif; ?>
  </section>
</div>
