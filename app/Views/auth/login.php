<section class="slab slab-lilac">
  <div class="row g-4 align-items-center">
    <div class="col-lg-6">
      <p class="hand-note mb-2">welcome back</p>
      <h1 class="mb-3" style="font-size:clamp(2.8rem,1.4rem+5vw,6rem)" data-split>Log in to BookLoop</h1>
      <p class="lead-copy">Hold books, confirm sales and see who wished for the book on your shelf.</p>
    </div>
    <div class="col-lg-6">
      <form class="form-card" action="<?= e(url('/login')) ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="return" value="<?= e($return) ?>">
        <div class="field">
          <label for="email">University email</label>
          <input class="form-control" id="email" name="email" type="email" autocomplete="username" required value="<?= e($old['email'] ?? '') ?>" placeholder="name@<?= e(UNIVERSITY_EMAIL_DOMAIN) ?>">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="btn-loop w-100" type="submit"><span class="btn-label flex-grow-1">Log in</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></button>
        <p class="mt-3 mb-0 fw-semibold">No account? <a href="<?= e(url('/register')) ?>">Register</a></p>
      </form>
    </div>
  </div>
</section>
