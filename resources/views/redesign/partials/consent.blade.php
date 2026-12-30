{{-- Cookie popup ("Data protection"), bottom left, on every public page. On phones it is a slim
     bar (short text, one row of buttons), at the top on the home page so the hero stays clear;
     Settings opens it in full.

     Shown until the visitor chooses, then again after 12 months, or when they press
     "Cookie settings" in the footer (any element with [data-consent-open]).
     The choice is stored in localStorage as "st-consent": {v: 1, analytics: bool, at: ISO date}.
     The analytics partial reads the same key before loading Google Analytics, and exposes
     window.stConsent.load()/deny() in production for a choice made on this page.

     Keep the privacy notice (redesign/privacy.blade.php, Cookies) in step with this.
     Styles: public/redesign/v2/redesign.css (COOKIE POPUP). --}}
<section class="ck" id="ck" role="dialog" aria-modal="false" aria-labelledby="ck-title" aria-describedby="ck-text" hidden>
    <p class="ck__eb" id="ck-title">Data protection</p>
    <div class="ck__main">
        <h2 class="ck__h">A quick note about cookies.</h2>
        <p class="ck__p" id="ck-text"><span class="ck__long">We only use what's necessary and, with your consent, statistics to improve the website. The choice is yours. More in our</span><span class="ck__short">OK to use cookies for visit statistics? See our</span> <a class="ln ln--on" href="{{ url('/privacy') }}#cookies">privacy notice</a>.</p>
    </div>

    <div class="ck__set" id="ck-set" hidden>
        <div class="ck__opt">
            <div><b>Necessary</b><span>Keep the site and its forms working. Always on.</span></div>
            <span class="ck__sw ck__sw--on" aria-hidden="true"></span>
            <span class="sr-only">Always on</span>
        </div>
        <label class="ck__opt" for="ck-stats">
            <div><b>Statistics</b><span>Google Analytics counts visits and pages read, so we can improve the site. It does not tell us who you are.</span></div>
            <input class="ck__in" type="checkbox" id="ck-stats">
            <span class="ck__sw" aria-hidden="true"></span>
        </label>
    </div>

    <div class="ck__btns">
        <button type="button" class="ck__btn ck__btn--go" data-ck="all">Accept all</button>
        <button type="button" class="ck__btn" data-ck="necessary">Only necessary</button>
        <button type="button" class="ck__btn ck__btn--ln" data-ck="settings" aria-expanded="false" aria-controls="ck-set">Settings</button>
        <button type="button" class="ck__btn" data-ck="save" hidden>Save choices</button>
    </div>
</section>
<script>
(function () {
    var KEY = 'st-consent', YEAR = 365 * 864e5;
    var box = document.getElementById('ck'); if (!box) return;
    var set = document.getElementById('ck-set'), stats = document.getElementById('ck-stats');
    var btn = function (n) { return box.querySelector('[data-ck="' + n + '"]'); };

    function read() {
        try {
            var c = JSON.parse(localStorage.getItem(KEY) || 'null');
            return c && c.v === 1 && (Date.now() - Date.parse(c.at)) < YEAR ? c : null;
        } catch (e) { return null; }
    }
    function clearGa() {
        // remove the _ga cookies on this host and its parent domain
        var host = location.hostname, doms = ['', host, '.' + host.replace(/^www\./, '')];
        document.cookie.split(';').forEach(function (c) {
            var n = c.split('=')[0].trim();
            if (n === '_ga' || n.indexOf('_ga_') === 0 || n === '_gid') {
                doms.forEach(function (d) { document.cookie = n + '=; Max-Age=0; path=/' + (d ? '; domain=' + d : ''); });
            }
        });
    }
    function settings(on) {
        set.hidden = !on;
        btn('settings').setAttribute('aria-expanded', on ? 'true' : 'false');
        btn('settings').hidden = on;
        btn('save').hidden = !on;
        btn('necessary').hidden = on;
        box.classList.toggle('is-set', on);
    }
    function open(focus) {
        var c = read(); stats.checked = !!(c && c.analytics);
        settings(!!c);                      // reopened from the footer: straight to the choices
        box.hidden = false;
        requestAnimationFrame(function () { box.classList.add('is-in'); });
        if (focus) btn(c ? 'save' : 'all').focus();
    }
    function close() {
        box.classList.remove('is-in');
        setTimeout(function () { box.hidden = true; }, 260);
    }
    function choose(analytics, how) {
        var was = read();
        try { localStorage.setItem(KEY, JSON.stringify({ v: 1, analytics: analytics, at: new Date().toISOString() })); } catch (e) {}
        var api = window.stConsent || {};
        if (analytics) { api.load && api.load(); }
        else { api.deny && api.deny(); clearGa(); }
        if (analytics && typeof window.gtag === 'function') window.gtag('event', 'cookie_consent', { choice: how });
        close();
        // GA was already running and is now refused: reload so the library is gone from the page
        if (!analytics && was && was.analytics) setTimeout(function () { location.reload(); }, 300);
    }

    btn('all').addEventListener('click', function () { choose(true, 'all'); });
    btn('necessary').addEventListener('click', function () { choose(false, 'necessary'); });
    btn('save').addEventListener('click', function () { choose(stats.checked, 'custom'); });
    btn('settings').addEventListener('click', function () { settings(true); stats.focus(); });
    box.addEventListener('keydown', function (e) { if (e.key === 'Escape' && read()) close(); });
    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('[data-consent-open]');
        if (t) { e.preventDefault(); open(true); }
    });

    if (!read()) open(false);
})();
</script>
