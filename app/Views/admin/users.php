<section class="slab slab-lilac">
  <div class="page-head">
    <p class="hand-note mb-0"><?= (int) $total ?> accounts</p>
    <h1 data-split>Users</h1>
    <form class="hero-search" action="<?= e(url('/admin/users')) ?>" method="get" role="search">
      <label class="visually-hidden" for="uq">Search by name or email</label>
      <input id="uq" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name or email">
      <button class="btn-loop" type="submit"><span class="btn-label">Search</span><span class="btn-arrow"><i class="bi bi-search" aria-hidden="true"></i></span></button>
    </form>
  </div>
</section>

<section class="container-loop pb-5">
  <?php if (!$users): ?>
    <div class="empty-state"><p class="fw-bold mb-0">No users match “<?= e($q) ?>”. Try part of a name or email.</p></div>
  <?php else: ?>
    <table class="table-loop">
      <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Joined</th><th scope="col">Listings</th><th scope="col">Sales</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td data-label="Name" class="fw-bold"><?= e($u->name) ?></td>
            <td data-label="Email"><?= e($u->email) ?></td>
            <td data-label="Role"><?= e(ucfirst($u->role)) ?></td>
            <td data-label="Status"><span class="tag <?= $u->isBlocked() ? 'status-removed' : 'status-listed' ?>"><?= $u->isBlocked() ? 'Blocked' : 'Active' ?></span></td>
            <td data-label="Joined"><?= e(fmt_date($u->createdAt, false)) ?></td>
            <td data-label="Listings"><?= (int) $u->listingsCount ?></td>
            <td data-label="Sales"><?= (int) $u->salesCount ?></td>
            <td class="actions">
              <div class="d-flex flex-wrap gap-1 justify-content-end">
                <a class="btn-plain is-small" href="<?= e(url('/admin/users/' . $u->id)) ?>">View</a>
                <?php if (!$u->isAdmin()): ?>
                  <?php if (!$u->isBlocked()): ?>
                    <form action="<?= e(url('/admin/users/' . $u->id . '/block')) ?>" method="post" data-confirm="Block <?= e($u->name) ?>? They can't log in any more." data-confirm-label="Block user"><?= csrf_field() ?><button class="btn-plain is-small" type="submit">Block</button></form>
                  <?php endif; ?>
                  <form action="<?= e(url('/admin/users/' . $u->id . '/delete')) ?>" method="post" data-confirm="Delete <?= e($u->name) ?>? If they took part in any hold, their account is anonymised instead so other students' records stay correct." data-confirm-label="Delete user"><?= csrf_field() ?><button class="btn-plain is-small is-danger" type="submit">Delete</button></form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pages">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
          <a class="pill<?= $p === $page ? ' is-current' : '' ?>" href="<?= e(url('/admin/users?' . http_build_query(['q' => $q, 'page' => $p]))) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
