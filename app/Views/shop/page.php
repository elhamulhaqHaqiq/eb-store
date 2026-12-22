<div class="container narrow">
  <article class="panel prose-page">
    <h1><?= e(t("page.$slug.title")) ?></h1>
    <?php foreach (explode("\n", t("page.$slug.body")) as $para): if (trim($para) !== ''): ?><p><?= e($para) ?></p><?php endif; endforeach; ?>
  </article>
</div>
