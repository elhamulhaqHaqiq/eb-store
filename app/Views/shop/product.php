<?php
use App\Core\{Auth, Lang, View};
use App\Services\{Catalog, Currency};
$name = loc($p, 'name');
$disc = Catalog::discountPercent($p);
$out = (int)$p['stock'] < 1;
$wished = isset(Catalog::wishlistIds()[(int)$p['id']]);
$imgs = $images ?: [['path' => null]];
$desc = loc($p, 'desc');
$maxQty = min((int)$p['stock'], App\Services\Cart::maxPerLine());
?>
<div class="container page-head slim">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a><span>/</span>
    <?php if ($p['cat_slug']): ?><a href="<?= e(url('category/' . $p['cat_slug'])) ?>"><?= e(loc(['name_fa' => $p['cat_name_fa'], 'name_en' => $p['cat_name_en']], 'name')) ?></a><span>/</span><?php endif; ?>
    <b><?= e($name) ?></b></nav>
</div>

<section class="container pdp">
  <div class="gallery" data-gallery>
    <div class="g-main"><img id="g-main" src="<?= e(upload_url($imgs[0]['path'])) ?>" alt="<?= e($name) ?>" width="720" height="720" fetchpriority="high">
      <?php if ($disc > 0): ?><span class="tag tag-sale">−<?= e(Lang::digits((string)$disc)) ?>%</span><?php endif; ?></div>
    <?php if (count($imgs) > 1): ?>
    <div class="g-thumbs"><?php foreach ($imgs as $i => $im): ?>
      <button type="button" class="<?= $i === 0 ? 'on' : '' ?>" data-src="<?= e(upload_url($im['path'])) ?>" aria-label="<?= e(t('product.image_n', ['n' => Lang::digits((string)($i + 1))])) ?>"><img src="<?= e(upload_url($im['path'])) ?>" alt="" loading="lazy" width="96" height="96"></button>
    <?php endforeach; ?></div>
    <?php endif; ?>
  </div>

  <div class="pdp-info">
    <?php if ($p['brand']): ?><span class="brand"><?= e($p['brand']) ?></span><?php endif; ?>
    <h1><?= e($name) ?></h1>
    <div class="pdp-meta">
      <?php if ((int)$p['rating_count']): ?><a href="#reviews" class="rating"><?= rating_stars((float)$p['rating_avg']) ?><span><?= e(Lang::digits(number_format((float)$p['rating_avg'], 1))) ?> (<?= e(Lang::digits((string)$p['rating_count'])) ?>)</span></a><?php endif; ?>
      <?php if ($p['sku']): ?><span class="sku">SKU: <?= e($p['sku']) ?></span><?php endif; ?>
    </div>
    <p class="lead"><?= e(loc($p, 'short')) ?></p>

    <div class="pdp-price">
      <b><?= e(money((float)$p['price_usd'])) ?></b>
      <?php if ($disc > 0): ?><s><?= e(money((float)$p['compare_usd'])) ?></s><span class="save"><?= e(t('product.you_save', ['x' => money((float)$p['compare_usd'] - (float)$p['price_usd'])])) ?></span><?php endif; ?>
      <?php if (Currency::current() !== 'USD'): ?><small class="usd" dir="ltr">≈ <?= e(Currency::format((float)$p['price_usd'], 'USD')) ?></small><?php endif; ?>
    </div>

    <div class="stock <?= $out ? 'out' : ((int)$p['stock'] <= 5 ? 'low' : 'in') ?>">
      <?= icon($out ? 'x' : 'check') ?>
      <?= e($out ? t('product.out_of_stock') : ((int)$p['stock'] <= 5 ? t('product.only_left', ['n' => Lang::digits((string)$p['stock'])]) : t('product.in_stock'))) ?>
    </div>

    <?php if (!$out): ?>
    <form method="post" action="<?= e(url('cart/add')) ?>" class="buy-box" data-add-form>
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
      <div class="qty" data-qty>
        <button type="button" data-q="-1" aria-label="−"><?= icon('minus') ?></button>
        <input type="number" name="qty" value="1" min="1" max="<?= $maxQty ?>" inputmode="numeric" aria-label="<?= e(t('cart.qty')) ?>">
        <button type="button" data-q="1" aria-label="+"><?= icon('plus') ?></button>
      </div>
      <button class="btn btn-dark btn-lg grow" type="submit"><?= icon('bag') ?><?= e(t('product.add_to_cart')) ?></button>
      <button class="btn btn-lime btn-lg" type="submit" name="buy_now" value="1"><?= e(t('product.buy_now')) ?></button>
    </form>
    <?php endif; ?>

    <div class="pdp-actions">
      <button type="button" class="link-btn<?= $wished ? ' on' : '' ?>" data-wish="<?= (int)$p['id'] ?>" aria-pressed="<?= $wished ? 'true' : 'false' ?>"><?= icon('heart') ?><span><?= e(t('wish.toggle')) ?></span></button>
      <button type="button" class="link-btn" data-share data-title="<?= e($name) ?>"><?= icon('share') ?><span><?= e(t('product.share')) ?></span></button>
    </div>

    <ul class="perks">
      <li><?= icon('truck') ?><span><?= e(t('trust.delivery_d')) ?></span></li>
      <li><?= icon('shield') ?><span><?= e(t('trust.genuine_d')) ?></span></li>
      <li><?= icon('return') ?><span><?= e(t('trust.returns_d')) ?></span></li>
    </ul>
  </div>
</section>

<section class="container pdp-tabs">
  <div class="panel">
    <h2><?= e(t('product.description')) ?></h2>
    <div class="prose"><?= nl2br(e($desc)) ?></div>
  </div>
  <div class="panel" id="reviews">
    <h2><?= e(t('product.reviews')) ?> <small>(<?= e(Lang::digits((string)$p['rating_count'])) ?>)</small></h2>
    <?php if ($reviews): foreach ($reviews as $r): ?>
      <article class="review"><header><b><?= e($r['author']) ?></b><?= rating_stars((float)$r['rating']) ?><time><?= e(fdate($r['created_at'])) ?></time></header>
        <?php if ($r['title']): ?><h4><?= e($r['title']) ?></h4><?php endif; ?><p><?= nl2br(e($r['body'])) ?></p></article>
    <?php endforeach; else: ?><p class="muted"><?= e(t('product.no_reviews')) ?></p><?php endif; ?>

    <?php if (Auth::check() && $canReview): ?>
    <form class="review-form" method="post" action="<?= e(url('product/' . $p['slug'] . '/review')) ?>">
      <?= csrf_field() ?>
      <h3><?= e(t('review.write')) ?></h3>
      <div class="star-input" role="radiogroup" aria-label="<?= e(t('review.rating')) ?>">
        <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="r<?= $i ?>" name="rating" value="<?= $i ?>" required><label for="r<?= $i ?>" title="<?= $i ?>"><?= icon('star') ?></label><?php endfor; ?>
      </div>
      <div class="field"><input name="title" maxlength="120" placeholder="<?= e(t('review.title')) ?>"></div>
      <div class="field"><textarea name="body" rows="4" required minlength="5" maxlength="1500" placeholder="<?= e(t('review.body')) ?>"></textarea></div>
      <button class="btn btn-dark" type="submit"><?= e(t('review.submit')) ?></button>
    </form>
    <?php elseif (!Auth::check()): ?>
      <p class="muted"><a class="underline" href="<?= e(url('login?next=' . rawurlencode('/product/' . $p['slug']))) ?>"><?= e(t('review.login')) ?></a></p>
    <?php endif; ?>
  </div>
</section>

<?php if ($related): ?>
<section class="container section">
  <div class="section-head"><h2><?= e(t('product.related')) ?></h2></div>
  <div class="grid-products"><?php foreach ($related as $rp) { View::partial('partials/product-card', ['p' => $rp]); } ?></div>
</section>
<?php endif; ?>

<?php if (!$out): ?>
<div class="sticky-buy" aria-hidden="false">
  <div><small><?= e($name) ?></small><b><?= e(money((float)$p['price_usd'])) ?></b></div>
  <button type="button" class="btn btn-dark" data-add="<?= (int)$p['id'] ?>"><?= icon('bag') ?><?= e(t('product.add_to_cart')) ?></button>
</div>
<?php endif; ?>
