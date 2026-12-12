<?php
$err = fn(string $k) => $errors[$k] ?? null;
?>
<section class="slab slab-pink">
  <div class="page-head">
    <p class="hand-note mb-0">can't find it yet?</p>
    <h1 data-split>Wish wall</h1>
    <p class="lead-copy mb-0" style="max-width:46ch">We'll tell you by email and in the bell when someone lists a matching book.</p>
  </div>
</section>

<section class="container-loop pb-5">
  <div class="row g-4">
    <div class="col-lg-5">
      <form class="form-card" action="<?= e(url('/wishes')) ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <h2 class="h3 mb-3">Post a wish</h2>
        <div class="field">
          <label for="w-title">Title</label>
          <input class="form-control<?= $err('title') ? ' is-invalid' : '' ?>" id="w-title" name="title" maxlength="200" value="<?= e($old['title'] ?? '') ?>" placeholder="e.g. Linear Algebra" <?= $err('title') ? 'aria-describedby="w-error"' : '' ?>>
        </div>
        <p class="fw-bold text-center my-2 hand" style="font-size:1.4rem">or</p>
        <div class="field">
          <label for="w-code">Course code</label>
          <input class="form-control<?= $err('course_code') ? ' is-invalid' : '' ?>" id="w-code" name="course_code" maxlength="20" value="<?= e($old['course_code'] ?? '') ?>" placeholder="e.g. MATH201" autocapitalize="characters">
          <?php if ($err('course_code')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('course_code')) ?></p><?php endif; ?>
        </div>
        <?php if ($err('title')): ?><p class="field-error" id="w-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('title')) ?></p><?php endif; ?>
        <button class="btn-loop" type="submit"><span class="btn-label">Post wish</span><span class="btn-arrow"><i class="bi bi-stars" aria-hidden="true"></i></span></button>
      </form>
    </div>
    <div class="col-lg-7">
      <h2 class="h3 mb-3">My wishes</h2>
      <?php if (!$wishes): ?>
        <div class="empty-state"><p class="hand-note">wish list's empty</p><p class="fw-bold mb-0">You have no wishes. Post one for a course you're taking next term.</p></div>
      <?php else: ?>
        <div class="d-grid gap-2">
          <?php foreach ($wishes as $i => $w): ?>
            <div class="panel d-flex flex-wrap align-items-center justify-content-between gap-2" data-reveal style="transform:rotate(<?= [-0.6, 0.5, -0.3, 0.7][$i % 4] ?>deg)">
              <div>
                <?php if ($w->courseCode): ?><span class="tag tag-code me-1"><?= e($w->courseCode) ?></span><?php endif; ?>
                <b class="fs-5"><?= e($w->title ?: 'Any book for this course') ?></b>
                <div class="small fw-semibold text-soft">Posted <?= e(fmt_date($w->createdAt, false)) ?></div>
              </div>
              <form action="<?= e(url('/wishes/' . $w->id . '/delete')) ?>" method="post" data-confirm="Delete this wish? You won't hear about new matches any more." data-confirm-label="Delete wish">
                <?= csrf_field() ?><button class="btn-plain is-small is-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i>Delete</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
