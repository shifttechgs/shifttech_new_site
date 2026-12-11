{{-- The policy pages' index (/privacy, /legal): lights the section being read, the last one whose top has passed 30% of the screen, and on phones keeps that chip in view. --}}
<script>
(() => {
    const links = [...document.querySelectorAll('.pv-toc a[data-pv]')];
    const secs = links.map((a) => document.getElementById(a.dataset.pv));
    if (!links.length) return;
    let on = -1, raf = 0;
    const pick = () => {
        raf = 0;
        const line = innerHeight * .3;
        let i = 0;
        secs.forEach((s, k) => { if (s.getBoundingClientRect().top <= line) i = k; });
        if (i === on) return;
        on = i;
        links.forEach((a, k) => a.toggleAttribute('aria-current', k === i));
        // keep the lit chip in view on phones, where the index scrolls sideways
        const ol = links[i].closest('ol');
        if (ol.scrollWidth > ol.clientWidth) {
            const x = ol.scrollLeft + links[i].getBoundingClientRect().left - ol.getBoundingClientRect().left - parseFloat(getComputedStyle(ol).paddingLeft);
            ol.scrollTo({ left: Math.max(0, x), behavior: 'smooth' });
        }
    };
    addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(pick); }, { passive: true });
    addEventListener('resize', pick);
    pick();
})();
</script>
