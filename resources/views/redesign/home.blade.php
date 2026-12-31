{{--
    The home page (route '/', name 'home'): the v2 redesign, Übernatural hero + Mads Matters body.
    Self-contained: does not use layouts.site, shifttech.css or shifttech-site.js, so it carries
    its own SEO head (canonical, Open Graph, GA4, structured data) below.
    Specs: docs/redesign/v2/ (DESIGN-SYSTEM.md, MOTION-SYSTEM.md, SECTION-SPECIFICATIONS.md)
--}}
@php
    $v = '/redesign/v2';

    // Services title image trail (Mads hover effect): 4:5 portrait crops of real project screens.
    $trail = array_map(fn ($n) => "$v/img/trail/$n.webp",
        ['bsl-site', 'springkleaners-site', 'zimAlert', 'peekaboo-site', 'pay', 'ribbon-plumbing-site', 'lifestyle', 'luminii', 'vwp']);

    // Metrics: only figures already public in verbatim client testimonials / site copy.
    $metrics = [
        ['value' => '40', 'suffix' => '%', 'label' => 'More sales for Boats & Trailers since launch'],
        ['value' => '4',  'suffix' => '×', 'label' => 'Faster than the Blood Service\'s own estimate'],
    ];


    // Selected work: real case studies (config/case-studies.php slugs).
    // color: the hero meteor's accent and the sky tint while that project is in focus.
    // The meteor itself wears the img screenshot (img/work/{img}.webp).
    $work = [
        ['name' => 'Nexa',                 'line' => 'Mining supply, across four countries.',      'tags' => ['Website', 'Quote requests'],       'img' => 'nexa-site',           'slug' => 'nexa-mining', 'color' => '#2e7d3e', 'scene' => 'nexa-showcase'],
        ['name' => 'ARLink28',             'line' => 'Flights, hotels, visas and holidays, quoted online.', 'tags' => ['Website', 'Travel quotes'], 'img' => 'arlink28-site', 'slug' => 'arlink28', 'color' => '#c8282d', 'scene' => 'arlink28-showcase'],
        ['name' => 'HavenIQ',              'line' => 'A home you can cost and try before it is built.', 'tags' => ['Web application', 'Simulator'],    'img' => 'haveniq-showcase',    'slug' => 'haveniq', 'color' => '#143c31', 'scene' => 'haveniq-home', 'what' => 'web application'],
        ['name' => 'BSL Auction Services', 'line' => 'Auctions, off paper and online.',           'tags' => ['Web platform', 'Admin dashboard'], 'img' => 'bsl-hero',            'slug' => 'bsl-auction-services', 'color' => '#1e2f5c', 'scene' => 'bsl-showcase'],
        ['name' => 'useLuminii',           'line' => 'Five tools, replaced by one platform.',      'tags' => ['SaaS', 'Multi-tenant'],            'img' => 'luminii-hero',        'slug' => 'luminii-saas-platform', 'color' => '#1e2f5c', 'scene' => 'luminii-showcase'],
        ['name' => 'Peekaboo Daycare',     'line' => 'Found in search. Run without paper.',        'tags' => ['Website', 'Admissions'],           'img' => 'peekaboo-site',       'slug' => 'peekaboo-daycare', 'color' => '#c2672e', 'scene' => 'peekaboo-showcase'],
        ['name' => 'SpringKleaners',       'line' => 'From "how much" to booked, no phone call.',  'tags' => ['Website', 'Instant quotes'],       'img' => 'springkleaners-hero', 'slug' => 'springkleaners', 'color' => '#1e2f5c', 'scene' => 'springkleaners-showcase'],
        ['name' => 'Baardy Micro Capital', 'line' => 'Loans made clear, every enquiry followed.',  'tags' => ['Website', 'Lead CRM'],             'img' => 'baardy-site',         'slug' => 'baardy-micro-capital', 'color' => '#5b2a86', 'scene' => 'baardy-showcase'],
    ];

    // Testimonials: real and verbatim (same source as welcome.blade.php). No star ratings: none were given.
    $voices = [
        ['logo' => 'wcbs', 'name' => 'Ian', 'role' => 'Manager, Western Cape Blood Service', 'quote' => 'Prosper and the team introduced AI into our workflows and designed a monitoring system for all our background services. They delivered it 4× faster than our internal estimates, with a clean, powerful dashboard that finally gave us real-time visibility. Reliable, efficient, and genuinely easy to work with. We would truly recommend them.'],
        ['logo' => 'trax', 'name' => 'Dirk Nel', 'role' => 'Owner, Boats and Trailers',          'quote' => 'We were struggling with spreadsheets for inventory and sales tracking. ShiftTech built us a custom CRM and inventory system that integrated with our accounting software. Sales are up 40% since launch!'],
        ['logo' => 'bsl', 'name' => 'Conrad', 'role' => 'Operations Manager, BSL Services',   'quote' => 'ShiftTech built our auction website and admin platform exactly to our needs. They understood our business and delivered a system that simplified operations and reduced manual work. We\'re very happy with the result.'],
        ['logo' => 'payhouse', 'name' => 'Allan Chidawarima', 'role' => 'Director, Payhouse Finance',         'quote' => 'ShiftTech built our website and helped us fully digitise and automate our loan application process. Security and compliance were critical for us, and the team handled everything with confidence from PCI-DSS requirements to real-time transaction monitoring. They truly understand fintech and know how to build systems you can trust.'],
        ['logo' => 'vpw', 'name' => 'Tinashe Muchenje', 'role' => 'Director, Vision Plus Wealth',       'quote' => 'ShiftTech built our website and automated our previously manual loan application process. What used to take days is now fast, secure, and seamless for both our team and customers. The shift to digital has made a huge difference to how we operate.'],
        ['logo' => 'raysons', 'name' => 'Ray', 'role' => 'Director, Ray & Sons Plumbers',      'quote' => 'ShiftTech helped us launch a professional website and is now supporting us with Useluminii to streamline our day-to-day operations. The team really understands our business and works with us as partners, not just service providers. Everything feels more organised and easier to manage.'],
    ];

    $formServices = \App\Http\Controllers\ContactsController::formServices();   // the same topics as the /contact form

    $initials = fn ($n) => collect(explode(' ', $n))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
@endphp
<!doctype html>
<html lang="en-ZA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Websites, custom software &amp; AI visibility, Cape Town | ShiftTech</title>
    <meta name="description" content="Founder-led Cape Town studio: get found on Google and in AI answers, websites that turn visits into enquiries, and custom software that runs the work.">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url('/') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020e09">
    <meta property="og:title" content="Websites, custom software &amp; AI visibility, Cape Town | ShiftTech">
    <meta property="og:description" content="Founder-led Cape Town studio: get found on Google and in AI answers, websites that turn visits into enquiries, and custom software that runs the work.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:site_name" content="ShiftTech">
    <meta property="og:locale" content="en_ZA">
    <meta property="og:image" content="{{ asset('redesign/v2/img/og/cards/home.jpg') }}?v={{ filemtime(public_path('redesign/v2/img/og/cards/home.jpg')) }}">
    <meta property="og:image:secure_url" content="{{ asset('redesign/v2/img/og/cards/home.jpg') }}?v={{ filemtime(public_path('redesign/v2/img/og/cards/home.jpg')) }}">
    <meta property="og:image:type" content="image/jpeg">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="ShiftTech: we fix what’s holding your business back. Found on Google and in AI answers; websites and software that win and run the work.">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Websites, custom software &amp; AI visibility, Cape Town | ShiftTech">
    <meta name="twitter:description" content="Founder-led Cape Town studio: get found on Google and in AI answers, websites that turn visits into enquiries, and custom software that runs the work.">
    <meta name="twitter:image" content="{{ asset('redesign/v2/img/og/cards/home.jpg') }}?v={{ filemtime(public_path('redesign/v2/img/og/cards/home.jpg')) }}">
    {{-- the ShiftTech ring on a rounded tile: vector for modern browsers, .ico for the rest, a full square for Apple (it rounds its own) --}}
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('assets/favicon.ico') }}" sizes="48x48">
    <link rel="apple-touch-icon" href="{{ asset('assets/apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    {{-- Google Analytics 4, production only (as in layouts.site) --}}
    @include('redesign.partials.analytics')
    <link rel="preload" href="{{ $v }}/fonts/inter-tight-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $v }}/redesign.css?v={{ substr(md5_file(public_path('redesign/v2/redesign.css')), 0, 10) }}">
    <script>document.documentElement.classList.add('js');</script>
    {{-- Can this device draw the 3D? Where WebGL would only run in software (no graphics card) or
         data saving is on, .no-gl gives a still of the drum instead, and the 3D bundle is skipped
         (redesign.css: STILL DRUM; the loader at the foot of this page). --}}
    <script>
        (function () {
            var still = !!(navigator.connection && navigator.connection.saveData);
            try {
                var c = document.createElement('canvas'), g = c.getContext('webgl2') || c.getContext('webgl');
                if (!g) still = true;
                else {
                    var i = g.getExtension('WEBGL_debug_renderer_info');
                    var r = i ? String(g.getParameter(i.UNMASKED_RENDERER_WEBGL)) : '';
                    if (/swiftshader|llvmpipe|softpipe|software|basic render/i.test(r)) still = true;
                    var l = g.getExtension('WEBGL_lose_context'); l && l.loseContext();
                }
            } catch (e) { still = true; }
            if (still) document.documentElement.classList.add('no-gl');
        })();
    </script>
    @include('redesign.partials.org-schema')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>

{{-- Loader: Übernatural's white field, black dot and 0→100 counter. JS removes it; no-JS never sees it. --}}
<div class="ld" aria-hidden="true" data-stage="0">
    <span class="ld__mark"></span>
    <span class="ld__count">0</span>
</div>

@include('redesign.partials.dock')
@include('redesign.partials.tabbar')

<main id="main" tabindex="-1">

{{-- ============ 01 HERO: the drum of case studies ============
     Übernatural's hero, with our own work: a ribbon of real project screens wound round
     a leaning drum (WebGL, resources/js/redesign/drum.js -> public/redesign/v2/drum.js).
     Pinned for two screens: the drum turns, crosses to the right, and the copy on the
     right gives way to a line about the work on the left.
     Without WebGL or JS, or with reduced motion: one still screen with project links. --}}
@php
    // 640x400 crops in img/cyl, each tied to its case study (config/case-studies.php)
    // the drum: the latest work (Downloads/Portfolio, December 2026), sites and the systems
    // behind them alternating. img = cyl/{img}.webp at 640x400. Keep the count off a multiple
    // of 5: drum.js steps through the list five at a time. The latest project goes first.
    $shots = [
        ['img' => 'haveniq',             'slug' => 'haveniq',               'name' => 'HavenIQ'],
        ['img' => 'peekaboo-hero',       'slug' => 'peekaboo-daycare',      'name' => 'Peekaboo Daycare'],
        ['img' => 'arlink28-site',       'slug' => 'arlink28',              'name' => 'ARLink28'],
        ['img' => 'bsl-dash',            'slug' => 'bsl-auction-services',  'name' => 'BSL Auction Services'],
        ['img' => 'springkleaners-hero', 'slug' => 'springkleaners',        'name' => 'SpringKleaners'],
        ['img' => 'nexa-site',           'slug' => 'nexa-mining',           'name' => 'Nexa'],
        ['img' => 'baardy-crm',          'slug' => 'baardy-micro-capital',  'name' => 'Baardy Micro Capital'],
        ['img' => 'luminii-hero',        'slug' => 'luminii-saas-platform', 'name' => 'useLuminii'],
        ['img' => 'kadoki-site',         'slug' => 'kadoki-slime',          'name' => 'Kadoki Slime'],
        ['img' => 'haveniq-side',        'slug' => 'haveniq',               'name' => 'HavenIQ'],
        ['img' => 'bsl-hero',            'slug' => 'bsl-auction-services',  'name' => 'BSL Auction Services'],
        ['img' => 'baardy-site',         'slug' => 'baardy-micro-capital',  'name' => 'Baardy Micro Capital'],
        ['img' => 'vision-plus-site',    'slug' => 'vision-plus-wealth-management', 'name' => 'Vision Plus Wealth'],
    ];
    // a shot links to its case study when there is one, otherwise to the work page (no dead links)
    $hasStudy = fn ($slug) => array_key_exists($slug, config('case-studies', []));
    $shotUrl = fn ($slug) => $hasStudy($slug) ? url('/work/' . $slug) : url('/work');
    $studies = collect($shots)->unique('slug')->values();
@endphp
<section class="dr" id="top" aria-labelledby="dr-title">
    <div class="dr__stage">
        <canvas class="dr__canvas" aria-hidden="true"></canvas>
        {{-- the still drum, shown only with .no-gl (lazy, so it is never fetched where the 3D runs) --}}
        <picture class="dr__poster" aria-hidden="true">
            <source media="(max-width: 900px)" srcset="{{ $v }}/img/drum-poster-m.webp" width="824" height="1646">
            <img src="{{ $v }}/img/drum-poster.webp" alt="Websites and software ShiftTech has built for clients" width="1440" height="900" loading="lazy" decoding="async">
        </picture>

        {{-- what the drum is made of: read by drum.js, and the links for keyboards and screen readers --}}
        <ul class="dr__shots sr-only" aria-label="Case studies">
            @foreach ($shots as $s)
                <li><a href="{{ $shotUrl($s['slug']) }}" data-name="{{ $s['name'] }}" data-img="{{ $v }}/img/cyl/{{ $s['img'] }}.webp"
                       @if (! $loop->first && $shots[$loop->index - 1]['slug'] === $s['slug']) tabindex="-1" @endif>{{ $s['name'] }}</a></li>
            @endforeach
        </ul>

        {{-- right-hand column, as on Übernatural: caption, wordmark, call to action --}}
        <div class="dr__hero">
            <div class="dr__cap">
                <h1 class="dr__title" id="dr-title">We fix what’s <span>holding your business back.</span></h1>
                <p class="dr__sub">We build websites and custom software, and get you found on Google and in AI answers.</p>
            </div>
            <p class="dr__logo"><img src="{{ $v }}/img/shifttech-white.webp" alt="ShiftTech" width="460" height="110" fetchpriority="high"></p>
            <p class="dr__cta">
                <a class="dr__pill" href="{{ url('/contact') }}" data-track="cta_hero">Tell us the problem <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M3 9 9 3M4 3h5v5" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>
            </p>
        </div>

        {{-- after the first turn: the line about the work, on the left --}}
        <div class="dr__work">
            <p class="dr__words"><span class="dr__eyebrow eb"><span class="eb__n">01</span><span class="eb__t">What we fix</span></span><span class="dr__indent"></span>it’s usually one&nbsp;of&nbsp;three things.</p>
            <ul class="dr__fixes">
                <li><span>Missed customers</span> <span class="dr__a">A website that gets found and turns visits into enquiries.</span></li>
                <li><span>Costly manual processes</span> <span class="dr__a">Software that handles the quotes, bookings and invoices.</span></li>
                <li><span>Systems you’ve outgrown</span> <span class="dr__a">One platform built around how you work, with room to grow.</span></li>
            </ul>
            <p class="dr__cta">
                <a class="dr__pill" href="{{ url('/work') }}" data-track="cta_hero_work">See all work <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M3 9 9 3M4 3h5v5" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>
            </p>
        </div>

        <p class="dr__tip" aria-hidden="true"><span class="dr__tip-name"></span><span class="dr__tip-go">View case study</span><svg viewBox="0 0 16 16"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></p>

        {{-- without the drum: the case studies as plain links --}}
        <ul class="dr__fallback" aria-hidden="true">
            @foreach ($studies as $s)
                <li><a href="{{ $shotUrl($s['slug']) }}" tabindex="-1">{{ $s['name'] }}</a></li>
            @endforeach
        </ul>
    </div>
</section>

{{-- ============ 01b EARTH: where we are (after hamol.studio's globe) ============
     The globe beside the headline, Cape Town marked; scroll dives into
     Cape Town, says what is there, then pulls back out to the world and settles as a
     band (headline, small globe, calls to action) before the about panel.
     WebGL: resources/js/redesign/globe.js -> public/redesign/v2/globe.js.
     Earth textures: Solar System Scope, CC BY 4.0 (credited on the page). --}}
<section class="gl" aria-labelledby="gl-title" data-earth="{{ $v }}/img/earth">
    <div class="gl__stage">
        <canvas class="gl__canvas" aria-hidden="true"></canvas>

        <p class="gl__label gl__label--home" data-place="cpt" aria-hidden="true"><span>Cape Town</span><small>Studio</small></p>

        <div class="gl__copy">
            <p class="gl__eyebrow eb"><span class="eb__n">02</span><span class="eb__t">From Cape Town</span></p>
            <h2 class="gl__title gl__title--one" id="gl-title">Close by, <span>wherever you are.</span></h2>
            <p class="gl__sub">From Cape Town we build websites, custom software and AI visibility for businesses anywhere. You work with one person who learns how your business runs, over video, email or WhatsApp, whatever your time zone.</p>
            <p class="gl__ctas"><a class="gl__btn" href="{{ url('/contact') }}" data-track="cta_globe">Tell us the problem <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M3 9 9 3M4 3h5v5" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>
            <span class="gl__more gl__continue">Scroll: what you get <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M2 7l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></span></p>
            <p class="gl__credit">Earth imagery · <a href="https://www.solarsystemscope.com/textures/" rel="noopener">Solar System Scope</a> (CC BY 4.0), from NASA</p>
        </div>

        {{-- back out to the world: the band, as on hamol --}}
        <div class="gl__band">
            <div class="gl__band-l">
                <p class="gl__eyebrow eb"><span class="eb__t">What you get</span></p>
                <p class="gl__band-title"><b class="gl__l1">More customers. Less admin.</b><span>Room to grow.</span></p>
                <p class="gl__band-sub">Built in Cape Town, used across borders.</p>
                <ol class="gl__stops" aria-label="What you get">
                    <li>Visibility</li>
                    <li>Efficiency</li>
                    <li>Scalability</li>
                </ol>
                <p class="gl__credit gl__credit--band">Earth imagery · <a href="https://www.solarsystemscope.com/textures/" rel="noopener">Solar System Scope</a> (CC BY 4.0), from NASA</p>
            </div>
            <div class="gl__band-r">
                <ol class="gl__vals">
                    <li><b>Visibility</b><span>More of the right people find you, here and abroad, and more of them get in touch.</span></li>
                    <li><b>Efficiency</b><span>Quotes, bookings, invoices and stock in one place, so your week goes back to the work.</span></li>
                    <li><b>Scalability</b><span>Add customers, staff and new markets without rebuilding what already works.</span></li>
                </ol>
                <p class="gl__band-cta">
                    <a class="gl__btn" href="#work" data-track="cta_globe_band">See it in practice <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M2 7l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>
                    <a class="gl__more" href="{{ url('/contact') }}">Tell us the problem <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
                </p>
            </div>
        </div>

        <div class="gl__rail" aria-hidden="true"><span>Where we work</span><i><b class="gl__rail-fill"></b></i><span>02 / 07</span></div>
        <button class="gl__explore" type="button">Explore Earth</button>
        <p class="gl__hint" aria-hidden="true">Drag the Earth to turn it · Scroll to continue</p>
    </div>
</section>

{{-- ============ 03 SELECTED WORK: a sideways track into Services ============
     Pinned while the top four projects slide in from the right, each one revealed as it
     arrives, in the same hand as the service rows below (number, hairline, name and arrow,
     one line). The last card hands over to Services. Script: public/redesign/v2/journey.js --}}
@php
    // the proof: seven recent projects, the latest first, told as value, not features.
    // value: the problem solved. Then two cards: BEFORE THE CLICK (visibility: found on Google
    // and in AI answers, every site) and AFTER THE CLICK (efficiency: the workflow that now runs
    // itself, and how it scales; a dashboard screenshot or the client's own words where we have one).
    // Facts come from the case studies, the client's own site or its admin; no invented numbers.
    $before = ['label' => 'Visibility', 'sub' => 'Found on Google and in AI answers'];
    $sel = [
        ['slug' => 'haveniq',
         'value' => 'House plans can’t tell you what the build will cost, or how the home will feel to live in. This simulator shows both before move-in.',
         'tags' => ['Custom software', 'Simulator'],
         'cards' => [
            ['type' => 'shot', 'img' => 'cyl/haveniq-estimate.webp', 'cap' => 'Before the build: the cost', 'sub' => 'The drawings became an estimate split by stage and material, so the homeowner has something to compare quotes with.'],
            ['type' => 'note', 'kicker' => 'Before you spend', 'text' => 'Compare outside finishes, see the house from every side, go through the rooms and check how long the battery would last. Then decide, before paying for paint, walls or batteries.', 'label' => 'Better decisions', 'sub' => 'Finish, views, layout and power, settled on screen'],
        ]],
        ['slug' => 'nexa-mining',
         'value' => 'Mine buyers in four countries couldn’t find a supplier online. Now they find Nexa, and ask for a quote on the spot.',
         'tags' => ['Visibility', 'Quote requests'],
         'cards' => [
            ['type' => 'note', 'kicker' => 'Before the click', 'text' => 'A page for every service, product and region, so a buyer searching Google, or asking ChatGPT for a mining supplier in Zambia, lands on Nexa.'] + $before,
            ['type' => 'note', 'kicker' => 'After the click', 'text' => 'Every page ends in a quote request or a WhatsApp chat, so enquiries arrive ready to price, not as a phone call to chase.', 'label' => 'Efficiency', 'sub' => 'Quote requests that arrive complete'],
        ]],
        ['slug' => 'arlink28',
         'value' => 'Travellers booked whoever they found first. Now they find ARLink28, and get a quote without picking up the phone.',
         'tags' => ['Visibility', 'Online quotes'],
         'cards' => [
            ['type' => 'note', 'kicker' => 'Before the click', 'text' => 'Flights, hotels, visas and holidays each get a page of their own, with its 4.8★ Google rating up front, so it shows up when travellers search, and when AI recommends where to book.'] + $before,
            ['type' => 'note', 'kicker' => 'After the click', 'text' => 'One quote form for all four services: route, dates and travellers, captured in one go. No back-and-forth to get the basics.', 'label' => 'Efficiency', 'sub' => 'Every request arrives complete'],
        ]],
        ['slug' => 'springkleaners',
         'value' => 'Visitors couldn’t see a price or whether their suburb was covered, so they left. Now they go from “how much?” to booked.',
         'tags' => ['Visibility', 'Instant quotes'],
         'cards' => [
            ['type' => 'note', 'kicker' => 'Before the click', 'text' => 'Service, suburb and pricing pages that answer what people ask Google and AI: what a clean costs, and who covers the Northern Suburbs.'] + $before,
            ['type' => 'note', 'kicker' => 'After the click', 'text' => 'An instant quote and suburb-based booking replace the phone call. The job details arrive captured, ready to schedule.', 'label' => 'Efficiency', 'sub' => 'Booked without a phone call'],
        ]],
        ['slug' => 'luminii-saas-platform',
         'value' => 'Small businesses were losing jobs between five disconnected tools. One platform now runs enquiry to invoice.',
         'tags' => ['Efficiency', 'Built to scale'],
         'cards' => [
            ['type' => 'note', 'kicker' => 'Before the click', 'text' => 'Pages for each industry and feature, so a business owner searching for a CRM, on Google or in an AI answer, finds useLuminii.'] + $before,
            ['type' => 'shot', 'img' => 'cyl/luminii.webp', 'cap' => 'After the click: efficiency', 'sub' => 'Leads, quotes, jobs and invoices connected, so nothing slips. Multi-tenant, so one platform scales to every business on it.'],
        ]],
        ['slug' => 'bsl-auction-services',
         'value' => 'Auctions ran on paper and phone calls. Now bidders nationwide find them, register and bid online.',
         'tags' => ['Visibility', 'Efficiency', 'Built to scale'],
         'cards' => [
            ['type' => 'note', 'kicker' => 'Before the click', 'text' => 'Verified auctions and lots on pages bidders can find on Google and in AI answers, with registration one click away.'] + $before,
            ['type' => 'quote', 'kicker' => 'After the click', 'q' => 'A system that simplified operations and reduced manual work.', 'who' => 'Conrad', 'role' => 'Operations Manager, BSL Services'],
        ]],
        ['slug' => 'baardy-micro-capital',
         'value' => 'Loan enquiries went cold between branches. Now people find the loan they qualify for, and every enquiry is followed up.',
         'tags' => ['Visibility', 'Lead CRM'],
         'cards' => [
            ['type' => 'note', 'kicker' => 'Before the click', 'text' => 'A page for each loan, salary-based, SME bridging and agricultural, so people searching, or asking AI, what they qualify for find Baardy.'] + $before,
            ['type' => 'shot', 'img' => 'cyl/baardy-crm.webp', 'cap' => 'After the click: efficiency', 'sub' => 'Every enquiry lands in the CRM and is tracked to an approved loan, with time to first call, branches and sources on one dashboard.'],
        ]],
    ];
    $bySlug = collect($work)->keyBy('slug');
    // a project links to its case study only if it has one (no dead links)
    $caseStudies = config('case-studies', []);
    $shownOf = count(\App\Http\Controllers\WorkController::all());
@endphp
{{-- ============ 03 THE PROOF (layout after lpas.com "A selection of our work"): one row per
     project, the homepage large and two small cards beside it, sides swapping each row.
     Script: public/redesign/v2/journey.js (reveal) --}}
<section class="sel" id="work" aria-labelledby="sel-title">
    <header class="sel__head">
        <p class="sel__eyebrow eb"><span class="eb__n">03</span><span class="eb__t">The proof</span></p>
        <div class="sel__top">
            <h2 class="sel__title" id="sel-title">A selection of our work</h2>
            <ul class="sel__vals" aria-label="What each project delivers">
                <li>Before the click.</li>
                <li>Found on Google and in AI answers.</li>
                <li>After the click.</li>
                <li>Work that runs itself, and scales.</li>
            </ul>
        </div>
        <div class="sel__bar">
            <a class="sel__all ln ln--on" href="{{ url('/work') }}" data-track="work_all">All case studies</a>
            <p class="sel__count">{{ count($sel) }} of {{ $shownOf }} shown</p>
        </div>
    </header>

    @foreach ($sel as $row)
        @php
            $w = $bySlug[$row['slug']]; $flip = $loop->even;
            $hasCase = isset($caseStudies[$w['slug']]);
            $hasAvif = file_exists(public_path('redesign/v2/img/work/' . $w['img'] . '.avif'));
        @endphp
        <div class="sel__row{{ $flip ? ' sel__row--flip' : '' }}" style="--c: {{ $w['color'] }}">
            @if ($hasCase)
            <a class="sel__item sel__item--big" data-cursor="View project" href="{{ url('/work/' . $w['slug']) }}" data-track="work_{{ $w['slug'] }}">
            @else
            <div class="sel__item sel__item--big">
            @endif
                @if (! empty($w['scene']))
                {{-- a finished showcase scene (img/work/{scene}.webp, 1600 and 800 wide): edge to edge, no plate --}}
                <figure class="sel__img sel__img--scene">
                    <img src="{{ $v }}/img/work/{{ $w['scene'] }}-800.webp" srcset="{{ $v }}/img/work/{{ $w['scene'] }}-800.webp 800w, {{ $v }}/img/work/{{ $w['scene'] }}.webp 1600w" sizes="(max-width: 900px) 92vw, 46vw" width="1600" height="900" alt="{{ $w['name'] }}: the {{ $w['what'] ?? 'website' }} we built" loading="lazy" decoding="async">
                </figure>
                @else
                <figure class="sel__img">
                    <span class="sel__pane"><picture>
                        @if ($hasAvif)
                        <source type="image/avif" srcset="{{ $v }}/img/work/{{ $w['img'] }}-720.avif 720w, {{ $v }}/img/work/{{ $w['img'] }}.avif 1200w" sizes="(max-width: 900px) 92vw, 46vw">
                        @endif
                        <img src="{{ $v }}/img/work/{{ $w['img'] }}-720.webp" srcset="{{ $v }}/img/work/{{ $w['img'] }}-720.webp 720w, {{ $v }}/img/work/{{ $w['img'] }}.webp 1200w" sizes="(max-width: 900px) 92vw, 46vw" width="1200" height="750" alt="{{ $w['name'] }} homepage" loading="lazy" decoding="async">
                    </picture></span>
                </figure>
                @endif
                <p class="sel__name">{{ $w['name'] }} @if ($hasCase)<span class="sel__go"><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></span>@endif</p>
                <p class="sel__sub sel__value">{{ $row['value'] ?? $w['line'] }} <span>· {{ implode(' · ', $row['tags'] ?? $w['tags']) }}</span></p>
            @if ($hasCase)
            </a>
            @else
            </div>
            @endif
            @foreach ($row['cards'] as $c)
                @if ($c['type'] === 'shot')
                    <div class="sel__item sel__item--sm">
                        <figure class="sel__img"><img src="{{ $v }}/img/{{ $c['img'] }}" alt="{{ $w['name'] }}: {{ $c['cap'] }}" width="640" height="400" loading="lazy" decoding="async"></figure>
                        <p class="sel__name">{{ $c['cap'] }}</p>
                        <p class="sel__sub">{{ $c['sub'] }}</p>
                    </div>
                @elseif ($c['type'] === 'quote')
                    <figure class="sel__item sel__item--sm sel__card">
                        <div class="sel__face">
                            <span class="sel__kicker">{{ $c['kicker'] ?? 'In their words' }}</span>
                            <blockquote>“{{ $c['q'] }}”</blockquote>
                        </div>
                        <figcaption><span class="sel__name">{{ $c['who'] }}</span><span class="sel__sub">{{ $c['role'] }}</span></figcaption>
                    </figure>
                @elseif ($c['type'] === 'note')
                    <div class="sel__item sel__item--sm sel__card">
                        <div class="sel__face">
                            <span class="sel__kicker">{{ $c['kicker'] }}</span>
                            <p class="sel__note">{{ $c['text'] }}</p>
                        </div>
                        <p class="sel__name">{{ $c['label'] ?? $w['name'] }}</p>
                        <p class="sel__sub">{{ $c['sub'] ?? implode(' · ', $w['tags']) }}</p>
                    </div>
                @else
                    <div class="sel__item sel__item--sm sel__card">
                        <div class="sel__face">
                            <span class="sel__kicker">What we built</span>
                            <ul>@foreach ($c['items'] as $it)<li>{{ $it }}</li>@endforeach</ul>
                        </div>
                        <p class="sel__name">{{ $w['name'] }}</p>
                        <p class="sel__sub">{{ implode(' · ', $w['tags']) }}</p>
                    </div>
                @endif
            @endforeach
        </div>
    @endforeach

    <p class="sel__next">Next: what we can build for you <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M2 7l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></p>
</section>

{{-- ============ 04 SERVICES: what we build (after hamol.studio's service rows) ============
     A plain list on night space: number, a glimpse of real work, the service, a line on
     what it does, the arrow. Rows draw in as they arrive; on desktop the work shot follows
     the pointer. --}}
@php
    // Our four services, in hamol's row layout. Prices: set 'from' to a number (rand, excl. VAT)
    // and the row shows "from R 8 500" with the VAT-inclusive figure under it. null = to follow.
    // in the services' own order (config/service-pages.php): before anything, before the click, after it
    $svc3 = [
        ['name' => 'Strategy workshops', 'img' => 'services/strategy-workshops-720.webp', 'href' => url('/services/strategy-workshops'),
         'desc' => 'Before a new website, SEO or a system: a workshop that finds where you lose customers today, and the one change worth making first.',
         'pills' => ['Potential workshop', 'Visibility', 'Conversion', 'Strategy day'],
         'from' => 'spec', 'price' => ['Fixed price', 'agreed before we book'], 'tone' => '#84b63a'],
        ['name' => 'AI visibility', 'img' => 'services/ai-visibility-720.webp', 'href' => url('/services/ai-visibility'),
         'desc' => 'Get your business found, quoted and recommended when customers ask ChatGPT, Gemini, Perplexity or Google’s AI answers.',
         // where AI answers come from: the engines we optimise for
         'pills' => ['Google AI', 'ChatGPT', 'Perplexity', 'Gemini', 'Bing Copilot', 'Claude'],
         'from' => 'spec', 'tone' => '#84b63a'],
        ['name' => 'Websites and web apps', 'img' => 'work/nexa-site-720.webp', 'href' => url('/services/web-design'),
         'desc' => 'Fast sites and web apps that turn a visit into an enquiry, read well to people and to search, and look like nobody else’s. Every site comes with a CRM: a useLuminii package matched to your type of business, so every enquiry lands somewhere and gets followed up.',
         'pills' => ['Built to be found', 'Instant quotes', 'CRM included', 'Hosting & care'],
         'from' => 12000, 'tone' => '#7fd4ff'],
        ['name' => 'Custom software', 'img' => 'work/luminii-hero-720.webp',
         'ind' => 'Pictured: useLuminii, our own platform.',
         'inds' => ['Auctions', 'Lending', 'Finance', 'Childcare', 'Field services', 'Emergency response'], 'href' => url('/services/custom-software-development'),
         'desc' => 'B2B systems, CRMs and the automations that connect them, built around how your business actually runs, from the first working version to the one your whole team runs on.',
         'pills' => ['B2B systems', 'CRMs', 'Workflow automation', 'Admin dashboards', 'Client portals', 'Integrations'],
         'from' => 'spec', 'tone' => '#c9a7ff'],
    ];
    $rand = fn ($n) => 'R ' . number_format($n, 0, '.', ' ');
@endphp
<section class="sv" id="services" aria-labelledby="sv-title">
    <header class="sv__head">
        <p class="sv__eyebrow eb"><span class="eb__n">04</span><span class="eb__t">Services</span></p>
        <div class="sv__headrow">
            <h2 class="sv__title" id="sv-title"><span class="mask"><span>What we build for you</span></span></h2>
            <p class="sv__intro">The studio behind these projects starts with a <a href="{{ url('/services/strategy-workshops') }}">strategy workshop</a> that finds where you lose customers, then fixes it with AI visibility, <a href="{{ url('/services/web-design') }}">websites and web apps</a>, and custom software.</p>
        </div>
    </header>

    <ol class="sv__list">
        @foreach ($svc3 as $s)
            <li class="sv__row">
                <a class="sv__link" href="{{ $s['href'] }}" data-track="service_{{ $loop->index }}" @if ($s['img']) data-shot="{{ $v }}/img/{{ $s['img'] }}" @endif @if (!empty($s['set'])) data-shots="{{ collect($s['set'])->map(fn ($p) => $v . '/img/' . $p[0])->implode('|') }}" data-tags="{{ collect($s['set'])->pluck(1)->implode('|') }}" @endif>
                    <span class="sv__thumb {{ $s['img'] ? '' : 'sv__thumb--ai' }}" aria-hidden="true">
                        @if (!empty($s['set']))
                            {{-- custom software spans industries: real systems we built, one after another --}}
                            @foreach ($s['set'] as [$im, $tag])
                                <img class="sv__cyc" style="--i: {{ $loop->index }}" src="{{ $v }}/img/{{ $im }}" alt="{{ $s['name'] }}: {{ $tag }}" width="640" height="400" loading="lazy" decoding="async">
                            @endforeach
                            <span class="sv__tags">@foreach ($s['set'] as [$im, $tag])<i style="--i: {{ $loop->index }}">{{ $tag }}</i>@endforeach</span>
                        @elseif ($s['img'])
                            <img src="{{ $v }}/img/{{ $s['img'] }}" alt="{{ $s['name'] }} by ShiftTech" width="1200" height="700" loading="lazy" decoding="async">
                        @else
                            {{-- AI visibility: no real result to show yet, so a one-pixel line diagram in the house style:
                                 an answer, with one line (the business) drawn solid and marked --}}
                            <svg viewBox="0 0 120 70"><path d="M30 20h62M30 30h50" stroke="rgb(244 242 234 / .3)" fill="none"/><path d="M30 40h56" stroke="#f4f2ea" fill="none"/><path d="M30 50h40" stroke="rgb(244 242 234 / .3)" fill="none"/><circle cx="23" cy="40" r="2.6" fill="#f4f2ea"/></svg>
                        @endif
                    </span>
                    <h3 class="sv__name">{{ $s['name'] }}</h3>
                    <span class="sv__desc">{{ $s['desc'] }}@if (!empty($s['ind']))<small class="sv__ind">{{ $s['ind'] }}</small>@endif@if (!empty($s['pills']))<span class="sv__pills">@foreach ($s['pills'] as $p)<i>{{ $p }}</i>@endforeach</span>@endif@if (!empty($s['inds']))<span class="sv__pills sv__pills--ind">@foreach ($s['inds'] as $p)<i>{{ $p }}</i>@endforeach</span>@endif</span>
                    <span class="sv__price" style="--tone: {{ $s['tone'] }}">
                        @if (! empty($s['price']))
                            <b>{{ $s['price'][0] }}</b>{{ $s['price'][1] }}
                        @elseif (is_numeric($s['from']))
                            <b>from {{ $rand($s['from']) }}</b>per website
                        @else
                            <b>Priced per spec</b>quoted after a short call
                        @endif
                    </span>
                    <span class="sv__go" aria-hidden="true"><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></span>
                </a>
            </li>
        @endforeach
    </ol>

    <a class="sv__all" href="{{ url('/services') }}" data-track="services_all">See all services <svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a>
    <div class="sv__float" aria-hidden="true"><img alt="Preview of the selected service"><span class="sv__ftag"></span></div>
</section>

{{-- ============ HOW WE WORK: four boxed steps that draw themselves in, left to right, as they arrive ============
     Script: public/redesign/v2/journey.js --}}
@php
    // one-pixel line diagrams on the shared axis (y = 50); "k" marks the single accent shape
    $apArt = config('redesign-art.sketches');   // config/redesign-art.php, shared with /blog
    $steps = [
        ['n' => '01', 't' => 'Listen',     'h' => 'Find the real bottleneck.',
         'd' => 'We sit with you and the people doing the work, and map where time, money and enquiries slip away.'],
        ['n' => '02', 't' => 'Plan',       'h' => 'Fix what pays back first.',
         'd' => 'We rank the fixes by what they give back, and agree the first one worth building.'],
        ['n' => '03', 't' => 'Build',      'h' => 'Make the complex feel simple.',
         'd' => 'Working software in short rounds you can see and use, not one big reveal at the end.'],
        ['n' => '04', 't' => 'Improve',    'h' => 'Keep making it better.',
         'd' => 'After launch we learn from real use, measure what changed, and keep tuning as you grow.'],
    ];
@endphp
<section class="ap" id="process" aria-labelledby="ap-title">
    <header class="ap__head">
        <p class="ap__eyebrow eb"><span class="eb__n">05</span><span class="eb__t">How we work</span></p>
        <div class="ap__intro">
            <h2 class="ap__title" id="ap-title">From bottleneck <span>to result.</span></h2>
            <p class="ap__lead">Every project starts by listening to the owners, staff and customers who will use the system every day. Then we plan around the one bottleneck that costs you most, and build it with you, not for you.</p>
        </div>
    </header>

    <ol class="ap__steps">
        @foreach ($steps as $st)
            <li class="ap__step" style="--d: {{ $loop->index }}">
                <div class="ap__meta"><span class="ap__n">{{ $st['n'] }}</span><span class="ap__t">{{ $st['t'] }}</span></div>
                <div class="ap__box" aria-hidden="true">{!! $apArt[$loop->index] !!}</div>
                <h3 class="ap__h">{{ $st['h'] }}</h3>
                <p class="ap__d">{{ $st['d'] }}</p>
            </li>
        @endforeach
    </ol>

    <a class="ap__first" href="{{ url('/contact') }}" data-track="cta_process">Step one is a free 20-minute call <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M2 7l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>
</section>

@php
    // insights: the studio's own articles, newest first (\App\Models\Post)
    $posts = \App\Models\Post::published()->latest('published_at')->take(3)->get();
    $cats = \App\Models\Post::published()->pluck('category')->filter()->unique()->sort()->values();
    $mins = fn ($p) => max(1, (int) round(str_word_count(strip_tags((string) $p->body)) / 220));
    // one accent for every category (was a colour per category): the lime, on dots, card tops and the featured panel
    $tone = fn ($c) => '#84b63a';
@endphp
@if ($posts->count())
{{-- ============ 06 INSIGHTS (layout after eezyinn.de/insights): one featured article,
     two beside it; the studio's own posts only --}}
<section class="ins" id="insights" aria-labelledby="ins-title">
    <header class="ins__head">
        <p class="ins__eyebrow eb"><span class="eb__n">06</span><span class="eb__t">Insights</span></p>
        <h2 class="ins__title" id="ins-title">Knowledge that <span>helps you decide.</span></h2>
        <ul class="ins__cats" aria-label="Topics">
            @foreach (['Websites' => '#84b63a', 'Conversion' => '#84b63a', 'Custom software' => '#84b63a', 'AI visibility' => '#84b63a'] as $c => $t)<li><a href="{{ url('/blog') }}" style="--tone: {{ $t }}">{{ $c }}</a></li>@endforeach
        </ul>
    </header>

    @php $lead = $posts->first(); @endphp
    <a class="ins__lead" data-cursor="Read" style="--tone: {{ $tone($lead->category) }}" href="{{ url('/blog/' . $lead->slug) }}" data-track="insight_{{ $lead->slug }}">
        @include('redesign.partials.post-art', ['post' => $lead, 'class' => 'ins__art'])
        <div class="ins__body">
            <p class="ins__cat">{{ $lead->category }}</p>
            <h3 class="ins__h">{{ $lead->title }}</h3>
            <p class="ins__ex">{{ $lead->excerpt }}</p>
            <p class="ins__meta">{{ $lead->published_at->format('j F Y') }} · {{ $mins($lead) }} min read</p>
            <span class="ins__go">Read the article <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></span>
        </div>
    </a>

    <div class="ins__grid">
        @foreach ($posts->slice(1) as $p)
            <a class="ins__card" data-cursor="Read" style="--tone: {{ $tone($p->category) }}" href="{{ url('/blog/' . $p->slug) }}" data-track="insight_{{ $p->slug }}">
                <p class="ins__cat">{{ $p->category }}</p>
                <h3 class="ins__h ins__h--sm">{{ $p->title }}</h3>
                <p class="ins__meta">{{ $p->published_at->format('j F Y') }} · {{ $mins($p) }} min read</p>
                <span class="ins__go">Read <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></span>
            </a>
        @endforeach
        <a class="ins__card ins__card--all" href="{{ url('/blog') }}" data-track="insight_all">
            <p class="ins__cat">The blog</p>
            <p class="ins__h ins__h--sm">All {{ \App\Models\Post::published()->count() }} articles</p>
            <span class="ins__go">Go to the blog <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></span>
        </a>
    </div>
</section>
@endif

{{-- ============ FINAL CALL TO ACTION (after hamol.studio's "Start a conversation") ============
     Left: the ask. Right: talk to the founder instead. The CRM form opens in a dialog. --}}
@php
    $wa = 'https://wa.me/27814303023?text=' . rawurlencode("Hi Prosper, I'd like to talk about a project.");
@endphp
<section class="cta" id="contact" aria-labelledby="cta-title">
    <div class="cta__grid">
        <div class="cta__ask">
            <p class="cta__eyebrow eb"><span class="eb__n">07</span><span class="eb__t">Start a conversation</span></p>
            <h2 class="cta__title" id="cta-title">Let’s fix what’s<br><span>slowing you down.</span></h2>
            <p class="cta__line">A process that eats your week, a site that doesn’t bring in work, or an idea you keep coming back to. Tell us about it.</p>
            <div class="cta__acts">
                <button class="cta__btn" type="button" data-open-form data-track="cta_message">Send us the problem <svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></button>
                <a class="cta__mail" href="mailto:sales@shifttechgs.com" data-track="cta_email">sales@shifttechgs.com</a>
            </div>
            <p class="cta__note">Replies within one working day. No sales team, no obligation.</p>
        </div>

        <aside class="cta__talk" aria-label="Talk to the founder">
            <p class="cta__eyebrow eb"><span class="eb__t">Rather talk?</span></p>
            <div class="cta__who">
                <img src="{{ asset('assets/images/team/prosper.webp') }}" alt="Prosper Tinarwo" width="72" height="72" loading="lazy" decoding="async">
                <div>
                    <p class="cta__name">20 minutes with Prosper</p>
                    <p class="cta__role">Prosper Tinarwo · Founder &amp; Lead Engineer</p>
                </div>
            </div>
            <p class="cta__line cta__line--sm">A free call, with no obligation. You talk to the person who will build it.</p>
            <ul class="cta__ways">
                <li><a href="{{ $wa }}" target="_blank" rel="noopener" data-track="cta_whatsapp"><span>WhatsApp</span><b>Message to book a time</b><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a></li>
                <li><a href="tel:+27814303023" data-track="cta_call"><span>Call</span><b>+27 81 430 3023</b><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a></li>
            </ul>
            <p class="cta__where">Cape Town · Monday to Friday, 08:00 to 17:00 SAST</p>
        </aside>
    </div>
</section>

<dialog class="ctd" id="ct-dialog" aria-labelledby="ct-title">
    <div class="ctd__bar"><button class="ctd__x" type="button" data-close-form aria-label="Close">×</button></div>
    <div class="ctd__in">
        <header class="ctd__head">
            <h2 class="ctd__title" id="ct-title">Tell us the problem</h2>
            <p class="ctd__sub">Replies within one working day. No sales team, no obligation.</p>
        </header>
        {{-- the same form as /contact (redesign/contact.blade.php): pill choices for topic and budget, plus company --}}
        <form class="form" id="ct-form" novalidate aria-labelledby="ct-title">
            <fieldset class="choice" id="f-service" aria-describedby="e-service">
                <legend>What is it about?</legend>
                <div class="choice__opts">
                    @foreach ([...$formServices, 'Not sure yet'] as $name)
                        <label class="choice__opt"><input type="radio" name="service" value="{{ $name }}" required><span class="choice__box"><span class="choice__mark" aria-hidden="true"></span>{{ $name }}</span></label>
                    @endforeach
                </div>
                <span class="field__err" id="e-service"></span>
            </fieldset>
            <fieldset class="choice">
                <legend>Budget <small>(optional)</small></legend>
                <div class="choice__opts">
                    @foreach (\App\Http\Controllers\ContactsController::budgetOptions() as $val => $label)
                        <label class="choice__opt"><input type="radio" name="budget" value="{{ $val }}" @if ($val === '') checked @endif><span class="choice__box"><span class="choice__mark" aria-hidden="true"></span>{{ $label }}</span></label>
                    @endforeach
                </div>
            </fieldset>
            <div class="form__row form__row--3">
                <div class="field">
                    <label for="f-first">First name</label>
                    <input id="f-first" name="first" autocomplete="given-name" required maxlength="50" placeholder="Peter">
                    <span class="field__err" id="e-first"></span>
                </div>
                <div class="field">
                    <label for="f-last">Last name</label>
                    <input id="f-last" name="last" autocomplete="family-name" maxlength="50" placeholder="Harris">
                </div>
                <div class="field">
                    <label for="f-company">Company <small>(optional)</small></label>
                    <input id="f-company" name="company" autocomplete="organization" maxlength="100" placeholder="Your company">
                </div>
            </div>
            <div class="form__row">
                <div class="field">
                    <label for="f-email">Email</label>
                    <input id="f-email" name="email" type="email" autocomplete="email" required maxlength="150" placeholder="peter@company.com">
                    <span class="field__err" id="e-email"></span>
                </div>
                <div class="field">
                    <label for="f-phone">Phone <small>(optional)</small></label>
                    <input id="f-phone" name="phone" type="tel" autocomplete="tel" maxlength="20" placeholder="+27 81 234 5678">
                </div>
            </div>
            <div class="field">
                <label for="f-msg">The problem</label>
                <textarea id="f-msg" name="message" rows="5" required maxlength="2000" placeholder="What's slowing you down, or what you want built. A few sentences is plenty."></textarea>
                <span class="field__err" id="e-message"></span>
            </div>
            <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input type="hidden" name="form_start_time" value="">
            <button class="btn-submit" type="submit"><span class="btn-submit__label">Send it</span></button>
            <p class="form__status" role="status" aria-live="polite"></p>
        </form>
    </div>
</dialog>

</main>

@include('redesign.partials.footer')
@include('redesign.partials.consent')
<span class="cursor-pill" aria-hidden="true"></span>
<div class="cursor" aria-hidden="true"><span class="cursor__dot"></span></div>
<div class="curtain" aria-hidden="true"></div>

<script src="{{ $v }}/redesign.js?v={{ substr(md5_file(public_path('redesign/v2/redesign.js')), 0, 10) }}" defer></script>
<script src="{{ $v }}/journey.js?v={{ substr(md5_file(public_path('redesign/v2/journey.js')), 0, 10) }}" defer></script>
{{-- the 3D sections and smooth scrolling: resources/js/redesign/world.js (npm run build:3d). Where the
     head check found no graphics card (.no-gl), only the smooth scrolling (smooth.js, 23 KB) loads
     and the loader is told the hero is ready. --}}
<script type="module">
    if (document.documentElement.classList.contains('no-gl')) {
        import('{{ $v }}/smooth.js?v={{ substr(md5_file(public_path('redesign/v2/smooth.js')), 0, 10) }}');
        window.__drumProgress = 1;
        dispatchEvent(new CustomEvent('drum:progress', { detail: 1 }));
    } else {
        import('{{ $v }}/world.js?v={{ substr(md5_file(public_path('redesign/v2/world.js')), 0, 10) }}');
    }
</script>
</body>
</html>
