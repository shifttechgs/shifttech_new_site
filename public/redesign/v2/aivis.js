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
    const fields = ['url', 'name', 'service', 'area'];
    const msgs = { url: 'Please enter your website address.', name: 'Please enter your business name.', service: 'Please say what you do, for example "plumber".', area: 'Please enter the area you work in.' };
    const showErr = (k, msg) => {
        const el = form.elements[k], out = document.getElementById(`av-e-${k}`);
        el.setAttribute('aria-invalid', msg ? 'true' : 'false');
        el.setAttribute('aria-describedby', out.id);
        out.textContent = msg || '';
    };
    stamp(form);

    const steps = ['Opening your homepage…', 'Reading robots.txt for the AI crawlers…', 'Looking for your sitemap and llms.txt…', 'Reading your structured data…', 'Scoring the six areas…'];

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        err.textContent = '';
        const bad = fields.filter((k) => { const ok = form.elements[k].value.trim() !== ''; showErr(k, ok ? '' : msgs[k]); return !ok; });
        if (bad.length) { form.elements[bad[0]].focus(); return; }

        go.disabled = true;
        let i = 0;
        working.textContent = steps[0];
        const tick = setInterval(() => { i = Math.min(i + 1, steps.length - 1); working.textContent = steps[i]; }, 1600);

        try {
            const body = Object.fromEntries(fields.map((k) => [k, form.elements[k].value.trim()]));
            body.honeypot = form.elements.honeypot.value;
            body.form_start_time = Number(form.elements.form_start_time.value);
            const res = await post('/ai-visibility-check/run', body);
            const out = await res.json().catch(() => ({}));

            if (res.ok && out.success) {
                box.innerHTML = out.html;
                form.hidden = true;
                history.pushState({ aivis: out.id }, '', out.link);
                track('aivis_checked');
                initResult();
                box.focus({ preventScroll: true });
                box.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
            if (res.status === 422 && out.errors) {
                Object.entries(out.errors).forEach(([k, v]) => { if (fields.includes(k)) showErr(k, v[0]); });
                const other = Object.keys(out.errors).find((k) => !fields.includes(k));
                if (other) err.textContent = out.errors[other][0];
                return;
            }
            if (res.status === 429) throw new Error('That is a lot of checks from this connection. Please try again in an hour.');
            throw new Error(out.message || 'Something went wrong. Please try again in a moment.');
        } catch (ex) {
            err.textContent = ex.message;
        } finally {
            clearInterval(tick);
            working.textContent = '';
            go.disabled = false;
        }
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

        // "check another site" shows the form again without a page load
        const again = res.querySelector('[data-again]');
        if (again) again.addEventListener('click', (e) => {
            e.preventDefault();
            box.innerHTML = '';
            form.hidden = false;
            stamp(form);
            history.pushState({}, '', again.getAttribute('href').split('#')[0]);
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            form.elements.url.focus({ preventScroll: true });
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
                    f.closest('.av-review').innerHTML =
                        `<p class="pc__read-k">Sent</p><h2 class="pc__review-h">Thanks, ${first}. It’s in.</h2>` +
                        '<p class="pc__review-p">We’ll look at your result and your site, and reply within one working day with what we’d fix first.</p>';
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
                label.textContent = 'Review my result';
            }
        });
    }

    // back and forward between the form and a result reload the page for that address
    window.addEventListener('popstate', () => location.reload());

    initResult();
})();
