<form method="post" action="<?= e(aurl('shipping')) ?>" class="stack"><?= csrf_field() ?>
  <section class="card"><h2><?= e(t('admin.shipping_rules')) ?></h2><div class="form-grid">
    <div class="field"><label><?= e(t('admin.free_ship_from')) ?> (USD) <small>(0 = <?= e(t('admin.disabled')) ?>)</small></label><input type="number" step="0.01" min="0" name="free_shipping_usd" dir="ltr" value="<?= e($s['free_shipping_usd'] ?? '0') ?>"></div>
    <div class="field"><label><?= e(t('admin.default_fee')) ?> (USD)</label><input type="number" step="0.01" min="0" name="shipping_default_usd" dir="ltr" value="<?= e($s['shipping_default_usd'] ?? '4') ?>"></div></div></section>
  <section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('checkout.province')) ?></th><th><?= e(t('admin.fee')) ?> (USD)</th><th><?= e(t('admin.eta_days')) ?></th><th><?= e(t('admin.active')) ?></th></tr></thead><tbody>
  <?php foreach (afghan_provinces() as $k => $_): $z = $zones[$k] ?? ['fee_usd' => $s['shipping_default_usd'] ?? 4, 'eta_days' => 3, 'is_active' => 1]; ?><tr>
    <td data-label="<?= e(t('checkout.province')) ?>"><b><?= e(province_name($k)) ?></b></td>
    <td data-label="<?= e(t('admin.fee')) ?>"><input type="number" step="0.01" min="0" name="zone[<?= e($k) ?>][fee]" dir="ltr" value="<?= e($z['fee_usd']) ?>"></td>
    <td data-label="<?= e(t('admin.eta_days')) ?>"><input type="number" min="1" name="zone[<?= e($k) ?>][eta]" dir="ltr" value="<?= (int)$z['eta_days'] ?>"></td>
    <td data-label="<?= e(t('admin.active')) ?>"><input type="checkbox" name="zone[<?= e($k) ?>][active]" value="1" <?= $z['is_active'] ? 'checked' : '' ?>></td></tr><?php endforeach; ?></tbody></table></div></section>
  <div class="sticky-actions row"><button class="btn btn-primary" type="submit"><?= icon('check') ?><?= e(t('common.save')) ?></button></div>
</form>
