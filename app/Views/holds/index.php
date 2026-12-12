<?php
use App\Models\Hold;

$tabs = ['holds' => ['Active holds', '/my/holds', count($holds)], 'orders' => ['Orders', '/my/orders?tab=orders', count($orders)], 'sales' => ['Sales', '/my/orders?tab=sales', count($sales)]];
$stars = fn(int $n) => str_repeat('★', $n) . str_repeat('☆', 5 - $n);
?>
<section class="slab slab-sun">
  <div class="page-head">
    <p class="hand-note mb-0">everything in motion</p>
    <h1 data-split>My holds, orders and sales</h1>
  </div>
</section>

<section class="container-loop pb-5">
  <nav class="tabs-loop" aria-label="Sections">
    <?php foreach ($tabs as $key => [$label, $href, $n]): ?>
      <a class="pill<?= $tab === $key ? ' is-current' : '' ?>" href="<?= e(url($href)) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <span class="n"><?= $n ?></span></a>
    <?php endforeach; ?>
  </nav>

<?php if ($tab === 'holds'): ?>
  <?php if (!$holds): ?>
    <div class="empty-state">
      <p class="hand-note">nothing on hold</p>
      <p class="fw-bold fs-5">You have no active holds. Find a book for your course and hold it for 48 hours.</p>
      <a class="btn-loop" href="<?= e(url('/search')) ?>"><span class="btn-label">Browse books</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a>
    </div>
  <?php endif; ?>
  <?php foreach ($holds as $h): /** @var Hold $h */
    $buying = $h->buyerId === $user->id;
    $otherName = $buying ? $h->sellerName : $h->buyerName;
    $otherPhone = $buying ? $h->sellerPhone : $h->buyerPhone; ?>
    <article class="hold-card" data-reveal>
      <div class="cover-sm"><?php if ($h->photoPath): ?><img src="<?= e(url($h->photoPath)) ?>" alt="Photo of <?= e($h->bookTitle) ?>" loading="lazy"><?php endif; ?></div>
      <div>
        <div class="d-flex flex-wrap gap-2 align-items-center">
          <span class="role-flag"><?= $buying ? 'You are buying' : 'You are selling' ?></span>
          <span class="countdown" data-countdown="<?= e(date('c', strtotime($h->expiresAt))) ?>"><?= e(time_left($h->expiresAt)) ?></span>
        </div>
        <h3><a class="text-reset text-decoration-none" href="<?= e(url('/books/' . $h->bookId)) ?>"><?= e($h->bookTitle) ?></a></h3>
        <dl class="facts">
          <div><dt>Price</dt><dd><?= e(price($h->bookPrice)) ?></dd></div>
          <div><dt><?= $buying ? 'Seller' : 'Buyer' ?></dt><dd><?= e($otherName) ?></dd></div>
          <div><dt>Phone</dt><dd><a href="tel:<?= e($otherPhone) ?>"><?= e($otherPhone) ?></a></dd></div>
          <div><dt>Pickup point</dt><dd><?= e($h->pointName) ?></dd></div>
          <div><dt>Pickup time</dt><dd><?= e(fmt_date($h->pickupTime)) ?></dd></div>
          <div><dt>Hold ends</dt><dd><?= e(fmt_date($h->expiresAt)) ?></dd></div>
          <div><dt>Reschedules used</dt><dd><?= (int) $h->rescheduleCount ?> of 2</dd></div>
        </dl>
        <div class="actions">
          <?php if ($h->reschedulesLeft() > 0): ?>
            <button class="btn-plain is-small" type="button" data-bs-toggle="modal" data-bs-target="#reschedule-<?= (int) $h->id ?>"><i class="bi bi-calendar-event" aria-hidden="true"></i>Reschedule</button>
          <?php else: ?>
            <button class="btn-plain is-small" type="button" disabled title="You can reschedule only 2 times"><i class="bi bi-calendar-x" aria-hidden="true"></i>No reschedules left</button>
          <?php endif; ?>
          <?php if ($buying): ?>
            <form action="<?= e(url('/holds/' . $h->id . '/cancel')) ?>" method="post" data-confirm="Cancel your hold on “<?= e($h->bookTitle) ?>”? The book goes back on the shelf for everyone." data-confirm-label="Cancel hold">
              <?= csrf_field() ?><button class="btn-plain is-small is-danger" type="submit"><i class="bi bi-x-circle" aria-hidden="true"></i>Cancel hold</button>
            </form>
          <?php else: ?>
            <button class="btn-loop is-small" type="button" data-bs-toggle="modal" data-bs-target="#confirm-<?= (int) $h->id ?>"><span class="btn-label">Confirm sale</span><span class="btn-arrow"><i class="bi bi-check2-circle" aria-hidden="true"></i></span></button>
          <?php endif; ?>
        </div>
      </div>
    </article>

    <?php if ($h->reschedulesLeft() > 0): ?>
    <!-- P11 Reschedule -->
    <div class="modal fade" id="reschedule-<?= (int) $h->id ?>" tabindex="-1" aria-labelledby="rs-title-<?= (int) $h->id ?>" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="<?= e(url('/holds/' . $h->id . '/reschedule')) ?>" method="post">
          <?= csrf_field() ?>
          <div class="modal-header"><h2 class="modal-title" id="rs-title-<?= (int) $h->id ?>">Move the pickup</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
          <div class="modal-body">
            <p class="fw-semibold">Now: <?= e(fmt_date($h->pickupTime)) ?> at <?= e($h->pointName) ?></p>
            <div class="field">
              <label for="rs-time-<?= (int) $h->id ?>">New time</label>
              <select class="form-select" id="rs-time-<?= (int) $h->id ?>" name="pickup_time" required>
                <?php foreach (Hold::slots($h->expiresAt) as $day => $times): ?>
                  <optgroup label="<?= e($day) ?>">
                    <?php foreach ($times as $value => $label): ?>
                      <option value="<?= e($value) ?>"<?= $value === date('Y-m-d H:i:s', strtotime($h->pickupTime)) ? ' selected' : '' ?>><?= e($day . ', ' . $label) ?></option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
              <p class="hint">Before the hold ends (<?= e(fmt_date($h->expiresAt)) ?>).</p>
            </div>
            <div class="field mb-0">
              <label for="rs-point-<?= (int) $h->id ?>">Pickup point</label>
              <select class="form-select" id="rs-point-<?= (int) $h->id ?>" name="pickup_point_id">
                <?php foreach ($points as $p): ?>
                  <option value="<?= (int) $p->id ?>"<?= $p->id === $h->pickupPointId ? ' selected' : '' ?>><?= e($p->name) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-loop" type="submit"><span class="btn-label">Reschedule (<?= $h->reschedulesLeft() ?> of 2 left)</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></button>
            <button class="btn-plain" type="button" data-bs-dismiss="modal">Keep the time</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <?php if (!$buying): ?>
    <!-- P12 Confirm sale -->
    <div class="modal fade" id="confirm-<?= (int) $h->id ?>" tabindex="-1" aria-labelledby="cf-title-<?= (int) $h->id ?>" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="<?= e(url('/holds/' . $h->id . '/confirm')) ?>" method="post">
          <?= csrf_field() ?>
          <div class="modal-header"><h2 class="modal-title" id="cf-title-<?= (int) $h->id ?>">Confirm the sale</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
          <div class="modal-body">
            <p class="modal-note"><i class="bi bi-cash-coin" aria-hidden="true"></i><span>Confirm you met <?= e($h->buyerName) ?> and received <?= e(price($h->bookPrice)) ?><?= (float) $h->bookPrice > 0 ? ' in cash' : '' ?>.</span></p>
            <div class="field mb-0">
              <label for="note-<?= (int) $h->id ?>">Passport note <span class="fw-normal">(optional)</span></label>
              <textarea class="form-control" id="note-<?= (int) $h->id ?>" name="passport_note" maxlength="300" rows="3" placeholder="A tip for the next owner, e.g. 'Chapter 4 has notes'" data-counter></textarea>
              <p class="char-counter" aria-live="polite"><span data-count>0</span> / 300</p>
            </div>
          </div>
          <div class="modal-footer">
            <button class="btn-loop" type="submit"><span class="btn-label">Confirm sale</span><span class="btn-arrow"><i class="bi bi-check-lg" aria-hidden="true"></i></span></button>
            <button class="btn-plain" type="button" data-bs-dismiss="modal">Not yet</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
<?php else:
  $list = $tab === 'orders' ? $orders : $sales;
  $isOrders = $tab === 'orders'; ?>
  <?php if (!$list): ?>
    <div class="empty-state">
      <p class="hand-note"><?= $isOrders ? 'no books bought yet' : 'no books sold yet' ?></p>
      <p class="fw-bold fs-5"><?= $isOrders ? 'Books you buy show up here, with the receipt and a way to rate the seller.' : 'When a buyer picks up your book and you confirm the sale, it shows up here.' ?></p>
      <a class="btn-loop" href="<?= e(url($isOrders ? '/search' : '/books/new')) ?>"><span class="btn-label"><?= $isOrders ? 'Browse books' : 'Sell a book' ?></span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a>
    </div>
  <?php endif; ?>
  <?php foreach ($list as $h): /** @var Hold $h */ ?>
    <article class="hold-card<?= $highlight === (int) $h->saleId ? ' is-highlight' : '' ?>" data-reveal>
      <div class="cover-sm"><?php if ($h->photoPath): ?><img src="<?= e(url($h->photoPath)) ?>" alt="Photo of <?= e($h->bookTitle) ?>" loading="lazy"><?php endif; ?></div>
      <div>
        <span class="tag tag-code"><?= e($h->bookCourseCode) ?></span>
        <h3><a class="text-reset text-decoration-none" href="<?= e(url('/books/' . $h->bookId)) ?>"><?= e($h->bookTitle) ?></a></h3>
        <dl class="facts">
          <div><dt>Price</dt><dd><?= e(price($h->salePrice)) ?></dd></div>
          <div><dt><?= $isOrders ? 'Seller' : 'Buyer' ?></dt><dd><?= e($isOrders ? $h->sellerName : $h->buyerName) ?></dd></div>
          <div><dt>Date</dt><dd><?= e(fmt_date($h->soldAt)) ?></dd></div>
          <?php if ($isOrders): ?><div><dt>Pickup point</dt><dd><?= e($h->pointName) ?></dd></div><?php endif; ?>
        </dl>
        <div class="actions">
          <a class="btn-plain is-small" href="<?= e(url('/sales/' . $h->saleId . '/receipt')) ?>" data-no-curtain><i class="bi bi-receipt" aria-hidden="true"></i>Download receipt</a>
          <?php if ($h->myStars): ?>
            <span class="tag" style="font-size:.9rem" aria-label="You rated <?= (int) $h->myStars ?> out of 5">You rated <?= $stars((int) $h->myStars) ?></span>
          <?php else: ?>
            <button class="btn-loop is-small" type="button" data-bs-toggle="modal" data-bs-target="#rate-<?= (int) $h->saleId ?>"><span class="btn-label"><?= $isOrders ? 'Rate seller' : 'Rate buyer' ?></span><span class="btn-arrow"><i class="bi bi-star" aria-hidden="true"></i></span></button>
          <?php endif; ?>
          <?php if ($isOrders && $h->bookStatus === 'Sold' && $h->sellerId !== $user->id): ?>
            <a class="btn-plain is-small" href="<?= e(url('/books/new?relist=' . $h->bookId)) ?>"><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Relist this book</a>
          <?php endif; ?>
        </div>
      </div>
    </article>

    <?php if (!$h->myStars): ?>
    <!-- P13 Rate -->
    <div class="modal fade" id="rate-<?= (int) $h->saleId ?>" tabindex="-1" aria-labelledby="rt-title-<?= (int) $h->saleId ?>" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" action="<?= e(url('/sales/' . $h->saleId . '/rate')) ?>" method="post">
          <?= csrf_field() ?>
          <div class="modal-header"><h2 class="modal-title" id="rt-title-<?= (int) $h->saleId ?>">Rate <?= e($isOrders ? $h->sellerName : $h->buyerName) ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
          <div class="modal-body">
            <fieldset>
              <legend class="field-label">How did it go?</legend>
              <div class="choice-row stars">
                <?php for ($s = 1; $s <= 5; $s++): ?>
                  <label class="choice text-center"><input type="radio" name="stars" value="<?= $s ?>" required<?= $s === 5 ? ' checked' : '' ?>><span><b style="font-size:1.4rem"><?= $s ?></b><small><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden"><?= $s === 1 ? 'star' : 'stars' ?></span></small></span></label>
                <?php endfor; ?>
              </div>
            </fieldset>
            <p class="hint mt-2 mb-0">You can rate once per sale.</p>
          </div>
          <div class="modal-footer"><button class="btn-loop" type="submit"><span class="btn-label">Rate</span><span class="btn-arrow"><i class="bi bi-star-fill" aria-hidden="true"></i></span></button></div>
        </form>
      </div>
    </div>
    <?php endif; ?>
  <?php endforeach; ?>
<?php endif; ?>
</section>
