{{--
    Redesign v2 prototype: Übernatural hero + Mads Matters body sections.
    Local-only route /redesign/home. Self-contained: does not use layouts.site,
    shifttech.css or shifttech-site.js, so nothing here leaks into the live site.
    Specs: docs/redesign/v2/ (DESIGN-SYSTEM.md, MOTION-SYSTEM.md, SECTION-SPECIFICATIONS.md)
--}}
@php
    $v = '/redesign/v2';

    // Hero cylinder: three rings of real project screenshots (640x400 WebP crops).
    $cyl = ['bsl-site','luminii','pay','peekaboo-site','springkleaners-site','zimAlert','bsl-admin',
            'luminii-saas-site','ribbon-plumbing-site','lifestyle','bsl-auction','vwp','peekaboo','saas'];
    $rings = [
        array_slice(array_merge($cyl, $cyl), 0, 10),
        array_slice(array_merge($cyl, $cyl), 4, 10),
        array_slice(array_merge($cyl, $cyl), 9, 10),
    ];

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
    $work = [
        ['name' => 'BSL Auction Services', 'line' => 'Auctions, off paper and online.',            'tags' => ['Web platform', 'Admin dashboard'], 'img' => 'bsl-site',            'slug' => 'bsl-auction-services'],
        ['name' => 'Payhouse Finance',     'line' => 'Loan applications that move on their own.',  'tags' => ['Fintech', 'PCI-DSS'],              'img' => 'pay',                 'slug' => 'payhouse-finance-platform'],
        ['name' => 'Luminii',              'line' => 'Five tools, replaced by one platform.',      'tags' => ['SaaS', 'Multi-tenant'],            'img' => 'luminii-saas-site',   'slug' => 'luminii-saas-platform'],
        ['name' => 'Peekaboo Daycare',     'line' => 'Found in search. Run without paper.',        'tags' => ['Website', 'Admissions'],           'img' => 'peekaboo-site',       'slug' => 'peekaboo-daycare'],
        ['name' => 'SpringKleaners',       'line' => 'From "how much" to booked, no phone call.',  'tags' => ['Website', 'Instant quotes'],       'img' => 'springkleaners-site', 'slug' => 'springkleaners'],
        ['name' => 'zimAlert',             'line' => 'Help you can watch arriving.',               'tags' => ['Mobile app', 'Live location'],     'img' => 'zimAlert',            'slug' => 'zimalert-emergency-response'],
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
<div class="ld" aria-hidden="true">
    <span class="ld__dot"></span>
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

{{-- ============ 01 HERO (Übernatural) ============ --}}
<section class="hx" id="top" aria-labelledby="hx-title">
    <div class="hx__sticky">
        <div class="hx__panel">
            <div class="hx__stage" aria-hidden="true">
                <div class="hx__cyl">
                    @foreach ($rings as $r => $ring)
                        <div class="hx__ring" style="--ring: {{ $r }}; --n: {{ count($ring) }}">
                            @foreach ($ring as $i => $img)
                                <figure class="hx__face" style="--i: {{ $i }}">
                                    <img src="{{ $v }}/img/cyl/{{ $img }}.webp" alt="" width="640" height="400" decoding="async" @if($r > 0) loading="lazy" @else fetchpriority="{{ $i < 3 ? 'high' : 'auto' }}" @endif>
                                    <span class="hx__shade"></span>
                                </figure>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="hx__aside">
                <h1 class="hx__title" id="hx-title">
                    <span class="mask"><span>Custom software</span></span>
                    <span class="mask"><span>for businesses</span></span>
                    <span class="mask"><span>that run on it</span></span>
                </h1>

                <div class="hx__mark">
                    <img src="{{ asset('assets/images/logo/shifttech-white.png') }}" alt="ShiftTech" width="780" height="186">
                    <p class="hx__sub">Systems, web platforms, websites and mobile apps. Built by the founder you actually talk to, from Cape Town.</p>
                </div>

                <div class="hx__ctas">
                    <a class="pill pill--lime" href="#contact" data-track="cta_hero">start a project</a>
                    <a class="hx__dot" href="#work" aria-label="See the work"></a>
                </div>
            </div>
        </div>
    </div>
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

{{-- ============ 04 SERVICES (Mads Matters 2x2 service cards) ============ --}}
<section class="svc" id="services" aria-labelledby="svc-title">
    {{-- Mads: the title gets a full screen to itself, sticky, and the cards scroll up over it --}}
    <div class="svc__head">
        <header class="ttl ttl--center reveal">
            <h2 class="ttl__main" id="svc-title">Building Systems</h2>
            <span class="ttl__script" aria-hidden="true">that last</span>
        </header>
        {{-- Mads: moving the pointer over this screen leaves a trail of project images --}}
        <div class="trail" aria-hidden="true"
             data-trail="{{ json_encode($trail) }}"></div>
    </div>

    <div class="svc__grid">
        @foreach ($services as $s)
            <a class="card card--{{ $s['tone'] }}" href="{{ $s['href'] }}" data-track="service_{{ $loop->index }}" data-cursor="see the service" aria-label="{{ $s['pre'] }} {{ $s['accent'] }}: {{ $s['desc'] }}">
                <span class="card__ghost" aria-hidden="true">{{ $s['script'] }}</span>
                <h3 class="card__title">{{ $s['pre'] }}<br><em>{{ $s['accent'] }}</em></h3>
                <div class="card__media">
                    <picture class="card__frame">
                        <source type="image/avif" srcset="{{ $v }}/img/work/{{ $s['img'] }}-720.avif 720w, {{ $v }}/img/work/{{ $s['img'] }}.avif 1200w" sizes="(max-width: 900px) 80vw, 34vw">
                        <img src="{{ $v }}/img/work/{{ $s['img'] }}-720.webp" srcset="{{ $v }}/img/work/{{ $s['img'] }}-720.webp 720w, {{ $v }}/img/work/{{ $s['img'] }}.webp 1200w" sizes="(max-width: 900px) 80vw, 34vw" width="1200" height="700" alt="{{ $s['alt'] }}" loading="lazy" decoding="async">
                    </picture>
                    <ul class="card__tags">
                        @foreach ($s['tags'] as $t)<li class="tag tag--{{ $loop->index }}">{{ $t }}</li>@endforeach
                    </ul>
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- ============ 05 SELECTED WORK (Mads Matters sticky "WORKS" + staggered grid) ============ --}}
<section class="panel panel--night wk" id="work" aria-labelledby="wk-title">
    <div class="wk__bg" aria-hidden="true">
        <div class="wk__sticky">
            <span class="wk__giant">WORK</span>
            <span class="wk__script">selected projects</span>
        </div>
    </div>
    <h2 class="sr-only" id="wk-title">Selected work</h2>

    <ul class="wk__grid">
        @foreach ($work as $w)
            <li class="proj reveal">
                <a href="{{ url('/work/' . $w['slug']) }}" class="proj__link" data-track="work_{{ $w['slug'] }}">
                    <div class="proj__media">
                        <picture>
                            <source type="image/avif" srcset="{{ $v }}/img/work/{{ $w['img'] }}-720.avif 720w, {{ $v }}/img/work/{{ $w['img'] }}.avif 1200w" sizes="(max-width: 900px) 92vw, 40vw">
                            <img src="{{ $v }}/img/work/{{ $w['img'] }}-720.webp" srcset="{{ $v }}/img/work/{{ $w['img'] }}-720.webp 720w, {{ $v }}/img/work/{{ $w['img'] }}.webp 1200w" sizes="(max-width: 900px) 92vw, 40vw" width="1200" height="700" alt="{{ $w['name'] }} project screenshot" loading="lazy" decoding="async">
                        </picture>
                    </div>
                    <h3 class="proj__name">{{ $w['name'] }}</h3>
                    <p class="proj__line">{{ $w['line'] }}</p>
                    <ul class="proj__tags">@foreach ($w['tags'] as $t)<li>{{ $t }}</li>@endforeach</ul>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="wk__more">
        <a class="pill pill--ice" href="{{ url('/work') }}" data-track="work_all">see all case studies</a>
    </div>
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
</body>
</html>
