<?php use App\Services\Currency; $p = $p ?? []; $v = fn($k, $d = '') => e($p[$k] ?? $d); ?>
<form method="post" action="<?= e(aurl('products/save')) ?>" enctype="multipart/form-data" class="split" data-usd-rate="<?= e(Currency::afnPer('USD')) ?>">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
  <div class="stack">
    <section class="card"><h2><?= e(t('admin.basic')) ?></h2><div class="form-grid">
      <div class="field"><label>نام (دری)</label><input name="name_fa" value="<?= $v('name_fa') ?>" required></div>
      <div class="field"><label>Name (English)</label><input name="name_en" dir="ltr" value="<?= $v('name_en') ?>"></div>
      <div class="field"><label>توضیح کوتاه (دری)</label><input name="short_fa" maxlength="300" value="<?= $v('short_fa') ?>"></div>
      <div class="field"><label>Short description (English)</label><input name="short_en" dir="ltr" maxlength="300" value="<?= $v('short_en') ?>"></div>
      <div class="field span2"><label>توضیحات کامل (دری)</label><textarea name="desc_fa" rows="5"><?= $v('desc_fa') ?></textarea></div>
      <div class="field span2"><label>Full description (English)</label><textarea name="desc_en" dir="ltr" rows="5"><?= $v('desc_en') ?></textarea></div></div></section>
    <section class="card"><h2><?= e(t('admin.images')) ?></h2>
      <?php if (!empty($images)): ?><div class="img-grid"><?php foreach ($images as $i => $im): ?>
        <figure><img src="<?= e(upload_url($im['path'])) ?>" alt="" width="120" height="120"><figcaption>
          <?php if ($i > 0): ?><button class="btn btn-soft sm" type="submit" formaction="<?= e(aurl('products/image/' . $im['id'] . '/primary')) ?>" formnovalidate><?= e(t('admin.make_primary')) ?></button><?php else: ?><span class="badge st-confirmed"><?= e(t('admin.primary')) ?></span><?php endif; ?>
          <button class="icon-btn danger" type="submit" formaction="<?= e(aurl('products/image/' . $im['id'] . '/delete')) ?>" formnovalidate data-confirm="<?= e(t('common.confirm_delete')) ?>" aria-label="<?= e(t('common.delete')) ?>"><?= icon('trash') ?></button></figcaption></figure>
      <?php endforeach; ?></div><?php endif; ?>
      <label class="dropzone" data-dropzone><?= icon('upload') ?><b><?= e(t('admin.upload_images')) ?></b><small>JPG · PNG · WEBP — max 6MB</small><input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple><div class="previews" data-previews></div></label></section>
  </div>
  <div class="stack">
    <section class="card"><h2><?= e(t('admin.pricing')) ?></h2><div class="form-grid one">
      <div class="field"><label><?= e(t('admin.price_usd')) ?> *</label><input name="price_usd" type="number" step="0.01" min="0" dir="ltr" required value="<?= $v('price_usd') ?>" data-price-input><small class="hint" data-afn-preview></small></div>
      <div class="field"><label><?= e(t('admin.compare_usd')) ?></label><input name="compare_usd" type="number" step="0.01" min="0" dir="ltr" value="<?= $v('compare_usd') ?>"></div>
      <div class="field"><label><?= e(t('admin.stock')) ?></label><input name="stock" type="number" min="0" dir="ltr" value="<?= $v('stock', '0') ?>"></div>
      <div class="field"><label><?= e(t('admin.low_alert')) ?></label><input name="low_stock_alert" type="number" min="0" dir="ltr" value="<?= $v('low_stock_alert', '3') ?>"></div></div></section>
    <section class="card"><h2><?= e(t('admin.organize')) ?></h2><div class="form-grid one">
      <div class="field"><label><?= e(t('admin.category')) ?></label><select name="category_id"><option value="">—</option><?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($p['category_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>SKU</label><input name="sku" dir="ltr" value="<?= $v('sku') ?>"></div>
      <div class="field"><label><?= e(t('admin.brand')) ?></label><input name="brand" value="<?= $v('brand') ?>"></div>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= ($p['is_active'] ?? 1) ? 'checked' : '' ?>><span><?= e(t('admin.active')) ?></span></label>
      <label class="check"><input type="checkbox" name="is_featured" value="1" <?= !empty($p['is_featured']) ? 'checked' : '' ?>><span><?= e(t('admin.featured')) ?></span></label></div></section>
    <div class="sticky-actions"><button class="btn btn-primary block" type="submit"><?= icon('check') ?><?= e(t('common.save')) ?></button>
      <a class="btn btn-soft block" href="<?= e(aurl('products')) ?>"><?= e(t('common.cancel')) ?></a></div>
  </div>
</form>
