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

    const steps = ['Opening your homepage…', 'Reading robots.txt for the AI crawlers…', 'Looking for your sitemap and llms.txt…', 'Working out what you do and where…', 'Scoring the six areas…'];

    // runs the check and shows the result; extra: the visitor's corrections (service, area, name).
    // Resolves to null when it worked, or to { url, other } error messages.
    async function runCheck(url, extra = {}) {
        let i = 0;
        working.textContent = steps[0];
        const tick = setInterval(() => { i = Math.min(i + 1, steps.length - 1); working.textContent = steps[i]; }, 1600);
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
            working.textContent = '';
        }
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        err.textContent = '';
        const url = form.elements.url.value.trim();
        if (!url) { showErr('Please enter your website address.'); form.elements.url.focus(); return; }
        showErr('');
        go.disabled = true;
        const bad = await runCheck(url);
        go.disabled = false;
        if (bad) { showErr(bad.url || ''); err.textContent = bad.url ? '' : bad.other; }
    });

    // ---- the result ----
    const copy = async (text, btn) => {
        try { await navigator.clipboard.writeText(text); } catch { return false; }
        if (btn && btn.tagName === 'BUTTON') {
            const was = btn.textContent;
            btn.textContent = 'Copied';
            setTimeout(() => { btn.textContent = was; }, 1600);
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

        speed(res);
        review(res);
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
                    f.closest('.av-plan').innerHTML =
                        `<div class="av-plan__copy"><p class="sp-k">Sent</p><h2 class="av-plan__h">Thanks, ${first}. It’s in.</h2>` +
                        '<p class="av-plan__p">We’ll look at this report and your site ourselves, and reply within one working day with what we’d fix, in what order, and a fixed price.</p></div>';
                    document.querySelectorAll('.av-end a[href="#av-plan"]').forEach((a) => a.remove());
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

    // print (save as PDF) shows every check, then folds them back the way they were
    let folded = [];
    window.addEventListener('beforeprint', () => {
        folded = [...document.querySelectorAll('.av-res details:not([open])')];
        folded.forEach((d) => { d.open = true; });
    });
    window.addEventListener('afterprint', () => folded.forEach((d) => { d.open = false; }));

    // back and forward between the form and a result reload the page for that address
    window.addEventListener('popstate', () => location.reload());

    initResult();
})();
