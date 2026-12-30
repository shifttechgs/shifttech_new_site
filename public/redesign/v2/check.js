/* The free potential check (/potential-check).
   One question at a time. The first answer picks a route (config/potential-check.php, embedded in
   the page as #pc-data); every route asks seven questions. At the end the answers are scored for
   visibility (v), conversion (c) and operations (o): the highest wins, a weak or tied score reads
   "start with a workshop". The first read shows that, plus the notes of the options picked (what
   stood out, in plain words), beside a short form that posts the answers to /potential-check/submit. */
(() => {
    'use strict';
    const form = document.getElementById('pc-form');
    const dataEl = document.getElementById('pc-data');
    if (!form || !dataEl) return;

    const data = JSON.parse(dataEl.textContent);
    const total = Number(form.dataset.total) || 7;
    const steps = Object.fromEntries([...form.querySelectorAll('.pc__step')].map((s) => [s.dataset.step, s]));
    const fill = form.querySelector('.pc__fill');
    const resultEl = document.getElementById('pc-result');
    const contact = document.getElementById('pc-contact');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const track = (name, params = {}) => { if (typeof window.gtag === 'function') window.gtag('event', name, params); };

    let path = ['situation'];
    let at = 0;
    let started = false;

    // ---- reading answers ----
    const answer = (key) => {
        const s = data.steps[key];
        if (s.type === 'radio') return form.querySelector(`input[name="${key}"]:checked`)?.value || null;
        if (s.type === 'checkbox') return [...form.querySelectorAll(`input[name="${key}"]:checked`)].map((i) => i.value);
        return (form.elements[key]?.value || '').trim();
    };
    const answered = (key) => {
        const s = data.steps[key], a = answer(key);
        if (s.optional) return true;
        return Array.isArray(a) ? a.length > 0 : !!a;
    };

    // ---- moving between steps ----
    const keepInView = () => {
        const top = form.getBoundingClientRect().top;
        if (top >= 70 && top <= innerHeight * 0.4) return;
        const y = scrollY + top - 100;
        if (window.lenis && !reduced) window.lenis.scrollTo(y, { duration: 0.8 });
        else scrollTo({ top: y, behavior: reduced ? 'auto' : 'smooth' });
    };
    const show = (i, focus = true) => {
        at = i;
        const key = path[i];
        Object.values(steps).forEach((s) => { s.hidden = s.dataset.step !== key; s.classList.remove('is-in'); });
        const s = steps[key];
        s.querySelector('.pc__n').textContent = `Question ${i + 1}`;
        s.querySelector('[data-back]').hidden = i === 0;
        s.querySelector('[data-next]').innerHTML = i === path.length - 1 && path.length > 1
            ? 'See my first read <span aria-hidden="true">→</span>' : 'Next <span aria-hidden="true">→</span>';
        s.querySelector('.pc__err').textContent = '';
        fill.style.setProperty('--p', ((i + 1) / total).toFixed(3));
        requestAnimationFrame(() => s.classList.add('is-in'));
        if (focus) { keepInView(); s.focus({ preventScroll: true }); }
    };
    const next = () => {
        const key = path[at];
        if (!answered(key)) {
            steps[key].querySelector('.pc__err').textContent = data.steps[key].type === 'checkbox' ? 'Pick at least one.' : 'Pick the closest answer.';
            return;
        }
        if (!started) { started = true; track('potential_check_answer', { step: key }); }
        if (key === 'situation') {
            const route = data.steps.situation.opts[answer('situation')].route;
            path = data.routes[route];
        }
        if (at < path.length - 1) show(at + 1);
        else finish();
    };

    form.addEventListener('click', (e) => {
        if (e.target.closest('[data-next]')) next();
        else if (e.target.closest('[data-back]') && at > 0) show(at - 1);
    });
    // a picked option clears the "pick one" message; Enter in the website field moves on
    form.addEventListener('change', (e) => { const s = e.target.closest('.pc__step'); if (s) s.querySelector('.pc__err').textContent = ''; });
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); next(); }
    });
    form.addEventListener('submit', (e) => e.preventDefault());

    // ---- the first read ----
    const score = () => {
        const pts = { v: 0, c: 0, o: 0 };
        const notes = [];
        const add = (o) => { ['v', 'c', 'o'].forEach((k) => { pts[k] += o[k] || 0; }); if (o.note) notes.push(o.note); };
        path.forEach((key) => {
            const s = data.steps[key], a = answer(key);
            if (s.type === 'radio' && a) add(s.opts[a]);
            if (s.type === 'checkbox' && a.length) {
                a.forEach((v) => add(s.opts[v]));
                if (s.v_without && !a.some((v) => v in s.v_without)) pts.v += 1;
                a.forEach((v) => { if (s.opts[v].note_alone && a.length === 1) notes.push(s.opts[v].note_alone); });
                if (s.o_many && a.filter((v) => s.o_many.of.includes(v)).length >= s.o_many.min) { pts.o += s.o_many.o; notes.push(s.o_many.note); }
            }
        });
        const ranked = [['visibility', pts.v], ['conversion', pts.c], ['operations', pts.o]].sort((x, y) => y[1] - x[1]);
        const pick = ranked[0][1] < 2 || ranked[0][1] === ranked[1][1] ? 'strategy' : ranked[0][0];
        return { pick, notes: notes.slice(0, 3) };
    };

    let result = null;
    const finish = () => {
        const { pick, notes } = score();
        result = pick;
        const r = data.results[pick];
        resultEl.querySelectorAll('[data-r]').forEach((el) => {
            const k = el.dataset.r;
            if (k === 'notes') el.innerHTML = notes.map((n) => `<li>${n.replace(/[&<>]/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' }[ch]))}</li>`).join('');
            else if (k === 'notes-wrap') el.hidden = !notes.length;
            else if (k === 'link') el.href = r.link;
            else if (k in r) el.textContent = r[k];
        });
        resultEl.dataset.result = pick;
        form.hidden = true;
        resultEl.hidden = false;
        requestAnimationFrame(() => resultEl.classList.add('is-in'));
        const y = scrollY + resultEl.getBoundingClientRect().top - 100;
        if (window.lenis && !reduced) window.lenis.scrollTo(y, { duration: 0.8 }); else scrollTo({ top: y, behavior: reduced ? 'auto' : 'smooth' });
        resultEl.focus({ preventScroll: true });
        track('potential_check_result', { result: pick });
    };
    resultEl.querySelector('[data-redo]').addEventListener('click', () => {
        resultEl.hidden = true; resultEl.classList.remove('is-in');
        form.hidden = false;
        show(path.length - 1);
    });

    // ---- the review request ----
    contact.elements.form_start_time.value = String(Math.floor(Date.now() / 1000));
    const status = contact.querySelector('.form__status');
    const btn = contact.querySelector('.btn-submit');
    const label = contact.querySelector('.btn-submit__label');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const fields = {
        name: { el: contact.elements.name, err: document.getElementById('pc-e-name'), msg: 'Please tell us your name.' },
        email: { el: contact.elements.email, err: document.getElementById('pc-e-email'), msg: 'Please enter a valid email address.' },
    };
    const showErr = (f, msg) => { f.el.setAttribute('aria-invalid', msg ? 'true' : 'false'); f.el.setAttribute('aria-describedby', f.err.id); f.err.textContent = msg || ''; };
    const check = (k) => { const f = fields[k]; const ok = f.el.value.trim() !== '' && f.el.checkValidity(); showErr(f, ok ? '' : f.msg); return ok; };
    const syncComplete = () => contact.classList.toggle('is-complete', Object.keys(fields).every((k) => fields[k].el.value.trim() !== '' && fields[k].el.checkValidity()));
    contact.addEventListener('input', (e) => { syncComplete(); const k = Object.keys(fields).find((x) => fields[x].el === e.target); if (k && e.target.getAttribute('aria-invalid') === 'true') check(k); });

    contact.addEventListener('submit', async (e) => {
        e.preventDefault();
        const bad = Object.keys(fields).filter((k) => !check(k));
        if (bad.length) { fields[bad[0]].el.focus(); return; }

        const answers = {};
        path.forEach((k) => { answers[k] = answer(k); });
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
        label.textContent = 'Sending...';
        status.className = 'form__status';
        status.textContent = '';
        try {
            const res = await fetch('/potential-check/submit', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    name: contact.elements.name.value.trim(),
                    email: contact.elements.email.value.trim(),
                    phone: contact.elements.phone.value.trim() || null,
                    company: contact.elements.company.value.trim() || null,
                    result, answers,
                    honeypot: contact.elements.honeypot.value,
                    form_start_time: Number(contact.elements.form_start_time.value),
                }),
            });
            const out = await res.json().catch(() => ({}));
            if (res.ok && out.success) {
                const first = contact.elements.name.value.trim().split(/\s+/)[0];
                contact.closest('.pc__review').classList.add('is-sent');
                contact.closest('.pc__review').innerHTML =
                    `<p class="pc__read-k">Sent</p><h2 class="pc__review-h">Thanks, ${first.replace(/[&<>"]/g, '')}. It’s in.</h2>` +
                    `<p class="pc__review-p">We’ll look at your answers and reply within one working day with what we’d fix first.</p>`;
                track('generate_lead', { form: 'potential_check', result });
                return;
            }
            if (res.status === 422 && out.errors) {
                Object.entries(out.errors).forEach(([k, v]) => { if (fields[k]) showErr(fields[k], v[0]); });
                if (!out.errors.name && !out.errors.email) throw new Error(Object.values(out.errors)[0][0]);
                throw new Error('Please check the highlighted fields.');
            }
            if (res.status === 429) throw new Error('Too many requests from this connection. Please email sales@shifttechgs.com instead.');
            throw new Error(out.message || 'Something went wrong. Please email sales@shifttechgs.com.');
        } catch (err) {
            status.className = 'form__status err';
            status.textContent = err.message;
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            label.textContent = 'Review my potential';
        }
    });

    // the questions start hidden behind JS; with it, the first one shows
    form.classList.add('is-live');
    show(0, false);
})();
