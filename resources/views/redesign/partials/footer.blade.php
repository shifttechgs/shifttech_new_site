@php
    $onHome = request()->routeIs('home');
    $h = $onHome ? '' : url('/');
@endphp
{{-- ============ FOOTER (after lpas.com): a full-screen image panel that settles as it
     arrives, carrying the big links; then a calm base with the index, offices and wordmark.
     Script: public/redesign/v2/journey.js --}}
<footer class="fx" aria-label="Site footer">
    <canvas class="fx__stars" aria-hidden="true"></canvas>
    <div class="fx__base">
        <div class="fx__row">
            <nav class="fx__index" aria-label="Footer">
                <a class="ln" href="{{ url('/work') }}">Work</a>
                <a class="ln" href="{{ url('/services') }}">Services</a>
                <a class="ln" href="{{ $h }}#process">Process</a>
                <a class="ln" href="{{ url('/agency') }}">About</a>
                <a class="ln" href="{{ url('/blog') }}">Blog</a>
                <a class="ln" href="{{ url('/contact') }}">Contact</a>
            </nav>
            <img class="fx__logo" src="{{ asset('assets/images/logo/shifttech-white.png') }}" alt="ShiftTech" width="780" height="186" loading="lazy">
        </div>

        <div class="fx__row fx__row--info">
            <div class="fx__offices">
                <div>
                    <p class="fx__city">Cape Town</p>
                    <p>Studio · South Africa</p>
                    <a class="ln" href="tel:+27814303023">+27 81 430 3023</a>
                    <a class="ln" href="mailto:sales@shifttechgs.com" data-track="footer_email">sales@shifttechgs.com</a>
                </div>
            </div>
            <div class="fx__social">
                <a class="ln ln--on" href="https://www.linkedin.com/company/shifttech-global-solutions/" rel="noopener" target="_blank">LinkedIn</a>
                <a class="ln ln--on" href="https://wa.me/27814303023" rel="noopener" target="_blank">WhatsApp</a>
            </div>
        </div>

        

        {{-- the mountain, with a ShiftTech flag hoisted on its highest point (Maclear's Beacon, 62% across the drawing) --}}
        <div class="fx__mtnw">
            <img class="fx__mtn" src="/redesign/v2/img/table-mountain-ink.webp" alt="Table Mountain, drawn in ink, with a flag on its highest point" width="2172" height="243" decoding="async">
            {{-- the flag is drawn as cloth on a small canvas (journey.js: footer flag): a ripple travels out
                 from the pole, growing towards the free end, with light and shade on the folds --}}
            <span class="fx__flag" aria-hidden="true"><i><canvas class="fx__cloth" data-logo="{{ asset('assets/images/logo/shifttech.png') }}"></canvas></i></span>
        </div>
        {{-- three zones: the small print left, the clock centred, back to top on the far right --}}
        <div class="fx__foot">
            <div class="fx__legal">
                <p>© {{ date('Y') }} ShiftTech Global Solutions (Pty) Ltd</p>
                <a class="ln" href="{{ url('/privacy') }}">Privacy</a>
                <a class="ln" href="{{ url('/legal') }}">Legal</a>
                <a class="ln" href="{{ url('/privacy') }}#cookies" data-consent-open>Cookie settings</a>
            </div>
            <p class="fx__clock">Cape Town <time data-clock>--:--</time> SAST</p>
            {{-- the arrow leaves through the top of its circle on hover and comes back in from below;
                 the click glides up with Lenis where it runs, and #main is the no-script fallback --}}
            <a class="fx__top" href="#main" data-track="footer_top">
                <span class="fx__top-t">Back to top</span>
                <span class="fx__top-ic" aria-hidden="true">
                    <svg viewBox="0 0 16 16" width="14" height="14"><path d="M8 13V3.5M3.5 8 8 3.5 12.5 8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <svg viewBox="0 0 16 16" width="14" height="14"><path d="M8 13V3.5M3.5 8 8 3.5 12.5 8" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            </a>
        </div>
        <script>
            document.querySelector('.fx__top')?.addEventListener('click', (e) => {
                e.preventDefault();
                const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (window.lenis && !reduced) window.lenis.scrollTo(0, { duration: 1.6 });
                else scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
                // hand keyboard focus back to the page start, without a second jump
                document.getElementById('main')?.focus({ preventScroll: true });
            });
        </script>
    </div>
</footer>