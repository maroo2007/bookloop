<?php
$err = fn(string $k) => $errors[$k] ?? null;
$inv = fn(string $k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<section class="slab slab-lime">
  <div class="page-head">
    <p class="hand-note mb-0"><?= e(rating_text($rating['avg'], $rating['count'])) ?></p>
    <h1 data-split>My profile</h1>
  </div>
</section>

<section class="container-loop pb-5" style="max-width:900px">
  <form class="panel" action="<?= e(url('/profile')) ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <h2 class="panel-title">Details</h2>
    <div class="row g-3">
      <div class="col-md-6 field">
        <label for="name">Full name</label>
        <input class="form-control<?= $inv('name') ?>" id="name" name="name" maxlength="100" required autocomplete="name" value="<?= e($old['name'] ?? $user->name) ?>">
        <?php if ($err('name')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('name')) ?></p><?php endif; ?>
      </div>
      <div class="col-md-6 field">
        <label for="phone">Phone</label>
        <input class="form-control<?= $inv('phone') ?>" id="phone" name="phone" type="tel" inputmode="numeric" maxlength="11" required autocomplete="tel" value="<?= e($old['phone'] ?? $user->phone) ?>">
        <?php if ($err('phone')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('phone')) ?></p><?php else: ?><p class="hint">Only shown to the other person in an active hold.</p><?php endif; ?>
      </div>
      <div class="col-12 field">
        <label for="email">University email</label>
        <input class="form-control" id="email" value="<?= e($user->email) ?>" readonly>
      </div>
    </div>
    <button class="btn-loop" type="submit"><span class="btn-label">Save</span><span class="btn-arrow"><i class="bi bi-check-lg" aria-hidden="true"></i></span></button>
  </form>

  <form class="panel" id="password" action="<?= e(url('/profile/password')) ?>" method="post" novalidate>
    <?= csrf_field() ?>
    <h2 class="panel-title">Change password</h2>
    <div class="row g-3">
      <div class="col-md-4 field">
        <label for="old_password">Old password</label>
        <input class="form-control<?= $inv('old_password') ?>" id="old_password" name="old_password" type="password" autocomplete="current-password" required>
        <?php if ($err('old_password')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('old_password')) ?></p><?php endif; ?>
      </div>
      <div class="col-md-4 field">
        <label for="new_password">New password</label>
        <input class="form-control<?= $inv('new_password') ?>" id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" required>
        <?php if ($err('new_password')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('new_password')) ?></p><?php endif; ?>
      </div>
      <div class="col-md-4 field">
        <label for="new_password_confirm">Confirm new password</label>
        <input class="form-control<?= $inv('new_password_confirm') ?>" id="new_password_confirm" name="new_password_confirm" type="password" autocomplete="new-password" required>
        <?php if ($err('new_password_confirm')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('new_password_confirm')) ?></p><?php endif; ?>
      </div>
    </div>
    <button class="btn-loop is-sky" type="submit"><span class="btn-label">Change password</span><span class="btn-arrow"><i class="bi bi-key" aria-hidden="true"></i></span></button>
  </form>

  <div class="panel" id="delete" style="background:var(--coral-pale)">
    <h2 class="panel-title">Danger zone</h2>
    <p class="fw-semibold">Under Egypt's Law 151 of 2020 you can delete your account and personal data at any time.</p>
    <?php if ($err('delete_password')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('delete_password')) ?></p><?php endif; ?>
    <button class="btn-plain is-danger" type="button" data-bs-toggle="modal" data-bs-target="#delete-modal"><i class="bi bi-person-x" aria-hidden="true"></i>Delete my account</button>
  </div>
</section>

<div class="modal fade" id="delete-modal" tabindex="-1" aria-labelledby="del-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" action="<?= e(url('/profile/delete')) ?>" method="post">
      <?= csrf_field() ?>
      <div class="modal-header"><h2 class="modal-title" id="del-title">Delete your account?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body">
        <ul class="fw-semibold ps-3">
          <li>Your name, email, phone and password are removed.</li>
          <li>Your listed books, wishes and notifications are deleted.</li>
          <li>Past sales stay in other students' records as "Deleted user", so their receipts and passports still work.</li>
          <li>You can't do this while you have an active hold.</li>
        </ul>
        <div class="field mb-0">
          <label for="delete-password">Type your password to confirm</label>
          <input class="form-control" id="delete-password" name="password" type="password" autocomplete="current-password" required>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn-loop" type="submit"><span class="btn-label">Delete my account</span><span class="btn-arrow"><i class="bi bi-trash3" aria-hidden="true"></i></span></button>
        <button class="btn-plain" type="button" data-bs-dismiss="modal">Keep my account</button>
      </div>
    </form>
  </div>
</div>
