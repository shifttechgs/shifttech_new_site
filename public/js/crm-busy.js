/*
 * Shows a spinner in the button while a form is being saved, and ignores a second click until the
 * server answers. Covers every POST form on the page, also ones added later; nothing to add per form.
 * Buttons outside their form, or that call requestSubmit(), work too. Styles: public/css/busy.css.
 * A form that should not do this: data-no-busy.
 */
(() => {
    let clicked = null, live;
    const BTN = 'button, input[type="submit"]';

    document.addEventListener('click', (e) => { clicked = e.target.closest?.(BTN) || null; }, true);

    const free = (form) => {
        delete form.dataset.busy;
        document.querySelectorAll('.is-busy').forEach((b) => { if (b.busyForm === form) { b.classList.remove('is-busy'); b.removeAttribute('aria-busy'); } });
        if (live) live.textContent = '';
    };

    const start = (form, btn) => {
        form.dataset.busy = '1';
        if (btn) {
            btn.style.setProperty('--busy', getComputedStyle(btn).color);
            btn.busyForm = form;
            btn.classList.add('is-busy');
            btn.setAttribute('aria-busy', 'true');
        }
        if (!live) { live = document.createElement('p'); live.className = 'busy-live'; live.setAttribute('role', 'status'); (form.closest('dialog') || document.body).append(live); }
        live.textContent = 'Saving…';
        // the page normally changes long before this; if it never does, let them try again
        setTimeout(() => free(form), 30000);
    };

    // capture: runs even where a form stops the event. The timeout lets confirm() and Alpine cancel first.
    window.addEventListener('submit', (e) => {
        const form = e.target;
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post' || form.matches('[data-no-busy]') || form.target === '_blank') return;
        if (form.dataset.busy) { e.preventDefault(); e.stopImmediatePropagation(); return; }
        const btn = e.submitter || clicked || form.querySelector('[type="submit"], button:not([type])');
        setTimeout(() => { if (!e.defaultPrevented) start(form, btn); }, 0);
    }, true);

    // coming back with the browser's Back button must not show a button that is still spinning
    window.addEventListener('pageshow', (e) => { if (e.persisted) document.querySelectorAll('form[data-busy]').forEach(free); });
})();
