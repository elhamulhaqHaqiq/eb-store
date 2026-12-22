<?php
use App\Core\{Lang, View};
use App\Services\Currency;
$sorts = ['new' => 'sort.new', 'popular' => 'sort.popular', 'rating' => 'sort.rating', 'price_asc' => 'sort.price_asc', 'price_desc' => 'sort.price_desc'];
$hasFilters = $f['min'] !== '' || $f['max'] !== '' || $f['sale'] !== '' || $f['stock'] !== '';
$action = $cat ? url('category/' . $cat['slug']) : url('shop');
?>
<div class="container page-head">
  <nav class="crumbs" aria-label="breadcrumb"><a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a><span>/</span><a href="<?= e(url('shop')) ?>"><?= e(t('nav.shop')) ?></a><?php if ($cat): ?><span>/</span><b><?= e(loc($cat, 'name')) ?></b><?php endif; ?></nav>
  <h1><?= e($title) ?></h1>
  <p class="muted"><?= e(t('catalog.results', ['n' => Lang::digits((string)$res['total'])])) ?></p>
</div>

<div class="container catalog">
  <details class="filters" <?= $hasFilters ? 'open' : '' ?>>
    <summary class="btn btn-soft only-mobile"><?= icon('filter') ?><?= e(t('catalog.filters')) ?></summary>
    <form method="get" action="<?= e($action) ?>" class="filters-body">
      <?php if ($f['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($f['q']) ?>"><?php endif; ?>
      <div class="f-block"><h4><?= e(t('catalog.sort')) ?></h4>
        <select name="sort" data-autosubmit><?php foreach ($sorts as $k => $lbl): ?><option value="<?= $k ?>" <?= $f['sort'] === $k ? 'selected' : '' ?>><?= e(t($lbl)) ?></option><?php endforeach; ?></select></div>
      <div class="f-block"><h4><?= e(t('catalog.price')) ?> <small>(<?= e(Currency::current()) ?>)</small></h4>
        <div class="price-range"><input type="number" name="min" min="0" inputmode="numeric" placeholder="<?= e(t('catalog.min')) ?>" value="<?= e($f['min']) ?>"><span>—</span><input type="number" name="max" min="0" inputmode="numeric" placeholder="<?= e(t('catalog.max')) ?>" value="<?= e($f['max']) ?>"></div></div>
      <div class="f-block">
        <label class="check"><input type="checkbox" name="sale" value="1" <?= $f['sale'] ? 'checked' : '' ?> data-autosubmit><span><?= e(t('catalog.only_sale')) ?></span></label>
        <label class="check"><input type="checkbox" name="stock" value="1" <?= $f['stock'] ? 'checked' : '' ?> data-autosubmit><span><?= e(t('catalog.in_stock')) ?></span></label></div>
      <div class="f-actions"><button class="btn btn-dark" type="submit"><?= e(t('catalog.apply')) ?></button>
        <?php if ($hasFilters || $f['q'] !== ''): ?><a class="btn btn-soft" href="<?= e($action) ?>"><?= e(t('catalog.clear')) ?></a><?php endif; ?></div>
      <?php if (!$cat): ?>
      <div class="f-block"><h4><?= e(t('nav.categories')) ?></h4><div class="f-cats">
        <?php foreach ($categories as $c): ?><a href="<?= e(url('category/' . $c['slug'])) ?>"><?= icon($c['icon']) ?><?= e(loc($c, 'name')) ?></a><?php endforeach; ?></div></div>
      <?php endif; ?>
    </form>
  </details>

  <div class="results">
    <?php if ($res['items']): ?>
      <div class="grid-products"><?php foreach ($res['items'] as $p) { View::partial('partials/product-card', ['p' => $p]); } ?></div>
      <?= paginate_links($res['page'], $res['pages'], $baseQuery) ?>
    <?php else: ?>
      <div class="empty"><?= icon('search', 'ic xl') ?><h3><?= e(t('catalog.empty')) ?></h3><p><?= e(t('catalog.empty_d')) ?></p><a class="btn btn-dark" href="<?= e(url('shop')) ?>"><?= e(t('catalog.clear')) ?></a></div>
    <?php endif; ?>
  </div>
</div>
