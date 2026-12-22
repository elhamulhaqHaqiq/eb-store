<?php use App\Core\Lang; ?>
<div class="container auth">
  <?php App\Core\View::partial('auth/_side', ['heading' => t('auth.register_h'), 'sub' => t('auth.register_sub')]); ?>
  <form class="auth-card" method="post" action="<?= e(url('register')) ?>" data-register novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e(\App\Core\Request::str('next')) ?>">
    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <h1><?= e(t('auth.register')) ?></h1>
    <div class="form-grid">
      <div class="field"><label for="first_name"><?= e(t('auth.first_name')) ?> <i class="req">*</i></label><input id="first_name" name="first_name" required autocomplete="given-name" maxlength="80" value="<?= old('first_name') ?>"></div>
      <div class="field"><label for="last_name"><?= e(t('auth.last_name')) ?> <i class="req">*</i></label><input id="last_name" name="last_name" required autocomplete="family-name" maxlength="80" value="<?= old('last_name') ?>"></div>
      <div class="field"><label for="phone"><?= e(t('auth.phone')) ?> <i class="req">*</i></label>
        <div class="phone-in" dir="ltr"><span>+93</span><input id="phone" name="phone" type="tel" inputmode="tel" required autocomplete="tel-national" placeholder="7X XXX XXXX" value="<?= old('phone') ?>"></div>
        <small class="hint"><?= e(t('auth.phone_hint')) ?></small></div>
      <div class="field"><label for="email"><?= e(t('auth.email')) ?> <small>(<?= e(t('common.optional')) ?>)</small></label><input id="email" name="email" type="email" dir="ltr" autocomplete="email" value="<?= old('email') ?>">
        <small class="hint"><?= e(t('auth.email_hint')) ?></small></div>
      <div class="field span2"><label for="province"><?= e(t('checkout.province')) ?> <small>(<?= e(t('common.optional')) ?>)</small></label>
        <select id="province" name="province"><option value=""><?= e(t('common.select')) ?></option>
          <?php foreach (afghan_provinces() as $k => $_): ?><option value="<?= e($k) ?>" <?= App\Core\Session::old('province') === $k ? 'selected' : '' ?>><?= e(province_name($k)) ?></option><?php endforeach; ?></select></div>
      <div class="field span2"><label for="password"><?= e(t('auth.password')) ?> <i class="req">*</i></label>
        <div class="pw"><input id="password" name="password" type="password" dir="ltr" required minlength="8" autocomplete="new-password" data-pw><button type="button" class="pw-toggle" data-pw-toggle aria-label="<?= e(t('auth.show_pw')) ?>"><?= icon('eye') ?></button></div>
        <div class="meter" data-meter><i></i><i></i><i></i><i></i></div><small class="hint" data-meter-label><?= e(t('auth.pw_hint')) ?></small>
        <ul class="rules"><li data-rule="len"><?= icon('check') ?><?= e(t('val.pw_len')) ?></li><li data-rule="mix"><?= icon('check') ?><?= e(t('val.pw_mix')) ?></li></ul></div>
      <div class="field span2"><label for="password_confirm"><?= e(t('auth.password_confirm')) ?> <i class="req">*</i></label>
        <input id="password_confirm" name="password_confirm" type="password" dir="ltr" required autocomplete="new-password" data-pw2><small class="hint err" data-match hidden><?= e(t('val.pw_match')) ?></small></div>
    </div>
    <label class="check"><input type="checkbox" name="marketing" value="1" <?= old('marketing') ? 'checked' : '' ?>><span><?= e(t('auth.marketing')) ?></span></label>
    <label class="check"><input type="checkbox" name="accept_terms" value="1" required><span><?= e(t('auth.accept')) ?> <a class="underline" href="<?= e(url('page/terms')) ?>" target="_blank"><?= e(t('page.terms.title')) ?></a> <?= e(t('common.and')) ?> <a class="underline" href="<?= e(url('page/privacy')) ?>" target="_blank"><?= e(t('page.privacy.title')) ?></a></span></label>
    <button class="btn btn-dark btn-lg block" type="submit"><?= e(t('auth.create_account')) ?></button>
    <p class="switch"><?= e(t('auth.have_account')) ?> <a href="<?= e(url('login')) ?>"><?= e(t('auth.login')) ?></a></p>
  </form>
</div>
