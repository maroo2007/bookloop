<?php
/** @var string $content */
$user = session()->user();
$isStudent = $user && !$user->isAdmin();
$isAdmin = $user && $user->isAdmin();
$flashes = session()->takeFlashes();
$path = \App\Core\Router::pathFromUri($_SERVER['REQUEST_URI'] ?? '/');
$pageTitle = isset($title) && $title !== '' ? $title . ' · BookLoop' : 'BookLoop';
$description = $description ?? 'BookLoop: students at your university sell the textbooks they finished to the students taking the course next. Search by course code, hold a copy for 48 hours, meet on campus and pay cash.';
$unread = $isStudent ? $user->countUnreadNotifications() : 0;
$bell = $isStudent ? $user->getNotifications(5) : [];
$current = fn(string $prefix) => ($prefix === '/' ? $path === '/' : str_starts_with($path, $prefix)) ? ' is-current' : '';
?><!doctype html>
<html lang="en" class="no-js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:type" content="website">
<meta property="og:image" content="<?= e(url('img/og.png')) ?>">
<meta name="theme-color" content="#c8f43a">
<link rel="icon" href="<?= e(url('img/favicon.svg')) ?>" type="image/svg+xml">
<?php if (!empty($scripts3d)): ?>
<script>
  // Start the 3D worker as early as possible (three.js downloads in parallel with the page).
  // books3d.js picks it up later; 'hello' is remembered in case it arrives first.
  (function () {
    try {
      if (!('transferControlToOffscreen' in HTMLCanvasElement.prototype)) return;
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      var w = new Worker(<?= json_encode(url('js/books3d-worker.js') . '?v=' . filemtime(dirname(__DIR__, 3) . '/public/js/books3d-worker.js')) ?>, { type: 'module' });
      w.addEventListener('message', function (e) { if (e.data && e.data.type === 'hello') w.bookloopHello = true; });
      window.bookloopWorker = w;
      // The loading screen stays until books3d.js says the 3D books are ready. It also lifts if
      // the worker fails, and after 7 seconds whatever happens.
      window.bookloop3d = new Promise(function (done) {
        window.bookloop3dReady = done;
        w.addEventListener('error', done);
        setTimeout(done, 7000);
      });
    } catch (e) {}
  })();
</script>
<?php endif; ?>
<link rel="preload" href="<?= e(url('fonts/bricolage-grotesque-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script>
  (function () {
    var d = document.documentElement;
    d.classList.remove('no-js'); d.classList.add('js');
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) d.classList.add('no-motion');
    // Curtain on arrival: after a page-to-page wipe, once as an intro on the first visit, and
    // always on the home page, where it is the loading screen of the 3D books.
    if (window.bookloop3d) d.classList.add('is-arriving', 'is-loading-3d');
    try {
      if (sessionStorage.getItem('bl-curtain') === '1' || !sessionStorage.getItem('bl-seen')) d.classList.add('is-arriving');
      sessionStorage.setItem('bl-seen', '1');
    } catch (e) {}
  })();
</script>
</head>
<body data-page="<?= e($template ?? '') ?>" data-base="<?= e(rtrim(url('/'), '/')) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<header class="topbar" role="banner">
  <a class="brand" href="<?= e(url('/')) ?>" aria-label="BookLoop home"><?php include __DIR__ . '/../partials/mark.php'; ?><span>BookLoop</span></a>

  <nav class="pill-nav" aria-label="Main">
    <a class="pill<?= $current('/search') ?>" href="<?= e(url('/search')) ?>">All books</a>
    <?php if ($isStudent): ?>
      <a class="pill<?= $current('/wishes') ?>" href="<?= e(url('/wishes')) ?>">Wish wall</a>
      <a class="pill<?= $current('/my/holds') . $current('/my/orders') ?>" href="<?= e(url('/my/holds')) ?>">My holds</a>
    <?php elseif ($isAdmin): ?>
      <div class="dropdown">
        <button class="pill<?= $current('/admin') ?>" type="button" data-bs-toggle="dropdown" aria-expanded="false">Admin <i class="bi bi-chevron-down" aria-hidden="true"></i></button>
        <ul class="dropdown-menu">
          <li><a class="dropdown-item" href="<?= e(url('/admin')) ?>">Admin home</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/admin/users')) ?>">Users</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/admin/pickup-points')) ?>">Pickup points</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/admin/sales')) ?>">Sales</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/admin/reports')) ?>">Reports</a></li>
        </ul>
      </div>
    <?php endif; ?>
    <form class="topbar-search" action="<?= e(url('/search')) ?>" method="get" role="search">
      <label class="visually-hidden" for="topbar-q">Search by title, author or course code</label>
      <input id="topbar-q" type="search" name="q" placeholder="Title, author or course code" value="<?= e($path === '/search' ? ($_GET['q'] ?? '') : '') ?>">
      <button type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
    </form>
  </nav>

  <div class="topbar-right">
    <button class="pill pill-icon topbar-mobile-only" type="button" data-bs-toggle="collapse" data-bs-target="#mobile-search" aria-expanded="false" aria-controls="mobile-search" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>

    <?php if ($isStudent): ?>
      <a class="btn-loop is-small hide-mobile" href="<?= e(url('/books/new')) ?>"><span class="btn-label">Sell a book</span><span class="btn-arrow"><i class="bi bi-plus-lg" aria-hidden="true"></i></span></a>

      <div class="dropdown">
        <button class="pill pill-icon" id="bell" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false"
                aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>"
                data-read-url="<?= e(url('/notifications/read')) ?>" data-csrf="<?= e(session()->csrfToken()) ?>">
          <i class="bi bi-bell<?= $unread ? '-fill' : '' ?>" aria-hidden="true"></i>
          <?php if ($unread): ?><span class="count" data-bell-count><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
        </button>
        <div class="dropdown-menu dropdown-menu-end bell-menu">
          <h2 class="dropdown-header h6 mb-1">Notifications</h2>
          <?php if (!$bell): ?>
            <p class="bell-empty mb-0">No notifications yet. Hold a book or post a wish and updates land here.</p>
          <?php endif; ?>
          <?php foreach ($bell as $n): ?>
            <a class="bell-item<?= $n->isRead() ? '' : ' unread' ?>" href="<?= e(url($n->targetUrl())) ?>" data-notification-id="<?= (int) $n->id ?>">
              <?= e($n->message) ?><small><?= e(time_ago($n->createdAt)) ?></small>
            </a>
          <?php endforeach; ?>
          <div class="px-2 pt-2"><a class="btn-plain is-small w-100" href="<?= e(url('/notifications')) ?>">See all</a></div>
        </div>
      </div>

      <div class="dropdown hide-mobile">
        <button class="pill pill-icon" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu"><span aria-hidden="true" class="fw-bold"><?= e(initials($user->name)) ?></span></button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><h2 class="dropdown-header h6"><?= e($user->name) ?></h2></li>
          <li><a class="dropdown-item" href="<?= e(url('/my/listings')) ?>"><i class="bi bi-journal-bookmark me-2" aria-hidden="true"></i>My listings</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/my/holds')) ?>"><i class="bi bi-hourglass-split me-2" aria-hidden="true"></i>My holds, orders and sales</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/wishes')) ?>"><i class="bi bi-stars me-2" aria-hidden="true"></i>Wish wall</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/notifications')) ?>"><i class="bi bi-bell me-2" aria-hidden="true"></i>Notifications</a></li>
          <li><a class="dropdown-item" href="<?= e(url('/profile')) ?>"><i class="bi bi-person me-2" aria-hidden="true"></i>My profile</a></li>
          <li><form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out</button></form></li>
        </ul>
      </div>
    <?php elseif ($isAdmin): ?>
      <div class="dropdown hide-mobile">
        <button class="pill" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-shield-check" aria-hidden="true"></i><?= e($user->name) ?></button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Log out</button></form></li>
        </ul>
      </div>
    <?php else: ?>
      <a class="pill hide-mobile<?= $current('/login') ?>" href="<?= e(url('/login')) ?>">Log in</a>
      <a class="btn-loop is-small hide-mobile" href="<?= e(url('/register')) ?>"><span class="btn-label">Register</span><span class="btn-arrow"><i class="bi bi-arrow-right" aria-hidden="true"></i></span></a>
    <?php endif; ?>

    <button class="pill pill-icon topbar-mobile-only" type="button" data-bs-toggle="offcanvas" data-bs-target="#menu-sheet" aria-controls="menu-sheet" aria-label="Open menu"><i class="bi bi-list" aria-hidden="true"></i></button>
  </div>
</header>

<div class="collapse mobile-search" id="mobile-search" style="position:fixed;top:72px;left:0;right:0;z-index:1029">
  <form class="hero-search" action="<?= e(url('/search')) ?>" method="get" role="search">
    <label class="visually-hidden" for="mobile-q">Search by title, author or course code</label>
    <input id="mobile-q" type="search" name="q" placeholder="Title, author or course code">
    <button class="round-btn is-dark" style="width:44px;height:44px" type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
  </form>
</div>

<div class="offcanvas offcanvas-end menu-sheet" tabindex="-1" id="menu-sheet" aria-labelledby="menu-sheet-title">
  <div class="offcanvas-header">
    <h2 class="offcanvas-title h4 m-0" id="menu-sheet-title">Menu</h2>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
  </div>
  <div class="offcanvas-body">
    <a class="sheet-link" href="<?= e(url('/search')) ?>">All books</a>
    <?php if ($isStudent): ?>
      <a class="sheet-link" href="<?= e(url('/books/new')) ?>">Sell a book</a>
      <a class="sheet-link" href="<?= e(url('/my/listings')) ?>">My listings</a>
      <a class="sheet-link" href="<?= e(url('/my/holds')) ?>">My holds, orders and sales</a>
      <a class="sheet-link" href="<?= e(url('/wishes')) ?>">Wish wall</a>
      <a class="sheet-link" href="<?= e(url('/notifications')) ?>">Notifications<?= $unread ? ' (' . $unread . ')' : '' ?></a>
      <a class="sheet-link" href="<?= e(url('/profile')) ?>">My profile</a>
    <?php elseif ($isAdmin): ?>
      <a class="sheet-link" href="<?= e(url('/admin')) ?>">Admin home</a>
      <a class="sheet-link" href="<?= e(url('/admin/users')) ?>">Users</a>
      <a class="sheet-link" href="<?= e(url('/admin/pickup-points')) ?>">Pickup points</a>
      <a class="sheet-link" href="<?= e(url('/admin/sales')) ?>">Sales</a>
      <a class="sheet-link" href="<?= e(url('/admin/reports')) ?>">Reports</a>
    <?php else: ?>
      <a class="sheet-link" href="<?= e(url('/login')) ?>">Log in</a>
      <a class="sheet-link" href="<?= e(url('/register')) ?>">Register</a>
    <?php endif; ?>
    <?php if ($user): ?>
      <form class="mt-auto" action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="btn-loop is-ink" type="submit"><span class="btn-label">Log out</span><span class="btn-arrow"><i class="bi bi-box-arrow-right" aria-hidden="true"></i></span></button></form>
    <?php endif; ?>
  </div>
</div>

<?php if ($flashes): ?>
<div class="flash-stack" role="status" aria-live="polite">
  <?php foreach ($flashes as $f): ?>
    <?php $icon = ['success' => 'check-circle-fill', 'error' => 'exclamation-octagon-fill', 'info' => 'info-circle-fill'][$f['type']] ?? 'info-circle-fill'; ?>
    <div class="flash flash-<?= e($f['type']) ?>" data-flash>
      <i class="bi bi-<?= $icon ?>" aria-hidden="true"></i><span><?= e($f['message']) ?></span>
      <button type="button" aria-label="Dismiss message" data-flash-close><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main" tabindex="-1">
<?= $content ?>
</main>

<footer class="site-footer">
  <div class="slab slab-navy">
    <div class="footer-grid">
      <p class="footer-big">Books that come back around.</p>
      <nav class="footer-links" aria-label="Footer">
        <a class="pill" href="<?= e(url('/search')) ?>">All books</a>
        <?php if ($isStudent): ?>
          <a class="pill" href="<?= e(url('/books/new')) ?>">Sell a book</a>
          <a class="pill" href="<?= e(url('/wishes')) ?>">Wish wall</a>
        <?php elseif (!$user): ?>
          <a class="pill" href="<?= e(url('/register')) ?>">Register</a>
          <a class="pill" href="<?= e(url('/login')) ?>">Log in</a>
        <?php endif; ?>
      </nav>
    </div>
    <div class="footer-meta">
      <span>BookLoop · Software Engineering 1 project</span>
      <span class="cash"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Cash at pickup only. BookLoop never handles money.</span>
    </div>
  </div>
</footer>

<div class="curtain" aria-hidden="true">
  <div class="curtain-fill"></div>
  <div class="curtain-mark"><?php include __DIR__ . '/../partials/mark.php'; ?></div>
</div>

<div class="modal fade" id="confirm-modal" tabindex="-1" aria-labelledby="confirm-title" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h2 class="modal-title" id="confirm-title">Are you sure?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body"><p class="mb-0 fw-semibold" data-confirm-text></p></div>
      <div class="modal-footer">
        <button type="button" class="btn-loop" data-confirm-ok><span class="btn-label" data-confirm-label>Yes, do it</span><span class="btn-arrow"><i class="bi bi-check-lg" aria-hidden="true"></i></span></button>
        <button type="button" class="btn-plain" data-bs-dismiss="modal">Keep it</button>
      </div>
    </div>
  </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/gsap/gsap.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/gsap/ScrollTrigger.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/gsap/SplitText.min.js')) ?>"></script>
<script src="<?= e(asset('vendor/lenis/lenis.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<?php if (!empty($scripts3d)): ?>
<script type="module" src="<?= e(asset('js/books3d.js')) ?>"></script>
<?php endif; ?>
</body>
</html>
