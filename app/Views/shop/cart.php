<?php
use App\Core\{Lang, View};
use App\Services\Currency;
$ship = null;
$total = $cart['subtotal'] - $discount;
$free = (float)App\Core\Settings::get('free_shipping_usd', 0);
?>
<div class="container page-head"><h1><?= e(t('cart.title')) ?></h1></div>
<?php if (!$cart['lines']): ?>
  <div class="container"><div class="empty"><?= icon('bag', 'ic xl') ?><h3><?= e(t('cart.empty')) ?></h3><p><?= e(t('cart.empty_d')) ?></p><a class="btn btn-dark" href="<?= e(url('shop')) ?>"><?= e(t('cart.continue')) ?></a></div></div>
<?php else: ?>
<div class="container cart-layout">
  <form method="post" action="<?= e(url('cart/update')) ?>" class="cart-lines" data-cart-form>
    <?= csrf_field() ?>
    <?php if ($free > 0): $left = max(0, $free - $total); ?>
      <div class="free-ship <?= $left <= 0 ? 'done' : '' ?>"><?= icon('truck') ?>
        <span><?= e($left <= 0 ? t('cart.free_ship_done') : t('cart.free_ship_left', ['x' => money($left)])) ?></span>
        <i style="--p:<?= (int)min(100, round($total / $free * 100)) ?>%"></i></div>
    <?php endif; ?>
    <?php foreach ($cart['lines'] as $l): $p = $l['p']; ?>
      <article class="cart-line">
        <a class="cl-img" href="<?= e(url('product/' . $p['slug'])) ?>"><img src="<?= e(upload_url($p['image'])) ?>" alt="" width="96" height="96" loading="lazy"></a>
        <div class="cl-info">
          <a href="<?= e(url('product/' . $p['slug'])) ?>"><?= e(loc($p, 'name')) ?></a>
          <small class="muted"><?= e(money($l['unit'])) ?> × <?= e(Lang::digits((string)$l['qty'])) ?></small>
          <div class="cl-row">
            <div class="qty" data-qty>
              <button type="button" data-q="-1" aria-label="−"><?= icon('minus') ?></button>
              <input type="number" name="qty[<?= (int)$p['id'] ?>]" value="<?= (int)$l['qty'] ?>" min="1" max="<?= min((int)$p['stock'], App\Services\Cart::maxPerLine()) ?>" inputmode="numeric" aria-label="<?= e(t('cart.qty')) ?>">
              <button type="button" data-q="1" aria-label="+"><?= icon('plus') ?></button>
            </div>
            <button type="submit" class="link-btn danger" formaction="<?= e(url('cart/remove/' . (int)$p['id'])) ?>"><?= icon('trash') ?><span><?= e(t('cart.remove')) ?></span></button>
          </div>
        </div>
        <b class="cl-total"><?= e(money($l['total'])) ?></b>
      </article>
    <?php endforeach; ?>
    <noscript><button class="btn btn-soft" type="submit"><?= e(t('cart.update')) ?></button></noscript>
  </form>

  <aside class="summary">
    <h2><?= e(t('cart.summary')) ?></h2>
    <dl>
      <div><dt><?= e(t('cart.subtotal')) ?></dt><dd><?= e(money($cart['subtotal'])) ?></dd></div>
      <?php if ($discount > 0): ?><div class="disc"><dt><?= e(t('cart.discount')) ?> (<?= e($coupon['code']) ?>)</dt><dd>−<?= e(money($discount)) ?></dd></div><?php endif; ?>
      <div><dt><?= e(t('cart.shipping')) ?></dt><dd class="muted"><?= e(t('cart.shipping_calc')) ?></dd></div>
      <div class="grand"><dt><?= e(t('cart.total')) ?></dt><dd><?= e(money($total)) ?></dd></div>
    </dl>
    <form method="post" action="<?= e(url('cart/coupon')) ?>" class="coupon">
      <?= csrf_field() ?>
      <?php if ($coupon): ?>
        <input type="hidden" name="remove" value="1"><button class="btn btn-soft block" type="submit"><?= icon('x') ?><?= e(t('cart.remove_coupon')) ?></button>
      <?php else: ?>
        <input name="code" placeholder="<?= e(t('cart.coupon')) ?>" autocomplete="off" dir="ltr"><button class="btn btn-soft" type="submit"><?= e(t('cart.apply')) ?></button>
      <?php endif; ?>
    </form>
    <a class="btn btn-dark btn-lg block" href="<?= e(url('checkout')) ?>"><?= icon('lock') ?><?= e(t('cart.checkout')) ?></a>
    <a class="btn btn-link block" href="<?= e(url('shop')) ?>"><?= e(t('cart.continue')) ?></a>
    <p class="fine"><?= icon('shield') ?><?= e(t('cart.secure')) ?></p>
  </aside>
</div>
<div class="mobile-checkout"><div><small><?= e(t('cart.total')) ?></small><b><?= e(money($total)) ?></b></div><a class="btn btn-dark" href="<?= e(url('checkout')) ?>"><?= e(t('cart.checkout')) ?></a></div>
<?php endif; ?>
