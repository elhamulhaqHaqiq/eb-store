<div class="container auth single">
  <form class="auth-card" method="post" action="<?= e(url('reset-password/' . $token)) ?>">
    <?= csrf_field() ?>
    <h1><?= e(t('auth.reset_title')) ?></h1>
    <div class="field"><label for="password"><?= e(t('auth.new_password')) ?></label>
      <div class="pw"><input id="password" name="password" type="password" dir="ltr" required minlength="8" autocomplete="new-password" data-pw><button type="button" class="pw-toggle" data-pw-toggle aria-label="<?= e(t('auth.show_pw')) ?>"><?= icon('eye') ?></button></div>
      <div class="meter" data-meter><i></i><i></i><i></i><i></i></div></div>
    <div class="field"><label for="password_confirm"><?= e(t('auth.password_confirm')) ?></label><input id="password_confirm" name="password_confirm" type="password" dir="ltr" required autocomplete="new-password"></div>
    <button class="btn btn-dark btn-lg block" type="submit"><?= e(t('auth.reset_btn')) ?></button>
  </form>
</div>
