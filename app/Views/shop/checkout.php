<?php
use App\Core\{Lang, Settings};
use App\Services\Orders;
$base = $cart['subtotal'] - $discount;
$provinces = afghan_provinces();
$prefill = fn(string $k, string $d = '') => old($k, $d);
$defaultAddr = $addresses[0] ?? null;
$ship = [];
foreach ($provinces as $key => $_) {
    $s = Orders::shippingFor($key, $base);
    $ship[$key] = ['ship' => $s > 0 ? money($s) : t('checkout.free'), 'total' => money($base + $s), 'eta' => isset($zones[$key]) ? Lang::digits((string)$zones[$key]['eta_days']) : ''];
}
$bank = (string)Settings::get('bank_instructions_' . Lang::code(), '');
$oldProv = App\Core\Session::old('province', '');
$selProv = $oldProv ?: ($defaultAddr['province'] ?? ($user['province'] ?? ''));
?>
<div class="container page-head"><h1><?= e(t('checkout.title')) ?></h1>
  <ol class="steps"><li class="done"><?= icon('check') ?><?= e(t('cart.title')) ?></li><li class="on"><span>2</span><?= e(t('checkout.title')) ?></li><li><span>3</span><?= e(t('checkout.done')) ?></li></ol></div>

<form method="post" action="<?= e(url('checkout')) ?>" class="container checkout" data-checkout novalidate>
  <?= csrf_field() ?>
  <div class="co-main">
    <section class="panel">
      <h2><?= icon('pin') ?><?= e(t('checkout.delivery')) ?></h2>
      <?php if ($addresses): ?>
      <div class="saved-addr" role="radiogroup">
        <?php foreach ($addresses as $a): ?>
          <button type="button" class="addr-chip" data-addr='<?= e(json_encode(['n' => $a['recipient_name'], 'p' => $a['phone'], 'pr' => $a['province'], 'c' => $a['city'], 'a' => $a['address_line']], JSON_UNESCAPED_UNICODE)) ?>'>
            <b><?= e($a['label']) ?></b><small><?= e(province_name($a['province'])) ?> · <?= e($a['city']) ?></small></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="form-grid">
        <div class="field"><label for="recipient_name"><?= e(t('checkout.recipient')) ?></label>
          <input id="recipient_name" name="recipient_name" required autocomplete="name" value="<?= $prefill('recipient_name', $defaultAddr['recipient_name'] ?? ($user['first_name'] . ' ' . $user['last_name'])) ?>"></div>
        <div class="field"><label for="phone"><?= e(t('auth.phone')) ?></label>
          <input id="phone" name="phone" type="tel" dir="ltr" required autocomplete="tel" inputmode="tel" placeholder="07X XXX XXXX" value="<?= $prefill('phone', $defaultAddr['phone'] ?? $user['phone']) ?>"></div>
        <div class="field"><label for="province"><?= e(t('checkout.province')) ?></label>
          <select id="province" name="province" required data-province>
            <option value=""><?= e(t('common.select')) ?></option>
            <?php foreach ($provinces as $k => $_): ?><option value="<?= e($k) ?>" <?= $selProv === $k ? 'selected' : '' ?>><?= e(province_name($k)) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field"><label for="city"><?= e(t('checkout.city')) ?></label>
          <input id="city" name="city" required autocomplete="address-level2" value="<?= $prefill('city', $defaultAddr['city'] ?? '') ?>"></div>
        <div class="field span2"><label for="address_line"><?= e(t('checkout.address')) ?></label>
          <textarea id="address_line" name="address_line" rows="2" required minlength="5" placeholder="<?= e(t('checkout.address_ph')) ?>"><?= $prefill('address_line', $defaultAddr['address_line'] ?? '') ?></textarea></div>
        <div class="field span2"><label for="notes"><?= e(t('checkout.notes')) ?> <small>(<?= e(t('common.optional')) ?>)</small></label>
          <input id="notes" name="notes" maxlength="500" value="<?= $prefill('notes') ?>"></div>
      </div>
      <label class="check"><input type="checkbox" name="save_address" value="1"><span><?= e(t('checkout.save_address')) ?></span></label>
    </section>

    <section class="panel">
      <h2><?= icon('card') ?><?= e(t('checkout.payment')) ?></h2>
      <div class="pay-options">
        <label class="pay"><input type="radio" name="payment_method" value="cod" checked><span><?= icon('cash') ?><b><?= e(t('pay.cod')) ?></b><small><?= e(t('pay.cod_d')) ?></small></span></label>
        <label class="pay"><input type="radio" name="payment_method" value="bank_transfer"><span><?= icon('card') ?><b><?= e(t('pay.bank')) ?></b><small><?= e(t('pay.bank_d')) ?></small></span></label>
        <label class="pay"><input type="radio" name="payment_method" value="pickup"><span><?= icon('store') ?><b><?= e(t('pay.pickup')) ?></b><small><?= e(t('pay.pickup_d')) ?></small></span></label>
      </div>
      <?php if ($bank !== ''): ?><p class="note" data-bank-note hidden><?= icon('bell') ?><?= e($bank) ?></p><?php endif; ?>
    </section>

    <label class="check terms"><input type="checkbox" name="accept_terms" value="1" required><span><?= e(t('checkout.accept')) ?> <a class="underline" href="<?= e(url('page/terms')) ?>" target="_blank"><?= e(t('page.terms.title')) ?></a></span></label>
  </div>

  <aside class="summary sticky">
    <h2><?= e(t('cart.summary')) ?></h2>
    <ul class="mini-lines">
      <?php foreach ($cart['lines'] as $l): ?>
        <li><img src="<?= e(upload_url($l['p']['image'])) ?>" alt="" width="52" height="52"><span><?= e(loc($l['p'], 'name')) ?><small>× <?= e(Lang::digits((string)$l['qty'])) ?></small></span><b><?= e(money($l['total'])) ?></b></li>
      <?php endforeach; ?>
    </ul>
    <dl>
      <div><dt><?= e(t('cart.subtotal')) ?></dt><dd><?= e(money($cart['subtotal'])) ?></dd></div>
      <?php if ($discount > 0): ?><div class="disc"><dt><?= e(t('cart.discount')) ?> (<?= e($coupon['code']) ?>)</dt><dd>−<?= e(money($discount)) ?></dd></div><?php endif; ?>
      <div><dt><?= e(t('cart.shipping')) ?></dt><dd data-ship-val><?= e(t('cart.shipping_calc')) ?></dd></div>
      <div class="muted-row" data-eta-row hidden><dt><?= e(t('checkout.eta')) ?></dt><dd data-eta-val></dd></div>
      <div class="grand"><dt><?= e(t('cart.total')) ?></dt><dd data-total-val><?= e(money($base)) ?></dd></div>
    </dl>
    <button class="btn btn-dark btn-lg block" type="submit"><?= icon('lock') ?><?= e(t('checkout.place')) ?></button>
    <p class="fine"><?= icon('shield') ?><?= e(t('checkout.cod_note')) ?></p>
    <script type="application/json" id="ship-data"><?= json_encode(['zones' => $ship, 'base' => money($base), 'free' => t('checkout.free')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </aside>
</form>
