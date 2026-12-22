<?php foreach ($items as $m): ?><article class="card review-item <?= $m['read_at'] ? '' : 'unread' ?>"><header><b><?= e($m['name']) ?></b><a href="<?= e(strpos($m['contact'], '@') !== false ? 'mailto:' . $m['contact'] : 'tel:' . $m['contact']) ?>" dir="ltr"><?= e($m['contact']) ?></a><small><?= e(fdate($m['created_at'], true)) ?></small></header>
  <p><?= nl2br(e($m['message'])) ?></p>
  <footer><?php if (!$m['read_at']): ?><form method="post" action="<?= e(aurl('messages/' . $m['id'] . '/read')) ?>"><?= csrf_field() ?><button class="btn btn-soft sm"><?= icon('check') ?><?= e(t('admin.mark_read')) ?></button></form><?php endif; ?>
    <form method="post" action="<?= e(aurl('messages/' . $m['id'] . '/delete')) ?>" data-confirm="<?= e(t('common.confirm_delete')) ?>"><?= csrf_field() ?><button class="btn btn-soft sm danger"><?= icon('trash') ?></button></form></footer></article>
<?php endforeach; if (!$items): ?><p class="muted center"><?= e(t('admin.empty')) ?></p><?php endif; ?>
