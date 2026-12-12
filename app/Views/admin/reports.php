<section class="slab slab-coral">
  <div class="page-head">
    <p class="hand-note mb-0">one PDF a month</p>
    <h1 data-split>Monthly report</h1>
    <p class="lead-copy mb-0" style="max-width:48ch">Books sold, total value, the 5 most requested course codes and the 5 most active sellers.</p>
  </div>
</section>

<section class="container-loop pb-5" style="max-width:640px">
  <form class="form-card" action="<?= e(url('/admin/reports')) ?>" method="post" data-no-curtain>
    <?= csrf_field() ?>
    <div class="field">
      <label for="month">Month</label>
      <input class="form-control<?= isset($errors['month']) ? ' is-invalid' : '' ?>" type="month" id="month" name="month" value="<?= e($month) ?>" max="<?= e(date('Y-m')) ?>" required>
      <?php if (isset($errors['month'])): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($errors['month']) ?></p><?php endif; ?>
    </div>
    <button class="btn-loop" type="submit"><span class="btn-label">Generate report</span><span class="btn-arrow"><i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i></span></button>
  </form>
</section>
