<?php use App\Core\Lang; $c0 = $edit ?? []; ?>
<div class="split">
  <section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('admin.code')) ?></th><th><?= e(t('admin.discount')) ?></th><th><?= e(t('admin.used')) ?></th><th><?= e(t('admin.expires')) ?></th><th></th></tr></thead><tbody>
    <?php foreach ($items as $c): ?><tr>
      <td data-label="<?= e(t('admin.code')) ?>" dir="ltr"><b><?= e($c['code']) ?></b> <?= $c['is_active'] ? '' : '<span class="badge st-cancelled">off</span>' ?></td>
      <td data-label="<?= e(t('admin.discount')) ?>"><?= $c['type'] === 'percent' ? e(Lang::digits(rtrim(rtrim($c['value'], '0'), '.'))) . '%' : e('$' . $c['value']) ?><?= (float)$c['min_order_usd'] > 0 ? '<small>≥ $' . e($c['min_order_usd']) . '</small>' : '' ?></td>
      <td data-label="<?= e(t('admin.used')) ?>"><?= e(Lang::digits((string)$c['used_count'])) ?><?= $c['max_uses'] !== null ? ' / ' . e(Lang::digits((string)$c['max_uses'])) : '' ?></td>
      <td data-label="<?= e(t('admin.expires')) ?>"><?= $c['expires_at'] ? e(fdate($c['expires_at'])) : '—' ?></td>
      <td class="acts"><a class="icon-btn" href="<?= e(aurl('coupons?edit=' . $c['id'])) ?>"><?= icon('edit') ?></a>
        <form method="post" action="<?= e(aurl('coupons/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="icon-btn danger"><?= icon('trash') ?></button></form></td></tr>
    <?php endforeach; if (!$items): ?><tr><td colspan="5" class="muted center"><?= e(t('admin.empty')) ?></td></tr><?php endif; ?></tbody></table></div></section>
  <section class="card"><h2><?= e($c0 ? t('common.edit') : t('admin.new_coupon')) ?></h2>
    <form method="post" action="<?= e(aurl('coupons/save')) ?>" class="form-grid one"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($c0['id'] ?? 0) ?>">
      <div class="field"><label><?= e(t('admin.code')) ?></label><input name="code" dir="ltr" required value="<?= e($c0['code'] ?? '') ?>"></div>
      <div class="field"><label><?= e(t('admin.type')) ?></label><select name="type"><option value="percent" <?= ($c0['type'] ?? '') === 'percent' ? 'selected' : '' ?>>%</option><option value="fixed" <?= ($c0['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>USD</option></select></div>
      <div class="field"><label><?= e(t('admin.value')) ?></label><input name="value" type="number" step="0.01" min="0" dir="ltr" required value="<?= e($c0['value'] ?? '') ?>"></div>
      <div class="field"><label><?= e(t('admin.min_order')) ?> (USD)</label><input name="min_order_usd" type="number" step="0.01" min="0" dir="ltr" value="<?= e($c0['min_order_usd'] ?? '0') ?>"></div>
      <div class="field"><label><?= e(t('admin.max_uses')) ?></label><input name="max_uses" type="number" min="1" dir="ltr" value="<?= e($c0['max_uses'] ?? '') ?>"></div>
      <div class="field"><label><?= e(t('admin.starts')) ?></label><input name="starts_at" type="date" dir="ltr" value="<?= e(substr((string)($c0['starts_at'] ?? ''), 0, 10)) ?>"></div>
      <div class="field"><label><?= e(t('admin.expires')) ?></label><input name="expires_at" type="date" dir="ltr" value="<?= e(substr((string)($c0['expires_at'] ?? ''), 0, 10)) ?>"></div>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= ($c0['is_active'] ?? 1) ? 'checked' : '' ?>><span><?= e(t('admin.active')) ?></span></label>
      <button class="btn btn-primary"><?= e(t('common.save')) ?></button></form></section>
</div>
