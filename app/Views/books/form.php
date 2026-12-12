<?php
/** @var ?\App\Models\Book $book */
$isEdit = $mode === 'edit';
$v = function (string $key, string $bookProp) use ($old, $book) {
    if (array_key_exists($key, $old)) {
        return (string) $old[$key];
    }
    return $book ? (string) $book->$bookProp : '';
};
$err = fn(string $key) => $errors[$key] ?? null;
$invalid = fn(string $key) => isset($errors[$key]) ? ' is-invalid' : '';
$hints = [
    'New' => 'Never used, no marks.',
    'Good' => 'Light wear, a few notes.',
    'Fair' => 'Clear wear or highlighting.',
    'Poor' => 'Heavy wear, still readable.',
];
$condition = $v('condition', 'condition');
$priceVal = $v('price', 'price');
if ($priceVal !== '' && is_numeric($priceVal)) {
    $priceVal = (string) (0 + $priceVal);
}
$action = $isEdit ? url('/books/' . $book->id) : url('/books');
$boughtJson = array_map(fn($b) => ['id' => $b->id, 'title' => $b->title, 'author' => $b->author, 'edition' => (string) $b->edition, 'code' => $b->courseCode], $bought);
?>
<section class="slab slab-sky">
  <div class="page-head">
    <p class="hand-note mb-0"><?= $isEdit ? 'fix a detail' : 'takes a couple of minutes' ?></p>
    <h1 data-split><?= $isEdit ? 'Edit listing' : 'Sell a book' ?></h1>
  </div>
</section>

<div class="container-loop pb-5">
  <form class="form-card" action="<?= e($action) ?>" method="post" enctype="multipart/form-data" novalidate data-book-form
        data-suggest-url="<?= e(url('/books/suggest-price')) ?>" data-csrf="<?= e(session()->csrfToken()) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= UPLOAD_MAX_BYTES ?>">

    <?php if (!$isEdit && $bought): ?>
      <div class="field panel" style="background:var(--lime-pale)">
        <label for="relist_book_id">Relist a book I bought <span class="fw-normal">(optional)</span></label>
        <select class="form-select" id="relist_book_id" name="relist_book_id" data-relist='<?= e(json_encode($boughtJson)) ?>'>
          <option value="0">No, this is a new listing</option>
          <?php foreach ($bought as $b): ?>
            <option value="<?= (int) $b->id ?>"<?= $relistId === $b->id ? ' selected' : '' ?>><?= e($b->title) ?> (<?= e($b->courseCode) ?>)</option>
          <?php endforeach; ?>
        </select>
        <p class="hint mb-0" data-relist-hint hidden><i class="bi bi-passport me-1" aria-hidden="true"></i><b>Its passport will be kept.</b> Title, author, edition and course code come from your copy.</p>
      </div>
    <?php endif; ?>

    <div class="row g-3">
      <div class="col-md-7 field">
        <label for="title">Title</label>
        <input class="form-control<?= $invalid('title') ?>" id="title" name="title" maxlength="200" required value="<?= e($v('title', 'title')) ?>" placeholder="e.g. Introduction to Algorithms" <?= $err('title') ? 'aria-describedby="title-error"' : '' ?>>
        <?php if ($err('title')): ?><p class="field-error" id="title-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('title')) ?></p><?php endif; ?>
      </div>
      <div class="col-md-5 field">
        <label for="author">Author</label>
        <input class="form-control<?= $invalid('author') ?>" id="author" name="author" maxlength="150" required value="<?= e($v('author', 'author')) ?>" placeholder="e.g. Thomas H. Cormen" <?= $err('author') ? 'aria-describedby="author-error"' : '' ?>>
        <?php if ($err('author')): ?><p class="field-error" id="author-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('author')) ?></p><?php endif; ?>
      </div>
      <div class="col-sm-6 col-md-4 field">
        <label for="course_code">Course code</label>
        <input class="form-control<?= $invalid('courseCode') ?>" id="course_code" name="course_code" maxlength="20" required value="<?= e($v('courseCode', 'courseCode')) ?>" placeholder="e.g. CS201" autocapitalize="characters" <?= $err('courseCode') ? 'aria-describedby="code-error"' : '' ?>>
        <?php if ($err('courseCode')): ?><p class="field-error" id="code-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('courseCode')) ?></p><?php else: ?><p class="hint">Saved in capitals without spaces.</p><?php endif; ?>
      </div>
      <div class="col-sm-6 col-md-3 field">
        <label for="edition">Edition <span class="fw-normal">(optional)</span></label>
        <input class="form-control<?= $invalid('edition') ?>" id="edition" name="edition" maxlength="30" value="<?= e($v('edition', 'edition')) ?>" placeholder="e.g. 9th">
        <?php if ($err('edition')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('edition')) ?></p><?php endif; ?>
      </div>
    </div>

    <fieldset class="field">
      <legend class="field-label">Condition</legend>
      <div class="choice-row">
        <?php foreach (\App\Models\Book::CONDITIONS as $c): ?>
          <label class="choice"><input type="radio" name="condition" value="<?= e($c) ?>"<?= $condition === $c ? ' checked' : '' ?> required><span><b><?= e($c) ?></b><small><?= e($hints[$c]) ?></small></span></label>
        <?php endforeach; ?>
      </div>
      <?php if ($err('condition')): ?><p class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('condition')) ?></p><?php endif; ?>
    </fieldset>

    <div class="field">
      <span class="field-label" id="photos-label">Photos <span class="fw-normal">(1 to 5, JPG or PNG, max 2 MB each)</span></span>
      <label class="dropzone d-block" data-dropzone for="photos">
        <i class="bi bi-images" aria-hidden="true"></i>
        <span class="d-block fw-bold">Drop photos here or click to choose</span>
        <span class="d-block small text-soft">The first photo becomes the cover.</span>
      </label>
      <input class="visually-hidden" type="file" id="photos" name="photos[]" accept="image/jpeg,image/png" multiple aria-labelledby="photos-label" data-photo-input>
      <div class="thumbs" data-thumbs>
        <?php foreach ($photos as $p): ?>
          <div class="thumb" data-existing-photo>
            <img src="<?= e(url($p->filePath)) ?>" alt="Current photo">
            <label class="visually-hidden" for="rm-<?= (int) $p->id ?>">Remove this photo</label>
            <input class="visually-hidden" type="checkbox" name="remove_photos[]" value="<?= (int) $p->id ?>" id="rm-<?= (int) $p->id ?>">
            <button type="button" data-toggle-remove="rm-<?= (int) $p->id ?>" aria-label="Remove this photo"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="field-error" data-photo-error <?= $err('photos') ? '' : 'hidden' ?>><i class="bi bi-exclamation-circle" aria-hidden="true"></i><span><?= e($err('photos') ?? '') ?></span></p>
    </div>

    <div class="field">
      <label for="price">Price</label>
      <div class="price-row">
        <div class="price-input">
          <input class="form-control<?= $invalid('price') ?>" id="price" name="price" type="number" min="0" max="2000" step="1" inputmode="numeric" required value="<?= e($priceVal) ?>" <?= $err('price') ? 'aria-describedby="price-error"' : 'aria-describedby="price-hint"' ?>>
          <span aria-hidden="true">EGP</span>
        </div>
        <span class="suggest" data-suggest aria-live="polite"></span>
        <button type="button" class="btn-link-ink" data-use-suggest hidden>Use suggestion</button>
      </div>
      <?php if ($err('price')): ?><p class="field-error" id="price-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($err('price')) ?></p><?php else: ?><p class="hint" id="price-hint">0 to 2,000 EGP. 0 = Free.</p><?php endif; ?>
    </div>

    <div class="d-flex flex-wrap gap-2 align-items-center">
      <button class="btn-loop" type="submit"><span class="btn-label"><?= $isEdit ? 'Save changes' : 'Publish' ?></span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></button>
      <?php if ($isEdit): ?><a class="btn-plain" href="<?= e(url('/books/' . $book->id)) ?>">Cancel</a><?php endif; ?>
    </div>
  </form>
</div>
