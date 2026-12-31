/* Client discovery: one screen at a time, saved as they type. The server checks everything again;
   the `if` rules here mirror App\Services\Discovery\Questionnaire. */
(() => {
    const D = JSON.parse(document.getElementById('dq').textContent);
    const A = Array.isArray(D.answers) ? {} : D.answers;
    const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
    const csrf = $('meta[name=csrf-token]').content;
    const saveEl = $('#save'), fail = $('#fail'), next = $('#next'), back = $('#back'), bar = $('#bar');
    const byKey = Object.fromEntries(D.screens.map(s => [s.key, s]));
    let at = null, dirty = false, timer = 0, busy = false, chain = Promise.resolve(), editing = null;   // editing: the screens there were when they chose Edit

    /* ---- rules ---- */
    const blank = v => v == null || v === '' || (Array.isArray(v) && !v.length);
    const focus = () => { const x = A.areas || []; return x.length === 1 ? x[0] : (x.includes(A.primary_area) ? A.primary_area : null); };
    const holds = rules => (rules || []).every(([k, op, want]) => {
        const v = k === 'focus' ? focus() : A[k];
        return op === 'in' ? want.includes(v) : op === 'has' ? [].concat(v || []).some(x => want.includes(x)) : op === 'many' ? (v || []).length > 1 : !blank(v);
    });
    const empty = k => Object.keys(byKey[k].fields).every(f => blank(A[f]));
    const missing = k => Object.entries(byKey[k].fields).some(([f, d]) => d.required && holds(d.if) && blank(A[f]));
    const path = () => D.screens.filter(s => holds(s.if)).map(s => s.key).concat('review');

    /* ---- reading fields ---- */
    const box = k => $(`[data-field="${k}"]`);
    const picked = (el, n) => { const c = $(`input[name="${n}"]:checked`, el); return c && !c.closest('[hidden]') ? c.value : null; };
    function read(k, type) {
        const el = box(k);
        if (type === 'choice') return picked(el, k);
        if (type === 'multi') return $$('input:checked', el).map(i => i.value);
        if (type === 'number') { const b = picked(el, k + '-b'), v = $('input[type=text]', el).value.trim(); return b === 'unknown' ? { basis: b, value: null } : v ? { basis: b, value: v } : null; }
        if (type === 'money') {
            const cur = $('[data-cur]', el).value, p = picked(el, k), amount = $('[data-amount]', el).value.trim();
            if (p === 'undecided') return { undecided: true };
            if (p === 'amount') return amount ? { currency: cur, amount, currency_name: $('[data-curname]', el).value } : null;
            return p ? { currency: cur, band: p.split(':')[1] } : null;
        }
        return $('input, textarea', el).value;
    }
    const collect = () => {
        const out = {};
        for (const [k, f] of Object.entries(byKey[at]?.fields || {})) { out[k] = read(k, f.type); A[k] = out[k]; }
        return out;
    };

    /* ---- showing what applies ---- */
    function refresh() {
        for (const [k, f] of Object.entries(byKey[at]?.fields || {})) {
            const el = box(k);
            el.hidden = !holds(f.if);
            for (const [other, map] of Object.entries(f.q_by || {})) $('[data-label]', el).textContent = map[A[other]] || f.q;
            if (f.only_from) $$('[data-opt]', el).forEach(o => { o.hidden = !(A[f.only_from] || []).includes(o.dataset.opt); });
            if (f.type === 'number') $('input[type=text]', el).disabled = picked(el, k + '-b') === 'unknown';
            if (f.type === 'money') {
                const cur = $('[data-cur]', el).value;
                $$('[data-band]', el).forEach(o => { o.hidden = o.dataset.band !== cur; });
                $('.amt', el).hidden = picked(el, k) !== 'amount';
                $('[data-curname]', el).hidden = cur !== 'other';
            }
        }
    }
    function view(name) {
        $$('[data-view]').forEach(v => { v.hidden = v.dataset.view !== name; });
        document.body.classList.toggle('night', name !== 'ask');
        bar.hidden = name !== 'ask';
        if (name !== 'ask') saveEl.textContent = '';
    }
    function show(key, push = true) {
        const p = path();
        if (!p.includes(key)) key = p.find(k => k === 'review' || missing(k)) || p[0];
        at = key;
        $$('.scr').forEach(s => { const on = s.dataset.screen === key; s.hidden = !on; s.classList.toggle('is-in', on); });
        fail.hidden = true;
        refresh();
        const i = p.indexOf(key), pct = Math.round(i / (p.length - 1) * 100), secs = [...Object.keys(D.sections), 'review'];
        $('i', bar).style.width = Math.max(3, pct) + '%'; bar.setAttribute('aria-valuenow', pct);
        const sec = secs.indexOf(byKey[key]?.section || 'review');
        $$('.idx li').forEach((li, n) => { li.classList.toggle('is-done', n < sec); li.classList.toggle('is-on', n === sec); n === sec ? li.setAttribute('aria-current', 'step') : li.removeAttribute('aria-current'); });
        $('[data-t]', next).textContent = key === 'review' ? 'Submit my discovery' : editing ? 'Save and go back to check' : 'Continue';
        back.style.visibility = i ? '' : 'hidden';
        if (push) history.pushState({ at: key }, '');
        scrollTo(0, 0);
        $('#h-' + key).focus({ preventScroll: true });
        if (key === 'review') review();
    }

    /* ---- talking to the server ---- */
    class Stop extends Error {}
    async function post(url, data, keepalive = false) {
        let r;
        try { r = await fetch(url, { method: 'POST', credentials: 'same-origin', keepalive, headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ ref: D.ref, ...data }) }); }
        catch { throw new Error('You seem to be offline. Your answers are still on this page.'); }
        if (r.status === 401 || r.status === 419) throw new Stop('This page has been open for a while. Open the link in your email again to carry on. Everything marked “Saved” is still there.');
        if (r.status === 409) { dirty = false; location.reload(); return new Promise(() => {}); }
        if (!r.ok) throw new Error('Something went wrong on our side. Your answers are still on this page.');
        return r.json();
    }
    const say = (t, bad) => { saveEl.textContent = t; saveEl.classList.toggle('is-bad', !!bad); };
    /* one save at a time, in order */
    function save(complete) {
        clearTimeout(timer);
        const screen = at, answers = collect();
        const job = chain.then(async () => {
            say('Saving…');
            const r = await post(D.urls.save, { screen, answers, complete });
            if (!timer) dirty = false;
            say('Saved');
            return r;
        });
        timer = 0;
        chain = job.catch(e => {
            say('Not saved yet', true);
            if (e instanceof Stop) { problem(e.message); return; }
            if (!complete && !timer) timer = setTimeout(autosave, 6000);
        });
        return job;
    }
    const autosave = () => { if (byKey[at]) save(false).catch(() => {}); };
    const problem = t => { fail.textContent = t; fail.hidden = false; };
    const errors = list => {
        let first;
        for (const k of Object.keys(byKey[at]?.fields || {})) {
            const el = box(k), msg = list[k] || '';
            el.classList.toggle('is-bad', !!msg);
            $('.f__err', el).textContent = msg;
            $$('input, textarea', el).forEach(i => msg ? i.setAttribute('aria-invalid', 'true') : i.removeAttribute('aria-invalid'));
            if (msg && !first) first = el;
        }
        if (first) $('input:not(:disabled), textarea', first)?.focus();
        return !!first;
    };
    async function working(fn) {
        if (busy) return;
        busy = true; next.disabled = true; next.setAttribute('aria-busy', 'true'); fail.hidden = true;
        try { await fn(); } catch (e) { problem(e.message + (e instanceof Stop ? '' : ' Please try again.')); }
        busy = false; next.disabled = false; next.removeAttribute('aria-busy');
    }

    /* ---- review ---- */
    async function review() {
        const root = $('#review');
        root.textContent = '';
        try {
            await chain;
            const { items } = await post(D.urls.review, {});
            const make = (tag, cls, text) => { const e = document.createElement(tag); e.className = cls; if (text != null) e.textContent = text; return e; };
            let sec, group;
            for (const it of items) {
                if (it.section !== sec) { sec = it.section; group = make('div', 'rv'); group.append(make('h3', 'rv__h', sec)); root.append(group); }
                const row = make('div', 'rv__i'), edit = make('button', 'rv__e', 'Edit');
                edit.type = 'button'; edit.setAttribute('aria-label', 'Edit: ' + it.question);
                edit.onclick = () => { editing = path(); show(it.screen); };
                row.append(make('p', 'rv__q', it.question), make('p', 'rv__a', it.answer), edit);
                group.append(row);
            }
        } catch (e) { problem(e.message); }
    }

    /* ---- events ---- */
    $('#start').onclick = () => {
        const go = $('#start');
        go.disabled = true; go.setAttribute('aria-busy', 'true');
        post(D.urls.start, {}).then(() => { view('ask'); show(D.at || D.screens[0].key); })
            .catch(x => { let p = $('#start-fail'); if (!p) { p = document.createElement('p'); p.id = 'start-fail'; p.className = 'lead'; p.setAttribute('role', 'alert'); go.after(p); } p.textContent = x.message; })
            .finally(() => { go.disabled = false; go.removeAttribute('aria-busy'); });
    };
    $('#form').addEventListener('submit', e => {
        e.preventDefault();
        working(async () => {
            if (at === 'review') {
                const r = await post(D.urls.submit, {});
                if (r.screen) { editing = path(); show(r.screen); errors(r.errors); return; }
                dirty = false;
                view('done'); history.replaceState({ done: 1 }, ''); scrollTo(0, 0); $('[data-view=done] h1').focus();
                return;
            }
            const r = await save(true);
            if (errors(r.errors)) return;
            const p = path(), i = p.indexOf(at);
            // after an edit go straight back to the check, unless the change opened new questions
            const open = editing && p.slice(i + 1).find(k => k !== 'review' && (missing(k) || (!editing.includes(k) && empty(k))));
            const to = editing ? (open || 'review') : p[i + 1];
            if (to === 'review') editing = null;
            show(to);
        });
    });
    back.onclick = () => { if (busy) return; editing = null; if (dirty) autosave(); const p = path(); show(p[Math.max(0, p.indexOf(at) - 1)]); };
    $('#form').addEventListener('input', e => {
        const el = e.target.closest('[data-field]');
        if (!el) return;
        if (e.target.matches('.num input[type=text]')) { /* typing a figure means it is known */ const u = $('input[value=unknown]', el); if (u.checked) $('input[value=estimate]', el).checked = true; }
        if (e.target.type === 'checkbox' && e.target.value === 'unsure' && e.target.checked) $$('input:checked', el).forEach(i => { if (i !== e.target) i.checked = false; });
        else if (e.target.type === 'checkbox' && e.target.checked) { const u = $('input[value=unsure]', el); if (u) u.checked = false; }
        collect(); refresh();
        el.classList.remove('is-bad'); $('.f__err', el).textContent = '';
        dirty = true; clearTimeout(timer); timer = setTimeout(autosave, 900);
    });
    $('#form').addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey) && e.target.matches('textarea')) $('#form').requestSubmit(); });
    addEventListener('popstate', e => {
        if ($('[data-view=done]').hidden === false) return;
        if (dirty) autosave();
        if (e.state?.at) { view('ask'); show(e.state.at, false); } else view('welcome');
    });
    addEventListener('online', () => { if (dirty) autosave(); });
    addEventListener('pagehide', () => { if (dirty && byKey[at]) post(D.urls.save, { screen: at, answers: collect(), complete: false }, true).catch(() => {}); });
    addEventListener('beforeunload', e => { if (dirty && saveEl.classList.contains('is-bad')) e.preventDefault(); });
})();
