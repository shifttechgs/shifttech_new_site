{{-- Google Analytics 4, production only. The gtag library (about 170 KB) is fetched after the
     visitor's first scroll, tap or key press, or 6 s after load, whichever comes first, so it
     never competes with the page itself for the network or the main thread. Events queued in
     dataLayer before then (page_view included) are sent when it arrives. --}}
@production
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '{{ config('services.google_analytics.id') }}');
    (function () {
        var done = false, evs = ['scroll', 'pointerdown', 'keydown', 'touchstart'];
        function go() {
            if (done) return; done = true;
            evs.forEach(function (e) { removeEventListener(e, go, { passive: true }); });
            var s = document.createElement('script'); s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id={{ config('services.google_analytics.id') }}';
            document.head.appendChild(s);
        }
        evs.forEach(function (e) { addEventListener(e, go, { passive: true, once: true }); });
        addEventListener('load', function () { setTimeout(go, 6000); });
    })();
</script>
@endproduction
