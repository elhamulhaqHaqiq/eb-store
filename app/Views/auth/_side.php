<aside class="auth-side">
  <a class="logo" href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="44" height="44"><span><?= e(store_name()) ?></span></a>
  <h2><?= e($heading) ?></h2>
  <p><?= e($sub) ?></p>
  <ul>
    <li><?= icon('truck') ?><?= e(t('auth.perk1')) ?></li>
    <li><?= icon('package') ?><?= e(t('auth.perk2')) ?></li>
    <li><?= icon('heart') ?><?= e(t('auth.perk3')) ?></li>
    <li><?= icon('shield') ?><?= e(t('auth.perk4')) ?></li>
  </ul>
</aside>
