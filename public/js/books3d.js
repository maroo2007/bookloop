/* BookLoop 3D, page side. Draws the book jackets from real listings, hands them to
   books3d-worker.js (which runs three.js on its own thread) and tells it where the page is.
   The main thread never runs WebGL, so smooth scrolling is never blocked by the 3D.
   1) Hero: books fly in, float, and tumble away as you scroll.
   2) Passport: one big book opens its cover with the scroll and shows its sale history. */
const reduced = document.documentElement.classList.contains('no-motion');
const PALETTE = {
  sky: ['#4ed8f5', '#121212'], lilac: ['#c7b3ff', '#121212'], pink: ['#ff9adb', '#121212'],
  lime: ['#c8f43a', '#121212'], coral: ['#ff5e4d', '#121212'], sun: ['#ffc23a', '#121212'],
};
const INK = '#121212';
const NAVY = '#1d1a4f';

// The 3D runs in a worker on an OffscreenCanvas (Chrome, Edge, Firefox, Safari 17+).
function supported() {
  try {
    if (!('transferControlToOffscreen' in HTMLCanvasElement.prototype) || typeof OffscreenCanvas === 'undefined') return false;
    const c = new OffscreenCanvas(1, 1);
    return !!(c.getContext('webgl2') || c.getContext('webgl'));
  } catch (e) { return false; }
}

async function fontsReady() {
  if (!document.fonts) return;
  try {
    await Promise.race([
      Promise.all([
        document.fonts.load('800 80px "Bricolage Grotesque"'),
        document.fonts.load('700 30px "Schibsted Grotesk"'),
        document.fonts.load('40px "Gochi Hand"'),
      ]),
      new Promise((r) => setTimeout(r, 1500)),
    ]);
  } catch (e) { /* fall back to system fonts */ }
}

/* Canvas helpers ------------------------------------------------------------ */
function wrap(ctx, text, maxWidth) {
  const words = String(text).split(/\s+/);
  const lines = [];
  let line = '';
  for (const w of words) {
    const test = line ? line + ' ' + w : w;
    if (ctx.measureText(test).width > maxWidth && line) { lines.push(line); line = w; } else { line = test; }
  }
  if (line) lines.push(line);
  return lines;
}

function fitTitle(ctx, text, maxWidth, maxLines, start, min) {
  let size = start;
  let lines;
  do {
    ctx.font = `800 ${size}px "Bricolage Grotesque", sans-serif`;
    lines = wrap(ctx, text, maxWidth);
    size -= 4;
  } while ((lines.length > maxLines || lines.some((l) => ctx.measureText(l).width > maxWidth)) && size > min);
  return { lines: lines.slice(0, maxLines), size: size + 4 };
}


/* Jackets drawn on 2D canvases -------------------------------------------------- */
function drawCover(book, i) {
  const W = 600, H = 820;
  const c = document.createElement('canvas'); c.width = W; c.height = H;
  const ctx = c.getContext('2d');
  const [bg, fg] = PALETTE[book.tint] || PALETTE.sky;
  ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);

  // A loose blob shape in a lighter tint, like the site's slabs.
  ctx.fillStyle = 'rgba(255,255,255,0.28)';
  ctx.beginPath();
  ctx.moveTo(0, H * 0.62);
  ctx.bezierCurveTo(W * 0.25, H * (0.5 + (i % 3) * 0.04), W * 0.45, H * 0.82, W * 0.7, H * 0.7);
  ctx.bezierCurveTo(W * 0.85, H * 0.64, W * 0.95, H * 0.78, W, H * 0.72);
  ctx.lineTo(W, H); ctx.lineTo(0, H); ctx.closePath(); ctx.fill();

  // Title
  ctx.fillStyle = fg;
  const { lines, size } = fitTitle(ctx, book.title, W - 90, 4, 104, 46);
  ctx.textBaseline = 'top';
  lines.forEach((l, k) => ctx.fillText(l, 46, 70 + k * size * 0.92));

  // Author
  ctx.font = '700 30px "Schibsted Grotesk", sans-serif';
  ctx.fillText(book.author || '', 48, 90 + lines.length * size * 0.92);

  // Course-code sticker
  const cx = W - 120, cy = H - 130, r = 78;
  ctx.save(); ctx.translate(cx, cy); ctx.rotate(-0.25);
  ctx.fillStyle = INK; ctx.beginPath(); ctx.arc(0, 0, r, 0, Math.PI * 2); ctx.fill();
  ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
  let s = 44; ctx.font = `800 ${s}px "Bricolage Grotesque", sans-serif`;
  while (ctx.measureText(book.code).width > r * 1.6 && s > 18) { s -= 2; ctx.font = `800 ${s}px "Bricolage Grotesque", sans-serif`; }
  ctx.fillText(book.code, 0, 2);
  ctx.restore();

  // Hand note
  ctx.save(); ctx.translate(52, H - 92); ctx.rotate(-0.08);
  ctx.fillStyle = NAVY; ctx.font = '44px "Gochi Hand", cursive';
  ctx.fillText('used, loved', 0, 0);
  ctx.restore();

  // Frame line
  ctx.strokeStyle = INK; ctx.lineWidth = 10; ctx.strokeRect(5, 5, W - 10, H - 10);
  return c;
}

function drawSpine(book) {
  const W = 120, H = 820;
  const c = document.createElement('canvas'); c.width = W; c.height = H;
  const ctx = c.getContext('2d');
  const [bg] = PALETTE[book.tint] || PALETTE.sky;
  ctx.fillStyle = bg; ctx.fillRect(0, 0, W, H);
  ctx.fillStyle = 'rgba(0,0,0,0.18)'; ctx.fillRect(0, 0, W, H);
  ctx.fillStyle = INK; ctx.fillRect(0, 60, W, 10); ctx.fillRect(0, H - 70, W, 10);
  ctx.save(); ctx.translate(W / 2, H / 2); ctx.rotate(Math.PI / 2);
  ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
  let s = 54; ctx.font = `800 ${s}px "Bricolage Grotesque", sans-serif`;
  const label = `${book.code}  ${book.title}`;
  while (ctx.measureText(label).width > H - 180 && s > 22) { s -= 2; ctx.font = `800 ${s}px "Bricolage Grotesque", sans-serif`; }
  ctx.fillText(label, 0, 2);
  ctx.restore();
  return c;
}

function drawPages(horizontal) {
  const c = document.createElement('canvas'); c.width = horizontal ? 512 : 64; c.height = horizontal ? 64 : 512;
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#fbf8ef'; ctx.fillRect(0, 0, c.width, c.height);
  ctx.strokeStyle = 'rgba(29,26,79,0.18)'; ctx.lineWidth = 1;
  for (let k = 3; k < (horizontal ? c.height : c.width); k += 4) {
    ctx.beginPath();
    if (horizontal) { ctx.moveTo(0, k); ctx.lineTo(c.width, k); } else { ctx.moveTo(k, 0); ctx.lineTo(k, c.height); }
    ctx.stroke();
  }
  return c;
}

function drawPassportPage(book, stamps) {
  const W = 760, H = 1000;
  const c = document.createElement('canvas'); c.width = W; c.height = H;
  const ctx = c.getContext('2d');
  ctx.fillStyle = '#fbf8ef'; ctx.fillRect(0, 0, W, H);
  // Ruled lines
  ctx.strokeStyle = 'rgba(78,216,245,0.45)'; ctx.lineWidth = 2;
  for (let y = 210; y < H - 30; y += 44) { ctx.beginPath(); ctx.moveTo(40, y); ctx.lineTo(W - 40, y); ctx.stroke(); }
  ctx.fillStyle = INK; ctx.textBaseline = 'top';
  ctx.font = '800 76px "Bricolage Grotesque", sans-serif';
  ctx.fillText('Passport', 50, 44);
  ctx.font = '700 28px "Schibsted Grotesk", sans-serif';
  const sub = book ? `${book.code} · ${book.title}` : 'Every sale, newest first';
  ctx.fillText(wrap(ctx, sub, W - 100)[0], 52, 132);

  const list = stamps.length ? stamps.slice(0, 3) : [{ seller: 'First owner', date: 'today', note: 'No previous owners yet.' }];
  const colors = ['#c8f43a', '#ff9adb', '#4ed8f5'];
  list.forEach((s, k) => {
    const y = 230 + k * 250;
    // Stamp circle
    ctx.save(); ctx.translate(W - 130, y + 90); ctx.rotate(-0.3 + k * 0.25);
    ctx.strokeStyle = NAVY; ctx.lineWidth = 6; ctx.globalAlpha = 0.85;
    ctx.beginPath(); ctx.arc(0, 0, 72, 0, Math.PI * 2); ctx.stroke();
    ctx.beginPath(); ctx.arc(0, 0, 58, 0, Math.PI * 2); ctx.stroke();
    ctx.fillStyle = NAVY; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.font = '800 26px "Bricolage Grotesque", sans-serif'; ctx.fillText('SOLD', 0, -8);
    ctx.font = '700 17px "Schibsted Grotesk", sans-serif'; ctx.fillText(s.date, 0, 20);
    ctx.restore();
    // Entry
    ctx.fillStyle = colors[k % 3];
    ctx.fillRect(48, y + 6, 18, 18);
    ctx.fillStyle = INK; ctx.textAlign = 'left'; ctx.textBaseline = 'top';
    ctx.font = '800 38px "Bricolage Grotesque", sans-serif';
    ctx.fillText(wrap(ctx, s.seller, W - 300)[0], 80, y - 4);
    ctx.font = '42px "Gochi Hand", cursive'; ctx.fillStyle = NAVY;
    const note = s.note ? `“${s.note}”` : 'No note';
    wrap(ctx, note, W - 300).slice(0, 3).forEach((l, j) => ctx.fillText(l, 80, y + 50 + j * 44));
  });
  return c;
}


/* Driver ----------------------------------------------------------------------------- */
const nextFrame = () => new Promise((r) => requestAnimationFrame(() => r()));
// Flipped here because WebGL ignores flipY for ImageBitmaps; handing them over costs nothing.
const bitmap = (canvas) => createImageBitmap(canvas, { imageOrientation: 'flipY' });

// Keep each canvas under ~1.8 million device pixels: sharp, but light on the GPU.
function pixelRatio(w, h) {
  let dpr = Math.min(window.devicePixelRatio || 1, 1.5);
  while (dpr > 0.8 && w * h * dpr * dpr > 1.8e6) dpr -= 0.1;
  return +dpr.toFixed(2);
}

function measure(el) {
  const r = el.getBoundingClientRect();
  return { top: r.top + window.scrollY, height: Math.max(1, r.height) };
}

// A section's box, plus the middle of the 3D stage inside it (the passport opens by that).
function boxOf(section, host) {
  const stage = measure(host);
  return { ...measure(section), middle: stage.top + stage.height / 2 };
}

let worker = null;
const hosts = {}; // kind -> { host, section, box, visible, w, h }

function post(msg, transfer) { if (worker) worker.postMessage(msg, transfer || []); }

function onScreen(box, y, vh) { return box.top - 200 < y + vh && box.top + box.height + 200 > y; }

function sendView() {
  const y = window.scrollY, vh = window.innerHeight;
  post({ type: 'view', scrollY: y, vh });
  // Draw only what is on (or near) the screen.
  Object.entries(hosts).forEach(([kind, h]) => {
    const vis = onScreen(h.box, y, vh);
    if (vis !== h.visible) { h.visible = vis; post({ type: 'visible', kind, visible: vis }); }
  });
}

function remeasure() {
  Object.entries(hosts).forEach(([kind, h]) => {
    h.box = boxOf(h.section, h.host);
    post({ type: 'box', kind, box: h.box });
    const w = h.host.clientWidth, hh = h.host.clientHeight;
    if (w && hh && (w !== h.w || hh !== h.h)) { h.w = w; h.h = hh; post({ type: 'resize', kind, w, h: hh, dpr: pixelRatio(w, hh) }); }
  });
  sendView();
}

function attach(kind, host, section) {
  const canvas = document.createElement('canvas');
  host.appendChild(canvas);
  const w = host.clientWidth, h = host.clientHeight;
  const box = boxOf(section, host);
  const visible = onScreen(box, window.scrollY, window.innerHeight);
  hosts[kind] = { host, section, box, visible, w, h };
  return { offscreen: canvas.transferControlToOffscreen(), w, h, dpr: pixelRatio(w, h), box, visible };
}

async function startHero(host, workerReady) {
  let books = [];
  try { books = JSON.parse(host.dataset.books || '[]'); } catch (e) {}
  const fallback = [
    { title: 'Your next course book', author: 'Listed by a student', code: 'CS201', tint: 'sky' },
    { title: 'Last term, still good', author: 'BookLoop', code: 'MATH101', tint: 'lilac' },
    { title: 'Free to a good home', author: 'BookLoop', code: 'PHY102', tint: 'coral' },
  ];
  while (books.length < 3) books.push(fallback[books.length]);
  const mobile = window.matchMedia('(max-width: 991.98px)').matches;
  books = books.slice(0, window.matchMedia('(max-width: 767.98px)').matches ? 3 : 5);

  // One jacket per frame, so drawing never adds up to a long task.
  const drawn = [];
  for (let i = 0; i < books.length; i++) {
    const b = books[i];
    drawn.push({ cover: await bitmap(drawCover(b, i)), spine: await bitmap(drawSpine(b)), color: (PALETTE[b.tint] || PALETTE.sky)[0] });
    await nextFrame();
  }
  const side = await bitmap(drawPages(false));
  const top = await bitmap(drawPages(true));

  // Desktop: the canvas covers the right part of the hero, where the books are.
  // Spots are [x, y] as fractions of the canvas (-0.5..0.5), then tilt x, tilt y, depth.
  const spots = mobile
    ? [[-0.24, 150, -12, 24, 0], [0.24, 165, 10, -26, 0.8], [0.0, 125, -18, 10, -1.2], [0.36, 120, 14, -10, -2], [-0.36, 130, -8, 30, -3]]
    : [[0.157, 0.18, -12, 22, 0.6], [0.357, -0.12, 8, -28, 1], [0.0, -0.36, -20, 40, -1], [0.429, 0.4, 14, -10, -2], [-0.129, 0.42, -8, 30, -3]];

  await workerReady;
  const hero = host.closest('.hero') || host;
  // Phones: the next section's wave covers the end of the hero, so the books sit that much higher.
  if (mobile) { const wave = parseFloat(getComputedStyle(hero).paddingBottom) - 300; spots.forEach((s) => { s[1] += wave; }); }
  const a = attach('hero', host, hero);
  const transfer = [a.offscreen, side, top];
  drawn.forEach((d) => transfer.push(d.cover, d.spine));
  post({ type: 'init', kind: 'hero', canvas: a.offscreen, w: a.w, h: a.h, dpr: a.dpr, box: a.box, visible: a.visible,
         books: drawn, side, top, spots, mobile, reduced }, transfer);
}

async function startPassport(host, workerReady) {
  let book = null, stamps = [];
  try { book = JSON.parse(host.dataset.book || 'null'); stamps = JSON.parse(host.dataset.stamps || '[]'); } catch (e) {}
  const info = { title: book ? book.title : 'BookLoop', author: book ? book.author : '', code: book ? book.code : 'CS201', tint: 'lime' };
  const page = await bitmap(drawPassportPage(book, stamps)); await nextFrame();
  const cover = await bitmap(drawCover(info, 0)); await nextFrame();
  const spine = await bitmap(drawSpine(info));
  const side = await bitmap(drawPages(false));
  const top = await bitmap(drawPages(true));
  await workerReady;
  const a = attach('passport', host, host.closest('section') || host);
  post({ type: 'init', kind: 'passport', canvas: a.offscreen, w: a.w, h: a.h, dpr: a.dpr, box: a.box, visible: a.visible,
         page, cover, spine, side, top, reduced,
         mobile: window.matchMedia('(max-width: 991.98px)').matches }, [a.offscreen, page, cover, spine, side, top]);
}

(async function boot() {
  const liftCurtain = window.bookloop3dReady || (() => {});
  if (!supported()) { liftCurtain(); return; } // the passport keeps its plain list; the hero stays as it is

  // Start the worker straight away, so three.js downloads and compiles on its own thread
  // while the page is still loading behind the loading screen.
  // Usually already created in <head> by the layout; otherwise create it now.
  worker = window.bookloopWorker || new Worker(new URL('./books3d-worker.js', import.meta.url), { type: 'module' });
  let workerUp;
  const workerReady = new Promise((r) => (workerUp = r));
  if (worker.bookloopHello) workerUp();
  // Resolved once a scene is drawn and ready to move (or has failed: never wait for it).
  const done = {};
  const built = { hero: new Promise((r) => (done.hero = r)), passport: new Promise((r) => (done.passport = r)) };
  worker.onmessage = (e) => {
    const m = e.data;
    // Opened scrolled down: the hero isn't being drawn, so it has no warm-up to wait for.
    if (m.type === 'warm' || m.type === 'error' || (m.type === 'ready' && (m.kind === 'passport' || !hosts.hero.visible))) done[m.kind]?.();
    if (m.type === 'hello') workerUp();
    if (m.type === 'ready' && m.kind === 'passport' && hosts.passport) hosts.passport.host.classList.add('has-3d');
    if (m.type === 'error') console.warn('BookLoop 3D (' + m.kind + ') off:', m.message);
  };
  worker.onerror = (e) => console.warn('BookLoop 3D worker failed:', e.message);

  await fontsReady(); // the jackets are drawn with the site's fonts

  window.addEventListener('scroll', sendView, { passive: true });
  window.addEventListener('resize', remeasure);
  window.addEventListener('load', remeasure);
  new ResizeObserver(() => remeasure()).observe(document.body);
  window.addEventListener('pointermove', (e) => {
    post({ type: 'pointer', x: (e.clientX / window.innerWidth - 0.5) * 2, y: (e.clientY / window.innerHeight - 0.5) * 2 });
  }, { passive: true });

  // Jackets are drawn while three.js is still downloading; they are sent once the worker is up.
  const heroHost = document.querySelector('[data-hero-3d]');
  if (heroHost) await startHero(heroHost, workerReady).catch((e) => { console.warn('BookLoop hero 3D off:', e); done.hero(); });
  else done.hero();

  // The passport is further down the page, but it is built behind the loading screen too, so
  // nothing heavy is left to do while the books are moving.
  const passportHost = document.querySelector('[data-passport-3d]');
  if (passportHost) await startPassport(passportHost, workerReady).catch((e) => { console.warn('BookLoop passport 3D off:', e); done.passport(); });
  else done.passport();
  sendView();

  // Everything is loaded: the books start flying in, and the loading screen lifts a moment
  // later, so they are already there when the page shows.
  await Promise.all([built.hero, built.passport]);
  post({ type: 'go', kind: 'hero' });
  setTimeout(liftCurtain, 350);
})();
