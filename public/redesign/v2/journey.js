/* ShiftTech redesign v2: the journey section and the services rows.
 *
 * Journey (.jr): pinned for a couple of screens. Scroll walks a customer down the
 * timeline, stop by stop, while the road's centre dashes run towards us. The line under
 * it says which half we are in: the website before the enquiry, the system after it.
 *
 * Services (.sv): rows draw in as they arrive; on desktop a shot of the work follows
 * the pointer over the list.
 *
 * Plain JS, no build step. Reduced motion: the journey shows complete, nothing moves.
 */
(() => {
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };

    /* ---------------- the journey ---------------- */
    const jr = document.querySelector('.jr');
    if (jr) {
        const stage = jr.querySelector('.jr__stage');
        const stops = [...jr.querySelectorAll('.jr__stops li')];
        const fill = jr.querySelector('.jr__track b');
        const dot = jr.querySelector('.jr__head-dot');
        const line = jr.querySelector('.jr__line');
        const now = jr.querySelector('.jr__now-v');
        const railFill = jr.querySelector('.jr__rail-fill');
        const dashes = jr.querySelector('.jr__dashes');
        const gate = stops.findIndex((li) => li.classList.contains('jr__gate'));
        const NS = 'http://www.w3.org/2000/svg';

        // the centre dashes, in perspective: each one runs from the horizon to the bottom edge
        const VP = { x: 720, y: 380 }, N = 9;
        const ds = Array.from({ length: N }, () => {
            const l = document.createElementNS(NS, 'line');
            dashes.appendChild(l);
            return l;
        });
        const drawDashes = (offset) => {
            for (let i = 0; i < N; i++) {
                const t0 = ((i + offset) % N) / N;                 // 0 at the horizon, 1 at our feet
                const y0 = VP.y + (900 - VP.y) * t0 * t0;
                const y1 = VP.y + (900 - VP.y) * Math.min(1, (t0 + 0.045)) ** 2;
                ds[i].setAttribute('x1', VP.x); ds[i].setAttribute('x2', VP.x);
                ds[i].setAttribute('y1', y0.toFixed(1)); ds[i].setAttribute('y2', y1.toFixed(1));
                ds[i].style.opacity = (0.15 + t0 * 0.6).toFixed(3);
                ds[i].style.strokeWidth = (1 + t0 * 3).toFixed(2);
            }
        };

        let side = 'a', p = 0, run = 0, last = performance.now(), visible = false;
        new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { threshold: 0 }).observe(jr);

        const progress = () => {
            const r = jr.getBoundingClientRect();
            const span = jr.offsetHeight - innerHeight;
            return span > 0 ? clamp(-r.top / span) : 1;
        };

        const place = (t) => {
            // the walk: first stop lit at the start, the last at about 85% of the scroll
            const walk = smooth(0.08, 0.85, t);
            const n = stops.length - 1;
            const at = walk * n;
            stops.forEach((li, i) => {
                li.classList.toggle('is-on', i <= at + 0.001);
                li.classList.toggle('is-here', Math.round(at) === i);
            });
            // the track runs from the first stop's centre to the last's
            const a = stops[0].getBoundingClientRect(), b = stops[n].getBoundingClientRect();
            const lr = line.getBoundingClientRect();
            const x0 = a.left + a.width / 2 - lr.left, x1 = b.left + b.width / 2 - lr.left;
            line.style.setProperty('--x0', x0.toFixed(1) + 'px');
            line.style.setProperty('--x1', x1.toFixed(1) + 'px');
            fill.style.transform = `scaleX(${walk.toFixed(4)})`;
            dot.style.translate = `${((x1 - x0) * walk).toFixed(1)}px 0`;
            const s = at >= gate ? 'b' : 'a';
            if (s !== side) {
                side = s;
                now.classList.add('is-swap');
                setTimeout(() => { now.textContent = now.dataset[side]; now.classList.remove('is-swap'); }, 220);
                jr.classList.toggle('is-after', side === 'b');
            }
            if (railFill) railFill.style.transform = `scaleY(${t.toFixed(4)})`;
            jr.style.setProperty('--in', smooth(0, 0.1, t).toFixed(3));
        };

        if (reduced) {
            jr.classList.add('jr--still');
            drawDashes(0);
            requestAnimationFrame(() => place(1));
        } else {
            const frame = (time) => {
                requestAnimationFrame(frame);
                const dt = Math.min(64, time - last); last = time;
                if (!visible) return;
                const t = progress();
                const moved = t - p; p = t;
                // the dashes run with the scroll, and drift a little on their own
                run += dt * 0.00035 + Math.max(0, moved) * 22;
                drawDashes(run % N);
                place(t);
            };
            requestAnimationFrame(frame);
        }
        void stage;
    }


    /* ---------------- selected work: a sideways track, pinned, into Services ---------------- */
    const pj = document.querySelector('.pj');
    if (pj) {
        const track = pj.querySelector('.pj__track');
        const reveals = [...pj.querySelectorAll('.pj__card, .pj__end')];
        const cards = [...pj.querySelectorAll('.pj__card')];
        const bar = pj.querySelector('.pj__bar b');
        const barN = pj.querySelector('.pj__bar-n');
        const rail = pj.querySelector('.pj__rail-fill');
        if (reduced) {
            pj.classList.add('pj--still');
        } else {
            let dist = 0, seen = false, x = 0;
            // the section is as tall as the track is wide, so a screen of scroll moves a screen sideways
            const size = () => {
                dist = Math.max(0, track.scrollWidth - innerWidth);
                pj.style.height = (innerHeight + dist * 1.05 + innerHeight * 0.25) + 'px';
            };
            size();
            addEventListener('resize', size, { passive: true });
            addEventListener('load', size);
            new IntersectionObserver(([e]) => { seen = e.isIntersecting; }, { threshold: 0 }).observe(pj);
            const tick = () => {
                requestAnimationFrame(tick);
                if (!seen) return;
                const r = pj.getBoundingClientRect();
                const span = pj.offsetHeight - innerHeight;
                // a short hold at the start, then sideways, then a short hold at the end
                const t = span > 0 ? clamp(-r.top / span) : 0;
                const move = smooth(0.04, 0.9, t);
                x += (move * dist - x) * 0.14;
                track.style.transform = `translate3d(${(-x).toFixed(1)}px, 0, 0)`;
                // each card reveals as it comes in from the right edge
                for (const el of reveals) {
                    const b = el.getBoundingClientRect();
                    const v = clamp((innerWidth - b.left) / (innerWidth * 0.55));   // 0 at the right edge, 1 once well in
                    el.style.setProperty('--r', (1 - smooth(0, 1, v)).toFixed(4));
                }
                if (bar) bar.style.transform = `scaleX(${move.toFixed(4)})`;
                if (rail) rail.style.transform = `scaleY(${t.toFixed(4)})`;
                if (barN) {
                    // the card nearest the middle of the screen
                    let best = 0, bd = Infinity;
                    cards.forEach((c, i) => { const b = c.getBoundingClientRect(); const d = Math.abs(b.left + b.width / 2 - innerWidth / 2); if (d < bd) { bd = d; best = i; } });
                    barN.textContent = String(best + 1).padStart(2, '0') + ' / ' + String(cards.length).padStart(2, '0');
                }
            };
            requestAnimationFrame(tick);
        }
    }

    /* ---------------- services: rows draw in, a shot follows the pointer ---------------- */
    const sv = document.querySelector('.sv');
    if (sv) {
        const rows = [...sv.querySelectorAll('.sv__row')];
        const head = sv.querySelector('.sv__head');
        if (reduced || !('IntersectionObserver' in window)) {
            rows.forEach((r) => r.classList.add('is-in'));
            head && head.classList.add('is-in');
        } else {
            const io = new IntersectionObserver((es) => es.forEach((e) => {
                if (!e.isIntersecting) return;
                e.target.classList.add('is-in');
                io.unobserve(e.target);
            }), { rootMargin: '0px 0px -10% 0px', threshold: 0.2 });
            rows.forEach((r, i) => { r.style.setProperty('--i', i); io.observe(r); });
            head && io.observe(head);
        }

        const float = sv.querySelector('.sv__float');
        const img = float && float.querySelector('img');
        if (float && fine && !reduced) {
            let x = 0, y = 0, tx = 0, ty = 0, on = false, raf = 0;
            const tick = () => {
                x += (tx - x) * 0.16; y += (ty - y) * 0.16;
                const tilt = Math.max(-8, Math.min(8, (tx - x) * 0.08));
                float.style.transform = `translate3d(${x.toFixed(1)}px, ${y.toFixed(1)}px, 0) rotate(${tilt.toFixed(2)}deg)`;
                raf = on || Math.abs(tx - x) > 0.5 ? requestAnimationFrame(tick) : 0;
            };
            const list = sv.querySelector('.sv__list');
            list.addEventListener('pointermove', (e) => {
                tx = e.clientX; ty = e.clientY;
                if (!raf) raf = requestAnimationFrame(tick);
            }, { passive: true });
            sv.querySelectorAll('.sv__link').forEach((a) => {
                a.addEventListener('pointerenter', (e) => {
                    if (!on) { x = tx = e.clientX; y = ty = e.clientY; }
                    on = true;
                    if (img.getAttribute('src') !== a.dataset.shot) img.src = a.dataset.shot;
                    float.classList.add('is-on');
                    if (!raf) raf = requestAnimationFrame(tick);
                });
            });
            list.addEventListener('pointerleave', () => { on = false; float.classList.remove('is-on'); });
        }
    }
})();
