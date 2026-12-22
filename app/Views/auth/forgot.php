<div class="container auth single">
  <form class="auth-card" method="post" action="<?= e(url('forgot-password')) ?>">
    <?= csrf_field() ?>
    <h1><?= e(t('auth.forgot')) ?></h1><p class="muted"><?= e(t('auth.forgot_sub')) ?></p>
    <div class="field"><label for="email"><?= e(t('auth.email')) ?></label><input id="email" name="email" type="email" dir="ltr" required autofocus></div>
    <button class="btn btn-dark btn-lg block" type="submit"><?= e(t('auth.send_link')) ?></button>
    <p class="switch"><a href="<?= e(url('login')) ?>"><?= e(t('auth.back_login')) ?></a></p>
    <p class="fine"><?= e(t('auth.no_email_help')) ?></p>
  </form>
</div>
