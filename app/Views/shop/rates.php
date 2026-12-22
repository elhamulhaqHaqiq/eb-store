<?php use App\Core\{Settings, View}; ?>
<div class="container page-head"><h1><?= e(t('rates.title')) ?></h1><p class="muted"><?= e(t('rates.lead')) ?></p></div>
<div class="container narrow-lg"><?php View::partial('partials/rates-card', ['full' => true]); ?>
  <p class="fine center"><?= icon('shield') ?><?= e(t('rates.disclaimer')) ?></p></div>
