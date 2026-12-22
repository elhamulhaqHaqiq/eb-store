<?php
use App\Core\Lang;
use App\Core\View;
$hero = $featured[0] ?? ($latest[0] ?? null);
$cards = array_slice($featured, 0, 8) ?: $latest;
?>
<section class="container hero">
  <div class="hero-card">
    <div class="hero-copy">
      <span class="eyebrow"><?= icon('sparkles') ?><?= e(t('home.eyebrow')) ?></span>
      <h1><?= e(t('home.hero_title')) ?></h1>
      <p><?= e(t('home.hero_sub')) ?></p>
      <div class="hero-cta">
        <a class="btn btn-lime btn-lg" href="<?= e(url('shop')) ?>"><?= e(t('home.shop_now')) ?> <?= icon(Lang::isFa() ? 'arrow-left' : 'arrow-right') ?></a>
        <a class="btn btn-ghost-light btn-lg" href="<?= e(url('shop?sale=1')) ?>"><?= icon('percent') ?><?= e(t('nav.deals')) ?></a>
      </div>
      <ul class="hero-points">
        <li><?= icon('check') ?><?= e(t('home.pt1')) ?></li>
        <li><?= icon('check') ?><?= e(t('home.pt2')) ?></li>
        <li><?= icon('check') ?><?= e(t('home.pt3')) ?></li>
      </ul>
    </div>
    <?php if ($hero): ?>
    <a class="hero-visual" href="<?= e(url('product/' . $hero['slug'])) ?>" aria-label="<?= e(loc($hero, 'name')) ?>">
      <img src="<?= e(upload_url($hero['image'])) ?>" alt="<?= e(loc($hero, 'name')) ?>" width="520" height="520" fetchpriority="high">
      <span class="hero-chip"><small><?= e(t('home.pick')) ?></small><b><?= e(loc($hero, 'name')) ?></b><em><?= e(money((float)$hero['price_usd'])) ?></em></span>
    </a>
    <?php endif; ?>
  </div>
</section>

<section class="container section">
  <div class="section-head"><h2><?= e(t('home.categories')) ?></h2></div>
  <div class="cat-grid">
    <?php foreach ($categories as $c): ?>
      <a class="cat-tile" href="<?= e(url('category/' . $c['slug'])) ?>">
        <span class="cat-ic"><?= icon($c['icon']) ?></span>
        <b><?= e(loc($c, 'name')) ?></b>
        <small><?= e(t('home.n_products', ['n' => Lang::digits((string)$c['product_count'])])) ?></small>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="container section">
  <div class="section-head"><h2><?= e(t('home.featured')) ?></h2><a class="more" href="<?= e(url('shop')) ?>"><?= e(t('common.view_all')) ?> <?= icon(Lang::isFa() ? 'arrow-left' : 'arrow-right') ?></a></div>
  <div class="grid-products"><?php foreach ($cards as $p) { View::partial('partials/product-card', ['p' => $p]); } ?></div>
</section>

<section class="container section">
  <?php View::partial('partials/rates-card', ['full' => false]); ?>
</section>

<?php if ($deals): ?>
<section class="container section">
  <div class="deal-band">
    <div class="deal-copy"><span class="eyebrow dark"><?= icon('percent') ?><?= e(t('nav.deals')) ?></span><h2><?= e(t('home.deals_title')) ?></h2><p><?= e(t('home.deals_sub')) ?></p>
      <a class="btn btn-dark" href="<?= e(url('shop?sale=1')) ?>"><?= e(t('common.view_all')) ?></a></div>
    <div class="grid-products deal-grid"><?php foreach ($deals as $p) { View::partial('partials/product-card', ['p' => $p]); } ?></div>
  </div>
</section>
<?php endif; ?>

<section class="container section">
  <div class="section-head"><h2><?= e(t('home.latest')) ?></h2><a class="more" href="<?= e(url('shop')) ?>"><?= e(t('common.view_all')) ?> <?= icon(Lang::isFa() ? 'arrow-left' : 'arrow-right') ?></a></div>
  <div class="grid-products"><?php foreach ($latest as $p) { View::partial('partials/product-card', ['p' => $p]); } ?></div>
</section>
