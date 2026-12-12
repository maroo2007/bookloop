<?php
/** @var ?\App\Models\PickupPoint $editing */
$err = fn(string $k) => $errors[$k] ?? null;
$name = $old['name'] ?? ($editing->name ?? '');
$desc = $old['description'] ?? ($editing->description ?? '');
$active = array_key_exists('isActive', $old) ? (bool) $old['isActive'] : ($editing ? $editing->isActive() : true);
?>
<section class="slab slab-lime">
  <div class="page-head">
    <p class="hand-note mb-0">where people meet</p>
    <h1 data-split>Pickup points</h1>
  </div>
</section>

<section class="container-loop pb-5">
  <div class="row g-4">
    <div class="col-lg-8">
      <?php if (!$points): ?>
        <div class="empty-state"><p class="fw-bold mb-0">No pickup points yet. Add the first one so students can hold books.</p></div>
      <?php else: ?>
        <table class="table-loop">
          <thead><tr><th scope="col">Name</th><th scope="col">Description</th><th scope="col">Active</th><th scope="col">Holds</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
          <tbody>
            <?php foreach ($points as $p): ?>
              <tr>
                <td data-label="Name" class="fw-bold"><?= e($p->name) ?></td>
                <td data-label="Description"><?= e($p->description ?? '') ?></td>
                <td data-label="Active"><span class="tag <?= $p->isActive() ? 'status-listed' : 'status-sold' ?>"><?= $p->isActive() ? 'Yes' : 'No' ?></span></td>
                <td data-label="Holds"><?= (int) $p->holdCount ?></td>
                <td class="actions">
                  <div class="d-flex flex-wrap gap-1 justify-content-end">
                    <a class="btn-plain is-small" href="<?= e(url('/admin/pickup-points?edit=' . $p->id)) ?>">Edit</a>
                    <form action="<?= e(url('/admin/pickup-points/' . $p->id . '/delete')) ?>" method="post" data-confirm="Delete “<?= e($p->name) ?>”? If holds already used it, it is deactivated instead." data-confirm-label="Delete point"><?= csrf_field() ?><button class="btn-plain is-small is-danger" type="submit">Delete</button></form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <div class="col-lg-4">
      <form class="form-card" action="<?= e(url('/admin/pickup-points')) ?>" method="post" novalidate id="point-form">
        <?= csrf_field() ?>
        <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing->id ?>"><?php endif; ?>
        <h2 class="h3 mb-3"><?= $editing ? 'Edit pickup point' : 'Add pickup point' ?></h2>
        <div class="field">
          <label for="pp-name">Name</label>
          <input class="form-control<?= $err('name') ? ' is-invalid' : '' ?>" id="pp-name" name="name" maxlength="100" required value="<?= e($name) ?>" placeholder="e.g. Faculty library entrance">
          <?php if ($err('name')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('name')) ?></p><?php endif; ?>
        </div>
        <div class="field">
          <label for="pp-desc">Description <span class="fw-normal">(optional)</span></label>
          <textarea class="form-control" id="pp-desc" name="description" maxlength="255" rows="3" placeholder="How to find it"><?= e($desc) ?></textarea>
          <?php if ($err('description')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('description')) ?></p><?php endif; ?>
        </div>
        <div class="form-check field">
          <input class="form-check-input" type="checkbox" id="pp-active" name="is_active" value="1"<?= $active ? ' checked' : '' ?>>
          <label class="form-check-label" for="pp-active">Active (students can choose it)</label>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <button class="btn-loop" type="submit"><span class="btn-label"><?= $editing ? 'Save' : 'Add pickup point' ?></span><span class="btn-arrow"><i class="bi bi-check-lg" aria-hidden="true"></i></span></button>
          <?php if ($editing): ?><a class="btn-plain" href="<?= e(url('/admin/pickup-points')) ?>">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>
  </div>
</section>
