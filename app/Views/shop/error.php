<div class="container narrow">
  <div class="empty err-page"><b class="err-code"><?= (int)$code ?></b><h1><?= e($title) ?></h1><?php if (!empty($message)): ?><p><?= e($message) ?></p><?php endif; ?>
    <a class="btn btn-dark" href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></div>
</div>
