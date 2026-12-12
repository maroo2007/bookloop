<section class="slab slab-lime">
  <div class="page-head">
    <div class="page-head-row">
      <div>
        <p class="hand-note mb-0">your shelf</p>
        <h1 data-split>My listings</h1>
      </div>
      <a class="btn-loop is-ink" href="<?= e(url('/books/new')) ?>"><span class="btn-label">Sell a book</span><span class="btn-arrow"><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a>
    </div>
  </div>
</section>

<section class="container-loop pb-5">
  <nav class="tabs-loop" aria-label="Filter by status">
    <a class="pill<?= $filter === 'All' ? ' is-current' : '' ?>" href="<?= e(url('/my/listings')) ?>"<?= $filter === 'All' ? ' aria-current="page"' : '' ?>>All <span class="n"><?= $total ?></span></a>
    <?php foreach ($counts as $status => $n): ?>
      <a class="pill<?= $filter === $status ? ' is-current' : '' ?>" href="<?= e(url('/my/listings?status=' . rawurlencode($status))) ?>"<?= $filter === $status ? ' aria-current="page"' : '' ?>><?= e($status) ?> <span class="n"><?= $n ?></span></a>
    <?php endforeach; ?>
  </nav>

  <?php if (!$books): ?>
    <div class="empty-state">
      <p class="hand-note">empty shelf</p>
      <p class="fw-bold fs-5"><?= $total === 0 ? "You haven't listed any books yet." : 'No books with this status.' ?></p>
      <?php if ($total === 0): ?><a class="btn-loop" href="<?= e(url('/books/new')) ?>"><span class="btn-label">Sell your first book</span><span class="btn-arrow"><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a><?php endif; ?>
    </div>
  <?php else: ?>
    <?php foreach ($books as $book): ?>
      <article class="hold-card" data-reveal>
        <div class="cover-sm"><?php if ($book->photoPath): ?><img src="<?= e(url($book->photoPath)) ?>" alt="Photo of <?= e($book->title) ?>" loading="lazy"><?php endif; ?></div>
        <div>
          <div class="d-flex flex-wrap gap-2">
            <span class="tag tag-code"><?= e($book->courseCode) ?></span>
            <span class="tag <?= e(status_class($book->status)) ?>"><?= e($book->status) ?></span>
          </div>
          <h3><a href="<?= e(url('/books/' . $book->id)) ?>" class="text-reset text-decoration-none"><?= e($book->title) ?></a></h3>
          <dl class="facts">
            <div><dt>Price</dt><dd><?= e(price($book->price)) ?></dd></div>
            <div><dt>Listed</dt><dd><?= e(fmt_date($book->createdAt, false)) ?></dd></div>
            <?php if ($book->status === 'On hold'): ?><div><dt>Hold</dt><dd>On hold until <?= e(fmt_date($book->holdExpiresAt)) ?></dd></div><?php endif; ?>
          </dl>
          <div class="actions">
            <a class="btn-plain is-small" href="<?= e(url('/books/' . $book->id)) ?>"><i class="bi bi-eye" aria-hidden="true"></i>View</a>
            <?php if ($book->status === 'Listed'): ?>
              <a class="btn-plain is-small" href="<?= e(url('/books/' . $book->id . '/edit')) ?>"><i class="bi bi-pencil" aria-hidden="true"></i>Edit</a>
              <form action="<?= e(url('/books/' . $book->id . '/delete')) ?>" method="post" data-confirm="Delete “<?= e($book->title) ?>”? If nobody ever held it, it is gone for good." data-confirm-label="Delete listing">
                <?= csrf_field() ?><button class="btn-plain is-small is-danger" type="submit"><i class="bi bi-trash3" aria-hidden="true"></i>Delete</button>
              </form>
            <?php elseif ($book->status === 'On hold'): ?>
              <a class="btn-plain is-small" href="<?= e(url('/my/holds')) ?>"><i class="bi bi-hourglass-split" aria-hidden="true"></i>See the hold</a>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
