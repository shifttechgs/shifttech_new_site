/* ShiftTech redesign v2: photo hero motion.
 *
 * The hero is about two screens tall and its stage sticks to the viewport.
 * Scroll progress (0..1) drives it:
 *   - the photo pushes in slowly toward the mountain,
 *   - the copy lifts and fades, the scroll hint goes first,
 *   - near the end the stage folds into a rounded panel (the --e variable the CSS already uses).
 * Ambient, independent of scroll:
 *   - the city lights twinkle: bright warm points are found in the photo itself and
 *     redrawn on a canvas over it with a slow flicker,
 *   - the light from above breathes,
 *   - a fine pointer moves the photo a few pixels (parallax).
 * With reduced motion: one static screen.
 */
(() => {
    const root = document.querySelector('.orb--photo');
    if (!root) return;
    const stage = root.querySelector('.orb__stage');
    const media = root.querySelector('.orb__media');
    const img = root.querySelector('.orb__photo');
    const canvas = root.querySelector('.orb__lights');
    const copy = root.querySelector('.orb__hero');
    const hint = root.querySelector('.orb__hint');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;

    if (reduced) {
        root.classList.add('is-static');
        return;
    }

    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };

    /* ---------- scroll ---------- */
    let target = 0, p = 0;
    const readScroll = () => {
        const range = root.offsetHeight - innerHeight;
        target = clamp(-root.getBoundingClientRect().top / Math.max(1, range));
    };
    addEventListener('scroll', readScroll, { passive: true });
    addEventListener('resize', () => { readScroll(); sizeCanvas(); }, { passive: true });

    /* ---------- pointer parallax ---------- */
    let mx = 0, my = 0, mxs = 0, mys = 0;
    if (finePointer) {
        root.addEventListener('pointermove', (e) => {
            mx = (e.clientX / innerWidth - 0.5) * 2;
            my = (e.clientY / innerHeight - 0.5) * 2;
        }, { passive: true });
    }

    /* ---------- twinkling city lights ---------- */
    let lights = [];
    const g = canvas ? canvas.getContext('2d') : null;
    let cw = 0, ch = 0, dpr = 1;

    // where the photo sits inside the stage (object-fit: cover + object-position)
    const coverBox = () => {
        const W = media.clientWidth, H = media.clientHeight;
        const iw = img.naturalWidth || 1672, ih = img.naturalHeight || 941;
        const s = Math.max(W / iw, H / ih);
        const pos = getComputedStyle(img).objectPosition.split(' ').map((v) => parseFloat(v) / 100);
        const fx = isNaN(pos[0]) ? 0.5 : pos[0], fy = isNaN(pos[1]) ? 0.5 : pos[1];
        return { s, ox: (W - iw * s) * fx, oy: (H - ih * s) * fy, iw, ih };
    };

    function sizeCanvas() {
        if (!canvas) return;
        dpr = Math.min(devicePixelRatio || 1, 2);
        cw = media.clientWidth; ch = media.clientHeight;
        canvas.width = Math.round(cw * dpr);
        canvas.height = Math.round(ch * dpr);
    }

    // Find the lights in the photo: small bright warm spots in the lower part of the image.
    function findLights() {
        const SW = 560;                                   // sample width; plenty for point lights
        const SH = Math.round(SW * img.naturalHeight / img.naturalWidth);
        const c = document.createElement('canvas');
        c.width = SW; c.height = SH;
        const x = c.getContext('2d', { willReadFrequently: true });
        x.drawImage(img, 0, 0, SW, SH);
        let d;
        try { d = x.getImageData(0, 0, SW, SH).data; } catch { return []; }
        const lum = (i) => 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        const out = [];
        const y0 = Math.round(SH * 0.66);               // the city and the waterfront
        for (let y = y0; y < SH - 2; y++) {
            for (let xx = 2; xx < SW - 2; xx++) {
                const i = (y * SW + xx) * 4;
                const L = lum(i);
                if (L < 150) continue;
                if (d[i] < d[i + 2] + 20) continue;      // warm only (not the white surf or blue water)
                // a local peak: brighter than the ring around it
                let ring = 0;
                for (const [dx, dy] of [[-2, 0], [2, 0], [0, -2], [0, 2], [-2, -2], [2, 2], [-2, 2], [2, -2]]) {
                    ring += lum(((y + dy) * SW + xx + dx) * 4);
                }
                if (L - ring / 8 < 28) continue;
                out.push({
                    u: (xx + 0.5) / SW, v: (y + 0.5) / SH,
                    r: d[i] / 255, g: d[i + 1] / 255, b: d[i + 2] / 255,
                    a: Math.min(1, (L - 140) / 110),
                    f: 0.4 + Math.random() * 1.6,        // flicker speed
                    ph: Math.random() * Math.PI * 2,
                });
            }
        }
        // keep it light: at most ~420 points, spread evenly
        const step = Math.max(1, Math.ceil(out.length / 420));
        return out.filter((_, i) => i % step === 0);
    }

    function drawLights(t) {
        if (!g || !lights.length) return;
        const { s, ox, oy, iw, ih } = coverBox();
        g.setTransform(dpr, 0, 0, dpr, 0, 0);
        g.clearRect(0, 0, cw, ch);
        g.globalCompositeOperation = 'lighter';
        const rad = Math.max(1.6, s * 2.4);
        for (const L of lights) {
            // mostly steady, now and then a dip or a flare, the way lights shimmer through warm air
            const w = Math.sin(t * 0.001 * L.f + L.ph) * 0.5 + Math.sin(t * 0.0037 * L.f + L.ph * 2.1) * 0.5;
            const k = Math.max(0, w) ** 3 * 0.55 * L.a;
            if (k < 0.02) continue;
            const x = ox + L.u * iw * s, y = oy + L.v * ih * s;
            const grd = g.createRadialGradient(x, y, 0, x, y, rad * 2.2);
            const col = `${Math.round(255 * Math.min(1, L.r * 1.05))},${Math.round(255 * Math.min(1, L.g * 1.0))},${Math.round(255 * L.b * 0.85)}`;
            grd.addColorStop(0, `rgba(${col},${k.toFixed(3)})`);
            grd.addColorStop(0.35, `rgba(${col},${(k * 0.35).toFixed(3)})`);
            grd.addColorStop(1, `rgba(${col},0)`);
            g.fillStyle = grd;
            g.fillRect(x - rad * 2.2, y - rad * 2.2, rad * 4.4, rad * 4.4);
        }
    }

    const startLights = () => {
        if (!canvas) return;
        sizeCanvas();
        lights = findLights();
    };
    if (img.complete && img.naturalWidth) startLights();
    else img.addEventListener('load', startLights, { once: true });

    /* ---------- frame ---------- */
    let visible = true;
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { threshold: 0 }).observe(root);

    const frame = (t) => {
        requestAnimationFrame(frame);
        if (!visible) return;
        p += (target - p) * 0.12;
        mxs += (mx - mxs) * 0.05;
        mys += (my - mys) * 0.05;

        const push = smooth(0, 1, p);
        media.style.transform =
            `translate3d(${(-mxs * 10).toFixed(2)}px, ${(-mys * 6 - push * 18).toFixed(2)}px, 0) scale(${(1.04 + push * 0.18).toFixed(4)})`;

        const out = smooth(0.04, 0.42, p);
        copy.style.opacity = (1 - out).toFixed(3);
        copy.style.translate = `0 ${(-out * 70).toFixed(1)}px`;   // `translate`, so the CSS centring transform stays
        copy.style.visibility = out > 0.99 ? 'hidden' : '';
        if (hint) hint.style.opacity = (1 - smooth(0, 0.12, p)).toFixed(3);

        stage.style.setProperty('--glow', (0.55 + Math.sin(t * 0.0006) * 0.25 + Math.sin(t * 0.00017) * 0.2).toFixed(3));
        stage.style.setProperty('--e', smooth(0.8, 1, p).toFixed(4));
        drawLights(t);
    };

    readScroll();
    p = target;
    requestAnimationFrame(frame);
})();
