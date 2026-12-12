<?php /** @var array $sale */ ?>
<!doctype html><html><head><meta charset="utf-8"><?php include __DIR__ . '/_style.php'; ?></head>
<body>
  <div class="band">
    <div class="brand">BookLoop</div>
    <h1>BookLoop receipt #<?= (int) $sale['id'] ?></h1>
  </div>

  <h2>Book</h2>
  <table class="facts">
    <tr><td class="k">Title</td><td><?= e($sale['title']) ?></td></tr>
    <tr><td class="k">Author</td><td><?= e($sale['author']) ?></td></tr>
    <tr><td class="k">Course code</td><td><?= e($sale['course_code']) ?></td></tr>
  </table>

  <h2>Sale</h2>
  <table class="facts">
    <tr><td class="k">Price</td><td><span class="big"><?= e(price($sale['price'])) ?></span></td></tr>
    <tr><td class="k">Buyer</td><td><?= e($sale['buyer_name']) ?></td></tr>
    <tr><td class="k">Seller</td><td><?= e($sale['seller_name']) ?></td></tr>
    <tr><td class="k">Date and time</td><td><?= e(fmt_date($sale['sold_at'])) ?></td></tr>
    <tr><td class="k">Pickup point</td><td><?= e($sale['point_name']) ?></td></tr>
    <?php if (!empty($sale['passport_note'])): ?><tr><td class="k">Passport note</td><td>"<?= e($sale['passport_note']) ?>"</td></tr><?php endif; ?>
  </table>

  <p class="note">Paid in cash at pickup. BookLoop does not handle payments.</p>
  <div class="footer">BookLoop · Software Engineering 1 project · Generated <?= e(fmt_date(date('Y-m-d H:i:s'))) ?></div>
</body></html>
