<section class="slab slab-pale-sky">
  <div class="page-head">
    <div class="page-head-row">
      <div>
        <p class="hand-note mb-0">what happened</p>
        <h1 data-split>Notifications</h1>
      </div>
      <?php if ($notifications): ?>
        <form action="<?= e(url('/notifications/read')) ?>" method="post"><?= csrf_field() ?><button class="btn-plain" type="submit"><i class="bi bi-check2-all" aria-hidden="true"></i>Mark all as read</button></form>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="container-loop pb-5" style="max-width:860px">
  <?php if (!$notifications): ?>
    <div class="empty-state"><p class="hand-note">all quiet</p><p class="fw-bold mb-0">No notifications</p></div>
  <?php else: ?>
    <div class="d-grid gap-2">
      <?php foreach ($notifications as $n): ?>
        <a class="panel d-flex gap-3 align-items-start text-decoration-none text-reset" href="<?= e(url($n->targetUrl())) ?>" style="<?= $n->isRead() ? '' : 'background:var(--lime-pale)' ?>" data-reveal>
          <i class="bi bi-<?= $n->isRead() ? 'bell' : 'bell-fill' ?> fs-4" aria-hidden="true"></i>
          <span class="flex-grow-1">
            <span class="d-block <?= $n->isRead() ? 'fw-semibold' : 'fw-bold' ?>"><?= e($n->message) ?><?= $n->isRead() ? '' : ' <span class="visually-hidden">(new)</span>' ?></span>
            <small class="text-soft fw-semibold"><?= e(time_ago($n->createdAt)) ?></small>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
