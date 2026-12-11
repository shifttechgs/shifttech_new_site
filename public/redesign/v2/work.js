/* ShiftTech redesign v2: motion for the work pages (/work and /work/{slug}).
   - Reveals: covers rise and unmask from the bottom up, cards follow a beat later, text rises.
     Each element gets .is-in as it arrives and loses it once it drops back below the fold, so
     scrolling back up and down again plays it again (as the home page's cards do).
   - /work (second block below): filters, the grid / index switch, the grid's column drift and
     the index's cursor preview.
   Transform and opacity only. Styles: work.css. Off for reduced motion. */
(() => {
    'use strict';
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const targets = document.querySelectorAll([
        '.wh__in', '.wt__in', '.wg__img', '.wg__cap', '.wl__img', '.wl__card', '.cs-next__eb',
        '.cs__hero', '.cs__cover', '.cs__label', '.cs__lead', '.cs__h', '.cs__text', '.cs__point', '.cs__value', '.cs__stats', '.cs__quote', '.cs__pills',
        '.wc__in',
    ].join(','));
    if (reduced || !('IntersectionObserver' in window)) return;

    targets.forEach((el) => el.classList.add('rv'));
    const inIO = new IntersectionObserver((es) => es.forEach((e) => {
        if (e.isIntersecting) e.target.classList.add('is-in');
    }), { rootMargin: '0px 0px -12% 0px', threshold: 0.05 });
    const outIO = new IntersectionObserver((es) => es.forEach((e) => {
        if (!e.isIntersecting && e.boundingClientRect.top > 0) e.target.classList.remove('is-in');
    }), { threshold: 0 });
    targets.forEach((el) => { inIO.observe(el); outIO.observe(el); });
})();

/* /work: filters, the grid / index switch, the grid's column drift and the index's cursor
   preview. Filters and views work with reduced motion too; only the movement is left out. */
(() => {
    'use strict';
    const wk = document.querySelector('.wk');
    if (!wk) return;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const wide = matchMedia('(min-width: 901px)');
    const fine = matchMedia('(hover: hover) and (pointer: fine)');
    const grid = [...wk.querySelectorAll('.wg__item')];
    const rows = [...wk.querySelectorAll('.wx__item')];
    const none = wk.querySelector('.wk__none');
    const press = (btns, on) => btns.forEach((b) => { b.classList.toggle('is-on', b === on); b.setAttribute('aria-pressed', b === on); });

    // ---- filters: hide what doesn't match, glide the rest from where it was (FLIP) ----
    const fBtns = [...document.querySelectorAll('.wt__f')];
    const applyFilter = (kind) => {
        const before = new Map(grid.map((el) => [el, el.getBoundingClientRect()]));
        let shown = 0;
        grid.forEach((el) => {
            const keep = kind === 'all' || el.dataset.kinds.split(' ').includes(kind);
            el.classList.toggle('is-out', !keep);
            if (keep) el.classList.toggle('is-right', shown++ % 2 === 1);   // keep the stagger alternating
        });
        rows.forEach((el) => el.classList.toggle('is-out', !(kind === 'all' || el.dataset.kinds.split(' ').includes(kind))));
        none.hidden = shown > 0;
        if (reduced || wk.dataset.view !== 'grid') return;
        grid.forEach((el) => {
            if (el.classList.contains('is-out')) return;
            const a = before.get(el), b = el.getBoundingClientRect();
            if (!a.width) {   // newly shown: rise in
                el.animate([{ opacity: 0, translate: '0 40px' }, { opacity: 1, translate: '0 0' }], { duration: 700, easing: 'cubic-bezier(.16,1,.3,1)' });
                return;
            }
            const dx = a.left - b.left, dy = a.top - b.top;
            if (dx || dy) el.animate([{ translate: `${dx}px ${dy}px` }, { translate: '0 0' }], { duration: 800, easing: 'cubic-bezier(.16,1,.3,1)' });
        });
    };
    fBtns.forEach((b) => b.addEventListener('click', () => {
        if (b.classList.contains('is-on')) return;
        press(fBtns, b);
        kind = b.dataset.filter;
        applyFilter(kind);
    }));
    let kind = 'all';

    // ---- views: grid or index (remembered for this visit) ----
    const vBtns = [...document.querySelectorAll('.wt__v')];
    const setView = (v) => {
        wk.dataset.view = v;
        press(vBtns, vBtns.find((b) => b.dataset.view === v));
        rows.filter((r) => !r.classList.contains('is-out')).forEach((r, i) => r.style.setProperty('--i', i));
        try { sessionStorage.setItem('work-view', v); } catch (e) { /* private mode */ }
        if (v === 'grid') requestAnimationFrame(drift);
    };
    vBtns.forEach((b) => b.addEventListener('click', () => { if (!b.classList.contains('is-on')) setView(b.dataset.view); }));
    try { const saved = sessionStorage.getItem('work-view'); if (saved === 'index') setView(saved); } catch (e) { /* private mode */ }

    // ---- grid: the two columns drift at slightly different speeds (wide screens) ----
    const wg = wk.querySelector('.wg');
    let queued = false;
    function drift() {
        queued = false;
        if (reduced || !wide.matches || wk.dataset.view !== 'grid') return;
        const r = wg.getBoundingClientRect();
        if (r.bottom < 0 || r.top > innerHeight) return;
        const t = (innerHeight - r.top) / (r.height + innerHeight);   // 0 as the grid enters .. 1 as it leaves
        wg.style.setProperty('--d1', (t * -40).toFixed(1) + 'px');
        wg.style.setProperty('--d2', (t * -110).toFixed(1) + 'px');
    }
    if (!reduced) addEventListener('scroll', () => { if (!queued) { queued = true; requestAnimationFrame(drift); } }, { passive: true });
    drift();

    // ---- index: the hovered project's cover follows the cursor (mouse only) ----
    const pv = wk.querySelector('.wx__pv'), pvImg = pv.querySelector('img');
    let tx = 0, ty = 0, x = 0, y = 0, raf = 0, on = false;
    const follow = () => {
        x += (tx - x) * (reduced ? 1 : .16); y += (ty - y) * (reduced ? 1 : .16);
        pv.style.setProperty('--px', x.toFixed(1) + 'px'); pv.style.setProperty('--py', y.toFixed(1) + 'px');
        raf = (on || Math.abs(tx - x) + Math.abs(ty - y) > .5) ? requestAnimationFrame(follow) : 0;
    };
    // beside the cursor (to its left near the right edge), always kept on screen
    const place = (e) => {
        const w = pv.offsetWidth, h = pv.offsetHeight;
        tx = e.clientX + 32 + w > innerWidth - 16 ? e.clientX - 32 - w : e.clientX + 32;
        ty = Math.max(16, Math.min(innerHeight - h - 16, e.clientY - h / 2));
    };
    wk.querySelectorAll('.wx__row').forEach((row) => {
        row.addEventListener('pointerenter', (e) => {
            if (!fine.matches || !row.dataset.img) return;
            if (!pvImg.src.endsWith(row.dataset.img)) pvImg.src = row.dataset.img;
            pv.classList.toggle('is-scene', /showcase/.test(row.dataset.img));
            pv.style.setProperty('--pc', row.dataset.c);
            place(e);
            if (!on) { x = tx; y = ty; }   // appear at the cursor, then follow
            on = true; pv.classList.add('is-on');
            if (!raf) raf = requestAnimationFrame(follow);
        });
        row.addEventListener('pointermove', place);
    });
    wk.querySelector('.wx').addEventListener('pointerleave', () => { on = false; pv.classList.remove('is-on'); });
})();

/* Service pages (/services and /services/{slug}): the hero plays on load (the shot unmasks, the heading
   rises line by line, the rest follows); further down, headings and blocks rise as they
   arrive and go back once they drop below the fold. Tied to the scroll: the flow's line
   fills and lights its steps in turn, the statement's words light up one by one, and the
   hero shot drifts up a little. One passive scroll listener, work only for what is on
   screen. Reduced motion: everything is shown as it is, lit. */
(() => {
    'use strict';
    const sp = document.querySelector('.sp');
    if (!sp) return;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const wide = matchMedia('(min-width: 901px)');
    const hero = sp.querySelector('.sp-hero, .sp-ix__head, .bp__head, .pv-head') || sp;   // plays on load
    const shot = sp.querySelector('.sp-hero__shot');
    const flows = [...sp.querySelectorAll('.sp-flow__steps, .sp-lk__cols')].map((ol) => ({ ol, items: [...ol.children] }));
    const statements = [...sp.querySelectorAll('.sp-st__p')];
    // the stack: each card eases back as the next one slides over it (--depth)
    const stacks = [...sp.querySelectorAll('.sp-stack')].map((el) => ({ el, cards: [...el.querySelectorAll('.sp-sc')] }));
    // a panel taller than the screen (phones) pins by its foot instead of its head, so all of
    // it has been on screen before the next one covers it
    const pinStacks = () => stacks.forEach(({ el, cards }) => {
        const top = parseFloat(getComputedStyle(el).getPropertyValue('--top')) || 88;
        cards.forEach((c) => { c.style.top = `${Math.min(top, innerHeight - c.offsetHeight - 12)}px`; });
    });
    if (stacks.length) { pinStacks(); addEventListener('resize', pinStacks); }
    // the workshop staircase: its steps open up from flat as it arrives
    const stairs = [...sp.querySelectorAll('.sp-stg__steps')];
    const ease = (t) => t * t * (3 - 2 * t);
    const clamp = (v) => Math.min(1, Math.max(0, v));

    if (reduced || !('IntersectionObserver' in window)) {
        flows.forEach(({ ol, items }) => { ol.style.setProperty('--p', 1); items.forEach((li) => li.classList.add('is-lit')); });
        sp.querySelectorAll('.sp-ck__grid').forEach((g) => g.classList.add('is-in'));
        return;
    }

    // ---- the hero, on load ----
    hero.querySelectorAll('.sp-up').forEach((el, i) => el.style.setProperty('--d', i));
    requestAnimationFrame(() => requestAnimationFrame(() => {
        [hero, ...hero.querySelectorAll('.sp-up, .sp-lines, .sp-tags')].forEach((el) => el.classList.add('is-in'));
    }));

    // ---- reveals further down ----
    const els = [...sp.querySelectorAll('.sp-lines, .sp-up, .sp-can__list, .sp-how__step, .sp-ck__grid')].filter((el) => !hero.contains(el));
    const inIO = new IntersectionObserver((es) => es.forEach((e) => {
        if (e.isIntersecting) e.target.classList.add('is-in');
    }), { rootMargin: '0px 0px -10% 0px', threshold: 0.05 });
    const outIO = new IntersectionObserver((es) => es.forEach((e) => {
        if (!e.isIntersecting && e.boundingClientRect.top > 0) e.target.classList.remove('is-in');
    }), { threshold: 0 });
    els.forEach((el) => { inIO.observe(el); outIO.observe(el); });

    // ---- tied to the scroll ----
    let queued = false;
    const tick = () => {
        queued = false;
        const vh = innerHeight;
        flows.forEach(({ ol, items }) => {
            const r = ol.getBoundingClientRect();
            if (r.bottom < -100 || r.top > vh + 100) return;
            const p = clamp((vh * 0.82 - r.top) / (vh * 0.5));
            ol.style.setProperty('--p', p.toFixed(3));
            items.forEach((li, i) => li.classList.toggle('is-lit', p >= (i + 0.5) / items.length));
        });
        statements.forEach((el) => {
            const r = el.getBoundingClientRect();
            if (r.bottom < -100 || r.top > vh + 100) return;
            el.style.setProperty('--p', clamp((vh * 0.88 - r.top) / (vh * 0.55 + r.height * 0.6)).toFixed(3));
        });
        stacks.forEach(({ el, cards }) => {
            const r = el.getBoundingClientRect();
            if (r.bottom < -100 || r.top > vh + 100) return;
            // how far the next card has slid over each one: 0 while it is a card's height away,
            // 1 once it has stuck in place a step below; a card's depth adds up everything above it
            const rects = cards.map((c) => c.getBoundingClientRect());
            let below = 0;
            for (let i = cards.length - 1; i >= 0; i--) {
                const next = rects[i + 1];
                const cover = next ? clamp((rects[i].height - (next.top - rects[i].top)) / Math.max(1, rects[i].height - 24)) : 0;
                const depth = next ? ease(cover) + (cover > 0 ? below : 0) : 0;
                cards[i].style.setProperty('--depth', depth.toFixed(3));
                below = depth;
            }
        });
        stairs.forEach((ol) => {
            const r = ol.getBoundingClientRect();
            if (r.bottom < -100 || r.top > vh + 100) return;
            ol.style.setProperty('--e', ease(clamp((vh * 0.98 - r.top) / (vh * 0.7))).toFixed(4));
        });
        if (shot) {
            const r = hero.getBoundingClientRect();
            if (r.bottom > 0) shot.style.setProperty('--py', wide.matches ? `${(-r.top * 0.12).toFixed(1)}px` : '0px');
        }
    };
    const queue = () => { if (!queued) { queued = true; requestAnimationFrame(tick); } };
    addEventListener('scroll', queue, { passive: true });
    addEventListener('resize', queue);
    tick();
})();

/* ---------------- Insights: topic filter (/blog) and the reading line (/blog/{post}) ----------------
   The filter hides the articles of other topics in place (the list is one page of posts).
   The reading line is a lime bar across the top that fills as you read the article body;
   it updates on one passive scroll listener, through a transform only. */
(() => {
    'use strict';
    const buttons = [...document.querySelectorAll('.bl-filter__b')];
    if (buttons.length) {
        const items = [...document.querySelectorAll('.sp--blog [data-topic]:not(.bl-filter__b)')];
        buttons.forEach((b) => b.addEventListener('click', () => {
            const t = b.dataset.topic;
            buttons.forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
            items.forEach((el) => { el.hidden = t !== 'all' && el.dataset.topic !== t; });
            // cards brought back by the filter are revealed straight away
            items.forEach((el) => { if (!el.hidden) [el, ...el.querySelectorAll('.sp-up')].forEach((x) => x.classList.add('is-in')); });
        }));
    }

    const bar = document.querySelector('.bp__progress span');
    const body = document.querySelector('.bp__body');
    if (bar && body) {
        let queued = false;
        const tick = () => {
            queued = false;
            const r = body.getBoundingClientRect();
            const p = Math.min(1, Math.max(0, (innerHeight * 0.6 - r.top) / Math.max(1, r.height)));
            bar.style.setProperty('--read', p.toFixed(4));
        };
        const queue = () => { if (!queued) { queued = true; requestAnimationFrame(tick); } };
        addEventListener('scroll', queue, { passive: true });
        addEventListener('resize', queue);
        tick();
    }
})();
