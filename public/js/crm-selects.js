/*
 * Searchable dropdowns for the CRM. Long <select>s (7+ choices, and every client picker) become
 * a Tom Select dropdown you can type into. The original <select> stays in the form underneath, so
 * form posts, `required`, Alpine's x-model and @change all keep working (Tom Select fires
 * `change` on it). Left as styled native dropdowns: filters in GET toolbars, the pipeline card
 * menu, multi-selects, anything marked data-native, and dropdowns whose options Alpine builds
 * (a <template> inside the select), which Tom Select could not keep in step with.
 */
(() => {
    const SKIP = '[multiple], [size], [data-native], .lxl-tools select, .lxp-tools select, .lxp-card__move select, form[method="GET"] select, form[method="get"] select';

    const wants = (sel) =>
        !sel.tomselect && !sel.matches(SKIP) && !sel.closest('template') && !sel.querySelector('template')
        && (/client_id$/.test(sel.name || '') || sel.options.length >= 7);

    // Give every dropdown a name for screen readers: tie the label above it to it (clicking the label
    // then opens the field too), or use its first choice ("All statuses") when a filter has none.
    let n = 0;
    const name = (sel) => {
        if (sel.closest('template') || sel.labels.length || sel.getAttribute('aria-label') || sel.getAttribute('aria-labelledby')) return;
        const label = [...(sel.parentElement?.children || [])].find((e) => e.matches('label:not([for])') && !e.querySelector('input, select, textarea'));
        if (label) { sel.id = sel.id || `lx-sel-${++n}`; label.htmlFor = sel.id; }
        else if (sel.options[0]) sel.setAttribute('aria-label', sel.title || sel.options[0].textContent.trim());
    };

    const enhance = (sel) => {
        name(sel);
        if (!window.TomSelect || !wants(sel)) return;
        const empty = [...sel.options].find((o) => o.value === '');
        const ts = new TomSelect(sel, {
            create: false,
            // the empty choice shows as the placeholder, not as a picked item; optional fields get a clear button
            allowEmptyOption: false,
            plugins: sel.required ? [] : { clear_button: { className: 'clear', title: 'Clear', html: (d) => `<button type="button" class="${d.className}" title="${d.title}" aria-label="${d.title}">×</button>` } },
            maxOptions: null,
            placeholder: empty ? empty.textContent.trim() : 'Choose…',
            searchField: ['text'],
            hidePlaceholder: true,
            closeAfterSelect: true,
            render: { no_results: () => '<div class="no-results">No match</div>' },
            // the chosen option stays readable, and steps aside only while someone types a search
            onType(text) { this.wrapper.classList.toggle('is-typing', !!text); },
            onDropdownClose() { this.wrapper.classList.remove('is-typing'); },
            onDropdownOpen(list) {
                this.control_input.value = '';
                // open upwards when there is no room below
                list.classList.remove('is-up');
                const box = this.control.getBoundingClientRect(), h = list.offsetHeight + 12;
                list.classList.toggle('is-up', box.bottom + h > innerHeight && box.top > h);
            },
        });
        // keep error styling and the disabled state in step with the <select>
        if (sel.classList.contains('crm-input-error')) ts.wrapper.classList.add('crm-input-error');
        if (sel.disabled) ts.disable();
        // if Alpine (or other code) sets the value later, show it
        const sync = () => { if (ts.getValue() !== sel.value) ts.setValue(sel.value, true); };
        sel.addEventListener('lx:sync', sync);
        new MutationObserver(sync).observe(sel, { attributes: true, attributeFilter: ['value'] });
    };

    const run = (root = document) => root.querySelectorAll('.lx select').forEach(enhance);

    const start = () => {
        run();
        // selects added later (modals, Alpine x-if blocks)
        new MutationObserver((muts) => muts.forEach((m) => m.addedNodes.forEach((n) => {
            if (n.nodeType !== 1) return;
            if (n.matches && n.matches('select')) enhance(n); else if (n.querySelectorAll) run(n);
        }))).observe(document.body, { childList: true, subtree: true });
    };

    // after Alpine has set x-model values, so the dropdowns open on the right choice
    let started = false;
    const once = () => { if (!started) { started = true; start(); } };
    document.addEventListener('alpine:initialized', () => setTimeout(once, 0));
    window.addEventListener('load', () => setTimeout(once, 50));
})();
