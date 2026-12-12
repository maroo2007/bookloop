<?php /** @var \App\Models\Book $book */ ?>
<!doctype html><html><head><meta charset="utf-8"><?php include __DIR__ . '/_style.php'; ?></head>
<body>
  <div class="band navy">
    <div class="brand" style="color:#c8f43a">BookLoop passport</div>
    <h1><?= e($book->title) ?></h1>
  </div>

  <h2>Book</h2>
  <table class="facts">
    <tr><td class="k">Author</td><td><?= e($book->author) ?></td></tr>
    <tr><td class="k">Edition</td><td><?= e($book->edition ?: 'Not given') ?></td></tr>
    <tr><td class="k">Course code</td><td><?= e($book->courseCode) ?></td></tr>
    <tr><td class="k">Condition now</td><td><?= e($book->condition) ?></td></tr>
    <tr><td class="k">Status</td><td><?= e($book->status) ?></td></tr>
  </table>

  <h2>Owners so far (newest first)</h2>
  <?php if (!$passport): ?>
    <p class="muted">No previous owners yet.</p>
  <?php else: ?>
    <table class="grid">
      <thead><tr><th>Seller</th><th>Date</th><th>Note for the next owner</th></tr></thead>
      <tbody>
        <?php foreach ($passport as $p): ?>
          <tr><td><?= e($p['seller_name']) ?></td><td><?= e(fmt_date($p['sold_at'], false)) ?></td><td><?= $p['passport_note'] ? '"' . e($p['passport_note']) . '"' : '<span class="muted">No note</span>' ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <div class="footer">BookLoop · Software Engineering 1 project · Generated <?= e(fmt_date(date('Y-m-d H:i:s'))) ?></div>
</body></html>
