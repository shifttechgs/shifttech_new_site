{{-- Google Analytics 4, production only, and only with the visitor's consent.

     Consent comes from the cookie popup (redesign/partials/consent.blade.php), stored in
     localStorage as "st-consent". Until the visitor accepts statistics, the gtag library is
     never fetched, so no _ga cookie is set and nothing is sent to Google. Google Consent Mode
     v2 is declared too (everything denied by default), so the tag itself also knows the state.

     Once consent exists, the library (about 170 KB) is fetched after the visitor's first
     scroll, tap or key press, or 6 s after load, whichever comes first, so it never competes
     with the page itself. Events queued in dataLayer before then (page_view included) are
     sent when it arrives. The popup calls window.stConsent.load() when consent is given. --}}
@production
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    (function () {
        var c = null;
        try { c = JSON.parse(localStorage.getItem('st-consent') || 'null'); } catch (e) {}
        // same rule as the popup: a choice older than 12 months no longer counts
        var ok = !!(c && c.v === 1 && c.analytics && (Date.now() - Date.parse(c.at)) < 365 * 864e5);
        gtag('consent', 'default', {
            analytics_storage: ok ? 'granted' : 'denied',
            ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied'
        });
        gtag('js', new Date());
        gtag('config', '{{ config('services.google_analytics.id') }}');

        var done = false, armed = false, evs = ['scroll', 'pointerdown', 'keydown', 'touchstart'];
        function go() {
            if (done) return; done = true;
            evs.forEach(function (e) { removeEventListener(e, go, { passive: true }); });
            var s = document.createElement('script'); s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id={{ config('services.google_analytics.id') }}';
            document.head.appendChild(s);
        }
        function arm() {
            if (armed) return; armed = true;
            evs.forEach(function (e) { addEventListener(e, go, { passive: true, once: true }); });
            if (document.readyState === 'complete') setTimeout(go, 6000);
            else addEventListener('load', function () { setTimeout(go, 6000); });
        }
        window.stConsent = window.stConsent || {};
        // called by the popup: consent given now, so load straight away
        window.stConsent.load = function () { gtag('consent', 'update', { analytics_storage: 'granted' }); go(); };
        window.stConsent.deny = function () { gtag('consent', 'update', { analytics_storage: 'denied' }); };
        if (ok) arm();
    })();
</script>
@endproduction
