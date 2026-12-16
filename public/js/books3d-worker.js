/* BookLoop 3D, worker side. All three.js work (parsing, shaders, texture uploads, rendering)
   runs here on its own thread, so the page's main thread stays free and scrolling stays smooth.
   The page sends: an OffscreenCanvas per scene, ready-drawn jacket images, scroll and pointer. */
import * as THREE from '../vendor/three/three.module.min.js';

const view = { scrollY: 0, vh: 800, px: 0, py: 0, tpx: 0, tpy: 0 };
const scenes = new Map();
const frame = self.requestAnimationFrame
  ? (f) => self.requestAnimationFrame(f)
  : (f) => setTimeout(() => f(performance.now()), 16);
let looping = false;

/* Shared helpers ---------------------------------------------------------------- */
function makeRenderer(canvas, w, h, dpr) {
  // 'low-power' keeps WebGL on the same GPU that draws the page. On laptops with two GPUs,
  // 'high-performance' made Chrome copy every 3D frame from one GPU to the other.
  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
  renderer.setPixelRatio(dpr);
  renderer.setSize(w, h, false);
  renderer.outputColorSpace = THREE.SRGBColorSpace;
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  return renderer;
}

// Images arrive already flipped for WebGL; no mipmaps to build, uploaded right away
// (never in the middle of a scroll).
function tex(renderer, bitmap) {
  const t = new THREE.Texture(bitmap);
  t.flipY = false;
  t.colorSpace = THREE.SRGBColorSpace;
  t.generateMipmaps = false;
  t.minFilter = THREE.LinearFilter;
  t.magFilter = THREE.LinearFilter;
  t.needsUpdate = true;
  renderer.initTexture(t);
  return t;
}

function addLights(scene) {
  scene.add(new THREE.HemisphereLight(0xffffff, 0xc7b3ff, 1.5));
  const key = new THREE.DirectionalLight(0xffffff, 2.4); key.position.set(-4, 6, 8); scene.add(key);
  const rim = new THREE.DirectionalLight(0x4ed8f5, 1.2); rim.position.set(6, -2, -4); scene.add(rim);
}

function visibleSize(camera) {
  const h = 2 * Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * camera.position.z;
  return { w: h * camera.aspect, h };
}

function makeBook(renderer, b, shared, size = { w: 2.2, h: 3.0, d: 0.42 }) {
  const std = (o) => new THREE.MeshStandardMaterial({ roughness: 0.48, metalness: 0.04, ...o });
  const mats = [
    std({ map: shared.side, roughness: 0.9 }),          // +x fore-edge
    std({ map: tex(renderer, b.spine) }),                // -x spine
    std({ map: shared.top, roughness: 0.9 }),            // +y
    std({ map: shared.top, roughness: 0.9 }),            // -y
    std({ map: tex(renderer, b.cover) }),                // +z front
    std({ color: new THREE.Color(b.color).multiplyScalar(0.82) }), // -z back
  ];
  const g = new THREE.Group();
  g.add(new THREE.Mesh(new THREE.BoxGeometry(size.w, size.h, size.d), mats));
  return g;
}

/* Hero: books fly in when the page says 'go', float, tumble away with the scroll ------------------------------ */
function heroScene(m) {
  const renderer = makeRenderer(m.canvas, m.w, m.h, m.dpr);
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(34, m.w / m.h, 0.1, 100);
  camera.position.set(0, 0, 16);
  addLights(scene);
  const shared = { side: tex(renderer, m.side), top: tex(renderer, m.top) };

  const items = m.books.map((b, i) => {
    const g = makeBook(renderer, b, shared);
    scene.add(g);
    return { g, i, spin: (i % 2 ? 1 : -1) * (0.6 + i * 0.15), speed: 0.7 + (i % 3) * 0.25, phase: i * 1.7, target: new THREE.Vector3(), rot: new THREE.Euler(), vh: 1 };
  });

  const s = { renderer, scene, camera, items, box: m.box, visible: true, mobile: m.mobile, reduced: m.reduced, spots: m.spots, start: 0, go: false };
  s.layout = (w, h, dpr) => {
    renderer.setPixelRatio(dpr);
    renderer.setSize(w, h, false);
    camera.aspect = w / Math.max(1, h);
    camera.updateProjectionMatrix();
    const v = visibleSize(camera);
    // Phones: about 150 px tall books, whatever the hero height.
    const scale = s.mobile ? 150 / (h / v.h) / 3.0 : THREE.MathUtils.clamp(v.h / 11, 0.75, 1.15);
    items.forEach((it) => {
      const sp = s.spots[it.i % s.spots.length];
      // Phones: sp[1] is the distance in CSS px from the bottom of the hero, so the books
      // always sit in the empty band under the text, whatever the hero height.
      const y = s.mobile ? (-0.5 + sp[1] / Math.max(1, h)) * v.h : sp[1] * v.h;
      it.target.set(sp[0] * v.w, y, sp[4]);
      it.rot.set(THREE.MathUtils.degToRad(sp[2]), THREE.MathUtils.degToRad(sp[3]), THREE.MathUtils.degToRad(sp[2] * 0.6));
      it.g.scale.setScalar(scale);
      it.vh = v.h;
    });
  };
  s.layout(m.w, m.h, m.dpr);
  renderer.compile(scene, camera);

  const easeOut = (x) => 1 - Math.pow(1 - x, 4);
  let drewStatic = false;
  let warm = 0;
  s.tick = (t) => {
    // Warm-up: draw a few frames with the books still below the screen, so texture uploads
    // and shader setup are done before the fly-in starts. The first visible frame is smooth.
    // Then wait for 'go', which the page sends just before its loading screen lifts.
    if (!s.start && !s.reduced && warm < 4) {
      t = 0;
      if (++warm === 4) self.postMessage({ type: 'warm', kind: 'hero' });
    } else if (!s.start && !s.reduced && !s.go) return;
    else if (!s.start) s.start = t;
    const elapsed = s.start ? t - s.start : 0;
    const p = s.reduced ? 0 : THREE.MathUtils.clamp((view.scrollY - s.box.top) / s.box.height, 0, 1);
    if (!s.reduced && p > 0.96 && elapsed > 3) return; // books are off screen
    if (s.reduced && drewStatic) return;
    items.forEach((it) => {
      const k = s.reduced ? 1 : easeOut(THREE.MathUtils.clamp((elapsed - 0.1 - it.i * 0.12) / 1.3, 0, 1));
      const bob = s.reduced ? 0 : Math.sin(elapsed * it.speed + it.phase) * 0.16;
      const fromY = it.target.y - it.vh * 1.1;
      it.g.position.set(
        it.target.x + view.px * 0.25 * (it.i % 2 ? 1 : -1),
        // Desktop: books rise and tumble away with the scroll. Phones: the text is above
        // them, so they sink a little instead of rising through it.
        THREE.MathUtils.lerp(fromY, it.target.y, k) + bob + p * it.vh * (s.mobile ? -0.18 : 0.55 + it.i * 0.12),
        it.target.z
      );
      const tumble = (1 - k) * Math.PI * 1.4 * it.spin + p * Math.PI * 0.9 * it.spin;
      it.g.rotation.set(
        it.rot.x + tumble * 0.6 + view.py * 0.12 + (s.reduced ? 0 : Math.sin(elapsed * 0.5 + it.phase) * 0.05),
        it.rot.y + tumble + view.px * 0.2,
        it.rot.z + tumble * 0.3
      );
    });
    renderer.render(scene, camera);
    drewStatic = true;
  };
  return s;
}

/* Passport: a big book opens its cover as its section scrolls in --------------------------- */
function passportScene(m) {
  const renderer = makeRenderer(m.canvas, m.w, m.h, m.dpr);
  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(32, m.w / m.h, 0.1, 100);
  camera.position.set(0, 0, 13);
  addLights(scene);

  const W = 3.1, H = 4.1, D = 0.55, T = 0.09;
  let shown = 0, lastKey = '';
  const side = tex(renderer, m.side), top = tex(renderer, m.top);
  const paper = (map) => new THREE.MeshStandardMaterial({ map, roughness: 0.92 });
  const board = new THREE.MeshStandardMaterial({ color: 0xc8f43a, roughness: 0.5 });
  const boardDark = new THREE.MeshStandardMaterial({ color: 0x9fcb12, roughness: 0.55 });

  const root = new THREE.Group();
  scene.add(root);
  root.add(new THREE.Mesh(new THREE.BoxGeometry(W, H, D), [paper(side), paper(side), paper(top), paper(top), paper(tex(renderer, m.page)), paper(side)]));
  const back = new THREE.Mesh(new THREE.BoxGeometry(W + 0.16, H + 0.2, T), boardDark);
  back.position.set(0.02, 0, -D / 2 - T / 2);
  root.add(back);
  const spine = new THREE.Mesh(new THREE.BoxGeometry(T, H + 0.2, D + 2 * T),
    [boardDark, new THREE.MeshStandardMaterial({ map: tex(renderer, m.spine), roughness: 0.5 }), boardDark, boardDark, boardDark, boardDark]);
  spine.position.set(-W / 2 - T / 2 - 0.06, 0, 0);
  root.add(spine);
  const hinge = new THREE.Group();
  hinge.position.set(-W / 2 - 0.06, 0, D / 2 + T / 2);
  root.add(hinge);
  const front = new THREE.Mesh(new THREE.BoxGeometry(W + 0.16, H + 0.2, T),
    [board, board, board, board, new THREE.MeshStandardMaterial({ map: tex(renderer, m.cover), roughness: 0.45 }), new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.85 })]);
  front.position.set((W + 0.16) / 2, 0, 0);
  hinge.add(front);

  const s = { renderer, scene, camera, box: m.box, visible: false, reduced: m.reduced, fit: 1 };
  s.layout = (w, h, dpr) => {
    renderer.setPixelRatio(dpr);
    renderer.setSize(w, h, false);
    camera.aspect = w / Math.max(1, h);
    camera.updateProjectionMatrix();
    // As big as the stage allows with the whole open spread still inside it.
    s.fit = THREE.MathUtils.clamp(camera.aspect * 0.91, 0.72, 1.1);
    lastKey = '';
  };
  s.layout(m.w, m.h, m.dpr);
  renderer.compile(scene, camera);

  const ease = (x) => (x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2);
  // The cover never opens faster than this, however fast you scroll. Phones are flicked through
  // faster and show less at once, so there it opens sooner and a little quicker.
  const OPEN_SECONDS = m.mobile ? 0.95 : 1.3;
  const [opensAt, openAt] = m.mobile ? [0.95, 0.68] : [0.8, 0.45];
  let last = 0;
  s.tick = (t) => {
    // Opens as the middle of the book goes up the screen from opensAt to openAt (parts of the
    // screen's height from its top), so the whole movement happens in view.
    const middle = s.box.middle - view.scrollY;
    const raw = s.reduced ? 1 : THREE.MathUtils.clamp((view.vh * opensAt - middle) / (view.vh * (opensAt - openAt)), 0, 1);
    const dt = THREE.MathUtils.clamp(t - last, 0, 0.05);
    last = t;
    const most = dt / OPEN_SECONDS;
    shown = s.reduced ? 1 : shown + THREE.MathUtils.clamp((raw - shown) * (1 - Math.exp(-7 * dt)), -most, most);
    const k = ease(shown);
    const bob = s.reduced ? 0 : Math.sin(t * 0.8) * 0.08;
    const key = k.toFixed(4) + bob.toFixed(3);
    if (key === lastKey) return; // nothing moved: skip the draw
    lastKey = key;
    hinge.rotation.y = -k * Math.PI * 0.94;
    root.rotation.set(THREE.MathUtils.lerp(-0.55, -0.12, k), THREE.MathUtils.lerp(0.75, 0.32, k), THREE.MathUtils.lerp(0.18, 0.02, k));
    root.position.set(THREE.MathUtils.lerp(-0.2, 1.42, k) * s.fit, bob, 0);
    root.scale.setScalar(THREE.MathUtils.lerp(0.85, 1.05, k) * s.fit);
    renderer.render(scene, camera);
  };
  // First frame right away, so the book is on screen the moment it scrolls in.
  s.tick(0);
  return s;
}

/* Loop ------------------------------------------------------------------------------ */
function loop(now) {
  const t = now / 1000;
  view.px += (view.tpx - view.px) * 0.05;
  view.py += (view.tpy - view.py) * 0.05;
  let any = false;
  scenes.forEach((s) => { if (s.visible) { any = true; s.tick(t); } });
  if (any) frame(loop); else looping = false;
}
function wake() { if (!looping) { looping = true; frame(loop); } }

self.onmessage = (e) => {
  const m = e.data;
  try {
    switch (m.type) {
      case 'init': {
        const s = m.kind === 'hero' ? heroScene(m) : passportScene(m);
        s.visible = m.visible;
        scenes.set(m.kind, s);
        self.postMessage({ type: 'ready', kind: m.kind });
        wake();
        break;
      }
      case 'view':
        view.scrollY = m.scrollY; view.vh = m.vh;
        break;
      case 'pointer':
        view.tpx = m.x; view.tpy = m.y;
        break;
      case 'go': { const s = scenes.get(m.kind); if (s) { s.go = true; wake(); } break; }
      case 'box': { const s = scenes.get(m.kind); if (s) s.box = m.box; break; }
      case 'resize': { const s = scenes.get(m.kind); if (s) s.layout(m.w, m.h, m.dpr); break; }
      case 'visible': { const s = scenes.get(m.kind); if (s) { s.visible = m.visible; if (m.visible) wake(); } break; }
    }
  } catch (err) {
    self.postMessage({ type: 'error', kind: m.kind, message: String(err && err.message || err) });
  }
};

// three.js is loaded and the message handler is set: the page can send the scenes now.
self.postMessage({ type: 'hello' });
