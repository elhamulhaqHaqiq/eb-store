<div class="container acc">
  <?php App\Core\View::partial('account/_nav', ['u' => $u, 'tab' => $tab]); ?>
  <section class="acc-main"><h1><?= e(t('account.addresses')) ?></h1>
    <div class="addr-grid">
      <?php foreach ($addresses as $a): ?>
        <article class="addr-card<?= $a['is_default'] ? ' def' : '' ?>"><header><b><?= e($a['label']) ?></b><?php if ($a['is_default']): ?><span class="badge st-confirmed"><?= e(t('addr.default')) ?></span><?php endif; ?></header>
          <p><?= e($a['recipient_name']) ?> · <span dir="ltr"><?= e($a['phone']) ?></span><br><?= e(province_name($a['province'])) ?>، <?= e($a['city']) ?><br><?= e($a['address_line']) ?></p>
          <footer>
            <?php if (!$a['is_default']): ?><form method="post" action="<?= e(url('account/addresses/' . $a['id'] . '/default')) ?>"><?= csrf_field() ?><button class="link-btn" type="submit"><?= e(t('addr.make_default')) ?></button></form><?php endif; ?>
            <form method="post" action="<?= e(url('account/addresses/' . $a['id'] . '/delete')) ?>" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="link-btn danger" type="submit"><?= icon('trash') ?><?= e(t('common.delete')) ?></button></form></footer></article>
      <?php endforeach; ?>
    </div>
    <details class="panel add-addr" <?= $addresses ? '' : 'open' ?>><summary class="btn btn-soft"><?= icon('plus') ?><?= e(t('addr.add')) ?></summary>
      <form method="post" action="<?= e(url('account/addresses')) ?>" class="form-grid"><?= csrf_field() ?>
        <div class="field"><label><?= e(t('addr.label')) ?></label><input name="label" maxlength="60" placeholder="<?= e(t('addr.default_label')) ?>"></div>
        <div class="field"><label><?= e(t('checkout.recipient')) ?></label><input name="recipient_name" required value="<?= e($u['first_name'] . ' ' . $u['last_name']) ?>"></div>
        <div class="field"><label><?= e(t('auth.phone')) ?></label><input name="phone" type="tel" dir="ltr" required value="<?= e($u['phone']) ?>"></div>
        <div class="field"><label><?= e(t('checkout.province')) ?></label><select name="province" required><option value=""><?= e(t('common.select')) ?></option><?php foreach (afghan_provinces() as $k => $_): ?><option value="<?= e($k) ?>" <?= $u['province'] === $k ? 'selected' : '' ?>><?= e(province_name($k)) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label><?= e(t('checkout.city')) ?></label><input name="city" required></div>
        <div class="field span2"><label><?= e(t('checkout.address')) ?></label><textarea name="address_line" rows="2" required minlength="5"></textarea></div>
        <label class="check span2"><input type="checkbox" name="is_default" value="1"><span><?= e(t('addr.make_default')) ?></span></label>
        <div class="span2"><button class="btn btn-dark" type="submit"><?= e(t('common.save')) ?></button></div></form></details>
  </section>
</div>
