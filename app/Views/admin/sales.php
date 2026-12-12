<section class="slab slab-sky">
  <div class="page-head">
    <p class="hand-note mb-0">money that changed hands on campus</p>
    <h1 data-split>Sales</h1>
    <form class="d-flex flex-wrap gap-2 align-items-end" action="<?= e(url('/admin/sales')) ?>" method="get">
      <div><label class="field-label" for="from">From</label><input class="form-control<?= isset($errors['from']) ? ' is-invalid' : '' ?>" type="date" id="from" name="from" value="<?= e($from) ?>"></div>
      <div><label class="field-label" for="to">To</label><input class="form-control" type="date" id="to" name="to" value="<?= e($to) ?>"></div>
      <button class="btn-loop is-ink" type="submit"><span class="btn-label">Show</span><span class="btn-arrow"><i class="bi bi-funnel" aria-hidden="true"></i></span></button>
    </form>
    <?php if (isset($errors['from'])): ?><p class="field-error mb-0"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= e($errors['from']) ?></p><?php endif; ?>
  </div>
</section>

<section class="container-loop pb-5">
  <?php if (!$sales): ?>
    <div class="empty-state"><p class="fw-bold mb-0">No sales in this period.</p></div>
  <?php else: ?>
    <table class="table-loop">
      <thead><tr><th scope="col">Date</th><th scope="col">Book</th><th scope="col">Price</th><th scope="col">Buyer</th><th scope="col">Seller</th><th scope="col">Pickup point</th><th scope="col">Receipt</th></tr></thead>
      <tbody>
        <?php foreach ($sales as $s): ?>
          <tr>
            <td data-label="Date"><?= e(fmt_date($s['sold_at'])) ?></td>
            <td data-label="Book"><a class="fw-bold" href="<?= e(url('/books/' . $s['book_id'])) ?>"><?= e($s['title']) ?></a></td>
            <td data-label="Price"><?= e(price($s['price'])) ?></td>
            <td data-label="Buyer"><?= e($s['buyer_name']) ?></td>
            <td data-label="Seller"><?= e($s['seller_name']) ?></td>
            <td data-label="Pickup point"><?= e($s['point_name']) ?></td>
            <td data-label="Receipt"><a href="<?= e(url('/sales/' . $s['id'] . '/receipt')) ?>" data-no-curtain>PDF</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="2" data-label="Sales"><?= count($sales) ?> <?= count($sales) === 1 ? 'sale' : 'sales' ?></td><td colspan="5" data-label="Total value"><?= e(number_format($totalValue, 0)) ?> EGP total</td></tr></tfoot>
    </table>
  <?php endif; ?>
</section>
