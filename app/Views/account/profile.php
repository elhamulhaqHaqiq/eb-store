<div class="container acc">
  <?php App\Core\View::partial('account/_nav', ['u' => $u, 'tab' => $tab]); ?>
  <section class="acc-main"><h1><?= e(t('account.profile')) ?></h1>
    <form class="panel form-grid" method="post" action="<?= e(url('account/profile')) ?>"><?= csrf_field() ?>
      <div class="field"><label><?= e(t('auth.first_name')) ?></label><input name="first_name" required value="<?= e($u['first_name']) ?>"></div>
      <div class="field"><label><?= e(t('auth.last_name')) ?></label><input name="last_name" required value="<?= e($u['last_name']) ?>"></div>
      <div class="field"><label><?= e(t('auth.phone')) ?></label><input name="phone" type="tel" dir="ltr" required value="<?= e($u['phone']) ?>"></div>
      <div class="field"><label><?= e(t('auth.email')) ?></label><input name="email" type="email" dir="ltr" value="<?= e($u['email']) ?>"></div>
      <div class="field span2"><label><?= e(t('checkout.province')) ?></label><select name="province"><option value=""><?= e(t('common.select')) ?></option><?php foreach (afghan_provinces() as $k => $_): ?><option value="<?= e($k) ?>" <?= $u['province'] === $k ? 'selected' : '' ?>><?= e(province_name($k)) ?></option><?php endforeach; ?></select></div>
      <label class="check span2"><input type="checkbox" name="marketing" value="1" <?= $u['marketing_opt_in'] ? 'checked' : '' ?>><span><?= e(t('auth.marketing')) ?></span></label>
      <div class="span2"><button class="btn btn-dark" type="submit"><?= e(t('common.save')) ?></button></div></form>
    <form class="panel form-grid" method="post" action="<?= e(url('account/password')) ?>"><?= csrf_field() ?>
      <h2 class="span2"><?= icon('lock') ?><?= e(t('account.change_pw')) ?></h2>
      <div class="field span2"><label><?= e(t('account.current_pw')) ?></label><input name="current_password" type="password" dir="ltr" required autocomplete="current-password"></div>
      <div class="field"><label><?= e(t('auth.new_password')) ?></label><input name="password" type="password" dir="ltr" required minlength="8" autocomplete="new-password"></div>
      <div class="field"><label><?= e(t('auth.password_confirm')) ?></label><input name="password_confirm" type="password" dir="ltr" required autocomplete="new-password"></div>
      <div class="span2"><button class="btn btn-dark" type="submit"><?= e(t('account.change_pw')) ?></button></div></form>
  </section>
</div>
