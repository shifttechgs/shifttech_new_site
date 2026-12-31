/* ShiftTech redesign v2. Vanilla JS, no dependencies.
   Motion spec: docs/redesign/v2/MOTION-SYSTEM.md */
(() => {
    'use strict';

    const root = document.documentElement;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => Array.from(c.querySelectorAll(s));
    const track = (name, params = {}) => {
        // Analytics hook: forwards to gtag when present, otherwise a no-op.
        if (typeof window.gtag === 'function') window.gtag('event', name, params);
    };

    /* ---------------- loader -> hero entrance ---------------- */
    const loader = $('.ld');
    const ready = () => root.classList.add('is-ready');
    // the drum hero reports how many of its screenshots have loaded (drum.js)
    let assets = $('.dr') ? (window.__drumProgress || 0) : 1;
    addEventListener('drum:progress', (e) => { assets = e.detail; });

    if (!loader || reduced) {
        loader && loader.remove();
        requestAnimationFrame(ready);
    } else {
        const count = $('.ld__count', loader);
        requestAnimationFrame(() => loader.classList.add('is-counting'));
        const t0 = performance.now();
        const MIN = 600, MAX = 2500;    // never quicker than 0.6 s, never held past 2.5 s: the drum fades its screens in as they arrive
        let shown = 0, stage = 0;
        const tick = (now) => {
            const el = now - t0;
            const time = Math.min(1, el / MIN);
            const target = el > MAX ? 1 : Math.min(1 - Math.pow(1 - time, 2), assets);
            shown += (target - shown) * 0.08;
            if (target === 1 && shown > 0.995) shown = 1;
            count.textContent = String(Math.round(shown * 100));
            const st = shown < 0.4 ? 0 : shown < 0.8 ? 1 : 2;
            if (st !== stage) { stage = st; loader.dataset.stage = String(st); }
            if (shown < 1) return requestAnimationFrame(tick);
            setTimeout(() => {
                loader.classList.add('is-out');
                setTimeout(() => { loader.classList.add('is-gone'); ready(); }, 650);
                setTimeout(() => loader.remove(), 1300);
            }, 250);
        };
        requestAnimationFrame(tick);
    }

    /* ---------------- hero: cylinder + scroll progress ---------------- */
    const hero = $('.hx') || $('.dr') || $('.pp') || $('.orb');   // the home page's intro; inner pages have none, so the dock starts at the top there
    const panel = $('.hx__panel');
    const cyl = $('.hx__cyl');
    const rings = $$('.hx__ring');
    const faces = rings.map((r) => $$('.hx__face', r).map((f) => ({ el: f, shade: $('.hx__shade', f) })));

    const setRadius = () => {
        if (!cyl || !faces.length) return;
        const w = faces[0][0].el.getBoundingClientRect().width || 300;
        // Exact ring radius: faces meet edge to edge. getBoundingClientRect on a
        // rotated face is its projected width, so read the CSS width instead.
        const fw = parseFloat(getComputedStyle(faces[0][0].el).width) || w;
        const n = faces[0].length;
        cyl.style.setProperty('--R', ((fw * 1.05) / (2 * Math.tan(Math.PI / n))).toFixed(1) + 'px');
    };
    setRadius();
    addEventListener('resize', setRadius, { passive: true });

    let heroP = 0;          // 0..1 scroll progress through the hero
    let heroVisible = true;
    let spin = 0;           // accumulated rotation (deg)
    let vel = 0;            // scroll velocity boost
    let lastY = scrollY;
    let last = performance.now();
    let tiltX = 0, tiltY = 0, tx = 0, ty = 0;

    const updateHeroProgress = () => {
        if (!hero) return;
        const range = hero.offsetHeight - innerHeight;
        heroP = Math.min(1, Math.max(0, scrollY / Math.max(1, range)));
        if (panel) panel.style.setProperty('--p', heroP.toFixed(4));
    };

    const shadeRing = (ri, angle) => {
        const list = faces[ri];
        const n = list.length;
        for (let i = 0; i < n; i++) {
            // facing = cos of the face's angle relative to the viewer
            const a = ((i * 360) / n + angle) * Math.PI / 180;
            const facing = Math.cos(a);
            // front faces bright, back (inside) faces dim, like Übernatural's lit drum
            const o = facing > 0 ? 0.62 - facing * 0.62 : 0.62 + (-facing) * 0.26;
            list[i].shade.style.opacity = o.toFixed(3);
        }
    };

    const frame = (now) => {
        const dt = Math.min(64, now - last);
        last = now;
        const dy = scrollY - lastY;
        lastY = scrollY;
        vel += (dy * 0.06 - vel) * 0.12;

        if (heroVisible && rings.length) {
            spin += (reduced ? 0 : dt * 0.006) + vel;
            tiltX += (tx - tiltX) * 0.06;
            tiltY += (ty - tiltY) * 0.06;
            for (let r = 0; r < rings.length; r++) {
                const a = spin * (1 + r * 0.12) + r * 23;
                rings[r].style.setProperty('--a', a.toFixed(2) + 'deg');
                shadeRing(r, a);
            }
            if (cyl && finePointer && !reduced) {
                cyl.style.translate = `${(tiltY * 14).toFixed(2)}px ${(tiltX * 10).toFixed(2)}px`;
            }
        }
        requestAnimationFrame(frame);
    };

    if (rings.length) {
        if (reduced) {
            // one static, lit pose
            rings.forEach((r, i) => { r.style.setProperty('--a', i * 23 + 'deg'); shadeRing(i, i * 23); });
        } else {
            requestAnimationFrame(frame);
        }
        new IntersectionObserver(([e]) => { heroVisible = e.isIntersecting; }, { threshold: 0 }).observe(hero);
        if (finePointer) {
            hero.addEventListener('pointermove', (e) => {
                tx = (e.clientY / innerHeight - 0.5) * 2;
                ty = (e.clientX / innerWidth - 0.5) * 2;
            }, { passive: true });
        }
    }

    /* ---------------- manifesto: word-by-word scroll reveal ---------------- */
    const mf = $('[data-words]');
    let words = [];
    if (mf && !reduced) {
        const text = mf.textContent.trim().replace(/\s+/g, ' ');
        mf.setAttribute('aria-label', text);
        mf.innerHTML = text.split(' ').map((w) => `<span class="w" aria-hidden="true">${w}</span>`).join(' ');
        words = $$('.w', mf);
    }
    const updateWords = () => {
        if (!words.length) return;
        const r = mf.getBoundingClientRect();
        // lit fully when the paragraph's bottom reaches 55% of the viewport
        const start = innerHeight * 0.92, end = innerHeight * 0.55;
        const k = Math.min(1, Math.max(0, (start - r.top) / (start - end + r.height)));
        const lit = Math.round(k * words.length);
        for (let i = 0; i < words.length; i++) words[i].classList.toggle('on', i < lit);
    };

    /* ---------------- work: dim the giant word while cards cross it ---------------- */
    const wk = $('#work');
    const wkGrid = $('.wk__grid .proj');   // first card: the grid itself starts a screen early (sticky intro)
    const updateWork = () => {
        if (!wk || !wkGrid) return;
        const g = wkGrid.getBoundingClientRect();
        // dim from the moment the first row reaches the word until the section ends
        wk.classList.toggle('is-over', g.top < innerHeight * 0.62);
    };

    /* ---------------- work: image parallax inside each card (Mads) ----------------
       Picture drifts from -45px to +45px as the card crosses the viewport.
       Only cards currently on screen are updated. */
    const projMedia = reduced ? [] : $$('.proj__media');
    const projVisible = new Set();
    if (projMedia.length) {
        const pio = new IntersectionObserver((es) => {
            es.forEach((e) => { e.isIntersecting ? projVisible.add(e.target) : projVisible.delete(e.target); });
            updateParallax();   // position newly visible cards before the next scroll
        });
        projMedia.forEach((m) => pio.observe(m));
    }
    const updateParallax = () => {
        projVisible.forEach((m) => {
            const r = m.getBoundingClientRect();
            const p = (innerHeight - r.top) / (innerHeight + r.height);   // 0 entering .. 1 leaving
            const img = m.querySelector('img');
            img.style.setProperty('--py', ((Math.min(1, Math.max(0, p)) - 0.5) * 90).toFixed(1) + 'px');
        });
    };

    /* ---------------- scroll loop (one listener, rAF-throttled) ---------------- */
    let queued = false;
    const onScroll = () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            updateHeroProgress();
            updateWords();
            updateWork();
            updateParallax();
        });
    };
    addEventListener('scroll', onScroll, { passive: true });
    addEventListener('resize', onScroll, { passive: true });
    onScroll();

    /* ---------------- reveals + digit rolls ---------------- */
    $$('.roll').forEach((el) => {
        const digits = el.dataset.value.split('');
        el.innerHTML = digits.map(() =>
            `<span class="roll__col">${'0123456789'.split('').map((d) => `<span>${d}</span>`).join('')}</span>`
        ).join('');
        el.dataset.digits = digits.join('');
    });
    const runRoll = (el) => {
        el.dataset.digits.split('').forEach((d, i) => {
            const col = el.children[i];
            col.style.setProperty('--rd', (i * 0.12) + 's');
            col.style.transform = `translateY(-${Number(d)}em)`;
        });
    };

    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (!e.isIntersecting) return;
            e.target.classList.add('in');
            $$('.roll', e.target).forEach(runRoll);
            io.unobserve(e.target);
        });
    }, { rootMargin: '0px 0px -12% 0px', threshold: 0.12 });

    $$('.reveal').forEach((el) => {
        // stagger siblings in the same grid
        const sibs = el.parentElement ? $$(':scope > .reveal', el.parentElement) : [];
        const idx = sibs.indexOf(el);
        if (idx > 0) el.style.setProperty('--delay', ((idx % 2) * 0.08 + (idx % 3) * 0.04).toFixed(2) + 's');
        if (reduced) { el.classList.add('in'); $$('.roll', el).forEach(runRoll); } else io.observe(el);
    });

    /* ---------------- dock: skin + scrollspy ---------------- */
    const dock = $('.dock');
    const heroPill = $('.dr__hero .dr__pill');
    const links = $$('.dock__links > li > a');   // the top-level links (not the services dropdown's)
    const spyTargets = links.map((a) => $('#' + a.dataset.spy)).filter(Boolean);
    const darkZones = [hero, $('.gl'), $('.hw'), $('.ap'), $('.fx'), ...$$('[data-dock="dark"]')].filter(Boolean);   // data-dock="dark": dark bands on other pages
    const zoneState = new Map();

    const setSkin = () => {
        // the dock sits at the bottom only while the hero is on screen; past it, it glides to the top
        const hb = hero ? hero.getBoundingClientRect().bottom : 0;
        const top = hb < innerHeight * 0.5;
        dock.classList.toggle('dock--top', top);
        // one "tell us the problem" at a time: the dock's waits until the hero's has gone. The drum
        // is pinned and fades its copy out by 38% of the way (drum.js); without it the copy just scrolls
        if (heroPill) {
            const range = hero.offsetHeight - innerHeight, box = hero.getBoundingClientRect();
            const pinned = range > innerHeight * .5;
            dock.classList.toggle('dock--solo', pinned ? -box.top / range < .3 : heroPill.getBoundingClientRect().bottom > 0);
        }
        // dark skin whenever a dark section sits under the dock
        const y = top ? 30 : innerHeight - 30;
        const dark = darkZones.some((z) => {
            const r = z.getBoundingClientRect();
            return r.top < y && r.bottom > y;
        });
        dock.dataset.skin = dark ? 'dark' : 'light';
    };
    addEventListener('scroll', () => requestAnimationFrame(setSkin), { passive: true });
    setSkin();

    const spy = new IntersectionObserver((entries) => {
        entries.forEach((e) => zoneState.set(e.target.id, e.isIntersecting));
        const current = spyTargets.filter((t) => zoneState.get(t.id)).pop();
        links.forEach((a) => a.setAttribute('aria-current', String(!!current && a.dataset.spy === current.id)));
    }, { rootMargin: '-45% 0px -50% 0px' });
    spyTargets.forEach((t) => spy.observe(t));

    /* ---------------- services title: Mads image trail ----------------
       Measured on madsmatters.com: a tile spawns every ~150px of pointer travel,
       centred on the cursor, newest on top; it scales .6 -> 1 while fading in
       (~350ms), holds briefly, then fades out; ~0.9s life. Fine pointers only. */
    const trail = $('.trail');
    if (trail && finePointer && !reduced) {
        const head = trail.parentElement;
        const srcs = JSON.parse(trail.dataset.trail || '[]');
        const POOL = 10, STEP = 150;
        let tiles = null, next = 0, img = 0, z = 1, lx = null, ly = null;

        const build = () => {
            // created and fetched on first hover only, so the images cost nothing until used
            tiles = Array.from({ length: POOL }, () => {
                const t = document.createElement('div');
                t.className = 'trail__tile';
                const i = document.createElement('img');
                i.alt = ''; i.decoding = 'async';
                t.appendChild(i);
                trail.appendChild(t);
                return t;
            });
            srcs.forEach((s) => { const p = new Image(); p.src = s; });
        };

        const spawn = (x, y) => {
            const t = tiles[next];
            next = (next + 1) % POOL;
            t.firstChild.src = srcs[img];
            img = (img + 1) % srcs.length;
            t.style.zIndex = String(++z);
            const at = `translate3d(${x}px, ${y}px, 0)`;
            t.getAnimations().forEach((a) => a.cancel());
            // sampled on madsmatters.com: 125px -> 250px + fade in by ~400ms, hold to ~650ms, out by ~900ms
            t.animate([
                { opacity: 0, transform: `${at} scale(.5)`, easing: 'cubic-bezier(.215,.61,.355,1)' },
                { opacity: 1, transform: `${at} scale(1)`, offset: 0.44 },
                { opacity: 1, transform: `${at} scale(1)`, offset: 0.7, easing: 'cubic-bezier(.33,0,.67,1)' },
                { opacity: 0, transform: `${at} scale(1)` },
            ], { duration: 920, fill: 'forwards' });
        };

        head.addEventListener('pointerenter', () => { if (!tiles) build(); lx = ly = null; });
        head.addEventListener('pointermove', (e) => {
            if (!tiles) build();
            const r = head.getBoundingClientRect();
            const x = e.clientX - r.left, y = e.clientY - r.top;
            if (lx === null || Math.hypot(x - lx, y - ly) >= STEP) {
                spawn(x, y);
                lx = x; ly = y;
            }
        }, { passive: true });
    }

    /* ---------------- analytics on CTAs ---------------- */
    $$('[data-track]').forEach((a) => a.addEventListener('click', () => track('cta_click', { id: a.dataset.track })));

    /* ---------------- contact form ---------------- */
    const form = $('#ct-form');
    if (form) {
        form.form_start_time.value = String(Math.floor(Date.now() / 1000));
        const status = $('.form__status', form);
        const btn = $('.btn-submit', form);
        const label = $('.btn-submit__label', form);
        const labelText = label.textContent;   // 'Submit' on the home page, 'Send it' on /contact
        const csrf = $('meta[name="csrf-token"]').content;
        let started = false;

        // Mads: submit sits at 50% until every required field is filled, then full strength.
        // It stays clickable throughout, so an early click still shows which fields are missing.
        const required = $$('[required]', form);
        const syncComplete = () => form.classList.toggle('is-complete',
            required.every((el) => el.value.trim() !== '' && el.checkValidity()));
        form.addEventListener('input', syncComplete);
        form.addEventListener('change', syncComplete);

        form.addEventListener('focusin', () => {
            if (!started) { started = true; track('form_start', { form: 'contact_v2' }); }
        });

        const fields = {
            first: { el: form.first, err: $('#e-first'), msg: 'Please tell us your name.' },
            email: { el: form.email, err: $('#e-email'), msg: 'Please enter a valid email address.' },
            // the home page asks with a dropdown; /contact with pill choices (radio buttons in a fieldset)
            service: { el: form.service instanceof RadioNodeList ? $('#f-service') : form.service, val: () => form.service.value, err: $('#e-service'), msg: 'Pick the closest option, or "Not sure yet".' },
            message: { el: form.message, err: $('#e-message'), msg: 'A sentence or two about the problem is enough.' },
        };
        const showErr = (f, msg) => {
            f.el.setAttribute('aria-invalid', msg ? 'true' : 'false');
            f.el.setAttribute('aria-describedby', f.err.id);
            f.err.textContent = msg || '';
        };
        const check = (key) => {
            const f = fields[key];
            const ok = (f.val ? f.val() : f.el.value).trim() !== '' && f.el.checkValidity();
            showErr(f, ok ? '' : f.msg);
            return ok;
        };
        Object.keys(fields).forEach((k) => {
            fields[k].el.addEventListener('focusout', () => { if (fields[k].val ? fields[k].val() : fields[k].el.value) check(k); });
            fields[k].el.addEventListener('input', () => { if (fields[k].el.getAttribute('aria-invalid') === 'true') check(k); });
            fields[k].el.addEventListener('change', () => { if (fields[k].el.getAttribute('aria-invalid') === 'true') check(k); });
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const bad = Object.keys(fields).filter((k) => !check(k));
            if (bad.length) { bad.sort((a, b) => (fields[a].el.compareDocumentPosition(fields[b].el) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1)); const el = fields[bad[0]].el; /* the topmost missing field */ (el.matches('fieldset') ? el.querySelector('input') : el).focus(); return; }

            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            label.textContent = 'Sending...';
            status.className = 'form__status';
            status.textContent = '';

            const name = [form.first.value.trim(), form.last.value.trim()].filter(Boolean).join(' ');
            const payload = {
                name,
                email: form.email.value.trim(),
                phone: form.phone.value.trim() || null,
                message: form.message.value.trim(),
                services: [form.service.value],
                // the contact page also asks for these (optional); the home page form has neither
                company: form.company ? form.company.value.trim() || null : null,
                budget: form.budget && form.budget.value ? Number(form.budget.value) : null,
                honeypot: form.honeypot.value,
                form_start_time: Number(form.form_start_time.value),
            };
            try {
                const res = await fetch('/contact/submit', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify(payload),
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok && data.success) {
                    status.className = 'form__status ok';
                    status.textContent = "Thanks, it's in. We'll get back to you shortly.";
                    form.reset();
                    syncComplete();
                    label.textContent = 'Sent';
                    track('generate_lead', { form: 'contact_v2' });
                    return;
                }
                if (res.status === 422 && data.errors) {
                    const map = { name: 'first', email: 'email', services: 'service', message: 'message' };
                    Object.entries(data.errors).forEach(([k, v]) => {
                        const key = map[k.split('.')[0]];
                        if (key) showErr(fields[key], v[0]);
                    });
                    throw new Error('Please check the highlighted fields.');
                }
                if (res.status === 429) throw new Error('Too many messages from this connection. Please email sales@shifttechgs.com instead.');
                throw new Error(data.message || 'Something went wrong. Please email sales@shifttechgs.com.');
            } catch (err) {
                status.className = 'form__status err';
                status.textContent = err.message || 'Network error. Please try again.';
                label.textContent = labelText;
                track('form_error', { form: 'contact_v2' });
            } finally {
                btn.disabled = label.textContent === 'Sent';
                btn.removeAttribute('aria-busy');
            }
        });
    }

    /* ---------------- tab bar (phones and tablets): services sheet, tuck on scroll ---------------- */
    const tb = $('.tb');
    const sheet = $('#tb-sheet');
    if (tb && sheet) {
        const svcBtn = $('[aria-controls="tb-sheet"]', tb);
        let closeT = 0;
        const open = () => {
            clearTimeout(closeT);
            sheet.hidden = false;
            root.classList.add('tb-lock');
            svcBtn.setAttribute('aria-expanded', 'true');
            tb.classList.remove('is-tucked');
            requestAnimationFrame(() => requestAnimationFrame(() => sheet.classList.add('is-open')));
            const first = $('.tb-sheet__list a', sheet); first && first.focus({ preventScroll: true });
        };
        const close = (refocus) => {
            if (sheet.hidden) return;
            sheet.classList.remove('is-open');
            root.classList.remove('tb-lock');
            svcBtn.setAttribute('aria-expanded', 'false');
            closeT = setTimeout(() => { sheet.hidden = true; }, reduced ? 0 : 420);
            if (refocus) svcBtn.focus({ preventScroll: true });
        };
        svcBtn.addEventListener('click', () => (sheet.hidden ? open() : close(true)));
        $('.tb-sheet__scrim', sheet).addEventListener('click', () => close(true));
        addEventListener('keydown', (e) => { if (e.key === 'Escape') close(true); });
        // a swipe down on the panel closes it, as in an app
        let y0 = null;
        const panel = $('.tb-sheet__panel', sheet);
        panel.addEventListener('touchstart', (e) => { y0 = e.touches[0].clientY; }, { passive: true });
        panel.addEventListener('touchmove', (e) => {
            if (y0 === null) return;
            const dy = Math.max(0, e.touches[0].clientY - y0);
            panel.style.translate = '0 ' + dy + 'px';
        }, { passive: true });
        panel.addEventListener('touchend', (e) => {
            const dy = y0 === null ? 0 : e.changedTouches[0].clientY - y0;
            y0 = null; panel.style.translate = '';
            if (dy > 70) close(true);
        });
        // in-page links (Home on the home page) close the sheet first
        tb.addEventListener('click', (e) => { if (e.target.closest('a')) close(false); });

        // the bar stays on screen while scrolling in either direction (it used to tuck away
        // while reading down a page; removed so the navigation is always within reach)
    }
})();
