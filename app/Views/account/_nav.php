<?php $items = ['index' => ['account', 'user', 'account.overview'], 'orders' => ['account/orders', 'package', 'account.orders'], 'wishlist' => ['account/wishlist', 'heart', 'account.wishlist'], 'addresses' => ['account/addresses', 'pin', 'account.addresses'], 'profile' => ['account/profile', 'settings', 'account.profile']]; ?>
<aside class="acc-nav">
  <div class="acc-user"><span class="avatar"><?= e(mb_substr($u['first_name'], 0, 1)) ?></span><div><b><?= e($u['first_name'] . ' ' . $u['last_name']) ?></b><small dir="ltr"><?= e($u['phone']) ?></small></div></div>
  <nav><?php foreach ($items as $k => [$href, $ic, $lbl]): ?><a href="<?= e(url($href)) ?>" class="<?= $tab === $k ? 'on' : '' ?>"><?= icon($ic) ?><span><?= e(t($lbl)) ?></span></a><?php endforeach; ?>
    <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit" class="logout"><?= icon('logout') ?><span><?= e(t('auth.logout')) ?></span></button></form></nav>
</aside>
