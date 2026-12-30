<script>
    // circles: point at a slice or its line in the list, and the middle shows that one
    document.querySelectorAll('[data-donut]').forEach((d) => {
        const big = d.querySelector('.dsh-donut__mid [data-big]'), small = d.querySelector('.dsh-donut__mid [data-small]');
        const pick = (n) => {
            const row = n === null ? null : d.querySelector(`li[data-n="${n}"]`);
            d.classList.toggle('is-picking', !!row);
            d.querySelectorAll('[data-n]').forEach((e) => e.classList.toggle('is-on', !!row && e.dataset.n === n));
            big.textContent = row ? row.dataset.big : big.dataset.was;
            small.textContent = row ? row.dataset.small : small.dataset.was;
        };
        d.querySelectorAll('[data-n]').forEach((e) => {
            e.addEventListener('pointerenter', () => pick(e.dataset.n));
            e.addEventListener('pointerleave', () => pick(null));
            e.addEventListener('focusin', () => pick(e.dataset.n));
            e.addEventListener('focusout', () => pick(null));
        });
    });
</script>
