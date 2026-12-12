<?php
/** @var \App\Models\Book $book */
$tint = tint_for($book->courseCode);
$cond = strtolower($book->condition);
?>
<article class="book-card frame-<?= e($tint) ?>" data-reveal>
  <div class="cover">
    <?php if ($book->photoPath): ?>
      <img src="<?= e(url($book->photoPath)) ?>" alt="Photo of <?= e($book->title) ?>" loading="lazy" decoding="async" width="300" height="400">
    <?php endif; ?>
    <?php if (!empty($showStatus) || $book->status !== 'Listed'): ?>
      <span class="tag <?= e(status_class($book->status)) ?>"><?= e($book->status) ?></span>
    <?php endif; ?>
    <span class="price-chip"><?= e(price($book->price)) ?></span>
  </div>
  <div class="meta">
    <span class="tag tag-code"><?= e($book->courseCode) ?></span>
    <span class="tag tag-<?= e($cond) ?>"><?= e($book->condition) ?></span>
  </div>
  <h3><a href="<?= e(url('/books/' . $book->id)) ?>"><?= e($book->title) ?></a></h3>
  <p class="author"><?= e($book->author) ?></p>
  <p class="seller mb-0">
    <span><?= e($book->ownerName) ?></span>
    <span><?= e(rating_text($book->ownerRating !== null ? (float) $book->ownerRating : null, (int) $book->ownerRatingCount)) ?></span>
  </p>
</article>
