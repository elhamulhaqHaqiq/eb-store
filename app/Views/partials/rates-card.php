<?php
use App\Core\Lang;
use App\Services\Currency;
/** @var bool $full */
$full = $full ?? false;
$rows = array_values(array_filter(Currency::rates(), fn($r) => $r['code'] !== 'AFN' && ((int)$r['show_in_ticker'] || (int)$r['is_enabled'])));
$updated = Currency::lastUpdated();
$srcKey = Currency::sourceKey();
?>
<section class="rates-card" aria-labelledby="rates-h">
  <header class="rates-head">
    <div>
      <h2 id="rates-h"><?= icon('trend-up') ?> <?= e(t('rates.title')) ?></h2>
      <p class="muted"><?= e(t('rates.per_afn')) ?></p>
    </div>
    <div class="rates-src">
      <span class="src-dot src-<?= e($srcKey) ?>"></span>
      <span><?= e(t('rates.source')) ?>: <b><?= e(t('rates.src_' . $srcKey)) ?></b></span>
      <small><?= e(t('rates.updated')) ?>: <?= e(fdate($updated, true)) ?></small>
    </div>
  </header>
  <div class="rates-table" role="table">
    <div class="rt-row rt-head" role="row"><span><?= e(t('rates.currency')) ?></span><span><?= e(t('rates.buy')) ?></span><span><?= e(t('rates.sell')) ?></span><span></span></div>
    <?php foreach ($rows as $r): $tr = rate_trend($r); ?>
      <div class="rt-row" role="row">
        <span class="rt-cur"><b class="code"><?= e($r['code']) ?></b><small><?= e(Lang::isFa() ? $r['name_fa'] : $r['name_en']) ?></small></span>
        <span class="num"><?= e(rate_fmt((float)$r['afn_buy'])) ?></span>
        <span class="num strong"><?= e(rate_fmt((float)$r['afn_sell'])) ?></span>
        <span class="trend trend-<?= $tr ?>"><?= $tr === 'up' ? icon('trend-up') : ($tr === 'down' ? icon('trend-down') : '<i></i>') ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($full): ?>
  <div class="converter" data-converter>
    <h3><?= icon('refresh') ?> <?= e(t('rates.converter')) ?></h3>
    <div class="conv-row">
      <input type="number" inputmode="decimal" min="0" step="any" value="100" data-conv-amount aria-label="<?= e(t('rates.amount')) ?>">
      <select data-conv-from aria-label="from"><option value="AFN">AFN</option><?php foreach ($rows as $r): ?><option value="<?= e($r['code']) ?>" <?= $r['code'] === 'USD' ? 'selected' : '' ?>><?= e($r['code']) ?></option><?php endforeach; ?></select>
      <span class="conv-arrow"><?= icon(Lang::isFa() ? 'arrow-left' : 'arrow-right') ?></span>
      <select data-conv-to aria-label="to"><option value="AFN" selected>AFN</option><?php foreach ($rows as $r): ?><option value="<?= e($r['code']) ?>"><?= e($r['code']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="conv-out" data-conv-out aria-live="polite">—</div>
    <script type="application/json" data-conv-rates><?= json_encode(array_column(array_map(fn($r) => ['c' => $r['code'], 'v' => (float)$r['afn_sell']], Currency::rates()), 'v', 'c')) ?></script>
  </div>
  <?php else: ?>
  <a class="link-more" href="<?= e(url('rates')) ?>"><?= e(t('rates.open_converter')) ?> <?= icon(Lang::isFa() ? 'arrow-left' : 'arrow-right') ?></a>
  <?php endif; ?>
</section>
