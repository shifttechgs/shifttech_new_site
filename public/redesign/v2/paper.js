/* ShiftTech redesign v2: "paper to system" hero.
 *
 * A pinned scroll scene in plain DOM + CSS 3D. The section is several screens tall;
 * its stage sticks to the viewport while scroll progress drives a chapter value c:
 *   c = 0      the desk: paperwork everywhere, the headline (paper can be dragged)
 *   c = k      project k: its document lifts off the pile, turns over in the air and
 *              is the system that replaced it; the one before goes to a neat stack
 *   c = N + 1  the closing: the six systems laid out side by side, the paper gone
 * Scroll holds briefly on each chapter so it settles before the next one starts.
 * Loose paper (sticky notes, receipts…) blows off the desk a piece at a time.
 * Reduced motion: the section is one static screen (.pp--static).
 */
(() => {
    const root = document.querySelector('.pp');
    if (!root) return;
    const stage = root.querySelector('.pp__stage');
    const desk = root.querySelector('.pp__desk');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduced) { root.classList.add('pp--static'); return; }

    const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const lerp = (a, b, t) => a + (b - a) * t;
    const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };
    const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
    function rand(seed) { return () => { seed = (seed * 16807) % 2147483647; return (seed - 1) / 2147483646; }; }

    const docs = [...root.querySelectorAll('.pp__sheet[data-project]')]
        .sort((a, b) => a.dataset.project - b.dataset.project)
        .map((el) => ({ el, kind: 'doc' }));
    const loose = [...root.querySelectorAll('.pp__sheet[data-filler]')].map((el) => ({ el, kind: 'loose' }));
    const sheets = [...loose, ...docs];
    const N = docs.length;
    const LAST = N + 1;
    const copies = [...root.querySelectorAll('.pp__copy')];
    const nowEl = root.querySelector('.pp__now');
    const labelEl = root.querySelector('.pp__label');

    sheets.forEach((s, i) => {
        s.paper = s.el.querySelector('.pp__paper');
        s.dx = 0; s.dy = 0; s.vx = 0; s.vy = 0;   // where the visitor has dragged it
        s.seed = i * 1.7 + 0.3;
        s.z = i;                                  // stacking order on the desk
    });

    /* ---------- layout: where everything sits, recomputed on resize ---------- */
    let W = 0, H = 0, portrait = false, small = false;
    const PAPER_W = 300, SCREEN_W = 520;

    function layout() {
        W = stage.clientWidth; H = stage.clientHeight;
        portrait = W < 760 || W / H < 0.9;
        small = W < 760;
        const r = rand(20261204);
        const k = small ? 0.62 : clamp(W / 1440, 0.72, 1.15);   // paper scale on the desk

        // the pile: project documents in a loose cluster, loose paper spread around it
        const cx = portrait ? W * 0.5 : W * 0.68, cy = portrait ? H * 0.25 : H * 0.5;
        const sx = portrait ? W * 0.34 : W * 0.2, sy = portrait ? H * 0.14 : H * 0.28;
        docs.forEach((s, i) => {
            const a = (i / N) * Math.PI * 2 + r() * 0.8;
            const d = 0.35 + r() * 0.6;
            s.pile = { x: cx + Math.cos(a) * sx * d, y: cy + Math.sin(a) * sy * d, r: (r() - 0.5) * 34, s: k };
        });
        loose.forEach((s, i) => {
            // around the edges of the cluster, some hanging off the screen; kept off the copy column
            const a = (i / loose.length) * Math.PI * 2 + r() * 0.6;
            const d = 0.9 + r() * 0.55;
            let x = cx + Math.cos(a) * sx * 1.45 * d, y = cy + Math.sin(a) * sy * 1.35 * d;
            if (!portrait) x = Math.max(x, W * 0.47 + r() * W * 0.04);
            s.pile = { x, y, r: (r() - 0.5) * 50, s: k };
            // it leaves in its own direction, at its own moment in the journey
            const out = Math.atan2(y - cy, x - cx) + (r() - 0.5) * 0.6;
            s.exit = { at: 0.25 + (i / loose.length) * (N - 0.4) + r() * 0.3, x: Math.cos(out), y: Math.sin(out), r: (r() - 0.5) * 140 };
        });
        // project docs on top of the loose paper, in reverse order so the first project is on top
        docs.forEach((s, i) => { s.z = 100 + (N - i); });

        // the document in focus, turned over: the system, large
        const activeW = portrait ? W * 0.9 : Math.min(W * 0.5, 820);
        docs.forEach((s) => {
            s.active = { x: portrait ? W * 0.5 : W * 0.69, y: portrait ? H * 0.3 : H * 0.47, s: activeW / SCREEN_W };
        });
        // finished ones: a tidy stack in the corner
        const stackW = portrait ? W * 0.22 : Math.min(W * 0.1, 150);
        docs.forEach((s, i) => {
            s.stack = {
                x: portrait ? W * 0.84 - i * 3 : W * 0.88 - i * 4,
                y: portrait ? H * 0.53 - i * 5 : H * 0.79 - i * 6,
                r: (i % 2 ? 1 : -1) * (1 + i * 0.6), s: stackW / SCREEN_W,
            };
        });
        // the closing: all six side by side (3 x 2, or 2 x 3 on a phone)
        const cols = portrait ? 2 : 3;
        const gw = portrait ? W * 0.88 : Math.min(W * 0.5, 860);
        const gap = portrait ? 10 : 18;
        const cell = (gw - gap * (cols - 1)) / cols;
        const cellH = cell * (7 / 12) + 26 * (cell / SCREEN_W);
        const rows = Math.ceil(N / cols);
        const gx = portrait ? W * 0.5 : W * 0.69, gy = portrait ? H * 0.3 : H * 0.47;
        docs.forEach((s, i) => {
            const c = i % cols, rr = Math.floor(i / cols);
            s.grid = {
                x: gx - gw / 2 + cell / 2 + c * (cell + gap),
                y: gy - ((rows - 1) * (cellH + gap)) / 2 + rr * (cellH + gap),
                s: cell / SCREEN_W,
            };
        });
    }

    /* ---------- scroll -> chapter ---------- */
    let cTarget = 0, c = 0, progress = 0;
    function readScroll() {
        const range = root.offsetHeight - innerHeight;
        progress = clamp(-root.getBoundingClientRect().top / Math.max(1, range));
        // hold on each chapter: the middle of each step moves, its ends rest
        const raw = progress * LAST;
        const k = Math.min(LAST - 1, Math.floor(raw));
        cTarget = k + smooth(0.2, 0.8, raw - k);
        if (raw >= LAST) cTarget = LAST;
    }

    let shown = -1;
    function setChapter(k) {
        if (k === shown) return;
        shown = k;
        copies.forEach((el) => {
            const on = Number(el.dataset.chapter) === k;
            el.classList.toggle('is-active', on);
            el.toggleAttribute('inert', !on);
            el.setAttribute('aria-hidden', String(!on));
        });
        if (nowEl) nowEl.textContent = String(k >= 1 && k <= N ? k : k > N ? N : 0).padStart(2, '0');
        if (labelEl) labelEl.textContent = (copies.find((el) => Number(el.dataset.chapter) === k) || {}).dataset?.label || '';
        docs.forEach((s, i) => s.el.classList.toggle('is-open', k === i + 1 || k === LAST));
    }

    /* ---------- dragging the paper (desk only, fine pointer) ---------- */
    let held = null, topZ = 200, px = 0, py = 0, pt = 0;
    if (finePointer) {
        desk.addEventListener('pointerdown', (e) => {
            if (c > 0.35) return;
            const el = e.target.closest('.pp__sheet');
            if (!el) return;
            held = sheets.find((s) => s.el === el);
            if (!held) return;
            e.preventDefault();
            held.el.setPointerCapture(e.pointerId);
            held.el.classList.add('is-held');
            held.z = ++topZ;
            px = e.clientX; py = e.clientY; pt = performance.now();
            held.vx = held.vy = 0;
        });
        desk.addEventListener('pointermove', (e) => {
            if (!held) return;
            const now = performance.now(), dt = Math.max(8, now - pt);
            const mx = e.clientX - px, my = e.clientY - py;
            held.dx += mx; held.dy += my;
            held.vx = (mx / dt) * 16; held.vy = (my / dt) * 16;
            px = e.clientX; py = e.clientY; pt = now;
        });
        const drop = () => {
            if (!held) return;
            held.el.classList.remove('is-held');
            held = null;
        };
        desk.addEventListener('pointerup', drop);
        desk.addEventListener('pointercancel', drop);
    }

    /* ---------- one frame ---------- */
    const put = (s, x, y, z, rz, ry, rx, sc, lift, shade, opacity) => {
        s.el.style.transform =
            `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, ${z.toFixed(1)}px) rotateZ(${rz.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) rotateX(${rx.toFixed(2)}deg) scale(${sc.toFixed(4)})`;
        s.el.style.setProperty('--lift', lift.toFixed(3));
        s.el.style.setProperty('--shade', shade.toFixed(3));
        s.el.style.opacity = opacity < 1 ? opacity.toFixed(3) : '';
        s.el.style.visibility = opacity <= 0.001 ? 'hidden' : '';
    };

    function frame(t) {
        requestAnimationFrame(frame);
        c += (cTarget - c) * 0.1;
        if (Math.abs(cTarget - c) < 0.0005) c = cTarget;
        setChapter(Math.round(c));

        // paper let go of keeps sliding a little, then settles
        for (const s of sheets) {
            if (s === held) continue;
            if (Math.abs(s.vx) + Math.abs(s.vy) > 0.02) {
                s.dx += s.vx; s.dy += s.vy; s.vx *= 0.9; s.vy *= 0.9;
            }
        }

        const draft = (s) => Math.sin(t * 0.0004 + s.seed * 3) * 0.5;   // paper stirring in a draft

        for (const s of loose) {
            const e = ease(smooth(s.exit.at, s.exit.at + 0.7, c));
            const dist = Math.max(W, H) * 0.9 * e;
            const x = s.pile.x + s.dx + s.exit.x * dist;
            const y = s.pile.y + s.dy + s.exit.y * dist - Math.sin(e * Math.PI) * 60;
            const lift = Math.max(Math.sin(e * Math.PI), s === held ? 1 : 0);
            put(s, x, y, lift * 160, s.pile.r + draft(s) + e * s.exit.r, e * 40, -e * 30, s.pile.s * (1 + lift * 0.06), lift, 0, 1 - smooth(0.55, 1, e));
            s.el.style.zIndex = s.z;
        }

        docs.forEach((s, i) => {
            const k = i + 1;
            const a = smooth(k - 0.85, k - 0.08, c);   // off the pile, turned over, in focus
            const b = smooth(k + 0.12, k + 0.8, c);    // on to the stack
            const f = smooth(N + 0.2, N + 0.95, c);    // the closing layout
            const ea = ease(a), eb = ease(b), ef = ease(f);

            // pile -> active, along an arc: up toward the viewer, then into place
            let x = lerp(s.pile.x + s.dx, s.active.x, ea);
            let y = lerp(s.pile.y + s.dy, s.active.y, ea) - Math.sin(a * Math.PI) * H * 0.08;
            let sc = lerp(s.pile.s, s.active.s, ea);
            let rz = lerp(s.pile.r + draft(s) * (1 - a), 0, ea);
            let z = Math.sin(a * Math.PI) * 260;
            // the turn: a little lift first, then over; a touch of bend while it's edge-on
            const flip = ease(smooth(0.15, 0.85, a));
            const ry = 180 * flip;
            const rx = -Math.sin(flip * Math.PI) * 16;
            const shade = Math.sin(flip * Math.PI) * 0.45;

            // active -> stack
            x = lerp(x, s.stack.x, eb); y = lerp(y, s.stack.y, eb) - Math.sin(b * Math.PI) * 30;
            sc = lerp(sc, s.stack.s, eb); rz = lerp(rz, s.stack.r, eb); z += Math.sin(b * Math.PI) * 120;
            // stack -> the closing layout
            x = lerp(x, s.grid.x, ef); y = lerp(y, s.grid.y, ef);
            sc = lerp(sc, s.grid.s, ef); rz = lerp(rz, 0, ef); z += Math.sin(f * Math.PI) * 80;

            const lift = Math.max(Math.sin(a * Math.PI), s === held ? 1 : 0, (1 - b) * a * 0.6);
            put(s, x, y, z, rz, ry, rx, sc, lift, shade, 1);
            // stacking: the one in flight is on top; stacked ones in order; the pile beneath
            s.el.style.zIndex = a > 0.02 && b < 0.98 ? 1000 : b >= 0.98 ? 500 + k : s.z;
        });

        stage.style.setProperty('--lamp', (1 - smooth(1, LAST, c) * 0.5).toFixed(3));
        stage.style.setProperty('--e', smooth(0.965, 1, progress).toFixed(4));
    }

    layout();
    readScroll();
    c = cTarget;
    addEventListener('scroll', readScroll, { passive: true });
    addEventListener('resize', () => { layout(); readScroll(); }, { passive: true });
    requestAnimationFrame(frame);
})();
