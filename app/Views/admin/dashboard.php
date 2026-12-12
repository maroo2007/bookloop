<section class="slab slab-navy">
  <div class="page-head">
    <p class="hand-note mb-0">running the loop</p>
    <h1 data-split>Admin home</h1>
  </div>
  <div class="stat-tiles" style="color:var(--ink)">
    <div class="stat-tile" style="background:var(--lime)"><b><?= (int) $counts['students'] ?></b><span>Students</span></div>
    <div class="stat-tile" style="background:var(--sky)"><b><?= (int) $counts['listed'] ?></b><span>Listed books</span></div>
    <div class="stat-tile" style="background:var(--sun)"><b><?= (int) $counts['activeHolds'] ?></b><span>Active holds</span></div>
    <div class="stat-tile" style="background:var(--pink)"><b><?= (int) $counts['salesThisMonth'] ?></b><span>Sales this month</span></div>
  </div>
</section>

<section class="container-loop pb-5">
  <div class="admin-links">
    <a class="admin-link" style="background:var(--lilac)" href="<?= e(url('/admin/users')) ?>"><i class="bi bi-people" aria-hidden="true"></i><h2>Users</h2><span class="fw-semibold">Search, view, block or delete accounts.</span></a>
    <a class="admin-link" style="background:var(--lime)" href="<?= e(url('/admin/pickup-points')) ?>"><i class="bi bi-geo-alt" aria-hidden="true"></i><h2>Pickup points</h2><span class="fw-semibold">Where buyers and sellers meet on campus.</span></a>
    <a class="admin-link" style="background:var(--sky)" href="<?= e(url('/admin/sales')) ?>"><i class="bi bi-receipt" aria-hidden="true"></i><h2>Sales</h2><span class="fw-semibold">Every confirmed sale, by date.</span></a>
    <a class="admin-link" style="background:var(--coral)" href="<?= e(url('/admin/reports')) ?>"><i class="bi bi-file-earmark-bar-graph" aria-hidden="true"></i><h2>Reports</h2><span class="fw-semibold">Monthly PDF with the numbers that matter.</span></a>
  </div>
</section>
