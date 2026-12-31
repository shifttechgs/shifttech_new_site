/*
 * The live part of the quote, invoice and recurring forms: lines, totals, and what choosing a client,
 * project or request fills in. The markup: resources/views/crm/partials/lines.blade.php.
 * The server works the totals out again when it saves; these are only for show.
 */
window.crmDoc = (cfg) => {
    let key = 0;
    const num = (v) => (Number.isFinite(+v) ? +v : 0);
    const round = (v) => Math.round((v + Number.EPSILON) * 100) / 100;
    const row = (r = {}) => ({ key: ++key, description: r.description || '', quantity: r.quantity ?? 1, unit_price: r.unit_price ?? 0, from: r.from || '' });
    const blank = (r) => !r.description.trim() && !num(r.unit_price);
    return {
        rows: (cfg.rows && cfg.rows.length ? cfg.rows : [{}]).map(row),
        currency: cfg.currency || 'ZAR', discount: cfg.discount || 0, paid: cfg.paid || 0, deposit: cfg.deposit || 0,
        status: cfg.status || 'Draft', client: cfg.client || '', link: cfg.link || '', repeat: !!cfg.repeat, frequency: cfg.frequency || 'Monthly',
        clients: cfg.clients || {}, jobs: cfg.jobs || [], requests: cfg.requests || [],

        init() { if (this.link && cfg.fill) this.pickJob(this.link); if (cfg.request) this.pickRequest(cfg.request); },

        get who() { return this.clients[this.client]?.name || ''; },
        get email() { return this.clients[this.client]?.email || ''; },
        get sub() { return round(this.rows.reduce((s, r) => s + round(num(r.quantity) * num(r.unit_price)), 0)); },
        get total() { return Math.max(0, round(this.sub - num(this.discount))); },
        get owed() { return Math.max(0, round(this.total - num(this.paid))); },
        get clientJobs() { return this.jobs.filter((j) => j.client === this.client); },
        sum(r) { return this.money(num(r.quantity) * num(r.unit_price)); },
        money(v) {
            v = round(num(v));
            const [a, b] = Math.abs(v).toFixed(2).split('.');
            return `${v < 0 ? '-' : ''}${this.currency === 'ZAR' ? 'R' : this.currency}\u00a0${a.replace(/\B(?=(\d{3})+$)/g, '\u00a0')}${b === '00' ? '' : '.' + b}`;
        },

        add(r) {
            if (r) this.rows = this.rows.filter((x) => !blank(x));
            this.rows.push(row(r));
            if (!r) this.$nextTick(() => [...this.$root.querySelectorAll('[data-line]')].pop()?.focus());
        },
        addService(e) {
            const s = cfg.services[e.target.value];
            e.target.value = '';
            if (s) this.add({ description: s.name, unit_price: s.price });
        },
        drop(r) { this.rows = this.rows.filter((x) => x !== r); if (!this.rows.length) this.add(); },
        // lines a project or request brought in are swapped; lines typed by hand stay
        bring(rows) {
            this.rows = this.rows.filter((r) => !r.from && !blank(r)).concat(rows.map((r) => row({ ...r, from: 'link' })));
            if (!this.rows.length) this.rows = [row()];
        },
        pickJob(id) {
            const j = this.jobs.find((x) => x.id === id);
            this.link = j ? id : '';
            this.bring(j ? j.rows : []);
            if (j && num(j.deposit)) this.paid = j.deposit;
        },
        async pickClient(id) {
            this.client = id;
            if (this.jobs.length && this.link) this.pickJob('');
            if (!cfg.requestsUrl) return;
            this.requests = []; this.link = '';
            this.bring([]);
            if (!id) return;
            try {
                const res = await fetch(`${cfg.requestsUrl}?client_id=${encodeURIComponent(id)}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (res.ok && this.client === id) this.requests = await res.json();
            } catch (e) { /* the quote can still be written by hand */ }
        },
        // fills only what is still empty, so nothing typed is lost
        pickRequest(id) {
            const r = this.requests.find((x) => String(x.id) === String(id));
            this.link = r ? String(r.id) : '';
            this.bring(r && r.service ? [{ description: r.service.name, unit_price: r.service.unit_price }] : []);
            if (!r) return;
            const put = (name, v) => { const el = this.$root.elements[name]; if (el && v && !el.value.trim()) el.value = v; };
            put('job_title', r.title); put('internal_notes', [r.description, r.assessment_notes].filter(Boolean).join('\n\n'));
        },
    };
};
