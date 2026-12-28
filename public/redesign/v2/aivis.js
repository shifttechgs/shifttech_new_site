/* The free AI visibility check (/ai-visibility-check).
   1. The form posts to /ai-visibility-check/run, which scans the homepage and returns the result
      as rendered HTML plus its share link. While it waits, a line names each step of the scan.
   2. The result: copy buttons (the share link, each question), links that open a question in
      an assistant (Gemini cannot take one, so the question is copied first), the mobile speed
      fetched from Google PageSpeed Insights in the browser (free, no key) and saved once, and
      the optional review form, which posts to the check's /review address.
   A saved result (/ai-visibility-check/{id}) arrives with the result already in the page. */
(() => {
    const form = document.getElementById('av-form');
    const box = document.getElementById('av-result');
    const intro = document.querySelector('.av-intro');   // the header with the address box, and what we check
    if (!form || !box) return;

    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const track = (name, params = {}) => { if (typeof window.gtag === 'function') window.gtag('event', name, params); };
    const post = (url, body) => fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(body),
    });
    const stamp = (f) => { f.elements.form_start_time.value = String(Math.floor(Date.now() / 1000)); };

    // ---- the form ----
    const go = document.getElementById('av-go');
    const err = document.getElementById('av-err');
    const working = document.getElementById('av-working');
    const showErr = (msg) => {
        const el = form.elements.url, out = document.getElementById('av-e-url');
        el.setAttribute('aria-invalid', msg ? 'true' : 'false');
        el.setAttribute('aria-describedby', out.id);
        out.textContent = msg || '';
    };
    stamp(form);

    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // the scan, step by step: the steps the server works through, ticked off as time passes; the
    // last one stays open until the answer arrives
    const steps = ['Opening your homepage', 'Reading robots.txt for the AI crawlers', 'Looking for your sitemap and llms.txt', 'Reading your headings, text and labels', 'Working out what you do and where', 'Scoring 20 checks'];
    const showSteps = (n) => {
        working.innerHTML = steps.map((t, i) => `<li class="av-step${i < n ? ' is-done' : i === n ? ' is-now' : ''}"><span class="av-step__dot" aria-hidden="true"></span>${t}</li>`).join('');
        demo.live(n);
    };

    // ---- the hero's ring: idle, a trail sweeps through the 20 checks behind a lime leading tick,
    // the centre counting and naming each; while a check runs it follows the scan steps instead.
    // Paused off screen; still for reduced motion.
    const demo = (() => {
        const box = document.querySelector('.av-demo');
        const none = { live() {}, stop() {} };
        if (!box) return none;
        const ticks = [...box.querySelectorAll('.av-dt')], n = ticks.length;
        const num = box.querySelector('.av-demo__n b'), area = box.querySelector('.av-demo__area'), txt = box.querySelector('.av-demo__txt');
        const pad = (k) => String(k).padStart(2, '0');
        if (reduced) { ticks.forEach((t) => t.style.setProperty('--d', 0)); num.textContent = '20'; area.textContent = 'Six areas'; txt.textContent = 'Twenty checks'; return none; }

        // one continuous sweep: p runs 0 to n, and every mark draws in step with it, so the trail
        // grows round the ring without jumps. The centre names the mark being drawn.
        const PER = 430;            // ms a mark takes to draw
        let p = 0, target = null, last = 0, shown = -1, hold = 0, seen = true, live = false, liveText = null;
        const paint = () => {
            ticks.forEach((t, j) => {
                const k = Math.min(1, Math.max(0, p - j));
                t.style.setProperty('--d', (1 - k).toFixed(4));
                t.classList.toggle('is-head', k > 0 && k < 1);   // the mark being drawn is lime; it eases to pine once drawn
            });
            const at = Math.min(n, Math.ceil(p));
            if (at !== shown) {
                shown = at;
                num.textContent = pad(at);
                const cur = ticks[Math.max(0, at - 1)];
                area.textContent = liveText ? 'Checking your site' : cur.dataset.area;
                txt.textContent = liveText ?? cur.dataset.label;
            }
        };
        const frame = (t) => {
            const dt = Math.min(64, t - (last || t)); last = t;
            if (seen && !document.hidden) {
                if (live) {
                    p += (target - p) * Math.min(1, dt / 260);          // ease towards the real scan
                } else if (hold > 0) {
                    hold -= dt;
                    if (hold <= 900 && !box.classList.contains('is-fade')) box.classList.add('is-fade');
                    if (hold <= 0) { p = 0; shown = -1; box.classList.remove('is-fade'); }
                } else {
                    p = Math.min(n, p + dt / PER);
                    if (p >= n) hold = 3200;
                }
                paint();
            }
            requestAnimationFrame(frame);
        };
        new IntersectionObserver(([e]) => { seen = e.isIntersecting; }).observe(box);
        paint();
        setTimeout(() => requestAnimationFrame(frame), 900);
        return {
            live(step) {   // a real check is running: the ring follows it
                if (!live) { p = 0; hold = 0; box.classList.remove('is-fade'); }
                live = true;
                box.classList.add('is-live');
                target = n * (step + 1) / steps.length;
                liveText = steps[step];
                shown = -1;
            },
            stop() { live = false; liveText = null; p = 0; hold = 0; shown = -1; box.classList.remove('is-live'); },
        };
    })();

    // "check my site" lower down: back to the address box
    document.querySelectorAll('[data-focus-url]').forEach((a) => a.addEventListener('click', (e) => {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
        setTimeout(() => form.elements.url.focus({ preventScroll: true }), reduced ? 0 : 450);
    }));

    // runs the check and shows the result; extra: the visitor's corrections (service, area, name).
    // Resolves to null when it worked, or to { url, other } error messages.
    async function runCheck(url, extra = {}) {
        let i = 0;
        showSteps(0);
        const tick = setInterval(() => { i = Math.min(i + 1, steps.length - 1); showSteps(i); }, 1300);
        try {
            const res = await post('/ai-visibility-check/run', {
                url, ...extra,
                honeypot: form.elements.honeypot.value,
                form_start_time: Number(form.elements.form_start_time.value),
            });
            const out = await res.json().catch(() => ({}));
            if (res.ok && out.success) {
                box.innerHTML = out.html;
                intro.hidden = true;
                history.pushState({ aivis: out.id }, '', out.link);
                track('aivis_checked', { corrected: Object.keys(extra).length > 0 });
                initResult();
                box.focus({ preventScroll: true });
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return null;
            }
            if (res.status === 422 && out.errors) {
                const first = (k) => (out.errors[k] || [])[0];
                return { url: first('url'), other: first('service') || first('area') || first('name') || first('form_start_time') };
            }
            if (res.status === 429) return { other: 'That is a lot of checks from this connection. Please try again in an hour.' };
            return { other: out.message || 'Something went wrong. Please try again in a moment.' };
        } catch {
            return { other: 'Something went wrong. Please check your connection and try again.' };
        } finally {
            clearInterval(tick);
            working.innerHTML = '';
            demo.stop();
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        err.textContent = '';
        const url = form.elements.url.value.trim();
        if (!url) { showErr('Please enter your website address.'); form.elements.url.focus(); return; }
        showErr('');
        // the button shows it is working: a spinner in its circle and "Checking…"
        const label = go.querySelector('span'), was = label.textContent;
        go.disabled = true;
        go.classList.add('is-busy');
        go.setAttribute('aria-busy', 'true');
        label.textContent = 'Checking…';
        const bad = await runCheck(url);
        go.disabled = false;
        go.classList.remove('is-busy');
        go.removeAttribute('aria-busy');
        label.textContent = was;
        if (bad) { showErr(bad.url || ''); err.textContent = bad.url ? '' : bad.other; }
    });

    // ---- the result ----
    const copy = async (text, btn) => {
        try { await navigator.clipboard.writeText(text); } catch { return false; }
        if (btn && btn.tagName === 'BUTTON') {
            const was = btn.textContent;
            btn.textContent = 'Copied';
            btn.classList.add('is-copied');
            setTimeout(() => { btn.textContent = was; btn.classList.remove('is-copied'); }, 1600);
        }
        return true;
    };

    function initResult() {
        const res = box.querySelector('.av-res');
        if (!res) return;

        res.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', () => copy(b.dataset.copy, b)));
        res.querySelectorAll('[data-copy-first]').forEach((a) => a.addEventListener('click', () => copy(a.dataset.copyFirst)));
        // the fix kit: copy a snippet's exact text
        res.querySelectorAll('[data-copy-from]').forEach((b) => b.addEventListener('click', () => {
            const src = document.getElementById(b.dataset.copyFrom);
            if (src) copy(src.textContent, b);
        }));
        // save as PDF: the browser's print dialog, with every folded section opened first
        res.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => {
            track('aivis_print');
            window.print();
        }));

        // "check another site" / "check again" bring the address box back without a page load
        // ("check again" keeps this site's address in it)
        res.querySelectorAll('[data-again]').forEach((again) => again.addEventListener('click', (e) => {
            e.preventDefault();
            const same = /again/i.test(again.textContent);
            box.innerHTML = '';
            intro.hidden = false;
            stamp(form);
            form.elements.url.value = same ? res.dataset.url : '';
            history.pushState({}, '', again.getAttribute('href').split('#')[0]);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            form.elements.url.focus({ preventScroll: true });
        }));

        // "not right? change it": check again with the visitor's own words
        const redo = res.querySelector('#av-redo');
        if (redo) redo.addEventListener('submit', async (e) => {
            e.preventDefault();
            const btn = redo.querySelector('button');
            const out = redo.querySelector('.av-redo__err');
            const extra = {};
            ['service', 'area', 'name'].forEach((k) => { const v = redo.elements[k].value.trim(); if (v) extra[k] = v; });
            btn.disabled = true;
            btn.textContent = 'Checking…';
            out.textContent = '';
            const bad = await runCheck(redo.dataset.url, extra);
            if (bad) {
                out.textContent = bad.other || bad.url;
                btn.disabled = false;
                btn.textContent = 'Check again with these';
            }
        });

        tabs(res);
        reveal(res);
        peek(res);
        speed(res);
        review(res);
    }

    // ---- the workspace tabs ----
    function tabs(res) {
        const list = res.querySelector('.av-tabs');
        if (!list) return;
        const all = [...list.querySelectorAll('[role="tab"]')];
        const ink = list.querySelector('.av-tabs__ink');
        const place = (t, animate = true) => {
            ink.style.transition = animate && !reduced ? '' : 'none';
            ink.style.width = t.offsetWidth + 'px';
            ink.style.transform = `translateX(${t.offsetLeft}px)`;
        };
        const show = (key, { focus = false, scroll = false } = {}) => {
            const t = all.find((x) => x.dataset.tab === key);
            if (!t) return;
            all.forEach((x) => {
                const on = x === t;
                x.setAttribute('aria-selected', on ? 'true' : 'false');
                x.tabIndex = on ? 0 : -1;
                const panel = res.querySelector('#' + x.getAttribute('aria-controls'));
                if (panel.hidden === on) {
                    panel.hidden = !on;
                    if (on && !reduced) { panel.classList.remove('is-in'); void panel.offsetWidth; panel.classList.add('is-in'); }
                }
            });
            place(t);
            // on narrow screens the tab row scrolls sideways: bring the chosen tab into view, without moving the page
            if (t.offsetLeft < list.scrollLeft || t.offsetLeft + t.offsetWidth > list.scrollLeft + list.clientWidth) {
                list.scrollTo({ left: t.offsetLeft - 18, behavior: reduced ? 'auto' : 'smooth' });
            }
            if (focus) t.focus();
            if (scroll) {
                const top = list.getBoundingClientRect().top + scrollY - 90;
                if (Math.abs(scrollY - top) > 40) window.scrollTo({ top, behavior: reduced ? 'auto' : 'smooth' });
            }
            track('aivis_tab', { tab: key });
        };
        all.forEach((t, i) => {
            t.addEventListener('click', () => show(t.dataset.tab));
            t.addEventListener('keydown', (e) => {
                const j = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: all.length - 1 }[e.key];
                if (j === undefined) return;
                e.preventDefault();
                show(all[(j + all.length) % all.length].dataset.tab, { focus: true });
            });
        });
        const current = () => all.find((x) => x.getAttribute('aria-selected') === 'true');
        place(current(), false);
        new ResizeObserver(() => place(current(), false)).observe(list);

        // links elsewhere in the report that open a tab, and the area rows that open their checks
        res.querySelectorAll('[data-tab-go]').forEach((b) => b.addEventListener('click', () => show(b.dataset.tabGo, { scroll: true })));
        const area = (key) => {
            res.querySelectorAll('[data-area]').forEach((b) => b.setAttribute('aria-pressed', b.dataset.area === key ? 'true' : 'false'));
            res.querySelectorAll('[data-area-panel]').forEach((p) => {
                const on = p.dataset.areaPanel === key;
                if (p.hidden === on) { p.hidden = !on; if (on && !reduced) { p.classList.remove('is-in'); void p.offsetWidth; p.classList.add('is-in'); } }
            });
        };
        res.querySelectorAll('[data-area]').forEach((b) => b.addEventListener('click', () => area(b.dataset.area)));
        res.querySelectorAll('[data-area-go]').forEach((b) => b.addEventListener('click', () => { area(b.dataset.areaGo); show('checks', { scroll: true }); }));
    }

    // ---- the one orchestrated moment: the ring's ticks draw on in order while the score counts
    // up, then the area bars fill. Skipped for reduced motion and for print.
    function reveal(res) {
        const n = res.querySelector('[data-count]');
        if (reduced || !n) { res.classList.add('is-shown'); return; }
        res.classList.add('is-revealing');
        requestAnimationFrame(() => requestAnimationFrame(() => res.classList.add('is-shown')));
        setTimeout(() => res.classList.add('is-settled'), 2600);
        const end = Number(n.dataset.count), t0 = performance.now(), dur = 1400;
        const step = (t) => {
            if (n.dataset.done) return;
            const k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
            if (k === 1) n.dataset.done = '1';
            n.textContent = String(Math.round(end * e));
            if (k < 1) requestAnimationFrame(step);
        };
        n.textContent = '0';
        requestAnimationFrame(step);
    }

    // ---- the ring explains itself: point at a mark, a colour word or an area and the ring lights
    // those marks, dims the rest, and says what they are under the score. A mark opens its area.
    function peek(res) {
        const ring = res.querySelector('.av-ring'), tip = res.querySelector('.av-ring__tip');
        if (!ring || !tip) return;
        const ticks = [...ring.querySelectorAll('.av-tick')];
        const words = { pass: ['passed', 'passed'], warn: ['partly there', 'partly there'], fail: ['missing', 'missing'] };
        const show = (lit, html, tone) => {
            ticks.forEach((t) => t.classList.toggle('is-hi', lit.includes(t)));
            tip.innerHTML = html;
            tip.dataset.tone = tone || '';
            ring.classList.add('is-peek');
        };
        const hide = () => { ring.classList.remove('is-peek'); ticks.forEach((t) => t.classList.remove('is-hi')); };
        const esc = (x) => String(x).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

        ticks.forEach((t) => {
            t.addEventListener('pointerenter', () => show([t], `${esc(t.dataset.label)}<b>${esc(t.dataset.mark)}</b>`, t.dataset.status));
            t.addEventListener('pointerleave', hide);
            t.addEventListener('click', () => res.querySelector(`[data-area-go="${t.dataset.area}"]`)?.click());
        });
        res.querySelectorAll('[data-peek]').forEach((w) => {
            const st = w.dataset.peek, lit = ticks.filter((t) => t.dataset.status === st);
            w.addEventListener('pointerenter', () => show(lit, `<b>${lit.length} of ${ticks.length}</b> ${lit.length === 1 ? 'check' : 'checks'} ${words[st][0]}`, st));
            w.addEventListener('pointerleave', hide);
        });
        res.querySelectorAll('.av-ar[data-area-go]').forEach((a) => {
            const lit = ticks.filter((t) => t.dataset.area === a.dataset.areaGo);
            const ok = lit.filter((t) => t.dataset.status === 'pass').length;
            const name = a.querySelector('.av-ar__t')?.textContent || '';
            const on = () => show(lit, `${esc(name)}<b>${ok} of ${lit.length} passed</b>`, ok === lit.length ? 'pass' : (ok ? 'warn' : 'fail'));
            a.addEventListener('pointerenter', on);
            a.addEventListener('focus', on);
            a.addEventListener('pointerleave', hide);
            a.addEventListener('blur', hide);
        });
    }

    // mobile speed from Google PageSpeed Insights, measured once per result
    async function speed(res) {
        const out = res.querySelector('[data-speed-out]');
        if (res.dataset.speed !== '' || !out || !res.dataset.psiKey) return;
        try {
            const api = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?strategy=mobile&category=performance&key=' + encodeURIComponent(res.dataset.psiKey) + '&url=' + encodeURIComponent(res.dataset.url);
            const r = await fetch(api);
            if (!r.ok) throw new Error();
            const j = await r.json();
            const score = Math.round((j.lighthouseResult?.categories?.performance?.score ?? NaN) * 100);
            if (Number.isNaN(score)) throw new Error();
            out.textContent = `${score}/100` + (score < 50 ? '. Slow on phones, which costs you visitors before anything else.' : score < 90 ? '. Fine, with room to improve.' : '. Fast.');
            post(`/ai-visibility-check/${res.dataset.id}/speed`, { score }).catch(() => {});
        } catch {
            out.textContent = 'Google could not measure it right now. Try pagespeed.web.dev later.';
        }
    }

    function review(res) {
        const f = res.querySelector('#av-review');
        if (!f) return;
        stamp(f);
        const status = f.querySelector('.form__status');
        const btn = f.querySelector('.btn-submit');
        const label = btn.querySelector('.btn-submit__label');
        const rf = {
            name: { el: f.elements.name, err: f.querySelector('#av-r-e-name'), msg: 'Please tell us your name.' },
            email: { el: f.elements.email, err: f.querySelector('#av-r-e-email'), msg: 'Please enter a valid email address.' },
        };
        const show = (x, msg) => { x.el.setAttribute('aria-invalid', msg ? 'true' : 'false'); x.el.setAttribute('aria-describedby', x.err.id); x.err.textContent = msg || ''; };
        const check = (k) => { const x = rf[k]; const ok = x.el.value.trim() !== '' && x.el.checkValidity(); show(x, ok ? '' : x.msg); return ok; };
        const sync = () => f.classList.toggle('is-complete', Object.keys(rf).every((k) => rf[k].el.value.trim() !== '' && rf[k].el.checkValidity()));
        f.addEventListener('input', sync);

        f.addEventListener('submit', async (e) => {
            e.preventDefault();
            const bad = Object.keys(rf).filter((k) => !check(k));
            if (bad.length) { rf[bad[0]].el.focus(); return; }
            btn.disabled = true;
            label.textContent = 'Sending...';
            status.className = 'form__status';
            status.textContent = '';
            try {
                const r = await post(f.dataset.action, {
                    name: f.elements.name.value.trim(),
                    email: f.elements.email.value.trim(),
                    phone: f.elements.phone.value.trim() || null,
                    honeypot: f.elements.honeypot.value,
                    form_start_time: Number(f.elements.form_start_time.value),
                });
                const out = await r.json().catch(() => ({}));
                if (r.ok && out.success) {
                    const first = f.elements.name.value.trim().split(/\s+/)[0].replace(/[&<>"]/g, '');
                    const plan = f.closest('.av-plan');
                    plan.innerHTML =
                        `<h2 class="av-plan__h" tabindex="-1">Thanks, ${first}. It’s in.</h2>` +
                        '<p class="av-plan__p">We’ll look at this report and your site ourselves, and reply within one working day with what we’d fix, in what order, and a fixed price.</p>';
                    plan.classList.add('is-sent');
                    plan.querySelector('h2').focus();
                    track('generate_lead', { form: 'aivis_check' });
                    return;
                }
                if (r.status === 422 && out.errors) {
                    Object.entries(out.errors).forEach(([k, v]) => { if (rf[k]) show(rf[k], v[0]); });
                    throw new Error(out.errors.name || out.errors.email ? 'Please check the highlighted fields.' : Object.values(out.errors)[0][0]);
                }
                if (r.status === 429) throw new Error('Too many requests from this connection. Please email sales@shifttechgs.com instead.');
                throw new Error(out.message || 'Something went wrong. Please email sales@shifttechgs.com.');
            } catch (ex) {
                status.className = 'form__status err';
                status.textContent = ex.message;
                btn.disabled = false;
                label.textContent = 'Get my free fix plan';
            }
        });
    }

    // print (save as PDF) shows every panel, area and fix, then puts them back the way they were
    let folded = [], hid = [];
    window.addEventListener('beforeprint', () => {
        folded = [...document.querySelectorAll('.av-res details:not([open])')];
        folded.forEach((d) => { d.removeAttribute('name'); d.open = true; });
        hid = [...document.querySelectorAll('.av-res [role="tabpanel"][hidden], .av-res [data-area-panel][hidden]')];
        hid.forEach((p) => { p.hidden = false; });
        document.querySelectorAll('.av-res [data-count]').forEach((n) => { n.dataset.done = '1'; n.textContent = n.dataset.count; });   // not mid count-up
        document.querySelector('.av-res')?.classList.add('is-shown');
    });
    window.addEventListener('afterprint', () => {
        folded.forEach((d) => { d.open = false; if (d.classList.contains('av-kit-item')) d.setAttribute('name', 'av-kit'); });
        hid.forEach((p) => { p.hidden = true; });
    });

    // back and forward between the form and a result reload the page for that address
    window.addEventListener('popstate', () => location.reload());

    initResult();
})();
