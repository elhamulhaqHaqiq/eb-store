<?php $s = $s ?? []; $g = fn($k, $d = '') => e($s[$k] ?? $d); ?>
<form method="post" action="<?= e(aurl('settings')) ?>" class="stack"><?= csrf_field() ?>
  <section class="card"><h2><?= e(t('admin.store_info')) ?></h2><div class="form-grid">
    <div class="field"><label><?= e(t('admin.store_name')) ?></label><input name="store_name" value="<?= $g('store_name', 'EB Sales Center') ?>"></div>
    <div class="field"><label><?= e(t('admin.default_lang')) ?></label><select name="default_lang"><option value="fa" <?= ($s['default_lang'] ?? 'fa') === 'fa' ? 'selected' : '' ?>>دری</option><option value="en" <?= ($s['default_lang'] ?? '') === 'en' ? 'selected' : '' ?>>English</option></select></div>
    <div class="field"><label>شعار (دری)</label><input name="store_tagline_fa" value="<?= $g('store_tagline_fa') ?>"></div>
    <div class="field"><label>Tagline (English)</label><input name="store_tagline_en" dir="ltr" value="<?= $g('store_tagline_en') ?>"></div>
    <div class="field"><label><?= e(t('admin.default_currency')) ?></label><select name="default_currency"><?php foreach (App\Services\Currency::enabled() as $r): ?><option value="<?= e($r['code']) ?>" <?= ($s['default_currency'] ?? 'AFN') === $r['code'] ? 'selected' : '' ?>><?= e($r['code']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label><?= e(t('admin.max_qty')) ?></label><input type="number" min="1" name="max_qty_per_item" dir="ltr" value="<?= $g('max_qty_per_item', '10') ?>"></div></div></section>
  <section class="card"><h2><?= e(t('admin.contact_info')) ?></h2><div class="form-grid">
    <div class="field"><label><?= e(t('auth.phone')) ?></label><input name="contact_phone" dir="ltr" placeholder="+93 7X XXX XXXX" value="<?= $g('contact_phone') ?>"></div>
    <div class="field"><label>WhatsApp</label><input name="contact_whatsapp" dir="ltr" placeholder="+937XXXXXXXX" value="<?= $g('contact_whatsapp') ?>"></div>
    <div class="field"><label><?= e(t('auth.email')) ?></label><input name="contact_email" type="email" dir="ltr" value="<?= $g('contact_email') ?>"></div><div></div>
    <div class="field"><label>آدرس (دری)</label><input name="address_fa" value="<?= $g('address_fa') ?>"></div>
    <div class="field"><label>Address (English)</label><input name="address_en" dir="ltr" value="<?= $g('address_en') ?>"></div>
    <div class="field"><label>Facebook URL</label><input name="facebook_url" type="url" dir="ltr" value="<?= $g('facebook_url') ?>"></div>
    <div class="field"><label>Instagram URL</label><input name="instagram_url" type="url" dir="ltr" value="<?= $g('instagram_url') ?>"></div>
    <div class="field"><label>Telegram URL</label><input name="telegram_url" type="url" dir="ltr" value="<?= $g('telegram_url') ?>"></div></div></section>
  <section class="card"><h2><?= e(t('pay.bank')) ?></h2><div class="form-grid">
    <div class="field"><label>راهنما (دری)</label><textarea name="bank_instructions_fa" rows="3"><?= $g('bank_instructions_fa') ?></textarea></div>
    <div class="field"><label>Instructions (English)</label><textarea name="bank_instructions_en" dir="ltr" rows="3"><?= $g('bank_instructions_en') ?></textarea></div></div>
    <input type="hidden" name="free_shipping_usd" value="<?= $g('free_shipping_usd', '0') ?>"><input type="hidden" name="shipping_default_usd" value="<?= $g('shipping_default_usd', '4') ?>"></section>
  <div class="sticky-actions row"><button class="btn btn-primary" type="submit"><?= icon('check') ?><?= e(t('common.save')) ?></button></div>
</form>
