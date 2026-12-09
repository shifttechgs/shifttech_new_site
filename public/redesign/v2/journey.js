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

    /* ---------------- how we work: the step names come to full ink in turn ---------------- */
    const hw = document.querySelector('.hw');
    if (hw) {
        const words = [...hw.querySelectorAll('.hw__word')];
        const notes = [...hw.querySelectorAll('.hw__note')];
        const rule = hw.querySelector('.hw__rule b');
        const N = words.length;
        if (reduced) {
            hw.classList.add('hw--still');
        } else {
            let seen = false, cur = 0, at = -1;
            new IntersectionObserver(([e]) => { seen = e.isIntersecting; }, { threshold: 0 }).observe(hw);
            const tick = () => {
                requestAnimationFrame(tick);
                if (!seen) return;
                const r = hw.getBoundingClientRect();
                const span = hw.offsetHeight - innerHeight;
                const t = span > 0 ? clamp(-r.top / span) : 1;
                cur += (t - cur) * 0.16;
                if (rule) rule.style.transform = `scaleX(${cur.toFixed(4)})`;
                // each step owns an equal share of the scroll
                const i = Math.min(N - 1, Math.floor(cur * N));
                if (i !== at) {
                    at = i;
                    words.forEach((w, k) => { w.classList.toggle('is-here', k === i); w.classList.toggle('is-done', k < i); });
                    notes.forEach((n, k) => n.classList.toggle('is-here', k === i));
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
            // the header plays once; each row builds as it arrives (line, picture, name, words,
            // pills one by one, price) and plays back out once it drops below the fold again,
            // the same way the project cards do. Class toggles only: no per-frame work.
            const once = new IntersectionObserver((es) => es.forEach((e) => {
                if (!e.isIntersecting) return;
                e.target.classList.add('is-in');
                once.unobserve(e.target);
            }), { rootMargin: '0px 0px -10% 0px', threshold: 0.2 });
            head && once.observe(head);
            rows.forEach((r) => r.querySelectorAll('.sv__pills i').forEach((p, j) => p.style.setProperty('--p', Math.min(j, 9))));
            const rowIn = new IntersectionObserver((es) => es.forEach((e) => {
                if (e.isIntersecting) e.target.classList.add('is-in');
            }), { rootMargin: '0px 0px -12% 0px', threshold: 0.15 });
            const rowOut = new IntersectionObserver((es) => es.forEach((e) => {
                if (!e.isIntersecting && e.boundingClientRect.top > 0) e.target.classList.remove('is-in');
            }), { threshold: 0 });
            rows.forEach((r) => { rowIn.observe(r); rowOut.observe(r); });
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
            // a row with several shots (custom software) cycles them while hovered, naming each industry
            const ftag = float.querySelector('.sv__ftag');
            let cyc = 0;
            const stopCycle = () => { clearInterval(cyc); cyc = 0; ftag && (ftag.textContent = ''); float.classList.remove('has-tag'); };
            const show = (src, tag) => {
                if (img.getAttribute('src') === src) return;
                img.classList.add('is-swap');
                setTimeout(() => { img.src = src; img.classList.remove('is-swap'); }, 160);
                if (ftag) { ftag.textContent = tag || ''; float.classList.toggle('has-tag', !!tag); }
            };
            const pre = new Set();
            sv.querySelectorAll('.sv__link').forEach((a) => {
                a.addEventListener('pointerenter', (e) => {
                    if (!on) { x = tx = e.clientX; y = ty = e.clientY; }
                    on = true;
                    stopCycle();
                    if (a.dataset.shots) {
                        const shots = a.dataset.shots.split('|'), tags = (a.dataset.tags || '').split('|');
                        shots.forEach((u) => { if (!pre.has(u)) { pre.add(u); new Image().src = u; } });
                        let k = 0;
                        img.src = shots[0]; if (ftag) { ftag.textContent = tags[0] || ''; float.classList.toggle('has-tag', !!tags[0]); }
                        cyc = setInterval(() => { k = (k + 1) % shots.length; show(shots[k], tags[k]); }, 1500);
                    } else if (img.getAttribute('src') !== a.dataset.shot) img.src = a.dataset.shot;
                    float.classList.add('is-on');
                    if (!raf) raf = requestAnimationFrame(tick);
                });
            });
            list.addEventListener('pointerleave', () => { on = false; stopCycle(); float.classList.remove('is-on'); });
        }
    }

    /* ---------------- final CTA: the form opens in a dialog ---------------- */
    const dlg = document.getElementById('ct-dialog');
    if (dlg && dlg.showModal) {
        document.querySelectorAll('[data-open-form]').forEach((b) => b.addEventListener('click', () => {
            dlg.showModal();
            dlg.scrollTop = 0;   // the form is long enough to scroll: always open at its title
            const first = dlg.querySelector('input:not([type=hidden]):not(.hp)');
            first && first.focus({ preventScroll: true });
        }));
        dlg.querySelector('[data-close-form]').addEventListener('click', () => dlg.close());
        dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });   // click outside the panel
    }

    /* ---------------- footer: the dot on the i drops in once the wordmark is on screen ---------------- */
    const fx = document.querySelector('.fx');
    if (fx) {
        if (!('IntersectionObserver' in window)) fx.classList.add('is-in');
        else {
            const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { fx.classList.add('is-in'); io.disconnect(); } }, { threshold: 0.35 });
            const word = fx.querySelector('.fx__word'); if (word) io.observe(word); else io.disconnect();
        }
    }

    /* ---------------- footer panel: the image settles as the footer arrives (after lpas) ---------------- */
    const fxPanel = document.querySelector('.fx__panel');
    const fxImg = fxPanel && fxPanel.querySelector('.fx__img');
    if (fxPanel && fxImg && !reduced) {
        let on = false, cur = 0;
        new IntersectionObserver(([e]) => { on = e.isIntersecting; }, { threshold: 0 }).observe(fxPanel);
        const tick = () => {
            requestAnimationFrame(tick);
            if (!on) return;
            const r = fxPanel.getBoundingClientRect();
            const t = clamp(1 - r.top / innerHeight);          // 0 as it enters, 1 once it fills the screen
            cur += (t - cur) * 0.12;
            fxImg.style.transform = `translate3d(0, ${((1 - cur) * -12).toFixed(2)}%, 0) scale(${(1.35 - cur * 0.35).toFixed(4)})`;
        };
        requestAnimationFrame(tick);
    }

    /* ---------------- the proof: the four values line up once ---------------- */
    const vals = document.querySelector('.sel__vals');
    if (vals) {
        if (reduced || !('IntersectionObserver' in window)) vals.classList.add('is-in');
        else {
            const io = new IntersectionObserver(([e]) => { if (e.isIntersecting) { vals.classList.add('is-in'); io.disconnect(); } }, { rootMargin: '0px 0px -12% 0px' });
            io.observe(vals);
        }
    }

    /* ---------------- cards (after lpas.com's homeHero cards) ----------------
       As on lpas's phone layout: a card plays its entrance once it is well into view (lift,
       unmask, picture settling, then the words in turn) and reverses, about twice as fast,
       when it drops back below the fold. This script only toggles .is-in; the motion is CSS
       transform and opacity, run by the compositor, so there is no per-frame work at all.
       Cards side by side arrive left to right, a beat apart (--lag). */
    const cards = [...document.querySelectorAll('.sel__item, .ins__lead, .ins__card')];
    const WORDS = '.sel__face blockquote, .sel__note, .sel__name, .sel__sub, .ins__h, .ins__ex';
    if (cards.length) {
        cards.forEach((c) => c.querySelectorAll(WORDS).forEach((w, i) => w.style.setProperty('--s', Math.min(i, 7))));
        // low-end devices (few cores or little memory) get the cards as they are, no entrance:
        // smooth scrolling matters more there than the reveal
        const lite = (navigator.hardwareConcurrency || 8) <= 2 || (navigator.deviceMemory || 8) <= 2;   // only genuinely weak devices; most phones report 4 cores or 4 GB
        if (lite) document.documentElement.classList.add('no-card-motion');
        if (reduced || lite || !('IntersectionObserver' in window)) cards.forEach((c) => c.classList.add('is-in'));
        else {
            const beat = () => {
                const rects = cards.map((c) => c.getBoundingClientRect());
                cards.forEach((c, i) => {
                    const n = cards.filter((o, j) => o.parentElement === c.parentElement
                        && Math.abs(rects[j].top - rects[i].top) < 40 && rects[j].left < rects[i].left).length;
                    c.style.setProperty('--lag', (n * 0.12).toFixed(2) + 's');
                });
            };
            beat();
            addEventListener('resize', beat, { passive: true });
            // in: a fifth of the way up the screen; out: only once wholly below it again
            const inIO = new IntersectionObserver((es) => es.forEach((e) => {
                if (e.isIntersecting) e.target.classList.add('is-in');
            }), { rootMargin: '0px 0px -20% 0px' });
            const outIO = new IntersectionObserver((es) => es.forEach((e) => {
                if (!e.isIntersecting && e.boundingClientRect.top > 0) e.target.classList.remove('is-in');
            }));
            cards.forEach((c) => { inIO.observe(c); outIO.observe(c); });
        }
    }

    /* ---------------- the proof, stacked: the covered project steps back ---------------- */
    const selRows = [...document.querySelectorAll('.sel__row')];
    if (selRows.length > 1 && !reduced) {
        selRows.forEach((r, i) => r.style.setProperty('--i', i));
        let ticking = false;
        const stack = () => {
            ticking = false;
            for (let i = 0; i < selRows.length - 1; i++) {
                const top = parseFloat(getComputedStyle(selRows[i]).top) || 0;
                const next = selRows[i + 1].getBoundingClientRect().top;
                const p = clamp(1 - (next - top) / Math.max(1, innerHeight - top));
                selRows[i].style.setProperty('--p', p.toFixed(3));
            }
        };
        // on phones and tablets a row is about as tall as the screen: each pins where its bottom
        // stays in view (above the tab bar), so nothing is hidden while the next slides over it
        const narrow = matchMedia('(max-width: 900px)');
        const pin = () => {
            const bar = narrow.matches ? (parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--dock-h')) || 0) + 30 : 0;
            selRows.forEach((r, i) => {
                if (!narrow.matches) { r.style.removeProperty('--pin'); return; }
                const h = r.offsetHeight;
                r.style.setProperty('--pin', Math.min(16 + i * 8, innerHeight - bar - h) + 'px');
            });
        };
        const req = () => { if (!ticking) { ticking = true; requestAnimationFrame(stack); } };
        addEventListener('scroll', req, { passive: true });
        addEventListener('resize', () => { pin(); req(); });
        pin(); stack();
    }
})();

/* footer: the studio's local time in Cape Town */
(() => {
    const el = document.querySelector('[data-clock]');
    if (!el) return;
    const fmt = new Intl.DateTimeFormat('en-ZA', { timeZone: 'Africa/Johannesburg', hour: '2-digit', minute: '2-digit', hour12: false });
    const tick = () => { el.textContent = fmt.format(new Date()); };
    tick(); setInterval(tick, 15000);
})();

/* footer mountain: drawn in from left to right the first time it comes into view */
(() => {
    const m = document.querySelector('.fx__mtn');
    if (!m || !('IntersectionObserver' in window)) { m && m.classList.add('is-in'); return; }
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { m.classList.add('is-in'); io.disconnect(); } }), { threshold: 0.1 });
    const w = m.closest('.fx__mtnw') || m;
    io.observe(w.nextElementSibling || w.parentElement); // the drawing itself is fully clipped at first, so watch the row under it
})();

/* footer night sky: tiny far-off stars like the hero's, a few twinkling slowly */
(() => {
    const c = document.querySelector('.fx__stars');
    if (!c) return;
    const ctx = c.getContext('2d');
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    let stars = [], w = 0, h = 0, raf = 0, on = false;
    let seed = 11; const rnd = () => (seed = (seed * 16807) % 2147483647) / 2147483647;
    const build = () => {
        const dpr = Math.min(devicePixelRatio || 1, 2);
        w = c.offsetWidth; h = c.offsetHeight;
        c.width = w * dpr; c.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        seed = 11; stars = [];
        const n = Math.round(w * h / 2600);
        for (let i = 0; i < n; i++) stars.push({ x: rnd() * w, y: rnd() * h, r: rnd() < .92 ? .5 + rnd() * .5 : 1 + rnd() * .5, a: .25 + rnd() * .55, tw: rnd() < .18 ? .6 + rnd() * 1.4 : 0, ph: rnd() * 6.28 });
    };
    const draw = (t) => {
        ctx.clearRect(0, 0, w, h);
        for (const s of stars) {
            const a = s.tw ? s.a * (.55 + .45 * Math.sin(t / 1000 * s.tw + s.ph)) : s.a;
            ctx.globalAlpha = a; ctx.fillStyle = '#f4f2ea';
            ctx.beginPath(); ctx.arc(s.x, s.y, s.r, 0, 6.2832); ctx.fill();
        }
        if (on && !still) raf = requestAnimationFrame(draw);
    };
    build(); draw(0);
    addEventListener('resize', () => { build(); draw(performance.now()); });
    new IntersectionObserver(([e]) => {
        on = e.isIntersecting; cancelAnimationFrame(raf);
        if (on && !still) raf = requestAnimationFrame(draw);
    }).observe(c.parentElement);
})();

/* how we work: the steps draw themselves in, left to right (CSS: "HOW WE WORK MOTION").
   The frame's hairlines draw, each column lifts in, its line drawing sketches itself
   (stroke-dashoffset) and the words follow. Plays when the list is a fifth of the way up
   the screen; reverses, quicker, once it is wholly below the fold again. */
(() => {
    const ol = document.querySelector('.ap__steps');
    if (!ol) return;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    // each stroke gets its own length so it can be drawn; 2× covers the drawing's on-screen scale
    ol.querySelectorAll('.ap__art2 :is(path, rect, circle)').forEach((el) => {
        const len = el.getTotalLength ? el.getTotalLength() : 0;
        if (len) el.style.setProperty('--len', Math.ceil(len * 2));
    });
    if (reduced || !('IntersectionObserver' in window)) { ol.classList.add('is-in'); return; }
    new IntersectionObserver(([e]) => { if (e.isIntersecting) ol.classList.add('is-in'); }, { rootMargin: '0px 0px -20% 0px' }).observe(ol);
    new IntersectionObserver(([e]) => { if (!e.isIntersecting && e.boundingClientRect.top > 0) ol.classList.remove('is-in'); }).observe(ol);
})();

/* the shared section entrance: each section's header plays the same reveal once */
(() => {
    const secs = ['.sel', '.sv', '.ap', '.ins', '.cta'].map((q) => document.querySelector(q)).filter(Boolean);
    secs.forEach((s) => s.classList.add('sec'));
    if (!('IntersectionObserver' in window)) { secs.forEach((s) => s.classList.add('is-on')); return; }
    const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.closest('.sec').classList.add('is-on'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -18% 0px' });
    secs.forEach((s) => io.observe(s.querySelector('.eb') || s));
})();

/* context cursor: label from data-cursor; hidden on the drum while its own project tip shows */
(() => {
    const pill = document.querySelector('.cursor-pill');
    if (!pill || !matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    const tip = document.querySelector('.dr__tip');
    const FOLLOW = 0.16;   // share of the gap closed per 60 Hz frame: lower glides more (was 0.28)
    // the pill eases after the pointer (same follow as the cursor circle below), one write per frame
    let x = 0, y = 0, px = 0, py = 0, raf = 0, last = 0, zone = null, shown = false;
    const light = (el) => !!el.closest('.sel, .sv, .ins, .cta');
    const paint = (t) => {
        const show = !!zone && !(zone.classList.contains('dr__canvas') && tip && tip.classList.contains('is-on'));
        if (show && !shown) { px = x; py = y; }          // appear at the pointer, not sliding in from where it last was
        shown = show;
        // a soft follow, timed by the clock (not per frame), so it glides the same at 60 and 120 Hz
        const k = 1 - Math.pow(1 - FOLLOW, Math.min(64, last ? t - last : 16.7) / 16.7);
        last = t;
        px += (x - px) * k; py += (y - py) * k;
        pill.style.translate = `${px.toFixed(1)}px ${py.toFixed(1)}px`;
        pill.classList.toggle('on', show);
        raf = (Math.abs(x - px) > 0.1 || Math.abs(y - py) > 0.1) ? requestAnimationFrame(paint) : 0;
        if (!raf) last = 0;
    };
    addEventListener('pointermove', (e) => {
        x = e.clientX; y = e.clientY;
        const z = e.target.closest ? e.target.closest('[data-cursor]') : null;
        if (z !== zone) {
            zone = z;
            if (z) { pill.textContent = z.dataset.cursor; pill.classList.toggle('is-light', light(z)); }
        }
        if (!raf) raf = requestAnimationFrame(paint);
    }, { passive: true });
    addEventListener('pointerdown', () => pill.classList.add('is-down'));
    addEventListener('pointerup', () => pill.classList.remove('is-down'));
    document.addEventListener('pointerleave', () => { zone = null; pill.classList.remove('on'); });
})();

/* page transition: same-site links out of the homepage close a night curtain first */
(() => {
    const curtain = document.querySelector('.curtain');
    if (!curtain || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const a = e.target.closest('a[href]');
        if (!a || a.target === '_blank' || a.hasAttribute('download')) return;
        const u = new URL(a.href, location.href);
        if (u.origin !== location.origin || (u.pathname === location.pathname && u.hash)) return;
        if (/^(mailto|tel|whatsapp):/.test(a.getAttribute('href'))) return;
        e.preventDefault();
        curtain.classList.add('is-on');
        setTimeout(() => { location.href = u.href; }, 650);
    });
    // coming back with the browser's Back button: open the curtain again
    addEventListener('pageshow', (e) => { if (e.persisted) curtain.classList.remove('is-on'); });
})();

/* pointer: the system arrow stays; over anything clickable a plain circle eases in under it,
   inverting what it covers. No glow, no trail, no colour. Desktop with a mouse only. */
(() => {
    const cur = document.querySelector('.cursor');
    if (!cur || !matchMedia('(hover: hover) and (pointer: fine)').matches) return;
    const LINK = 'a, button, [role="button"], input, textarea, select, label, [data-cursor], .dr__canvas, .gl__canvas';
    const FOLLOW = 0.16;   // the same glide as the "View project" pill
    let x = -100, y = -100, dx = x, dy = y, raf = 0, last = 0;
    const tick = (t) => {
        const k = 1 - Math.pow(1 - FOLLOW, Math.min(64, last ? t - last : 16.7) / 16.7);   // same glide as the pill
        last = t;
        dx += (x - dx) * k; dy += (y - dy) * k;
        cur.style.transform = `translate3d(${dx.toFixed(1)}px, ${dy.toFixed(1)}px, 0)`;
        raf = (Math.abs(x - dx) > 0.1 || Math.abs(y - dy) > 0.1) ? requestAnimationFrame(tick) : 0;
        if (!raf) last = 0;
    };
    addEventListener('pointermove', (e) => {
        if (e.pointerType !== 'mouse') return;
        x = e.clientX; y = e.clientY;
        if (!cur.classList.contains('is-on')) { dx = x; dy = y; }
        cur.classList.add('is-on');
        cur.classList.toggle('is-link', !!(e.target.closest && e.target.closest(LINK)));
        cur.classList.toggle('is-light', !!(e.target.closest && e.target.closest('.sel, .sv, .ins, .cta')));
        if (!raf) raf = requestAnimationFrame(tick);
    }, { passive: true });
    document.addEventListener('pointerleave', () => cur.classList.remove('is-on'));
    addEventListener('blur', () => cur.classList.remove('is-on'));
    addEventListener('pointerdown', () => cur.classList.add('is-down'));
    addEventListener('pointerup', () => cur.classList.remove('is-down'));
})();


/* footer flag: the ShiftTech flag drawn as waving cloth. Each 1px column of the flag is drawn
   shifted up or down on a sine wave that travels out from the pole; the swing grows towards the
   free end, and each column is lit or shaded by the slope of the wave there, so the folds catch
   the light. Draws only while the footer is on screen; with reduced motion it is drawn once, flat. */
(() => {
    const c = document.querySelector('.fx__cloth');
    if (!c) return;
    const ctx = c.getContext('2d');
    const still = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const PAD = 7;
    const logo = new Image();
    let tex = null, W = 0, H = 0, dpr = 1, raf = 0, on = false, t0 = 0;

    const build = () => {
        // layout size, not the on-screen box: the pole starts folded flat (scaleY 0) until it rises
        const cw = c.offsetWidth, ch = c.offsetHeight;
        if (!cw || ch <= PAD * 2) return false;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        W = Math.round(cw * dpr); H = Math.round(ch * dpr);
        c.width = W; c.height = H;
        const fh = H - Math.round(PAD * 2 * dpr);
        tex = document.createElement('canvas'); tex.width = W; tex.height = fh;
        const x = tex.getContext('2d');
        x.fillStyle = '#f4f2ea'; x.fillRect(0, 0, W, fh);
        const lw = W * 0.82, lh = lw * logo.naturalHeight / logo.naturalWidth;
        x.drawImage(logo, (W - lw) / 2, (fh - lh) / 2, lw, lh);
        return true;
    };
    const draw = (now) => {
        const t = (now - t0) / 1000;
        ctx.clearRect(0, 0, W, H);
        const fh = tex.height, top = PAD * dpr, amp = 4.2 * dpr, k = 2 * Math.PI * 1.25 / W, w = 3.4;
        for (let x = 0; x < W; x++) {
            const f = Math.pow(x / W, 1.15);                       // still at the pole, freest at the end
            const ph = w * t - k * x;
            const y = Math.sin(ph) * amp * f + Math.sin(ph * 0.53 + 1.3) * amp * 0.35 * f;
            ctx.drawImage(tex, x, 0, 1, fh, x, top + y, 1.6, fh);
            const slope = Math.cos(ph) * f;                         // facing the light or turned away
            ctx.fillStyle = slope > 0 ? `rgba(255,255,255,${slope * 0.16})` : `rgba(7,24,26,${-slope * 0.22})`;
            ctx.fillRect(x, top + y, 1.6, fh);
        }
    };
    const loop = (now) => { draw(now); raf = on ? requestAnimationFrame(loop) : 0; };
    const start = () => {
        if (!tex && !build()) return;
        if (still) { draw(t0); return; }
        on = true; if (!raf) raf = requestAnimationFrame(loop);
    };
    const stop = () => { on = false; };

    logo.onload = () => {
        t0 = performance.now();
        const io = new IntersectionObserver((es) => es.forEach((e) => (e.isIntersecting ? start() : stop())));
        io.observe(c.closest('.fx') || c);
        let rt;
        addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { tex = null; if (on || still) start(); }, 150); });
    };
    logo.src = c.dataset.logo;
})();
