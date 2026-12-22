<?php
use App\Core\Lang;
use App\Services\Catalog;
$name = loc($p, 'name');
$disc = Catalog::discountPercent($p);
$out = (int)$p['stock'] < 1;
$wished = isset(Catalog::wishlistIds()[(int)$p['id']]);
?>
<article class="pcard<?= $out ? ' is-out' : '' ?>">
  <a class="pcard-media" href="<?= e(url('product/' . $p['slug'])) ?>" aria-label="<?= e($name) ?>">
    <img src="<?= e(upload_url($p['image'] ?? null)) ?>" alt="<?= e($name) ?>" loading="lazy" decoding="async" width="400" height="400">
    <?php if ($disc > 0): ?><span class="tag tag-sale">−<?= e(Lang::digits((string)$disc)) ?>%</span><?php endif; ?>
    <?php if ($out): ?><span class="tag tag-out"><?= e(t('product.out_of_stock')) ?></span><?php endif; ?>
  </a>
  <button type="button" class="wish<?= $wished ? ' on' : '' ?>" data-wish="<?= (int)$p['id'] ?>" aria-pressed="<?= $wished ? 'true' : 'false' ?>" aria-label="<?= e(t('wish.toggle')) ?>"><?= icon('heart') ?></button>
  <div class="pcard-body">
    <?php if (!empty($p['brand'])): ?><span class="brand"><?= e($p['brand']) ?></span><?php endif; ?>
    <h3><a href="<?= e(url('product/' . $p['slug'])) ?>"><?= e($name) ?></a></h3>
    <?php if ((int)$p['rating_count'] > 0): ?>
      <div class="rating"><?= rating_stars((float)$p['rating_avg']) ?><small>(<?= e(Lang::digits((string)$p['rating_count'])) ?>)</small></div>
    <?php endif; ?>
    <div class="pcard-foot">
      <div class="price">
        <b><?= e(money((float)$p['price_usd'])) ?></b>
        <?php if ($disc > 0): ?><s><?= e(money((float)$p['compare_usd'])) ?></s><?php endif; ?>
      </div>
      <?php if (!$out): ?>
        <button type="button" class="add-btn" data-add="<?= (int)$p['id'] ?>" aria-label="<?= e(t('product.add_to_cart')) ?>"><?= icon('plus') ?></button>
      <?php endif; ?>
    </div>
  </div>
</article>
