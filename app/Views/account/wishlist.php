<div class="container acc">
  <?php App\Core\View::partial('account/_nav', ['u' => $u, 'tab' => $tab]); ?>
  <section class="acc-main"><h1><?= e(t('account.wishlist')) ?></h1>
    <?php if ($items): ?><div class="grid-products"><?php foreach ($items as $p) { App\Core\View::partial('partials/product-card', ['p' => $p]); } ?></div>
    <?php else: ?><div class="empty"><?= icon('heart', 'ic xl') ?><h3><?= e(t('wish.empty')) ?></h3><a class="btn btn-dark" href="<?= e(url('shop')) ?>"><?= e(t('home.shop_now')) ?></a></div><?php endif; ?>
  </section>
</div>
