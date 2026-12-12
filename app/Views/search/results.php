<?php
$isStudent = $user && !$user->isAdmin();
$query = fn(array $extra) => url('/search?' . http_build_query(array_merge(['q' => $q, 'condition' => $conditions, 'min' => $min, 'max' => $max], $extra)));
?>
<section class="slab slab-lilac">
  <div class="page-head">
    <p class="hand-note mb-0">by title, author or course code</p>
    <h1 data-split><?= $q !== '' ? 'Results for ' . e($q) : 'Explore every book' ?></h1>
    <form action="<?= e(url('/search')) ?>" method="get" role="search" class="d-grid gap-3" novalidate>
      <div class="hero-search">
        <label class="visually-hidden" for="search-q">Search by title, author or course code</label>
        <input id="search-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Title, author or course code, e.g. CS201">
        <button class="btn-loop" type="submit"><span class="btn-label">Search</span><span class="btn-arrow"><i class="bi bi-search" aria-hidden="true"></i></span></button>
      </div>
      <div class="d-flex flex-wrap gap-3 align-items-start">
        <fieldset>
          <legend class="visually-hidden">Condition</legend>
          <div class="cond-chips">
            <?php foreach (\App\Models\Book::CONDITIONS as $c): ?>
              <label class="cond-chip"><input type="checkbox" name="condition[]" value="<?= e($c) ?>"<?= in_array($c, $conditions, true) ? ' checked' : '' ?>><span><?= e($c) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <fieldset>
          <legend class="visually-hidden">Price range in EGP</legend>
          <div class="price-range">
            <label class="visually-hidden" for="min">Minimum price</label>
            <input id="min" class="form-control<?= isset($errors['min']) ? ' is-invalid' : '' ?>" type="number" name="min" min="0" max="2000" value="<?= e($min) ?>" placeholder="Min EGP" <?= isset($errors['min']) ? 'aria-describedby="min-error"' : '' ?>>
            <span aria-hidden="true" class="fw-bold">to</span>
            <label class="visually-hidden" for="max">Maximum price</label>
            <input id="max" class="form-control<?= isset($errors['max']) ? ' is-invalid' : '' ?>" type="number" name="max" min="0" max="2000" value="<?= e($max) ?>" placeholder="Max EGP">
            <button class="btn-plain" type="submit">Apply</button>
          </div>
          <?php if (isset($errors['min']) || isset($errors['max'])): ?>
            <p class="field-error" id="min-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($errors['min'] ?? $errors['max']) ?></p>
          <?php endif; ?>
        </fieldset>
      </div>
    </form>
  </div>
</section>

<section class="container-loop py-4">
  <?php if (!$errors): ?>
    <p class="fw-bold fs-5 mb-3" role="status"><?= $total ?> <?= $total === 1 ? 'book' : 'books' ?><?= $q !== '' ? ' for ' . e($q) : '' ?></p>
  <?php endif; ?>

  <?php if (!$books && !$errors): ?>
    <div class="empty-state">
      <p class="hand-note">nothing on the shelf yet</p>
      <h2 class="h3 mb-2">No books found</h2>
      <p class="fw-semibold">Post a wish and we'll email you when someone lists it.</p>
      <?php if ($isStudent): ?>
        <a class="btn-loop" href="<?= e(url('/wishes?' . $wishParam)) ?>"><span class="btn-label">Post a wish</span><span class="btn-arrow"><i class="bi bi-stars" aria-hidden="true"></i></span></a>
      <?php elseif (!$user): ?>
        <a class="btn-loop" href="<?= e(url('/login?return=' . rawurlencode('/wishes?' . $wishParam))) ?>"><span class="btn-label">Log in to post a wish</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a>
      <?php endif; ?>
    </div>
  <?php elseif ($books): ?>
    <div class="book-grid">
      <?php foreach ($books as $book) { include __DIR__ . '/../partials/book_card.php'; } ?>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pager" aria-label="Pages">
        <?php if ($page > 1): ?><a class="pill" href="<?= e($query(['page' => $page - 1])) ?>" aria-label="Previous page"><i class="bi bi-arrow-left" aria-hidden="true"></i></a><?php endif; ?>
        <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?>
          <a class="pill<?= $p === $page ? ' is-current' : '' ?>" href="<?= e($query(['page' => $p])) ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($page < $pages): ?><a class="pill" href="<?= e($query(['page' => $page + 1])) ?>" aria-label="Next page"><i class="bi bi-arrow-right" aria-hidden="true"></i></a><?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
