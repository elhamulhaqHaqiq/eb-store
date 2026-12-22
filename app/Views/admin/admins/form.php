<?php use App\Core\AdminAuth; $a = $a ?? []; $mine = $admin['perms']; $isSuper = AdminAuth::isSuper(); $cur = $a['perm_list'] ?? [];
$roleData = []; foreach (AdminAuth::ROLES as $r => $ps) { $roleData[$r] = $ps; } ?>
<form method="post" action="<?= e(aurl('admins/save')) ?>" class="split" autocomplete="off" data-roles='<?= e(json_encode($roleData)) ?>'>
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)($a['id'] ?? 0) ?>">
  <section class="card"><h2><?= e(t('admin.account_info')) ?></h2><div class="form-grid one">
    <div class="field"><label><?= e(t('auth.first_name')) ?> / <?= e(t('admin.name')) ?></label><input name="name" required value="<?= e($a['name'] ?? \App\Core\Session::old('name')) ?>"></div>
    <div class="field"><label><?= e(t('admin.username')) ?></label><input name="username" dir="ltr" required minlength="3" pattern="[A-Za-z0-9_.\-]+" value="<?= e($a['username'] ?? \App\Core\Session::old('username')) ?>"></div>
    <div class="field"><label><?= e(t('auth.email')) ?></label><input name="email" type="email" dir="ltr" required value="<?= e($a['email'] ?? \App\Core\Session::old('email')) ?>"></div>
    <div class="field"><label><?= e(t('auth.password')) ?><?= $a ? ' <small>(' . e(t('admin.leave_blank')) . ')</small>' : '' ?></label><input name="password" type="password" dir="ltr" autocomplete="new-password" <?= $a ? '' : 'required' ?> minlength="8"></div>
    <div class="field"><label><?= e(t('admin.role')) ?></label><select name="role" data-role-select>
      <?php foreach (AdminAuth::ROLES as $r => $_): if ($r === 'super_admin' && !$isSuper) continue; ?><option value="<?= $r ?>" <?= ($a['role'] ?? 'support') === $r ? 'selected' : '' ?>><?= e(t('role.' . $r)) ?></option><?php endforeach; ?></select><small class="hint"><?= e(t('admin.role_hint')) ?></small></div></div></section>
  <section class="card"><h2><?= e(t('admin.permissions')) ?></h2><p class="muted"><?= e(t('admin.perm_hint')) ?></p>
    <div class="perm-grid"><?php foreach (AdminAuth::PERMISSIONS as $p): $can = $isSuper || in_array($p, $mine, true); ?>
      <label class="check perm <?= $can ? '' : 'off' ?>"><input type="checkbox" name="perms[]" value="<?= $p ?>" <?= in_array($p, $cur, true) ? 'checked' : '' ?> <?= $can ? '' : 'disabled' ?>><span><b><?= e(t('perm.' . $p)) ?></b><small><?= e(t('perm.' . $p . '_d')) ?></small></span></label><?php endforeach; ?></div>
    <div class="sticky-actions row"><button class="btn btn-primary" type="submit"><?= icon('check') ?><?= e(t('common.save')) ?></button><a class="btn btn-soft" href="<?= e(aurl('admins')) ?>"><?= e(t('common.cancel')) ?></a></div></section>
</form>
