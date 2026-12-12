<?php
/** @var \App\Models\Book $book */
$isStudent = $user && !$user->isAdmin();
$isAdmin = $user && $user->isAdmin();
$tint = tint_for($book->courseCode);
$slab = ['sky' => 'slab-pale-sky', 'lilac' => 'slab-pale-lilac', 'pink' => 'slab-pale-pink', 'lime' => 'slab-pale-lime', 'coral' => 'slab-pale-pink', 'sun' => 'slab-pale-lime'][$tint];
?>
<section class="slab <?= $slab ?>">
  <div class="book-hero">
    <div>
      <?php if ($photos): ?>
        <button type="button" class="gallery-main" data-bs-toggle="modal" data-bs-target="#lightbox" aria-label="Enlarge photo">
          <img src="<?= e(url($photos[0]->filePath)) ?>" alt="Photo 1 of <?= e($book->title) ?>" data-gallery-main width="600" height="800">
        </button>
        <?php if (count($photos) > 1): ?>
          <div class="gallery-thumbs" role="group" aria-label="Photos">
            <?php foreach ($photos as $i => $p): ?>
              <button type="button" data-gallery-thumb="<?= e(url($p->filePath)) ?>" aria-label="Show photo <?= $i + 1 ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>">
                <img src="<?= e(url($p->filePath)) ?>" alt="" width="72" height="96" loading="lazy">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <div>
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="tag tag-code"><?= e($book->courseCode) ?></span>
        <span class="tag tag-<?= e(strtolower($book->condition)) ?>"><?= e($book->condition) ?></span>
        <span class="tag <?= e(status_class($book->status)) ?>"><?= e($book->status) ?></span>
      </div>
      <h1 class="book-title" data-split><?= e($book->title) ?></h1>
      <p class="fs-5 fw-semibold mb-3">by <?= e($book->author) ?></p>
      <p class="book-price mb-1"><?= e(price($book->price)) ?></p>
      <p class="hand mb-0" style="font-size:1.3rem">cash at pickup</p>

      <dl class="fact-list">
        <div><dt>Edition</dt><dd><?= e($book->edition ?: 'Not given') ?></dd></div>
        <div><dt>Course code</dt><dd><?= e($book->courseCode) ?></dd></div>
        <div><dt>Condition</dt><dd><?= e($book->condition) ?></dd></div>
        <div><dt>Listed</dt><dd><?= e(fmt_date($book->createdAt, false)) ?></dd></div>
      </dl>

      <div class="seller-chip">
        <span class="avatar" aria-hidden="true"><?= e(initials($book->ownerName)) ?></span>
        <span><b><?= e($book->ownerName) ?></b><br><small class="fw-semibold"><?= e(rating_text($book->ownerRating !== null ? (float) $book->ownerRating : null, (int) $book->ownerRatingCount)) ?></small></span>
      </div>

      <div class="action-box">
        <?php if ($book->status === 'Sold'): ?>
          <p class="reason mb-0">This copy is sold. Check its passport below, or search for another.</p>
        <?php elseif ($book->status === 'Removed'): ?>
          <p class="reason mb-0">This listing was removed. Only admins can see it.</p>
        <?php elseif (!$user && $book->status === 'Listed'): ?>
          <a class="btn-loop" href="<?= e(url('/login?return=' . rawurlencode('/books/' . $book->id))) ?>"><span class="btn-label">Log in to hold this book</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a>
        <?php elseif ($isOwner && $book->status === 'Listed'): ?>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn-loop is-sky" href="<?= e(url('/books/' . $book->id . '/edit')) ?>"><span class="btn-label">Edit</span><span class="btn-arrow"><i class="bi bi-pencil" aria-hidden="true"></i></span></a>
            <form action="<?= e(url('/books/' . $book->id . '/delete')) ?>" method="post" data-confirm="Delete this listing? If nobody ever held it, it is gone for good." data-confirm-label="Delete listing">
              <?= csrf_field() ?><button class="btn-plain is-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i>Delete</button>
            </form>
          </div>
        <?php elseif ($isOwner && $book->status === 'On hold'): ?>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn-plain" type="button" disabled><i class="bi bi-pencil" aria-hidden="true"></i>Edit</button>
            <button class="btn-plain" type="button" disabled><i class="bi bi-trash3" aria-hidden="true"></i>Delete</button>
          </div>
          <p class="reason mb-0">You can't edit or delete while the book is on hold</p>
        <?php elseif ($isStudent && $book->status === 'On hold'): ?>
          <button class="btn-loop" type="button" disabled><span class="btn-label">Hold this book</span><span class="btn-arrow"><i class="bi bi-lock" aria-hidden="true"></i></span></button>
          <p class="reason mb-0">On hold until <?= e(fmt_date($book->holdExpiresAt)) ?></p>
        <?php elseif ($canHold): ?>
          <button class="btn-loop" type="button" data-bs-toggle="modal" data-bs-target="#hold-modal"><span class="btn-label">Hold this book</span><span class="btn-arrow"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></button>
          <p class="text-soft fw-semibold mb-0 small">Held for you for 48 hours. You have <?= 3 - $activeHolds ?> of 3 holds left.</p>
        <?php elseif (!$user && $book->status === 'On hold'): ?>
          <p class="reason mb-0">On hold until <?= e(fmt_date($book->holdExpiresAt)) ?></p>
        <?php endif; ?>

        <?php if ($isAdmin && in_array($book->status, ['Listed', 'Sold'], true)): ?>
          <form action="<?= e(url('/admin/books/' . $book->id . '/remove')) ?>" method="post" data-confirm="Remove this listing? It disappears from search and its page is hidden from students." data-confirm-label="Remove listing">
            <?= csrf_field() ?><button class="btn-plain is-danger" type="submit"><i class="bi bi-slash-circle" aria-hidden="true"></i>Remove listing</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="container-loop py-5" aria-labelledby="passport-title">
  <div class="row g-4 align-items-start">
    <div class="col-lg-5">
      <p class="hand-note mb-1">who had it before</p>
      <h2 id="passport-title" data-split>Book passport</h2>
      <p class="fw-semibold text-soft">Every sale of this copy, newest first, with a note from each seller for the next owner.</p>
      <a class="btn-plain" href="<?= e(url('/books/' . $book->id . '/passport')) ?>" data-no-curtain><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>Download passport (PDF)</a>
    </div>
    <div class="col-lg-7">
      <?php if (!$passport): ?>
        <div class="empty-state"><p class="hand-note">first owner</p><p class="fw-bold mb-0">No previous owners yet.</p></div>
      <?php else: ?>
        <ol class="passport">
          <?php foreach ($passport as $entry): ?>
            <li data-reveal>
              <div class="stamp">
                <b>Sold by <?= e($entry['seller_name']) ?></b> on <?= e(fmt_date($entry['sold_at'], false)) ?>
                <?php if ($entry['passport_note']): ?><q><?= e($entry['passport_note']) ?></q><?php else: ?><span class="d-block text-soft fw-semibold">No note</span><?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($photos): ?>
<div class="modal fade" id="lightbox" tabindex="-1" aria-label="Photo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content p-2">
      <button type="button" class="btn-close position-absolute top-0 end-0 m-3" style="z-index:2" data-bs-dismiss="modal" aria-label="Close"></button>
      <img class="lightbox-img" src="<?= e(url($photos[0]->filePath)) ?>" alt="<?= e($book->title) ?>, enlarged" data-lightbox-img>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if ($canHold): ?>
<!-- P9 Hold dialog: click 1 opens it, click 2 adjusts point/time if needed, click 3 confirms (NFR-4) -->
<div class="modal fade" id="hold-modal" tabindex="-1" aria-labelledby="hold-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="<?= e(url('/books/' . $book->id . '/hold')) ?>" method="post">
      <?= csrf_field() ?>
      <div class="modal-header">
        <h2 class="modal-title" id="hold-title">Hold <?= e($book->title) ?></h2>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php if (!$points): ?>
          <p class="reason">There are no pickup points yet. Please try again later.</p>
        <?php else: ?>
          <fieldset class="field">
            <legend class="field-label">Pickup point</legend>
            <div class="d-grid gap-2">
              <?php foreach ($points as $i => $p): ?>
                <label class="choice"><input type="radio" name="pickup_point_id" value="<?= (int) $p->id ?>"<?= $i === 0 ? ' checked' : '' ?> required><span><b><?= e($p->name) ?></b><?php if ($p->description): ?><small><?= e($p->description) ?></small><?php endif; ?></span></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <div class="field">
            <label for="pickup_time">Pickup time</label>
            <select class="form-select" id="pickup_time" name="pickup_time" required>
              <?php $first = true; foreach ($slots as $day => $times): ?>
                <optgroup label="<?= e($day) ?>">
                  <?php foreach ($times as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= $first ? ' selected' : '' ?>><?= e($day . ', ' . $label) ?></option>
                  <?php $first = false; endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <p class="hint">Any 30-minute slot in the next 48 hours.</p>
          </div>
          <p class="modal-note mb-0"><i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>The book is held for you for 48 hours. Pay cash when you meet the seller.</span></p>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button class="btn-loop" type="submit"<?= $points ? '' : ' disabled' ?>><span class="btn-label">Confirm hold</span><span class="btn-arrow"><i class="bi bi-check-lg" aria-hidden="true"></i></span></button>
        <button class="btn-plain" type="button" data-bs-dismiss="modal">Not now</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
