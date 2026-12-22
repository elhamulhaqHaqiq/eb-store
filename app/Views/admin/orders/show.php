<?php use App\Core\Lang; use App\Services\{Currency, Orders}; $f = fn($v) => Currency::fmtOrder((float)$v, $o); ?>
<div class="split">
  <div class="stack">
    <section class="card"><div class="card-head"><h2><span dir="ltr"><?= e($o['order_number']) ?></span></h2><?= status_badge($o['status']) ?></div>
      <?php foreach ($items as $it): ?><div class="oi"><img src="<?= e(upload_url($it['image'])) ?>" alt="" width="48" height="48"><span><?= e(loc($it, 'name')) ?><small><?= e($it['sku'] ?? '') ?> · × <?= e(Lang::digits((string)$it['qty'])) ?></small></span><b><?= e($f($it['total_usd'])) ?></b></div><?php endforeach; ?>
      <dl class="totals"><div><dt><?= e(t('cart.subtotal')) ?></dt><dd><?= e($f($o['subtotal_usd'])) ?></dd></div>
        <?php if ((float)$o['discount_usd'] > 0): ?><div><dt><?= e(t('cart.discount')) ?> <?= e($o['coupon_code'] ?? '') ?></dt><dd>−<?= e($f($o['discount_usd'])) ?></dd></div><?php endif; ?>
        <div><dt><?= e(t('cart.shipping')) ?></dt><dd><?= e($f($o['shipping_usd'])) ?></dd></div>
        <div class="grand"><dt><?= e(t('cart.total')) ?></dt><dd><?= e($f($o['total_usd'])) ?></dd></div>
        <div class="muted-row"><dt>USD</dt><dd dir="ltr">$<?= e(number_format((float)$o['total_usd'], 2)) ?> · 1 USD = <?= e(rate_fmt((float)$o['rate_usd_afn'])) ?> AFN</dd></div></dl></section>
    <section class="card"><h2><?= e(t('order.timeline')) ?></h2><ol class="timeline"><?php foreach ($events as $ev): ?><li><i></i><div><b><?= e(t('status.' . $ev['status'])) ?></b><small><?= e(fdate($ev['created_at'], true)) ?><?= $ev['admin_name'] ? ' · ' . e($ev['admin_name']) : '' ?></small><?php if ($ev['note']): ?><p><?= e($ev['note']) ?></p><?php endif; ?></div></li><?php endforeach; ?></ol></section>
  </div>
  <div class="stack">
    <section class="card"><h2><?= e(t('order.update_status')) ?></h2>
      <?php if ($o['status'] === 'cancelled'): ?><p class="muted"><?= e(t('order.cancelled_final')) ?></p><?php else: ?>
      <form method="post" action="<?= e(aurl('orders/' . $o['id'] . '/status')) ?>" class="form-grid one"><?= csrf_field() ?>
        <div class="field"><select name="status"><?php foreach (Orders::STATUSES as $s): ?><option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= e(t('status.' . $s)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><input name="note" maxlength="500" placeholder="<?= e(t('order.note')) ?>"></div>
        <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button><small class="hint"><?= e(t('order.cancel_hint')) ?></small></form><?php endif; ?></section>
    <section class="card"><h2><?= e(t('checkout.payment')) ?></h2>
      <p><?= e(t('pay.' . ($o['payment_method'] === 'bank_transfer' ? 'bank' : $o['payment_method']))) ?></p>
      <form method="post" action="<?= e(aurl('orders/' . $o['id'] . '/payment')) ?>" class="form-grid one"><?= csrf_field() ?>
        <div class="field"><select name="payment_status"><?php foreach (['unpaid', 'paid', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $o['payment_status'] === $s ? 'selected' : '' ?>><?= e(t('pstatus.' . $s)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><textarea name="admin_note" rows="2" placeholder="<?= e(t('order.internal_note')) ?>"><?= e($o['admin_note'] ?? '') ?></textarea></div>
        <button class="btn btn-soft" type="submit"><?= e(t('common.save')) ?></button></form></section>
    <section class="card"><h2><?= e(t('order.ship_to')) ?></h2>
      <p><b><?= e($o['recipient_name']) ?></b><br><a href="tel:<?= e($o['phone']) ?>" dir="ltr"><?= e($o['phone']) ?></a><br><?= e(province_name($o['province'])) ?>، <?= e($o['city']) ?><br><?= e($o['address_line']) ?></p>
      <?php if ($o['notes']): ?><p class="note"><?= e($o['notes']) ?></p><?php endif; ?>
      <?php if ($o['user_id']): ?><a class="btn btn-soft sm" href="<?= e(aurl('customers/' . $o['user_id'])) ?>"><?= icon('user') ?><?= e($o['first_name'] . ' ' . $o['last_name']) ?></a><?php endif; ?></section>
  </div>
</div>
