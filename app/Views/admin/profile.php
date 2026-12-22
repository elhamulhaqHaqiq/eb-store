<section class="card narrow-card"><h2><?= e(t('admin.my_account')) ?></h2>
  <dl class="kv"><div><dt><?= e(t('admin.username')) ?></dt><dd dir="ltr"><?= e($admin['username']) ?></dd></div><div><dt><?= e(t('auth.email')) ?></dt><dd dir="ltr"><?= e($admin['email']) ?></dd></div><div><dt><?= e(t('admin.role')) ?></dt><dd><?= e(t('role.' . $admin['role'])) ?></dd></div></dl>
  <form method="post" action="<?= e(aurl('profile')) ?>" class="form-grid one"><?= csrf_field() ?>
    <div class="field"><label><?= e(t('admin.name')) ?></label><input name="name" value="<?= e($admin['name']) ?>" required></div>
    <div class="field"><label><?= e(t('account.current_pw')) ?> *</label><input name="current_password" type="password" dir="ltr" required autocomplete="current-password"></div>
    <div class="field"><label><?= e(t('auth.new_password')) ?> <small>(<?= e(t('admin.leave_blank')) ?>)</small></label><input name="password" type="password" dir="ltr" minlength="8" autocomplete="new-password"></div>
    <div class="field"><label><?= e(t('auth.password_confirm')) ?></label><input name="password_confirm" type="password" dir="ltr" autocomplete="new-password"></div>
    <button class="btn btn-primary"><?= e(t('common.save')) ?></button></form></section>
