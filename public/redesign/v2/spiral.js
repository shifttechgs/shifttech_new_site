/* ShiftTech redesign v2: the case-study spiral hero.
 *
 * Every card sits on one helix. A single value, `phase`, moves all of them along it:
 * as phase grows, each card climbs and turns round the axis, and a card that reaches
 * the top comes back in at the bottom (it fades out and in at the ends), so the spiral
 * never runs out. Phase advances by itself, faster while the page scrolls, and follows
 * a horizontal drag. Cards facing away are dimmed, the way a lit drum would be.
 * The pointer slows it down so a card can be clicked; a tip shows the project's name.
 * Reduced motion: one still pose (still draggable).
 */
(() => {
    const root = document.querySelector('.sp');
    if (!root) return;
    const view = root.querySelector('.sp__view');
    const helix = root.querySelector('.sp__helix');
    const cards = [...root.querySelectorAll('.sp__card')].map((el) => ({ el, shade: el.querySelector('.sp__shade') }));
    const tip = root.querySelector('.sp__tip');
    const tipName = root.querySelector('.sp__tip-name');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;
    const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const smooth = (a, b, v) => { const t = clamp((v - a) / (b - a)); return t * t * (3 - 2 * t); };

    const N = cards.length;
    const TURNS = 3.4;
    let R = 430, PITCH = 250, CARD_W = 280, SLOPE = 5;

    function layout() {
        const W = view.clientWidth, H = view.clientHeight;
        const small = innerWidth < 760;
        CARD_W = small ? Math.min(W * 0.27, H * 0.24, 112) : clamp(Math.min(W * 0.2, H * 0.215), 140, 230);
        R = CARD_W * 1.42;                            // about eight cards to a turn
        PITCH = CARD_W * 1.08;                        // the gap between turns
        SLOPE = (Math.atan(PITCH / (2 * Math.PI * R)) * 180) / Math.PI;   // each card leans with the spiral
        root.style.setProperty('--card-w', CARD_W.toFixed(0) + 'px');
        void H;
    }

    // the phase: 1 = every card has moved one whole place along the spiral
    let phase = 0, vel = 0, dragVel = 0, lastY = scrollY, slow = 1, slowTarget = 1;
    let dragging = false, dragX = 0, moved = 0;

    view.addEventListener('pointerdown', (e) => {
        dragging = true; moved = 0; dragX = e.clientX;
        view.setPointerCapture(e.pointerId);
        root.classList.add('is-dragging');
    });
    view.addEventListener('pointermove', (e) => {
        if (finePointer && !dragging) {
            tip.style.translate = `${e.clientX}px ${e.clientY}px`;
        }
        if (!dragging) return;
        const dx = e.clientX - dragX;
        dragX = e.clientX;
        moved += Math.abs(dx);
        dragVel = dx * 0.0016;
        phase += dragVel;
    });
    const release = () => { dragging = false; root.classList.remove('is-dragging'); };
    view.addEventListener('pointerup', release);
    view.addEventListener('pointercancel', release);
    // a drag is not a click
    view.addEventListener('click', (e) => { if (moved > 6) { e.preventDefault(); e.stopPropagation(); } }, true);

    if (finePointer) {
        view.addEventListener('pointerover', (e) => {
            const card = e.target.closest('.sp__card');
            slowTarget = card ? 0.12 : 0.45;
            if (card) { tipName.textContent = card.dataset.name; tip.classList.add('is-on'); }
            else tip.classList.remove('is-on');
        });
        view.addEventListener('pointerleave', () => { slowTarget = 1; tip.classList.remove('is-on'); });
    }

    let visible = true;
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; }, { threshold: 0 }).observe(root);

    let last = performance.now();
    function frame(now) {
        requestAnimationFrame(frame);
        const dt = Math.min(64, now - last);
        last = now;
        if (!visible) return;

        // scrolling spins it up; it eases back to a slow drift
        const dy = scrollY - lastY;
        lastY = scrollY;
        vel += (dy * 0.00022 - vel) * 0.14;
        slow += (slowTarget - slow) * 0.08;
        if (!dragging) {
            dragVel *= 0.94;
            phase += dragVel + (reduced ? 0 : (dt * 0.00011 * slow)) + vel;
        }

        const step = 1 / N;
        for (let i = 0; i < N; i++) {
            let s = (i * step + phase * step) % 1;
            if (s < 0) s += 1;
            const a = s * TURNS * 360;                       // round the axis
            const y = (0.5 - s) * TURNS * PITCH;             // up the axis
            const rad = (a * Math.PI) / 180;
            const facing = Math.cos(rad);                    // 1 = straight at us, -1 = inside of the far side
            const ends = smooth(0, 0.07, s) * (1 - smooth(0.93, 1, s));
            const c = cards[i];
            c.el.style.transform = `translate3d(-50%, -50%, 0) translateY(${y.toFixed(1)}px) rotateY(${a.toFixed(2)}deg) translateZ(${R.toFixed(1)}px) rotateZ(${(-SLOPE).toFixed(2)}deg)`;
            c.el.style.opacity = ends.toFixed(3);
            c.el.style.visibility = ends < 0.01 ? 'hidden' : '';
            // lit from the front: front faces clear, side faces darker, the far (inside) faces dim
            const shade = facing > 0 ? 0.7 - facing * 0.7 : 0.78 + -facing * 0.16;
            c.shade.style.opacity = shade.toFixed(3);
            c.el.style.pointerEvents = facing > 0.35 && ends > 0.5 ? '' : 'none';
        }
    }

    layout();
    addEventListener('resize', layout, { passive: true });
    requestAnimationFrame(frame);
})();
