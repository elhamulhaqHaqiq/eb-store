<div class="container auth">
  <?php App\Core\View::partial('auth/_side', ['heading' => t('auth.login_h'), 'sub' => t('auth.login_sub')]); ?>
  <form class="auth-card" method="post" action="<?= e(url('login')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <h1><?= e(t('auth.login')) ?></h1>
    <div class="field"><label for="identifier"><?= e(t('auth.identifier')) ?></label>
      <input id="identifier" name="identifier" dir="ltr" required autocomplete="username" autofocus value="<?= old('identifier') ?>" placeholder="07X XXX XXXX / email@example.com"></div>
    <div class="field"><label for="password"><?= e(t('auth.password')) ?></label>
      <div class="pw"><input id="password" name="password" type="password" dir="ltr" required autocomplete="current-password"><button type="button" class="pw-toggle" data-pw-toggle aria-label="<?= e(t('auth.show_pw')) ?>"><?= icon('eye') ?></button></div></div>
    <div class="row-between"><span></span><a class="underline small" href="<?= e(url('forgot-password')) ?>"><?= e(t('auth.forgot')) ?></a></div>
    <button class="btn btn-dark btn-lg block" type="submit"><?= e(t('auth.login')) ?></button>
    <p class="switch"><?= e(t('auth.no_account')) ?> <a href="<?= e(url('register' . ($next !== '' ? '?next=' . rawurlencode($next) : ''))) ?>"><?= e(t('auth.register')) ?></a></p>
  </form>
</div>
