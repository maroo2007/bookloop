<?php /** @var \App\Models\User $person */ ?>
<section class="slab slab-pale-lilac">
  <div class="page-head">
    <p class="hand-note mb-0"><a href="<?= e(url('/admin/users')) ?>" class="text-reset">back to users</a></p>
    <h1 data-split><?= e($person->name) ?></h1>
    <div class="d-flex flex-wrap gap-2">
      <span class="tag"><?= e(ucfirst($person->role)) ?></span>
      <span class="tag <?= $person->isBlocked() ? 'status-removed' : 'status-listed' ?>"><?= $person->isBlocked() ? 'Blocked' : 'Active' ?></span>
    </div>
  </div>
</section>

<section class="container-loop pb-5">
  <div class="panel">
    <dl class="fact-list mt-0" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
      <div><dt>Email</dt><dd><?= e($person->email) ?></dd></div>
      <div><dt>Phone</dt><dd><?= e($person->phone ?: 'None') ?></dd></div>
      <div><dt>Joined</dt><dd><?= e(fmt_date($person->createdAt, false)) ?></dd></div>
      <div><dt>Average rating</dt><dd><?= e(rating_text($rating['avg'], $rating['count'])) ?></dd></div>
    </dl>
    <?php if (!$person->isAdmin()): ?>
      <div class="d-flex flex-wrap gap-2">
        <?php if (!$person->isBlocked()): ?>
          <form action="<?= e(url('/admin/users/' . $person->id . '/block')) ?>" method="post" data-confirm="Block <?= e($person->name) ?>? They can't log in any more." data-confirm-label="Block user"><?= csrf_field() ?><button class="btn-plain" type="submit"><i class="bi bi-slash-circle" aria-hidden="true"></i>Block</button></form>
        <?php endif; ?>
        <form action="<?= e(url('/admin/users/' . $person->id . '/delete')) ?>" method="post" data-confirm="Delete <?= e($person->name) ?>? If they took part in any hold, their account is anonymised instead so other students' records stay correct." data-confirm-label="Delete user"><?= csrf_field() ?><button class="btn-plain is-danger" type="submit"><i class="bi bi-person-x" aria-hidden="true"></i>Delete</button></form>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2 class="panel-title">Listings (<?= count($listings) ?>)</h2>
    <?php if (!$listings): ?><p class="fw-semibold mb-0">No listings.</p><?php else: ?>
      <table class="table-loop">
        <thead><tr><th scope="col">Title</th><th scope="col">Course</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col">Listed</th></tr></thead>
        <tbody>
          <?php foreach ($listings as $b): ?>
            <tr>
              <td data-label="Title"><a href="<?= e(url('/books/' . $b->id)) ?>" class="fw-bold"><?= e($b->title) ?></a></td>
              <td data-label="Course"><?= e($b->courseCode) ?></td>
              <td data-label="Price"><?= e(price($b->price)) ?></td>
              <td data-label="Status"><span class="tag <?= e(status_class($b->status)) ?>"><?= e($b->status) ?></span></td>
              <td data-label="Listed"><?= e(fmt_date($b->createdAt, false)) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2 class="panel-title">Holds and sales (<?= count($holds) ?>)</h2>
    <?php if (!$holds): ?><p class="fw-semibold mb-0">No holds.</p><?php else: ?>
      <table class="table-loop">
        <thead><tr><th scope="col">Book</th><th scope="col">Role</th><th scope="col">Other person</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col">Sale</th></tr></thead>
        <tbody>
          <?php foreach ($holds as $h): $buying = $h->buyerId === $person->id; ?>
            <tr>
              <td data-label="Book" class="fw-bold"><?= e($h->bookTitle) ?></td>
              <td data-label="Role"><?= $buying ? 'Buyer' : 'Seller' ?></td>
              <td data-label="Other person"><?= e($buying ? $h->sellerName : $h->buyerName) ?></td>
              <td data-label="Status"><span class="tag <?= e(status_class($h->status)) ?>"><?= e($h->status) ?></span></td>
              <td data-label="Created"><?= e(fmt_date($h->createdAt)) ?></td>
              <td data-label="Sale"><?php if ($h->saleId): ?><a href="<?= e(url('/sales/' . $h->saleId . '/receipt')) ?>" data-no-curtain><?= e(price($h->salePrice)) ?>, receipt</a><?php else: ?>None<?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</section>
