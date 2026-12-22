<?php use App\Core\Settings; ?>
<div class="container page-head"><h1><?= e(t('nav.contact')) ?></h1><p class="muted"><?= e(t('contact.lead')) ?></p></div>
<div class="container contact-grid">
  <form class="panel" method="post" action="<?= e(url('contact')) ?>">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="field"><label for="c-name"><?= e(t('contact.name')) ?></label><input id="c-name" name="name" required maxlength="120" value="<?= old('name') ?>"></div>
    <div class="field"><label for="c-contact"><?= e(t('contact.contact')) ?></label><input id="c-contact" name="contact" required maxlength="190" value="<?= old('contact') ?>"></div>
    <div class="field"><label for="c-msg"><?= e(t('contact.message')) ?></label><textarea id="c-msg" name="message" rows="6" required minlength="10" maxlength="3000"><?= old('message') ?></textarea></div>
    <button class="btn btn-dark btn-lg" type="submit"><?= icon('send') ?><?= e(t('contact.send')) ?></button>
  </form>
  <aside class="panel info-list">
    <?php foreach ([['phone', 'contact_phone', 'tel:'], ['whatsapp', 'contact_whatsapp', 'https://wa.me/'], ['mail', 'contact_email', 'mailto:']] as [$ic, $key, $pre]):
      if ($v = Settings::get($key)): $href = $pre . ($ic === 'whatsapp' ? preg_replace('/\D+/', '', $v) : preg_replace('/\s+/', '', $v)); ?>
      <a href="<?= e($href) ?>" dir="ltr"><?= icon($ic) ?><?= e($v) ?></a>
    <?php endif; endforeach; ?>
    <?php if ($v = Settings::get('address_' . App\Core\Lang::code())): ?><p><?= icon('pin') ?><?= e($v) ?></p><?php endif; ?>
    <p class="muted"><?= icon('clock') ?><?= e(t('contact.hours')) ?></p>
  </aside>
</div>
