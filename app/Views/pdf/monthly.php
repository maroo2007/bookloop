<!doctype html><html><head><meta charset="utf-8"><?php include __DIR__ . '/_style.php'; ?></head>
<body>
  <div class="band">
    <div class="brand">BookLoop admin report</div>
    <h1><?= e(date('F Y', strtotime($month . '-01'))) ?></h1>
  </div>

  <table class="tiles" style="margin-top:14px">
    <tr>
      <td><div class="tile"><div class="muted">Books sold</div><div class="big"><?= (int) $booksSold ?></div></div></td>
      <td><div class="tile"><div class="muted">Total value</div><div class="big"><?= e(number_format($totalValue, 0)) ?> EGP</div></div></td>
    </tr>
  </table>

  <h2>Top 5 requested course codes</h2>
  <p class="muted" style="margin-top:-4px">Wishes posted plus holds created this month.</p>
  <?php if (!$topCourses): ?><p class="muted">No requests this month.</p><?php else: ?>
    <table class="grid">
      <thead><tr><th>#</th><th>Course code</th><th>Requests</th></tr></thead>
      <tbody><?php foreach ($topCourses as $i => $c): ?><tr><td><?= $i + 1 ?></td><td><?= e($c['code']) ?></td><td><?= (int) $c['requests'] ?></td></tr><?php endforeach; ?></tbody>
    </table>
  <?php endif; ?>

  <h2>Top 5 active sellers</h2>
  <p class="muted" style="margin-top:-4px">Most confirmed sales this month.</p>
  <?php if (!$topSellers): ?><p class="muted">No sales this month.</p><?php else: ?>
    <table class="grid">
      <thead><tr><th>#</th><th>Seller</th><th>Sales</th><th>Value</th></tr></thead>
      <tbody><?php foreach ($topSellers as $i => $s): ?><tr><td><?= $i + 1 ?></td><td><?= e($s['name']) ?></td><td><?= (int) $s['sales'] ?></td><td><?= e(price($s['value'])) ?></td></tr><?php endforeach; ?></tbody>
    </table>
  <?php endif; ?>

  <div class="footer">BookLoop · Software Engineering 1 project · Generated <?= e(fmt_date(date('Y-m-d H:i:s'))) ?></div>
</body></html>
