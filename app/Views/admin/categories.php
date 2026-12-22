<?php use App\Core\Lang; $e0 = $edit ?? []; ?>
<div class="split">
  <section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th></th><th><?= e(t('admin.category')) ?></th><th><?= e(t('admin.products')) ?></th><th></th></tr></thead><tbody>
    <?php foreach ($items as $c): ?><tr>
      <td class="thumb"><span class="cat-ic sm"><?= icon($c['icon']) ?></span></td>
      <td data-label="<?= e(t('admin.category')) ?>"><b><?= e(loc($c, 'name')) ?></b><?= $c['is_active'] ? '' : ' <span class="badge st-cancelled">' . e(t('admin.inactive')) . '</span>' ?></td>
      <td data-label="<?= e(t('admin.products')) ?>"><?= e(Lang::digits((string)$c['n'])) ?></td>
      <td class="acts"><a class="icon-btn" href="<?= e(aurl('categories?edit=' . $c['id'])) ?>"><?= icon('edit') ?></a>
        <form method="post" action="<?= e(aurl('categories/' . $c['id'] . '/delete')) ?>" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="icon-btn danger"><?= icon('trash') ?></button></form></td></tr>
    <?php endforeach; ?></tbody></table></div></section>
  <section class="card"><h2><?= e($e0 ? t('common.edit') : t('admin.new_category')) ?></h2>
    <form method="post" action="<?= e(aurl('categories/save')) ?>" class="form-grid one"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($e0['id'] ?? 0) ?>">
      <div class="field"><label>نام (دری)</label><input name="name_fa" required value="<?= e($e0['name_fa'] ?? '') ?>"></div>
      <div class="field"><label>Name (English)</label><input name="name_en" dir="ltr" value="<?= e($e0['name_en'] ?? '') ?>"></div>
      <div class="field"><label><?= e(t('admin.icon')) ?></label><div class="icon-pick"><?php foreach ($icons as $ic): ?><label><input type="radio" name="icon" value="<?= e($ic) ?>" <?= ($e0['icon'] ?? 'tag') === $ic ? 'checked' : '' ?>><span><?= icon($ic) ?></span></label><?php endforeach; ?></div></div>
      <div class="field"><label><?= e(t('admin.parent')) ?></label><select name="parent_id"><option value="">—</option><?php foreach ($items as $c): if ((int)$c['id'] === (int)($e0['id'] ?? 0)) continue; ?><option value="<?= (int)$c['id'] ?>" <?= (int)($e0['parent_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>><?= e(loc($c, 'name')) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label><?= e(t('admin.sort')) ?></label><input type="number" name="sort_order" dir="ltr" value="<?= (int)($e0['sort_order'] ?? 0) ?>"></div>
      <label class="check"><input type="checkbox" name="is_active" value="1" <?= ($e0['is_active'] ?? 1) ? 'checked' : '' ?>><span><?= e(t('admin.active')) ?></span></label>
      <button class="btn btn-primary" type="submit"><?= e(t('common.save')) ?></button><?php if ($e0): ?><a class="btn btn-soft" href="<?= e(aurl('categories')) ?>"><?= e(t('common.cancel')) ?></a><?php endif; ?></form></section>
</div>
