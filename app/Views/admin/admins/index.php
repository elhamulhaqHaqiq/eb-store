<?php use App\Core\AdminAuth; ?>
<div class="toolbar"><p class="muted"><?= e(t('admin.admins_hint')) ?></p><a class="btn btn-primary" href="<?= e(aurl('admins/new')) ?>"><?= icon('plus') ?><?= e(t('admin.new_admin')) ?></a></div>
<section class="card flush"><div class="table-wrap"><table class="table"><thead><tr><th><?= e(t('admin.admin')) ?></th><th><?= e(t('admin.role')) ?></th><th><?= e(t('admin.permissions')) ?></th><th><?= e(t('order.status')) ?></th><th>Last login</th><th></th></tr></thead><tbody>
<?php foreach ($items as $a): $perms = $a['role'] === 'super_admin' ? AdminAuth::PERMISSIONS : (json_decode((string)$a['permissions'], true) ?: []); $self = (int)$a['id'] === (int)$admin['id']; $locked = $a['role'] === 'super_admin' && !AdminAuth::isSuper(); ?>
<tr><td data-label="<?= e(t('admin.admin')) ?>"><b><?= e($a['name']) ?></b><?= $self ? ' <span class="badge st-confirmed">' . e(t('admin.you')) . '</span>' : '' ?><small dir="ltr">@<?= e($a['username']) ?> · <?= e($a['email']) ?></small></td>
  <td data-label="<?= e(t('admin.role')) ?>"><?= e(t('role.' . $a['role'])) ?></td>
  <td data-label="<?= e(t('admin.permissions')) ?>"><div class="chips"><?php foreach ($perms as $p): ?><span><?= e(t('perm.' . $p)) ?></span><?php endforeach; ?></div></td>
  <td data-label="<?= e(t('order.status')) ?>"><?= $a['status'] === 'active' ? '<span class="badge st-delivered">' . e(t('admin.active')) . '</span>' : '<span class="badge st-cancelled">' . e(t('admin.inactive')) . '</span>' ?></td>
  <td data-label="Last login"><?= e(fdate($a['last_login_at'], true)) ?></td>
  <td class="acts"><?php if (!$locked): ?><a class="icon-btn" href="<?= e(aurl('admins/' . $a['id'] . '/edit')) ?>" aria-label="<?= e(t('common.edit')) ?>"><?= icon('edit') ?></a>
    <?php if (!$self): ?><form method="post" action="<?= e(aurl('admins/' . $a['id'] . '/toggle')) ?>" data-confirm="<?= e(t('common.confirm')) ?>"><?= csrf_field() ?><button class="btn btn-soft sm"><?= e($a['status'] === 'active' ? t('admin.disable') : t('admin.enable')) ?></button></form>
    <?php if ($a['role'] !== 'super_admin'): ?><form method="post" action="<?= e(aurl('admins/' . $a['id'] . '/delete')) ?>" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="icon-btn danger" aria-label="<?= e(t('common.delete')) ?>"><?= icon('trash') ?></button></form><?php endif; endif; endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div></section>
