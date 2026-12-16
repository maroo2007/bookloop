/* BookLoop front end. Plain JS on top of Bootstrap, GSAP (ScrollTrigger, SplitText) and Lenis.
   Every effect starts from visible content, so the site still works if a script fails. */
(function () {
  'use strict';

  var html = document.documentElement;
  var reduced = html.classList.contains('no-motion');
  var hasGsap = typeof window.gsap !== 'undefined';
  var EASE = 'expo.out';
  html.classList.add('has-reveal'); // this script shows the headings from here on (see app.css)

  if (hasGsap) {
    gsap.registerPlugin(ScrollTrigger);
    if (window.SplitText) gsap.registerPlugin(SplitText);
  }

  /* Smooth scroll ------------------------------------------------------ */
  var lenis = null;
  if (!reduced && window.Lenis) {
    lenis = new Lenis({ lerp: 0.11, wheelMultiplier: 1, smoothWheel: true });
    window.bookloopLenis = lenis;
    if (hasGsap) {
      lenis.on('scroll', ScrollTrigger.update);
      gsap.ticker.add(function (t) { lenis.raf(t * 1000); });
      gsap.ticker.lagSmoothing(0);
    } else {
      (function raf(t) { lenis.raf(t); requestAnimationFrame(raf); })(0);
    }
    // Modals and the menu sheet scroll on their own.
    document.addEventListener('show.bs.modal', function () { lenis.stop(); });
    document.addEventListener('hidden.bs.modal', function () { lenis.start(); });
    document.addEventListener('show.bs.offcanvas', function () { lenis.stop(); });
    document.addEventListener('hidden.bs.offcanvas', function () { lenis.start(); });
    document.querySelectorAll('.dropdown-menu, .modal, .offcanvas').forEach(function (el) { el.setAttribute('data-lenis-prevent', ''); });
  }

  /* Page curtain: blob wipe between pages --------------------------------- */
  var curtain = document.querySelector('.curtain');
  var fill = curtain && curtain.querySelector('.curtain-fill');
  var mark = curtain && curtain.querySelector('.curtain-mark');

  function setFlag(v) { try { v ? sessionStorage.setItem('bl-curtain', '1') : sessionStorage.removeItem('bl-curtain'); } catch (e) {} }

  // Resolves when the page is settled (curtain gone), so heavy work like WebGL waits for it.
  var settle;
  window.bookloopSettled = new Promise(function (r) { settle = r; });

  function curtainOut() {
    setFlag(false);
    if (!html.classList.contains('is-arriving') || !hasGsap || !curtain || !fill || !mark || reduced) {
      html.classList.remove('is-arriving');
      setTimeout(settle, 1300); // after the headings have popped in
      return 0.05;
    }
    var tl = gsap.timeline({ onComplete: function () {
      html.classList.remove('is-arriving', 'is-loading-3d');
      gsap.set([fill, mark], { clearProps: 'all' });
      setTimeout(settle, 900); // after the headings have popped in
    } });
    tl.to(mark, { scale: 0.7, opacity: 0, duration: 0.3, ease: 'power2.in' }, 0.1)
      .fromTo(fill, { y: 0, yPercent: 0 }, { yPercent: -118, duration: 0.8, ease: 'expo.inOut' }, 0.15);
    return 0.45; // headings start while the curtain is still lifting
  }

  function curtainIn(href) {
    if (!hasGsap || reduced || !curtain) { window.location.href = href; return; }
    setFlag(true);
    curtain.style.visibility = 'visible';
    var tl = gsap.timeline({ onComplete: function () { window.location.href = href; } });
    tl.fromTo(fill, { y: 0, yPercent: 118 }, { yPercent: 0, duration: 0.6, ease: 'expo.inOut' })
      .fromTo(mark, { scale: 0.5, opacity: 0, rotate: -40 }, { scale: 1, opacity: 1, rotate: 0, duration: 0.4, ease: 'back.out(2)' }, 0.35);
  }

  document.addEventListener('click', function (ev) {
    var a = ev.target.closest('a[href]');
    if (!a || ev.defaultPrevented || ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
    if (a.target && a.target !== '_self') return;
    if (a.hasAttribute('download') || a.hasAttribute('data-no-curtain') || a.closest('[data-no-curtain]')) return;
    var url = new URL(a.href, window.location.href);
    if (url.origin !== window.location.origin || url.protocol.indexOf('http') !== 0) return;
    if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
    if (/\.(pdf|png|jpe?g)$/i.test(url.pathname) || /\/(receipt|passport)$/.test(url.pathname)) return;
    ev.preventDefault();
    curtainIn(url.href);
  });

  // Coming back with the browser's back button restores a frozen page; clear the curtain.
  window.addEventListener('pageshow', function (e) {
    if (e.persisted && curtain) { html.classList.remove('is-arriving'); curtain.style.visibility = ''; if (hasGsap) gsap.set([fill, mark], { clearProps: 'all' }); }
  });

  /* Nav background once the page scrolls ----------------------------------- */
  var topbar = document.querySelector('.topbar');
  var onScroll = function () { if (topbar) topbar.classList.toggle('is-scrolled', window.scrollY > 24); };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* Headline reveal -------------------------------------------------------- */
  // Cinematic reveal: one letter after the other comes out of a blur, rises and settles.
  // Web Animations on transform/opacity/filter run on the compositor, so they stay smooth
  // even while the page is still busy loading.
  var REVEAL_EASE = 'cubic-bezier(0.16, 1, 0.3, 1)';
  var JOINED = /[\u0590-\u08FF\uFB1D-\uFEFC]/; // Arabic letters join up and run right to left, so those titles appear in one piece

  // Where every letter sits on the page, spaces left out.
  function letterSpots(el) {
    var spots = [], range = document.createRange(), node;
    var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    while ((node = walker.nextNode())) {
      for (var i = 0; i < node.length; i++) {
        if (!node.data[i].trim()) continue;
        range.setStart(node, i); range.setEnd(node, i + 1);
        var box = range.getBoundingClientRect();
        spots.push({ x: box.left, y: box.top });
      }
    }
    return spots;
  }

  function revealText(el, delay) {
    if (reduced || !window.SplitText || !el.animate) { el.classList.add('is-split'); return; }
    var whole = JOINED.test(el.textContent);
    var before = whole ? null : letterSpots(el);
    var split = whole ? null : new SplitText(el, { type: 'words,chars', wordsClass: 'word', charsClass: 'char' });
    var parts = whole ? [el] : split.chars;
    if (before) {
      // Cut apart, letters lose their kerning ("Te" drifts). Nudge each one back to its own place,
      // so nothing jumps when the heading turns into plain text again.
      var after = letterSpots(el), at = 0;
      var nudges = parts.map(function (part) {
        var a = before[at], b = after[at];
        at += part.textContent.length;
        return a && b && Math.abs(a.y - b.y) < 2 ? a.x - b.x : 0;
      });
      parts.forEach(function (part, i) { if (nudges[i]) { part.style.position = 'relative'; part.style.left = nudges[i] + 'px'; } });
    }
    el.classList.add('is-split');
    var gap = Math.min(16, 420 / parts.length); // quick, and long book titles take no longer
    var last = null;
    parts.forEach(function (part, i) {
      part.style.willChange = 'transform, opacity, filter';
      last = part.animate([
        { opacity: 0, filter: 'blur(12px)', transform: 'translateY(40%) scale(1.1)', easing: REVEAL_EASE },
        { offset: 0.5, opacity: 0.7, filter: 'blur(4px)', easing: REVEAL_EASE },
        { opacity: 1, filter: 'blur(0px)', transform: 'translateY(0) scale(1)' }
      ], { duration: 550, delay: (delay || 0) * 1000 + i * gap, fill: 'backwards' });
    });
    if (last) last.finished.then(function () { if (split) split.revert(); else el.style.willChange = ''; }).catch(function () {});
  }

  function intro() {
    var headDelay = curtainOut();
    // Headings further down stay hidden until they scroll into view, then play once.
    var onView = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) { if (e.isIntersecting) { onView.unobserve(e.target); revealText(e.target, 0); } });
    }, { rootMargin: '0px 0px -5% 0px' });
    document.querySelectorAll('[data-split]').forEach(function (el) {
      if (reduced || el.getBoundingClientRect().top < window.innerHeight) revealText(el, headDelay);
      else onView.observe(el);
    });

    var items = hasGsap ? gsap.utils.toArray('[data-reveal]') : [];
    if (items.length && !reduced) {
      gsap.set(items, { opacity: 0, y: 26 });
      ScrollTrigger.batch(items, {
        start: 'top 92%', once: true,
        onEnter: function (batch) {
          // Each item gets its own GPU layer only while it moves, then goes back to plain CSS.
          gsap.to(batch, { opacity: 1, y: 0, rotate: 0, duration: 0.7, ease: EASE, stagger: 0.06, overwrite: true, force3D: true,
            onStart: function () { batch.forEach(function (el) { el.style.willChange = 'transform, opacity'; }); },
            onComplete: function () { batch.forEach(function (el) { el.classList.add('is-in'); gsap.set(el, { clearProps: 'all' }); }); } });
        }
      });
    } else {
      document.querySelectorAll('[data-reveal]').forEach(function (el) { el.style.opacity = 1; el.style.transform = 'none'; });
    }

    // How it works: the four cards shuffle and fan out as you scroll past them.
    var steps = document.querySelector('[data-steps]');
    if (steps && hasGsap && !reduced && window.matchMedia('(min-width: 992px)').matches) {
      var cards = steps.querySelectorAll('.step-card');
      gsap.fromTo(cards,
        { x: function (i) { return (1.5 - i) * 120; }, y: 80, rotate: function (i) { return [-14, 10, -8, 16][i]; } },
        { x: 0, y: function (i) { return [0, 18, -6, 12][i]; }, rotate: function (i) { return [-5, 4, -3, 6][i]; }, ease: 'none',
          scrollTrigger: { trigger: steps, start: 'top 85%', end: 'center 55%', scrub: 0.8 } });
      cards.forEach(function (card) {
        card.addEventListener('mouseenter', function () { gsap.to(card, { rotate: 0, scale: 1.03, zIndex: 5, duration: 0.4, ease: EASE }); });
        card.addEventListener('mouseleave', function () { gsap.to(card, { rotate: [-5, 4, -3, 6][Array.prototype.indexOf.call(cards, card)], scale: 1, zIndex: 1, duration: 0.5, ease: EASE }); });
      });
    }

    // Stickers slap on one by one.
    var cloud = document.querySelector('[data-stickers]');
    if (cloud && cloud.children.length && hasGsap && !reduced) {
      gsap.from(cloud.children, {
        scale: 1.6, opacity: 0, rotate: function (i) { return i % 2 ? 25 : -25; }, duration: 0.55, ease: 'back.out(1.8)', stagger: 0.09,
        scrollTrigger: { trigger: cloud, start: 'top 80%', once: true }
      });
    }

    // Course-code wall: covers drift against the scroll.
    var wall = document.querySelector('[data-code-wall]');
    if (wall && hasGsap && !reduced) {
      wall.querySelectorAll('[data-float]').forEach(function (el, i) {
        gsap.to(el, { yPercent: i % 2 ? -40 : 35, rotate: i % 2 ? 14 : -12, ease: 'none',
          scrollTrigger: { trigger: wall, start: 'top bottom', end: 'bottom top', scrub: true } });
      });
    }

  }

  /* Small UI pieces ------------------------------------------------------- */

  // Flash messages dismiss themselves after a few seconds.
  document.querySelectorAll('[data-flash]').forEach(function (el, i) {
    function close() {
      if (!el.isConnected) return;
      if (hasGsap) gsap.to(el, { opacity: 0, y: -12, duration: 0.25, onComplete: function () { el.remove(); } });
      else el.remove();
    }
    el.querySelector('[data-flash-close]').addEventListener('click', close);
    setTimeout(close, 6000 + i * 800);
    if (hasGsap && !reduced) gsap.from(el, { y: -20, opacity: 0, rotate: -2, duration: 0.5, ease: EASE, delay: 0.2 + i * 0.08 });
  });

  // Destructive forms ask first (spec §9).
  var confirmModalEl = document.getElementById('confirm-modal');
  var pendingForm = null;
  if (confirmModalEl && window.bootstrap) {
    var confirmModal = new bootstrap.Modal(confirmModalEl);
    document.addEventListener('submit', function (ev) {
      var form = ev.target;
      if (!form.matches('[data-confirm]') || form.dataset.confirmed === '1') return;
      ev.preventDefault();
      pendingForm = form;
      confirmModalEl.querySelector('[data-confirm-text]').textContent = form.dataset.confirm;
      confirmModalEl.querySelector('[data-confirm-label]').textContent = form.dataset.confirmLabel || 'Yes, do it';
      confirmModal.show();
    }, true);
    confirmModalEl.querySelector('[data-confirm-ok]').addEventListener('click', function () {
      if (!pendingForm) return;
      pendingForm.dataset.confirmed = '1';
      confirmModal.hide();
      pendingForm.submit();
    });
  }

  // Bell: opening the dropdown marks the shown notifications as read (REQ-29).
  var bell = document.getElementById('bell');
  if (bell) {
    bell.addEventListener('shown.bs.dropdown', function () {
      var unread = bell.parentElement.querySelectorAll('.bell-item.unread');
      if (!unread.length) return;
      var body = new URLSearchParams();
      body.append('_csrf', bell.dataset.csrf);
      unread.forEach(function (a) { body.append('ids[]', a.dataset.notificationId); });
      fetch(bell.dataset.readUrl, { method: 'POST', body: body, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          var badge = bell.querySelector('[data-bell-count]');
          if (badge) { if (data.unread > 0) badge.textContent = data.unread; else badge.remove(); }
          if (data.unread === 0) { var icon = bell.querySelector('.bi'); if (icon) icon.className = 'bi bi-bell'; }
          bell.setAttribute('aria-label', 'Notifications' + (data.unread ? ', ' + data.unread + ' unread' : ''));
        }).catch(function () {});
    });
    bell.addEventListener('hidden.bs.dropdown', function () {
      bell.parentElement.querySelectorAll('.bell-item.unread').forEach(function (a) { a.classList.remove('unread'); });
    });
  }

  // Home rail buttons.
  var rail = document.querySelector('[data-rail]');
  if (rail) {
    var step = function () { var c = rail.firstElementChild; return c ? c.getBoundingClientRect().width + 20 : 300; };
    var prev = document.querySelector('[data-rail-prev]');
    var next = document.querySelector('[data-rail-next]');
    var update = function () {
      if (prev) prev.disabled = rail.scrollLeft < 8;
      if (next) next.disabled = rail.scrollLeft + rail.clientWidth > rail.scrollWidth - 8;
    };
    if (prev) prev.addEventListener('click', function () { rail.scrollBy({ left: -step() * 2, behavior: reduced ? 'auto' : 'smooth' }); });
    if (next) next.addEventListener('click', function () { rail.scrollBy({ left: step() * 2, behavior: reduced ? 'auto' : 'smooth' }); });
    rail.addEventListener('scroll', update, { passive: true });
    update();
  }

  // Book page gallery.
  var mainImg = document.querySelector('[data-gallery-main]');
  var lightImg = document.querySelector('[data-lightbox-img]');
  document.querySelectorAll('[data-gallery-thumb]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var src = btn.dataset.galleryThumb;
      document.querySelectorAll('[data-gallery-thumb]').forEach(function (b) { b.setAttribute('aria-current', b === btn ? 'true' : 'false'); });
      if (hasGsap && !reduced) {
        gsap.to(mainImg, { opacity: 0, scale: 0.97, duration: 0.15, onComplete: function () { mainImg.src = src; gsap.to(mainImg, { opacity: 1, scale: 1, duration: 0.35, ease: EASE }); } });
      } else { mainImg.src = src; }
      if (lightImg) lightImg.src = src;
    });
  });

  // Passport note counter.
  document.querySelectorAll('[data-counter]').forEach(function (ta) {
    var out = ta.parentElement.querySelector('[data-count]');
    var upd = function () { out.textContent = ta.value.length; };
    ta.addEventListener('input', upd); upd();
  });

  // Live countdowns ("1 d 3 h left").
  function timeLeft(iso) {
    var s = Math.floor((new Date(iso) - new Date()) / 1000);
    if (s <= 0) return 'ending now';
    var d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60);
    return d > 0 ? d + ' d ' + h + ' h left' : (h > 0 ? h + ' h ' + m + ' min left' : m + ' min left');
  }
  var countdowns = document.querySelectorAll('[data-countdown]');
  if (countdowns.length) setInterval(function () { countdowns.forEach(function (el) { el.textContent = timeLeft(el.dataset.countdown); }); }, 30000);

  // Marquee ribbons only run while on screen.
  var ribbons = document.querySelector('.ribbons');
  if (ribbons && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (e) { ribbons.classList.toggle('is-paused', !e[0].isIntersecting); }).observe(ribbons);
  }

  // A second moving layer for each colour section (see "Colour slabs" in app.css).
  document.querySelectorAll('.slab').forEach(function (el) {
    var lobes = document.createElement('i');
    lobes.className = 'slab-lobes';
    lobes.setAttribute('aria-hidden', 'true');
    el.appendChild(lobes);
  });

  // The colours (and the waves between sections on phones) only move while they are on (or near) the screen.
  if (window.IntersectionObserver && !reduced) {
    var waves = new IntersectionObserver(function (es) { es.forEach(function (e) { e.target.classList.toggle('is-still', !e.isIntersecting); }); }, { rootMargin: '150px' });
    document.querySelectorAll('.slab, .latest').forEach(function (el) { waves.observe(el); });
  }

  // Mobile search opens focused.
  var ms = document.getElementById('mobile-search');
  if (ms) ms.addEventListener('shown.bs.collapse', function () { var i = ms.querySelector('input'); if (i) i.focus(); });

  /* Sell / edit form (P6, P7) -------------------------------------------- */
  var bookForm = document.querySelector('[data-book-form]');
  if (bookForm) {
    var input = bookForm.querySelector('[data-photo-input]');
    var zone = bookForm.querySelector('[data-dropzone]');
    var thumbs = bookForm.querySelector('[data-thumbs]');
    var errBox = bookForm.querySelector('[data-photo-error]');
    var picked = [];
    var MAX = 5, MAX_BYTES = 2 * 1024 * 1024;

    var showPhotoError = function (msg) {
      if (!errBox) return;
      errBox.hidden = !msg;
      errBox.querySelector('span').textContent = msg || '';
    };
    var keptExisting = function () {
      return Array.prototype.filter.call(thumbs.querySelectorAll('[data-existing-photo]'), function (t) { return !t.classList.contains('is-removed'); }).length;
    };
    var sync = function () {
      if (typeof DataTransfer === 'undefined') return;
      var dt = new DataTransfer();
      picked.forEach(function (f) { dt.items.add(f); });
      input.files = dt.files;
    };
    var render = function () {
      thumbs.querySelectorAll('[data-new-photo]').forEach(function (n) { n.remove(); });
      picked.forEach(function (file, idx) {
        var div = document.createElement('div');
        div.className = 'thumb'; div.setAttribute('data-new-photo', '');
        var img = document.createElement('img'); img.alt = 'New photo ' + (idx + 1);
        img.src = URL.createObjectURL(file);
        var btn = document.createElement('button'); btn.type = 'button'; btn.setAttribute('aria-label', 'Remove new photo ' + (idx + 1));
        btn.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
        btn.addEventListener('click', function () { picked.splice(idx, 1); sync(); render(); });
        div.appendChild(img); div.appendChild(btn); thumbs.appendChild(div);
        if (hasGsap && !reduced) gsap.from(div, { scale: 0.6, rotate: -8, opacity: 0, duration: 0.4, ease: 'back.out(2)' });
      });
    };
    var addFiles = function (files) {
      var msg = '';
      Array.prototype.forEach.call(files, function (f) {
        if (['image/jpeg', 'image/png'].indexOf(f.type) === -1) { msg = 'JPG or PNG only'; return; }
        if (f.size > MAX_BYTES) { msg = 'Max 2 MB per photo'; return; }
        if (keptExisting() + picked.length >= MAX) { msg = 'Add 1 to 5 photos'; return; }
        picked.push(f);
      });
      showPhotoError(msg);
      sync(); render();
    };
    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(input.files);
      picked = [];
      addFiles(files);
    });
    ['dragenter', 'dragover'].forEach(function (t) { zone.addEventListener(t, function (e) { e.preventDefault(); zone.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { zone.addEventListener(t, function (e) { e.preventDefault(); zone.classList.remove('is-over'); }); });
    zone.addEventListener('drop', function (e) { addFiles(e.dataTransfer.files); });
    zone.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
    zone.setAttribute('tabindex', '0');

    thumbs.querySelectorAll('[data-toggle-remove]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var box = document.getElementById(btn.dataset.toggleRemove);
        box.checked = !box.checked;
        btn.closest('.thumb').classList.toggle('is-removed', box.checked);
        btn.setAttribute('aria-label', box.checked ? 'Keep this photo' : 'Remove this photo');
        btn.innerHTML = box.checked ? '<i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>' : '<i class="bi bi-x-lg" aria-hidden="true"></i>';
      });
    });

    bookForm.addEventListener('submit', function (e) {
      var total = keptExisting() + picked.length;
      if (total < 1 || total > MAX) { e.preventDefault(); showPhotoError('Add 1 to 5 photos'); zone.scrollIntoView({ block: 'center' }); }
    });

    // Suggested price (REQ-9).
    var price = bookForm.querySelector('#price');
    var hint = bookForm.querySelector('[data-suggest]');
    var useBtn = bookForm.querySelector('[data-use-suggest]');
    var suggested = null, timer = null;
    var askPrice = function () {
      var cond = bookForm.querySelector('input[name="condition"]:checked');
      if (!cond) { hint.textContent = 'Choose the condition to see a suggested price'; useBtn.hidden = true; return; }
      var body = new URLSearchParams();
      body.append('_csrf', bookForm.dataset.csrf);
      body.append('condition', cond.value);
      body.append('edition', bookForm.querySelector('#edition').value);
      body.append('course_code', bookForm.querySelector('#course_code').value);
      fetch(bookForm.dataset.suggestUrl, { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          suggested = d.price; hint.textContent = d.label; useBtn.hidden = false;
          if (hasGsap && !reduced) gsap.fromTo(hint, { rotate: -6, scale: 0.9 }, { rotate: -2, scale: 1, duration: 0.4, ease: 'back.out(2)' });
        }).catch(function () {});
    };
    var askSoon = function () { clearTimeout(timer); timer = setTimeout(askPrice, 250); };
    bookForm.querySelectorAll('input[name="condition"]').forEach(function (r) { r.addEventListener('change', askPrice); });
    ['#edition', '#course_code'].forEach(function (sel) { bookForm.querySelector(sel).addEventListener('input', askSoon); });
    useBtn.addEventListener('click', function () { if (suggested !== null) { price.value = suggested; price.focus(); } });
    askPrice();

    // Relist a bought book (REQ-23): fill and lock title, author, edition, course code.
    var relist = bookForm.querySelector('[data-relist]');
    if (relist) {
      var books = JSON.parse(relist.dataset.relist);
      var fields = { title: '#title', author: '#author', edition: '#edition', code: '#course_code' };
      var applyRelist = function () {
        var id = parseInt(relist.value, 10);
        var book = books.filter(function (b) { return b.id === id; })[0];
        Object.keys(fields).forEach(function (k) {
          var el = bookForm.querySelector(fields[k]);
          if (book) { el.value = book[k]; el.readOnly = true; } else { el.readOnly = false; }
        });
        bookForm.querySelector('[data-relist-hint]').hidden = !book;
        askPrice();
      };
      relist.addEventListener('change', function () {
        if (relist.value === '0') Object.keys(fields).forEach(function (k) { bookForm.querySelector(fields[k]).value = ''; });
        applyRelist();
      });
      if (relist.value !== '0') applyRelist();
    }
  }

  /* Go ---------------------------------------------------------------------- */
  if (document.fonts && document.fonts.ready) {
    Promise.race([document.fonts.ready, new Promise(function (r) { setTimeout(r, 700); })])
      .then(function () { return reduced ? null : window.bookloop3d; }) // home page: the 3D books are loading
      .then(intro);
  } else {
    intro();
  }
})();
