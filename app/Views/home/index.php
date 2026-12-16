<?php
/** @var \App\Models\Book[] $latest */
$isStudent = $user && !$user->isAdmin();
$heroData = array_map(fn($b) => ['title' => $b->title, 'author' => $b->author, 'code' => $b->courseCode, 'tint' => tint_for($b->courseCode)], $heroBooks);
while (count($heroData) < 3) { // nothing listed yet: plain sample jackets
    $heroData[] = [
        ['title' => 'Your next course book', 'author' => 'Listed by a student', 'code' => 'CS201', 'tint' => 'sky'],
        ['title' => 'Last term, still good', 'author' => 'BookLoop', 'code' => 'MATH101', 'tint' => 'lilac'],
        ['title' => 'Free to a good home', 'author' => 'BookLoop', 'code' => 'PHY102', 'tint' => 'coral'],
    ][count($heroData)];
}
$heroData = array_slice($heroData, 0, 5);
// Where each hero book rests, shared by the instant CSS books and the 3D ones:
// [x, y, tilt x, tilt y, depth]. Desktop x and y are fractions of the canvas from its centre;
// on phones y is the distance in px from the bottom of the hero.
$spots = [
    'desktop' => [[0.157, 0.18, -12, 22, 0.6], [0.357, -0.12, 8, -28, 1], [0.0, -0.36, -20, 40, -1], [0.429, 0.4, 14, -10, -2], [-0.129, 0.42, -8, 30, -3]],
    'mobile' => [[-0.24, 150, -12, 24, 0], [0.24, 165, 10, -26, 0.8], [0.0, 125, -18, 10, -1.2], [0.36, 120, 14, -10, -2], [-0.36, 130, -8, 30, -3]],
];
$floating = array_values(array_filter($latest, fn($b) => $b->photoPath));
?>
<!-- Hero -->
<section class="slab slab-lime hero" aria-labelledby="hero-title">
  <div class="hero-canvas" data-hero-3d data-books="<?= e(json_encode($heroData)) ?>" data-spots="<?= e(json_encode($spots)) ?>" aria-hidden="true">
    <div class="book3d-set">
      <?php foreach ($heroData as $i => $b) { include __DIR__ . '/../partials/book3d.php'; } ?>
    </div>
  </div>
  <p class="hand-note hero-aside" aria-hidden="true">Cash on campus. No shipping.</p>

  <div class="hero-copy">
    <h1 id="hero-title" data-split>Textbooks that come back around</h1>
    <p class="lead-copy">Students at ECU sell the books they finished to the students taking the course next. Search your course code, hold a copy for 48 hours, then meet on campus and pay cash.</p>

    <form action="<?= e(url('/search')) ?>" method="get" role="search" class="d-grid gap-2">
      <div class="hero-search">
        <label class="visually-hidden" for="hero-q">Search by title, author or course code</label>
        <input id="hero-q" type="search" name="q" placeholder="Title, author or course code, e.g. CS201" autocomplete="off">
        <button class="btn-loop" type="submit"><span class="btn-label">Search</span><span class="btn-arrow"><i class="bi bi-search" aria-hidden="true"></i></span></button>
      </div>
      <details class="filters-fold">
        <summary>Filters <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
        <div class="filters-body">
          <fieldset>
            <legend class="field-label fs-6">Condition</legend>
            <div class="cond-chips">
              <?php foreach (\App\Models\Book::CONDITIONS as $c): ?>
                <label class="cond-chip"><input type="checkbox" name="condition[]" value="<?= e($c) ?>"><span><?= e($c) ?></span></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <fieldset>
            <legend class="field-label fs-6">Price (EGP)</legend>
            <div class="price-range">
              <label class="visually-hidden" for="hero-min">Minimum price</label>
              <input id="hero-min" class="form-control" type="number" name="min" min="0" max="2000" placeholder="Min 0">
              <span aria-hidden="true">to</span>
              <label class="visually-hidden" for="hero-max">Maximum price</label>
              <input id="hero-max" class="form-control" type="number" name="max" min="0" max="2000" placeholder="Max 2000">
            </div>
          </fieldset>
        </div>
      </details>
    </form>

    <?php if (!$user): ?>
      <div><a class="btn-loop is-ink" href="<?= e(url('/register')) ?>"><span class="btn-label">Register with your university email</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a></div>
    <?php elseif ($isStudent): ?>
      <div><a class="btn-loop is-ink" href="<?= e(url('/books/new')) ?>"><span class="btn-label">Sell a book</span><span class="btn-arrow"><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a></div>
    <?php endif; ?>
  </div>
</section>

<!-- Latest books -->
<section class="latest py-5" aria-labelledby="latest-title">
  <div class="section-head">
    <h2 id="latest-title" data-split>Latest books <span class="hand-note">just listed</span></h2>
    <?php if ($latest): ?>
      <div class="rail-controls">
        <button class="round-btn" type="button" data-rail-prev aria-label="Scroll back"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
        <button class="round-btn is-dark" type="button" data-rail-next aria-label="Scroll forward"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
      </div>
    <?php endif; ?>
  </div>
  <?php if (!$latest): ?>
    <div class="empty-state">
      <p class="hand-note">Empty shelf</p>
      <p class="fw-bold fs-5">No books listed yet. Be the first to sell one.</p>
      <?php if ($isStudent): ?><a class="btn-loop" href="<?= e(url('/books/new')) ?>"><span class="btn-label">Sell a book</span><span class="btn-arrow"><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="rail" data-rail tabindex="0" aria-label="Latest books, scroll sideways">
      <?php foreach ($latest as $book) { include __DIR__ . '/../partials/book_card.php'; } ?>
    </div>
    <p class="text-center mt-2"><a class="btn-plain" href="<?= e(url('/search')) ?>">Browse all books <i class="bi bi-arrow-right" aria-hidden="true"></i></a></p>
  <?php endif; ?>
</section>

<!-- How it works -->
<section class="slab slab-pale-pink" id="how" aria-labelledby="how-title" data-steps>
  <div class="section-head">
    <h2 id="how-title" data-split>How it works</h2>
    <p class="hand-note mb-0">four steps, one campus</p>
  </div>
  <div class="steps">
    <article class="step-card step-1">
      <p class="hand mb-0">Step 1</p>
      <svg viewBox="0 0 200 150" aria-hidden="true"><g fill="none" stroke="#121212" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M40 40h78a10 10 0 0 1 10 10v80H50a10 10 0 0 1-10-10z" fill="#fff"/><path d="M40 120a10 10 0 0 1 10-10h78"/><path d="M60 62h44M60 80h30"/><path d="M128 52l34-14 20 38-34 14z" fill="#C8F43A"/><circle cx="168" cy="50" r="5"/><path d="M146 64l12-5"/></g></svg>
      <h3>List it</h3>
      <p>Add the course code, a few photos and your price. We suggest a fair one.</p>
    </article>
    <article class="step-card step-2">
      <p class="hand mb-0">Step 2</p>
      <svg viewBox="0 0 200 150" aria-hidden="true"><g fill="none" stroke="#121212" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M70 20h60M70 130h60"/><path d="M78 20c0 34 44 38 44 55s-44 21-44 55M122 20c0 34-44 38-44 55s44 21 44 55" fill="#fff"/><path d="M90 116c6-10 14-10 20 0z" fill="#121212"/><path d="M150 58a26 26 0 1 1 0 34" /><path d="M150 75l-8-8"/><text x="140" y="140" font-family="Arial" font-weight="700" font-size="22" fill="#121212" stroke="none">48h</text></g></svg>
      <h3>Hold it</h3>
      <p>Found your book? Hold it for 48 hours and pick a pickup point and time.</p>
    </article>
    <article class="step-card step-3">
      <p class="hand mb-0">Step 3</p>
      <svg viewBox="0 0 200 150" aria-hidden="true"><g fill="none" stroke="#121212" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M64 128s-30-34-30-58a30 30 0 0 1 60 0c0 24-30 58-30 58z" fill="#fff"/><circle cx="64" cy="68" r="11"/><rect x="104" y="60" width="74" height="44" rx="8" fill="#4ED8F5"/><circle cx="141" cy="82" r="10"/><path d="M116 72v20M166 72v20"/><path d="M110 118h62"/></g></svg>
      <h3>Meet &amp; pay cash</h3>
      <p>Meet at the campus point, check the book, pay in cash. BookLoop never touches the money.</p>
    </article>
    <article class="step-card step-4">
      <p class="hand mb-0">Step 4</p>
      <svg viewBox="0 0 200 150" aria-hidden="true"><g fill="none" stroke="#121212" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"><path d="M100 22l17 35 38 5-28 26 7 38-34-18-34 18 7-38-28-26 38-5z" fill="#fff"/><path d="M164 26l8-10M176 46l12-2M30 34l-10-8M24 58l-12 2"/></g></svg>
      <h3>Rate</h3>
      <p>The seller confirms the sale. Then you rate each other, once each.</p>
    </article>
  </div>
</section>

<!-- Passport -->
<section class="slab slab-navy passport-pin" aria-labelledby="passport-title">
  <div class="passport-show container-loop px-0">
    <div class="copy">
      <p class="hand-note mb-0">its own little history</p>
      <h2 id="passport-title" data-split>Every copy keeps a passport</h2>
      <p class="lead-copy" style="max-width:40ch">When a book sells, the seller adds a line to its passport: their name, the date and a tip for the next owner. Relist it next term and the history goes with it.</p>
      <?php if ($passportBook): ?>
        <div><a class="btn-loop is-lime" href="<?= e(url('/books/' . $passportBook->id)) ?>"><span class="btn-label">Open a well-travelled copy</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a></div>
      <?php endif; ?>
    </div>
    <div class="passport-stage" data-passport-3d
         data-book="<?= e(json_encode($passportBook ? ['title' => $passportBook->title, 'code' => $passportBook->courseCode, 'author' => $passportBook->author] : null)) ?>"
         data-stamps="<?= e(json_encode(array_map(fn($s) => ['seller' => $s['seller_name'], 'date' => fmt_date($s['sold_at'], false), 'note' => $s['passport_note']], $passportEntries))) ?>">
      <div class="passport-fallback">
        <?php if ($passportEntries): ?>
          <ol class="passport w-100" style="color:#121212">
            <?php foreach (array_slice($passportEntries, 0, 3) as $s): ?>
              <li><div class="stamp"><b>Sold by <?= e($s['seller_name']) ?></b> on <?= e(fmt_date($s['sold_at'], false)) ?><?php if ($s['passport_note']): ?><q><?= e($s['passport_note']) ?></q><?php endif; ?></div></li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Course codes -->
<?php if ($courseCodes): ?>
<section class="slab slab-pink code-wall" aria-labelledby="codes-title" data-code-wall>
  <h2 id="codes-title" class="visually-hidden">Course codes with books listed</h2>
  <?php foreach (array_slice($floating, 0, 4) as $i => $b): ?>
    <div class="floating-cover" data-float style="<?= ['left:4%;top:10%;--r:-8deg', 'right:5%;top:14%;--r:7deg', 'left:7%;bottom:12%;--r:6deg', 'right:6%;bottom:10%;--r:-6deg'][$i] ?>;transform:rotate(var(--r))" aria-hidden="true">
      <img src="<?= e(url($b->photoPath)) ?>" alt="" loading="lazy" width="170" height="227">
    </div>
  <?php endforeach; ?>
  <p class="hand-note mb-3">tap your course</p>
  <div class="codes">
    <?php foreach ($courseCodes as $row): ?>
      <a href="<?= e(url('/search?q=' . rawurlencode($row['course_code']))) ?>" data-reveal><?= e($row['course_code']) ?><sup><?= (int) $row['n'] ?></sup><span class="visually-hidden"> (<?= (int) $row['n'] ?> books)</span></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Why -->
<section class="slab slab-pale-lime" aria-labelledby="why-title">
  <div class="text-center"><h2 id="why-title" data-split>Why BookLoop?</h2></div>
  <div class="sticker-cloud" data-stickers>
    <span class="sticker has-sub">Cash at pickup<small>No cards, no online payment. You pay when you see the book.</small></span>
    <span class="sticker has-sub">48-hour holds<small>Nobody else can take your copy while you arrange the meet.</small></span>
    <span class="sticker has-sub">Campus pickup points<small>Meet at places on campus the admin picked, not a stranger's street.</small></span>
    <span class="sticker has-sub">A passport per copy<small>See who had the book before you and what they noted.</small></span>
    <span class="sticker has-sub">Wishes that ping you<small>Post a course code and get an email when someone lists it.</small></span>
    <span class="sticker has-sub">Free books welcome<small>Set the price to 0 and it shows as Free.</small></span>
  </div>
</section>

<div class="ribbons" aria-hidden="true">
  <div class="ribbon ribbon-a"><div class="track"><?php for ($i = 0; $i < 2; $i++): ?><span>Cash at pickup only</span><span>BookLoop never handles money</span><span>Meet on campus</span><span>Hold for 48 hours</span><?php endfor; ?></div></div>
  <div class="ribbon ribbon-b"><div class="track"><?php $codes = array_column($courseCodes, 'course_code') ?: ['CS201']; for ($i = 0; $i < 3; $i++): foreach ($codes as $c): ?><span><?= e($c) ?></span><?php endforeach; endfor; ?></div></div>
</div>

<?php if (!$user): ?>
<section class="slab slab-coral text-center" aria-labelledby="join-title">
  <p class="hand-note">takes a minute</p>
  <h2 id="join-title" class="mx-auto" style="max-width:14ch" data-split>Your university email is your ticket in</h2>
  <p class="lead-copy mx-auto mb-4">Only ECU students can sell and hold books, so you always know who you're meeting.</p>
  <a class="btn-loop is-white" href="<?= e(url('/register')) ?>"><span class="btn-label">Register with your university email</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a>
</section>
<?php elseif ($isStudent): ?>
<section class="slab slab-sky text-center" aria-labelledby="sell-title">
  <p class="hand-note">done with last term?</p>
  <h2 id="sell-title" class="mx-auto" style="max-width:14ch" data-split>Someone needs the book on your shelf</h2>
  <p class="lead-copy mx-auto mb-4">List it with the course code and a couple of photos. Students who wished for it get an email.</p>
  <a class="btn-loop is-ink" href="<?= e(url('/books/new')) ?>"><span class="btn-label">Sell a book</span><span class="btn-arrow"><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a>
</section>
<?php endif; ?>
