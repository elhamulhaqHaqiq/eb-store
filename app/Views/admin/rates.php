<?php use App\Services\Currency; $g = fn($k, $d = '') => e($s[$k] ?? $d); $srcName = fn($c) => e(t('rates.src_' . $c)); ?>
<div class="toolbar"><p class="muted"><?= e(t('rates.admin_hint')) ?></p>
  <form method="post" action="<?= e(aurl('rates/refresh')) ?>"><?= csrf_field() ?><button class="btn btn-primary" type="submit"><?= icon('refresh') ?><?= e(t('rates.refresh_now')) ?></button></form></div>
<?php if (!empty($s['rates_last_error'])): ?><div class="flash flash-error"><?= icon('bell') ?><span><?= e($s['rates_last_error']) ?></span></div><?php endif; ?>
<form method="post" action="<?= e(aurl('rates')) ?>" class="stack"><?= csrf_field() ?>
  <section class="card"><h2><?= e(t('rates.sources')) ?></h2><div class="form-grid">
    <div class="field"><label><?= e(t('rates.order')) ?></label><select name="rates_sources">
      <?php foreach (['aib,dab' => 'AIB → DAB', 'dab,aib' => 'DAB → AIB', 'aib' => 'AIB', 'dab' => 'DAB', 'none' => t('rates.manual_only')] as $k => $lbl): ?><option value="<?= e($k) ?>" <?= ($s['rates_sources'] ?? 'aib,dab') === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label><?= e(t('rates.interval')) ?></label><input type="number" min="5" name="rates_interval_min" dir="ltr" value="<?= $g('rates_interval_min', '60') ?>"></div>
    <div class="field span2"><label><?= e(t('rates.aib_url')) ?></label><input name="rates_aib_url" type="url" dir="ltr" value="<?= $g('rates_aib_url') ?>"><small class="hint"><?= e(t('rates.url_hint')) ?></small></div>
    <div class="field span2"><label><?= e(t('rates.dab_url')) ?></label><input name="rates_dab_url" type="url" dir="ltr" value="<?= $g('rates_dab_url') ?>"></div></div>
    <p class="muted">⏱ <?= e(t('rates.last_ok')) ?>: <?= !empty($s['rates_last_ok']) ? e(fdate($s['rates_last_ok'], true)) : '—' ?></p></section>
  <section class="card flush"><div class="card-pad"><h2><?= e(t('rates.table')) ?></h2><p class="muted"><?= e(t('rates.manual_hint')) ?></p></div>
    <div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('rates.currency')) ?></th><th><?= e(t('rates.buy')) ?></th><th><?= e(t('rates.sell')) ?> (AFN)</th><th><?= e(t('rates.source')) ?></th><th><?= e(t('rates.selectable')) ?></th><th><?= e(t('rates.in_ticker')) ?></th><th><?= e(t('rates.lock')) ?></th></tr></thead><tbody>
    <?php foreach ($rows as $r): if ($r['code'] === 'AFN') continue; $c = $r['code']; ?><tr>
      <td data-label="<?= e(t('rates.currency')) ?>"><b dir="ltr"><?= e($c) ?></b><small><?= e(App\Core\Lang::isFa() ? $r['name_fa'] : $r['name_en']) ?></small></td>
      <td data-label="<?= e(t('rates.buy')) ?>"><input name="rate[<?= e($c) ?>][buy]" type="number" step="any" min="0" dir="ltr" value="<?= e(rtrim(rtrim((string)$r['afn_buy'], '0'), '.')) ?>"></td>
      <td data-label="<?= e(t('rates.sell')) ?>"><input name="rate[<?= e($c) ?>][sell]" type="number" step="any" min="0" dir="ltr" value="<?= e(rtrim(rtrim((string)$r['afn_sell'], '0'), '.')) ?>"></td>
      <td data-label="<?= e(t('rates.source')) ?>"><span class="badge st-<?= $r['source'] === 'aib' || $r['source'] === 'dab' ? 'delivered' : 'pending' ?>"><?= $srcName($r['source']) ?></span><small><?= e(fdate($r['fetched_at'], true)) ?></small></td>
      <td data-label="<?= e(t('rates.selectable')) ?>"><input type="checkbox" name="rate[<?= e($c) ?>][enabled]" value="1" <?= $r['is_enabled'] ? 'checked' : '' ?>></td>
      <td data-label="<?= e(t('rates.in_ticker')) ?>"><input type="checkbox" name="rate[<?= e($c) ?>][ticker]" value="1" <?= $r['show_in_ticker'] ? 'checked' : '' ?>></td>
      <td data-label="<?= e(t('rates.lock')) ?>"><input type="checkbox" name="rate[<?= e($c) ?>][locked]" value="1" <?= $r['is_locked'] ? 'checked' : '' ?>></td></tr>
    <?php endforeach; ?></tbody></table></div></section>
  <div class="sticky-actions row"><button class="btn btn-primary" type="submit"><?= icon('check') ?><?= e(t('common.save')) ?></button></div>
</form>
