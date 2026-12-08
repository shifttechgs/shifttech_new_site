/* ShiftTech redesign v2: one world for the 3D sections.
 *
 * - Smooth, inertial scrolling for the whole page (Lenis), driven by the same clock as
 *   the 3D, so the scenes glide instead of stepping. Off for reduced motion and touch
 *   (touch keeps the phone's own scrolling).
 * - One WebGL renderer on one fixed canvas behind the page. Each 3D section (the drum
 *   hero, the globe) is drawn into its own stage's rectangle on screen, so the two
 *   scenes can share the screen while one hands over to the other. Half the graphics
 *   memory of two canvases, and one frame loop.
 * - The hand-over: the drum collapses into a point of light at the end of the hero;
 *   as the globe section rises, the light travels down and lands on Cape Town.
 *
 * Source: resources/js/redesign/world.js   Build: npm run build:3d
 */
import Lenis from 'lenis';
import { WebGLRenderer, SRGBColorSpace, Color } from 'three';
import { createDrum, report } from './drum.js';
import { createGlobe } from './globe.js';

const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
const lerp = (a, b, t) => a + (b - a) * t;
const ease = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

const html = document.documentElement;
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
const drumRoot = document.querySelector('.dr');
const globeRoot = document.querySelector('.gl');

/* ---------------- smooth scrolling ---------------- */
let lenis = null;
if (!reduced) {
    lenis = new Lenis({ lerp: 0.1, wheelMultiplier: 1, anchors: true, autoRaf: false });   // Lenis defaults, as on lpas.com
    window.lenis = lenis;
}

/* ---------------- the renderer ---------------- */
let renderer = null;
if (drumRoot || globeRoot) {
    const canvas = document.createElement('canvas');
    canvas.className = 'world';
    canvas.setAttribute('aria-hidden', 'true');
    try {
        renderer = new WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
        document.body.prepend(canvas);
        renderer.outputColorSpace = SRGBColorSpace;
        renderer.autoClear = false;
        html.classList.add('has-world');
    } catch {
        renderer = null;
        drumRoot && drumRoot.classList.add('dr--static');
        globeRoot && globeRoot.classList.add('gl--static');
        report(1);
    }
}

// the light that carries the hero down to Cape Town
const light = document.createElement('div');
light.className = 'world-light';
light.setAttribute('aria-hidden', 'true');
document.body.append(light);
const handoff = { t: 1 };

const sections = [];
if (renderer) {
    if (drumRoot) sections.push(createDrum(drumRoot, { renderer, reduced }));
    if (globeRoot && !reduced) sections.push(createGlobe(globeRoot, { renderer, handoff }));
    else if (globeRoot) globeRoot.classList.add('gl--static');
}
const drum = drumRoot && sections.find((s) => s.root === drumRoot);
const globe = globeRoot && sections.find((s) => s.root === globeRoot);

let inset = 12, radius = 48;
const readTokens = () => {
    const cs = getComputedStyle(html);
    const num = (name, fallback) => { const n = parseFloat(cs.getPropertyValue(name)); return Number.isNaN(n) ? fallback : n; };
    inset = num('--inset', inset);
    radius = num('--r-panel', radius);
};
const resize = () => {
    if (!renderer) return;
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    renderer.setSize(innerWidth, innerHeight, false);
    readTokens();
};
addEventListener('resize', resize, { passive: true });
resize();

const bg = new Color();
let last = performance.now();
function frame(now) {
    requestAnimationFrame(frame);
    const dt = Math.min(64, now - last);
    last = now;
    if (lenis) lenis.raf(now);
    if (!renderer) return;

    const W = innerWidth, H = innerHeight;
    renderer.setScissorTest(false);
    renderer.setClearColor(0x000000, 0);
    renderer.clear();

    let drawn = 0;
    for (const s of sections) {
        const r = s.stage.getBoundingClientRect();
        if (r.bottom <= 0 || r.top >= H || r.width === 0) continue;
        s.update(now, dt, r);
        // draw this scene into its stage's rectangle (y counts up from the bottom in WebGL)
        const x = r.left, y = H - r.bottom;
        renderer.setViewport(x, y, r.width, r.height);
        renderer.setScissor(x, y, r.width, r.height);
        renderer.setScissorTest(true);
        bg.set(s.out && s.out.background ? s.out.background : s.background ?? 0x000000);
        renderer.setClearColor(bg, 1);
        renderer.clear();
        renderer.render(s.scene, s.camera);
        drawn++;
    }

    // the globe's stage folds into a rounded panel at its end: fold the canvas with it
    if (globe) {
        const r = globe.stage.getBoundingClientRect();
        const e = globe.out.fold;
        renderer.domElement.style.clipPath = e > 0 && r.top < H && r.bottom > 0
            ? `inset(${r.top + e * inset}px ${W - r.right + e * inset}px ${H - r.bottom + e * inset}px ${r.left + e * inset}px round ${e * radius}px)`
            : '';
    }

    // the hand-over: from the collapsed drum to Cape Town as the globe section rises
    if (drum && globe) {
        const gr = globe.stage.getBoundingClientRect();
        const t = clamp(1 - gr.top / H);            // 0: globe still below the screen, 1: its stage has arrived
        handoff.t = t;
        const on = drum.out.light * (t < 1 ? 1 : 0);
        if (on > 0.001) {
            const k = ease(t);
            const x = lerp(drum.out.x, globe.out.x || drum.out.x, k);
            const y = lerp(drum.out.y, globe.out.y || drum.out.y, k);
            light.style.translate = `${x.toFixed(1)}px ${y.toFixed(1)}px`;
            light.style.opacity = on.toFixed(3);
            light.style.scale = (1 + Math.sin(k * Math.PI) * 0.8 - k * 0.4).toFixed(3);
        } else {
            light.style.opacity = '0';
        }
    } else {
        handoff.t = 1;
    }
    void drawn;
}
requestAnimationFrame(frame);
