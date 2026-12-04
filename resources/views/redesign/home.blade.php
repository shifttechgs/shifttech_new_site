{{--
    Redesign v2 prototype: Übernatural hero + Mads Matters body sections.
    Local-only route /redesign/home. Self-contained: does not use layouts.site,
    shifttech.css or shifttech-site.js, so nothing here leaks into the live site.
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
        ['value' => '2',  'suffix' => '+', 'label' => 'Cities we build from: Cape Town & Harare'],
    ];

    // Services: 2x2 grid, mirrors the Mads Matters service cards. Each card links to its real service page.
    $services = [
        ['tone' => 'deep',  'pre' => 'Software that runs',  'accent' => 'Operations', 'post' => '',
         'script' => 'systems', 'img' => 'bsl-site', 'alt' => 'BSL Services auction platform',
         'desc' => 'Replace spreadsheets and paper trails with one system for quoting, invoicing, stock and reporting.',
         'tags' => ['Quoting & invoicing', 'Inventory & stock', 'Admin dashboards', 'Workflow automation'],
         'href' => url('/services/custom-software-development')],
        ['tone' => 'lime',  'pre' => 'Web Platforms', 'accent' => '& AI', 'post' => '',
         'script' => 'platforms', 'img' => 'luminii-saas-site', 'alt' => 'Luminii SaaS platform',
         'desc' => 'Client portals, booking flows and internal tools, with AI added only where it saves real hours.',
         'tags' => ['Client portals', 'Booking systems', 'AI integrations', 'Service monitoring'],
         'href' => url('/services/web-application-development')],
        ['tone' => 'ice',   'pre' => 'Websites that', 'accent' => 'Win Work', 'post' => '',
         'script' => 'websites', 'img' => 'springkleaners-site', 'alt' => 'SpringKleaners booking website',
         'desc' => 'Fast marketing sites built to turn a visitor into an enquiry, with instant quotes where it fits.',
         'tags' => ['Lead generation', 'Instant quotes', 'Local SEO', 'Hosting & care'],
         'href' => url('/services/web-design')],
        ['tone' => 'night', 'pre' => 'Mobile Apps', 'accent' => '& Cloud', 'post' => '',
         'script' => 'mobile', 'img' => 'zimAlert', 'alt' => 'zimAlert emergency response app',
         'desc' => 'Apps for customers and field teams, deployed on infrastructure that holds up when everyone opens it.',
         'tags' => ['iOS & Android', 'Live tracking', 'In-app payments', 'DevOps & AWS'],
         'href' => url('/services/mobile-app-development')],
    ];

    // Selected work: real case studies (config/case-studies.php slugs).
    // color: the hero meteor's accent and the sky tint while that project is in focus.
    // The meteor itself wears the img screenshot (img/work/{img}.webp).
    $work = [
        ['name' => 'BSL Auction Services', 'line' => 'Auctions, off paper and online.',            'tags' => ['Web platform', 'Admin dashboard'], 'img' => 'bsl-site',            'slug' => 'bsl-auction-services', 'color' => '#2f7a57'],
        ['name' => 'Payhouse Finance',     'line' => 'Loan applications that move on their own.',  'tags' => ['Fintech', 'PCI-DSS'],              'img' => 'pay',                 'slug' => 'payhouse-finance-platform', 'color' => '#2a4fa8'],
        ['name' => 'Luminii',              'line' => 'Five tools, replaced by one platform.',      'tags' => ['SaaS', 'Multi-tenant'],            'img' => 'luminii-saas-site',   'slug' => 'luminii-saas-platform', 'color' => '#6a4bc4'],
        ['name' => 'Peekaboo Daycare',     'line' => 'Found in search. Run without paper.',        'tags' => ['Website', 'Admissions'],           'img' => 'peekaboo-site',       'slug' => 'peekaboo-daycare', 'color' => '#c2672e'],
        ['name' => 'SpringKleaners',       'line' => 'From "how much" to booked, no phone call.',  'tags' => ['Website', 'Instant quotes'],       'img' => 'springkleaners-site', 'slug' => 'springkleaners', 'color' => '#1f8a8f'],
        ['name' => 'zimAlert',             'line' => 'Help you can watch arriving.',               'tags' => ['Mobile app', 'Live location'],     'img' => 'zimAlert',            'slug' => 'zimalert-emergency-response', 'color' => '#b02f3a'],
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

    $formServices = \App\Models\BusinessService::where('is_active', true)
        ->where('show_on_contact_form', true)
        ->orderBy('category')->orderBy('name')->pluck('name');

    $initials = fn ($n) => collect(explode(' ', $n))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
@endphp
<!doctype html>
<html lang="en-ZA">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ShiftTech: custom software, web platforms and apps, Cape Town</title>
    <meta name="description" content="Founder-led software studio in Cape Town and Harare. Custom systems, web platforms, websites and mobile apps, built by the person you actually talk to.">
    <meta name="robots" content="noindex, nofollow">{{-- prototype: never index --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#000000">
    <meta property="og:title" content="ShiftTech: software that runs your business">
    <meta property="og:description" content="Custom systems, web platforms, websites and mobile apps from a founder-led studio in Cape Town.">
    <meta property="og:type" content="website">
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon.ico') }}">
    <link rel="preload" href="{{ $v }}/fonts/inter-tight-var.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ $v }}/redesign.css?v={{ substr(md5_file(public_path('redesign/v2/redesign.css')), 0, 10) }}">
    <script>document.documentElement.classList.add('js');</script>
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'ProfessionalService',
        'name' => 'ShiftTech',
        'legalName' => 'ShiftTech Global Solutions',
        'url' => url('/'),
        'email' => 'sales@shifttechgs.com',
        'telephone' => '+27814303023',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Milnerton', 'addressRegion' => 'Western Cape', 'postalCode' => '7441', 'addressCountry' => 'ZA'],
        'areaServed' => ['Cape Town', 'South Africa', 'Zimbabwe'],
        'founder' => ['@type' => 'Person', 'name' => 'Prosper Tinarwo'],
        'sameAs' => ['https://www.linkedin.com/company/shifttech-global-solutions/'],
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>

{{-- Loader: Übernatural's white field, black dot and 0→100 counter. JS removes it; no-JS never sees it. --}}
<div class="ld" aria-hidden="true" data-stage="0">
    <span class="ld__mark"></span>
    <span class="ld__count">0</span>
</div>

{{-- Dock: Übernatural's bottom navigation bar. Dark skin over the hero, Mads light skin after. --}}
<nav class="dock" data-skin="dark" aria-label="Primary">
    <a class="dock__brand" href="#top" aria-label="ShiftTech, back to top">
        <img src="{{ asset('assets/images/logo/shifttech-white.png') }}" alt="" width="780" height="186" class="dock__logo dock__logo--light">
        <img src="{{ asset('assets/images/logo/shifttech.png') }}" alt="" width="322" height="80" class="dock__logo dock__logo--dark">
    </a>
    <ul class="dock__links">
        <li><a href="#top" data-spy="top">index</a></li>
        <li><a href="#services" data-spy="services">services</a></li>
        <li><a href="#work" data-spy="work">work</a></li>
        <li><a href="#voices" data-spy="voices">clients</a></li>
        <li><a href="#contact" data-spy="contact">contact</a></li>
    </ul>
    <a class="dock__cta" href="#contact" data-track="cta_dock">
        <span>start a project</span>
        <span class="dock__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
    </a>
</nav>

<main id="main">

{{-- ============ 01 HERO: the drum of case studies ============
     Übernatural's hero, with our own work: a ribbon of real project screens wound round
     a leaning drum (WebGL, resources/js/redesign/drum.js -> public/redesign/v2/drum.js).
     Pinned for two screens: the drum turns, crosses to the right, and the copy on the
     right gives way to a line about the work on the left.
     Without WebGL or JS, or with reduced motion: one still screen with project links. --}}
@php
    // 640x400 crops in img/cyl, each tied to its case study (config/case-studies.php)
    $shots = [
        ['img' => 'bsl-site',             'slug' => 'bsl-auction-services',          'name' => 'BSL Auction Services'],
        ['img' => 'luminii',              'slug' => 'luminii-crm',                   'name' => 'Luminii CRM'],
        ['img' => 'pay',                  'slug' => 'payhouse-finance-platform',     'name' => 'Payhouse Finance'],
        ['img' => 'peekaboo-site',        'slug' => 'peekaboo-daycare',              'name' => 'Peekaboo Daycare'],
        ['img' => 'springkleaners-site',  'slug' => 'springkleaners',                'name' => 'SpringKleaners'],
        ['img' => 'zimAlert',             'slug' => 'zimalert-emergency-response',   'name' => 'zimAlert'],
        ['img' => 'vwp',                  'slug' => 'vision-plus-wealth-management', 'name' => 'Vision Plus Wealth'],
        ['img' => 'bsl-admin',            'slug' => 'bsl-auction-services',          'name' => 'BSL Auction Services'],
        ['img' => 'luminii-saas-site',    'slug' => 'luminii-saas-platform',         'name' => 'Luminii'],
        ['img' => 'ribbon-plumbing-site', 'slug' => 'ribbon-plumbing',               'name' => 'Ribbon Plumbing'],
        ['img' => 'lifestyle',            'slug' => 'lifestyle-laundry',             'name' => 'Lifestyle Laundry'],
        ['img' => 'bsl-auction',          'slug' => 'bsl-auction-services',          'name' => 'BSL Auction Services'],
        ['img' => 'peekaboo',             'slug' => 'peekaboo-daycare',              'name' => 'Peekaboo Daycare'],
        ['img' => 'saas',                 'slug' => 'luminii-saas-platform',         'name' => 'Luminii'],
    ];
    $studies = collect($shots)->unique('slug')->values();
@endphp
<section class="dr" id="top" aria-labelledby="dr-title">
    <div class="dr__stage">
        <canvas class="dr__canvas" aria-hidden="true"></canvas>

        {{-- what the drum is made of: read by drum.js, and the links for keyboards and screen readers --}}
        <ul class="dr__shots sr-only" aria-label="Case studies">
            @foreach ($shots as $s)
                <li><a href="{{ url('/work/' . $s['slug']) }}" data-name="{{ $s['name'] }}" data-img="{{ $v }}/img/cyl/{{ $s['img'] }}.webp"
                       @if (! $loop->first && $shots[$loop->index - 1]['slug'] === $s['slug']) tabindex="-1" @endif>{{ $s['name'] }}</a></li>
            @endforeach
        </ul>

        {{-- right-hand column, as on Übernatural: caption, wordmark, call to action --}}
        <div class="dr__hero">
            <p class="dr__cap"><img src="{{ asset('assets/images/logo/shifttech-white.png') }}" alt="ShiftTech" class="dr__mark"><span>Software studio · Cape Town &amp; Harare</span></p>
            <div class="dr__title">
                <h1 class="dr__big" id="dr-title">Software that runs your business.</h1>
                <p class="dr__line">Websites, web apps and the systems behind them, built by the founder you actually talk to.</p>
                <p class="dr__proof"><b>{{ $metrics[0]['value'] }}{{ $metrics[0]['suffix'] }}</b> {{ $metrics[0]['label'] }}</p>
            </div>
            <p class="dr__cta">
                <a class="dr__pill" href="{{ url('/contact') }}" data-track="cta_hero">start a project</a>
                <span class="dr__dot" aria-hidden="true"></span>
            </p>
        </div>

        {{-- after the first turn: the line about the work, on the left --}}
        <div class="dr__work">
            <p class="dr__words"><span class="dr__eyebrow">Our work</span><span class="dr__indent"></span>we build for businesses that would rather run on software than on paperwork</p>
            <p class="dr__cta">
                <a class="dr__pill" href="#work" data-track="cta_hero_work">see all work</a>
                <span class="dr__dot" aria-hidden="true"></span>
            </p>
        </div>

        <p class="dr__tip" aria-hidden="true"><span class="dr__tip-name"></span><svg viewBox="0 0 16 16"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></p>

        {{-- without the drum: the case studies as plain links --}}
        <ul class="dr__fallback" aria-hidden="true">
            @foreach ($studies as $s)
                <li><a href="{{ url('/work/' . $s['slug']) }}" tabindex="-1">{{ $s['name'] }}</a></li>
            @endforeach
        </ul>
    </div>
</section>

{{-- ============ 01b EARTH: where we are (after hamol.studio's globe) ============
     The globe beside the headline, Cape Town and Harare marked; scroll dives into
     Cape Town, says what is there, then pulls back out to the world and settles as a
     band (headline, small globe, calls to action) before the about panel.
     WebGL: resources/js/redesign/globe.js -> public/redesign/v2/globe.js.
     Earth textures: Solar System Scope, CC BY 4.0 (credited on the page). --}}
<section class="gl" aria-labelledby="gl-title" data-earth="{{ $v }}/img/earth">
    <div class="gl__stage">
        <canvas class="gl__canvas" aria-hidden="true"></canvas>

        <p class="gl__label gl__label--home" data-place="cpt" aria-hidden="true"><span>Cape Town</span><small>Studio</small></p>
        <p class="gl__label" data-place="hre" aria-hidden="true"><span>Harare</span></p>

        <div class="gl__copy">
            <p class="gl__eyebrow">Made in Cape Town</p>
            <h2 class="gl__title gl__title--one" id="gl-title">At the tip <span>of Africa.</span></h2>
            <p class="gl__sub">We build from Cape Town for businesses on every continent.</p>
            <p class="gl__ctas"><a class="gl__btn" href="{{ url('/contact') }}" data-track="cta_globe">Start a project <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M3 9 9 3M4 3h5v5" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a>
            <a class="gl__more gl__continue" href="#services">See how we help <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M2 7l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></a></p>
            <p class="gl__credit">Earth imagery · <a href="https://www.solarsystemscope.com/textures/" rel="noopener">Solar System Scope</a> (CC BY 4.0), from NASA</p>
        </div>

        {{-- back out to the world: the band, as on hamol --}}
        <div class="gl__band">
            <div class="gl__band-l">
                <p class="gl__eyebrow"><i></i>From Cape Town to the world</p>
                <p class="gl__band-title">Built in Cape Town.<br><span>Used across borders.</span></p>
                <ol class="gl__stops" aria-label="What you get">
                    <li>Visibility</li>
                    <li>Efficiency</li>
                    <li>Scalability</li>
                </ol>
                <p class="gl__credit gl__credit--band">Earth imagery · <a href="https://www.solarsystemscope.com/textures/" rel="noopener">Solar System Scope</a> (CC BY 4.0), from NASA</p>
            </div>
            <div class="gl__band-r">
                <ol class="gl__vals">
                    <li><b>Visibility</b><span>Get found by the right customers, here and abroad, with sites that turn a visit into an enquiry.</span></li>
                    <li><b>Efficiency</b><span>Run quotes, bookings, invoices and stock in one system instead of five tools and a spreadsheet.</span></li>
                    <li><b>Scalability</b><span>Take on new customers, cities and markets without rebuilding what already works.</span></li>
                </ol>
                <p class="gl__band-cta">
                    <a class="gl__btn" href="{{ url('/contact') }}" data-track="cta_globe_band">Start a project <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
                    <a class="gl__more" href="#work">See the work <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M3 8h10M9 4l4 4-4 4" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
                </p>
            </div>
        </div>

        <div class="gl__rail" aria-hidden="true"><span>Where we build</span><i><b class="gl__rail-fill"></b></i><span>02 / Earth</span></div>
        <button class="gl__explore" type="button">Explore Earth</button>
        <p class="gl__hint" aria-hidden="true">Drag the Earth to turn it · Scroll to continue</p>
    </div>
</section>

{{-- ============ 03 SELECTED WORK: a sideways track into Services ============
     Pinned while the top four projects slide in from the right, each one revealed as it
     arrives, in the same hand as the service rows below (number, hairline, name and arrow,
     one line). The last card hands over to Services. Script: public/redesign/v2/journey.js --}}
@php($top = array_slice($work, 0, 4))
<section class="pj" id="work" aria-labelledby="pj-title">
    <div class="pj__stage">
        <div class="pj__track">
            <header class="pj__intro">
                <p class="pj__eyebrow">Selected work</p>
                <h2 class="pj__title" id="pj-title">Projects that<br><span>run businesses.</span></h2>
                <p class="pj__lead">Four of the systems we've built, from auctions to daycare. Each one replaced paper, spreadsheets or a tangle of tools.</p>
                <p class="pj__count"><b>{{ sprintf('%02d', count($top)) }}</b> / {{ count(config('case-studies', [])) ?: 10 }} case studies</p>
            </header>

            @foreach ($top as $w)
                <article class="pj__card" style="--c: {{ $w['color'] }}">
                    <a class="pj__link" href="{{ url('/work/' . $w['slug']) }}" data-track="work_{{ $w['slug'] }}">
                        <figure class="pj__shot">
                            <picture>
                                <source type="image/avif" srcset="{{ $v }}/img/work/{{ $w['img'] }}-720.avif 720w, {{ $v }}/img/work/{{ $w['img'] }}.avif 1200w" sizes="(max-width: 900px) 82vw, 44vw">
                                <img src="{{ $v }}/img/work/{{ $w['img'] }}-720.webp" srcset="{{ $v }}/img/work/{{ $w['img'] }}-720.webp 720w, {{ $v }}/img/work/{{ $w['img'] }}.webp 1200w" sizes="(max-width: 900px) 82vw, 44vw" width="1200" height="700" alt="{{ $w['name'] }} project screenshot" loading="lazy" decoding="async">
                            </picture>
                        </figure>
                        <div class="pj__meta">
                            <span class="pj__num">{{ sprintf('%02d', $loop->iteration) }}</span>
                            <h3 class="pj__name">{{ $w['name'] }}</h3>
                            <span class="pj__go" aria-hidden="true"><svg viewBox="0 0 14 14"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></span>
                            <p class="pj__line">{{ $w['line'] }}<span class="pj__cat">{{ implode(' · ', $w['tags']) }}</span></p>
                        </div>
                    </a>
                </article>
            @endforeach

            <div class="pj__end">
                <p class="pj__big">…and much<br><span>more.</span></p>
                <a class="pj__all" href="{{ url('/work') }}" data-track="work_all">See all case studies <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.5"/></svg></a>
                <p class="pj__next">Next: what we build <svg viewBox="0 0 12 12" aria-hidden="true"><path d="M6 1v10M2 7l4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.2"/></svg></p>
            </div>
        </div>

        <div class="pj__bar" aria-hidden="true"><i><b></b></i><span class="pj__bar-n">01</span></div>
        <div class="pj__rail" aria-hidden="true"><span>Selected work</span><i><b class="pj__rail-fill"></b></i><span>03 / Work</span></div>
    </div>
</section>

{{-- ============ 04 SERVICES: what we build (after hamol.studio's service rows) ============
     A plain list on night space: number, a glimpse of real work, the service, a line on
     what it does, the arrow. Rows draw in as they arrive; on desktop the work shot follows
     the pointer. --}}
<section class="sv" id="services" aria-labelledby="sv-title">
    <header class="sv__head">
        <div>
            <p class="sv__eyebrow">Services</p>
            <h2 class="sv__title" id="sv-title"><span class="mask"><span>What we build</span></span><br><span class="mask"><span><em>for you</em></span></span></h2>
        </div>
        <p class="sv__intro">Four kinds of work, one studio. Each one starts with how your business really runs, and ends with something your team uses every day.</p>
    </header>

    <ol class="sv__list">
        @foreach ($services as $s)
            <li class="sv__row">
                <a class="sv__link" href="{{ $s['href'] }}" data-track="service_{{ $loop->index }}" data-shot="{{ $v }}/img/work/{{ $s['img'] }}-720.webp">
                    <span class="sv__num">{{ sprintf('%02d', $loop->iteration) }}</span>
                    <span class="sv__thumb" aria-hidden="true"><img src="{{ $v }}/img/work/{{ $s['img'] }}-720.webp" alt="" width="1200" height="700" loading="lazy" decoding="async"></span>
                    <h3 class="sv__name">{{ $s['pre'] }} <em>{{ $s['accent'] }}</em></h3>
                    <span class="sv__desc">{{ $s['desc'] }}<span class="sv__tags">{{ implode(' · ', $s['tags']) }}</span></span>
                    <span class="sv__go" aria-hidden="true"><svg viewBox="0 0 14 14"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></span>
                </a>
            </li>
        @endforeach
    </ol>

    <a class="sv__all" href="{{ url('/contact') }}" data-track="services_contact">Talk to us about your project <svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a>
    <div class="sv__float" aria-hidden="true"><img alt=""></div>
</section>

{{-- ============ 02 MANIFESTO + 03 METRICS (Mads Matters "about" panel) ============ --}}
<section class="panel panel--ice mf" id="about" aria-label="About ShiftTech">
    <p class="mf__text" data-words>
        At ShiftTech, the person you brief is the person who builds it. No account managers, no handoffs, just software that replaces the spreadsheet, the paper trail and the five tools that never talked to each other.
    </p>

    <ul class="stats" aria-label="Results from client work">
        @foreach ($metrics as $m)
            <li class="stat reveal">
                <span class="stat__num" aria-label="{{ $m['value'] }}{{ $m['suffix'] }}">
                    <span class="roll" data-value="{{ $m['value'] }}" aria-hidden="true">{{ $m['value'] }}</span><span class="stat__suf" aria-hidden="true">{{ $m['suffix'] }}</span>
                </span>
                <span class="stat__label">{{ $m['label'] }}</span>
            </li>
        @endforeach
    </ul>
</section>


{{-- ============ 06 TESTIMONIALS + 07 CONTACT (Mads Matters overlapping pair) ============ --}}
<section class="vc-wrap" aria-label="Clients and contact">
    <div class="panel panel--ice vc" id="voices">
        <span class="vc__ghost" aria-hidden="true">Say</span>
        <header class="ttl ttl--left reveal">
            <h2 class="ttl__main">Testimonials</h2>
            <span class="ttl__script" aria-hidden="true">what clients</span>
        </header>

        <div class="marquee" tabindex="0" aria-label="Client testimonials, scrolling. Hover or focus to pause.">
            <ul class="marquee__track">
                @foreach (array_merge($voices, $voices) as $q)
                    <li class="quote" @if($loop->index >= count($voices)) aria-hidden="true" @endif>
                        <span class="quote__mark" aria-hidden="true">“</span>
                        <blockquote><p>{{ $q['quote'] }}</p></blockquote>
                        <p class="quote__who"><span class="quote__av" aria-hidden="true">{{ $initials($q['name']) }}</span> {{ $q['name'] }}, {{ $q['role'] }}</p>
                        {{-- Mads: the client's logo badge swings up over the quote on hover --}}
                        <span class="quote__badge" aria-hidden="true"><img src="{{ $v }}/img/logos/{{ $q['logo'] }}.webp" alt="" loading="lazy" decoding="async"></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="ct" id="contact">
        <header class="ttl ttl--ct">
            <h2 class="ttl__main" id="ct-title">Tell us<br>the problem</h2>
            <span class="ttl__script" aria-hidden="true">say hello</span>
        </header>

        <form class="form" id="ct-form" novalidate aria-labelledby="ct-title">
            <div class="form__row">
                <div class="field">
                    <label for="f-first">First Name</label>
                    <input id="f-first" name="first" autocomplete="given-name" required maxlength="50" placeholder="Enter first name">
                    <span class="field__err" id="e-first"></span>
                </div>
                <div class="field">
                    <label for="f-last">Last Name</label>
                    <input id="f-last" name="last" autocomplete="family-name" maxlength="50" placeholder="Enter last name">
                </div>
            </div>
            <div class="form__row">
                <div class="field">
                    <label for="f-email">Email</label>
                    <input id="f-email" name="email" type="email" autocomplete="email" required maxlength="150" placeholder="Your Email">
                    <span class="field__err" id="e-email"></span>
                </div>
                <div class="field">
                    <label for="f-phone">Phone Number</label>
                    <input id="f-phone" name="phone" type="tel" autocomplete="tel" maxlength="20" placeholder="Enter your number">
                </div>
            </div>
            <div class="field">
                <label for="f-service">Service</label>
                <div class="select">
                    <select id="f-service" name="service" required>
                        <option value="">Select...</option>
                        @foreach ($formServices as $name)<option>{{ $name }}</option>@endforeach
                        <option>Not sure yet</option>
                    </select>
                </div>
                <span class="field__err" id="e-service"></span>
            </div>
            <div class="field">
                <label for="f-msg">Your Message</label>
                <textarea id="f-msg" name="message" rows="4" required maxlength="2000" placeholder="Your Message"></textarea>
                <span class="field__err" id="e-message"></span>
            </div>
            <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input type="hidden" name="form_start_time" value="">
            <button class="btn-submit" type="submit"><span class="btn-submit__label">Submit</span></button>
            <p class="form__status" role="status" aria-live="polite"></p>
        </form>
    </div>
</section>

</main>

{{-- ============ 08 FOOTER (Mads Matters wordmark footer) ============ --}}
{{-- Mads: one centred line, the giant wordmark, a social row. Nothing else. --}}
<div class="ft-wrap">
<footer class="panel panel--deep ft">
    <p class="ft__copy">© {{ date('Y') }} ShiftTech Global Solutions (Pty) Ltd. All rights reserved.</p>
    <p class="ft__word" aria-hidden="true">ShiftTech</p>
    <ul class="ft__social">
        <li><a href="https://www.linkedin.com/company/shifttech-global-solutions/" rel="noopener" target="_blank">LinkedIn</a></li>
        <li><a href="mailto:sales@shifttechgs.com">Email</a></li>
        <li><a href="tel:+27814303023">Call</a></li>
        <li><a href="#top">Back to top ↑</a></li>
    </ul>
</footer>
</div>
<span class="cursor-pill" aria-hidden="true"></span>

<script src="{{ $v }}/redesign.js?v={{ substr(md5_file(public_path('redesign/v2/redesign.js')), 0, 10) }}" defer></script>
<script src="{{ $v }}/journey.js?v={{ substr(md5_file(public_path('redesign/v2/journey.js')), 0, 10) }}" defer></script>
{{-- one module for the 3D sections and smooth scrolling: resources/js/redesign/world.js (npm run build:3d) --}}
<script type="module" src="{{ $v }}/world.js?v={{ substr(md5_file(public_path('redesign/v2/world.js')), 0, 10) }}"></script>
</body>
</html>
