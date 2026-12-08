{{--
    /agency (About) in the redesign: the header and three numbers, the founder's story beside a
    sticky portrait, the five rules, the phrases we push back on, a client's proof, the clients,
    how a project runs, the tools, then the closing ask.
    Styles: work.css (INNER PAGES: ABOUT, plus the service page pieces). Motion: work.js.
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');

    $stats = [
        ['n' => '100%', 't' => 'Founder-led, start to finish'],
        ['n' => '10+', 't' => 'Systems shipped and still running'],
        ['n' => '90%+', 't' => 'Repeat partnerships'],
    ];

    $values = [
        ['t' => 'Speed over perfection', 'q' => 'Ship it, then iterate. Waiting for “perfect” is how competitors get there first.'],
        ['t' => 'Code that earns its keep', 'q' => 'Solve the problem in front of us. Never code to showcase a framework.'],
        ['t' => 'Transparent pricing', 'q' => 'A fixed number upfront. No “it depends”, no scope creep after the fact.'],
        ['t' => 'Talk to the builder', 'q' => 'You reach the person writing the code, not an account manager relaying messages.'],
        ['t' => 'You own what we build', 'q' => 'Source code, credentials, documentation. No lock-in, ever.'],
    ];

    $pushBack = [
        ['q' => '“We need to align stakeholders first.”', 'a' => "By the time you've had six meetings, a competitor shipped. Start building, iterate with real users."],
        ['q' => '“Let’s add AI to everything.”', 'a' => 'AI is a tool, not a strategy. We ship it where it earns its place, not for the press release.'],
        ['q' => '“We need enterprise-grade from day one.”', 'a' => "Ten users don't need Kubernetes. We build for today and architect for the growth that's actually coming."],
        ['q' => '“Can you make it pop?”', 'a' => 'We design interfaces that work. Clean, fast and obvious beats “pop” every time.'],
        ['q' => '“Agile ceremonies are essential.”', 'a' => "Weekly demos, daily check-ins. That's the whole ceremony."],
        ['q' => '“Budget? It depends…”', 'a' => 'You get a number before we start. Scope changes, we requote. Never a surprise invoice.'],
    ];

    $logos = [
        ['src' => 'assets/images/logo/clients/wcbs_header_logo.png', 'alt' => 'Western Cape Blood Service'],
        ['src' => 'assets/images/logo/clients/vpw.png', 'alt' => 'Vision Plus Wealth'],
        ['src' => 'assets/images/logo/clients/BSlwebbold.png', 'alt' => 'BSL Services'],
        ['src' => 'assets/images/logo/clients/logo.png', 'alt' => 'Ray & Sons Plumbing'],
        ['src' => 'assets/images/logo/clients/useluminii_logo.png', 'alt' => 'useLuminii'],
        ['src' => 'assets/images/logo/clients/nhume_logo.png', 'alt' => 'Nhume'],
        ['src' => 'assets/images/logo/clients/trax_boats.png', 'alt' => 'Boats and Trailers'],
    ];

    $engagement = [
        ['n' => '01', 't' => 'Discovery', 'd' => "One 30-minute call. We listen, ask the questions others skip, and tell you honestly if we're the right fit. Fixed quote within 48 hours."],
        ['n' => '02', 't' => 'Build', 'd' => 'Weekly demos, direct Slack or WhatsApp access. You see progress every Friday, and anything wrong gets fixed before the next one.'],
        ['n' => '03', 't' => 'Launch', 'd' => 'We deploy to production, set up monitoring, hand over documentation and train your team. Source code and credentials are yours from day one.'],
        ['n' => '04', 't' => 'Support', 'd' => '30 days of free post-launch support. After that, retainers start at $5k/month if you want us close. Cancel anytime.'],
    ];

    $stack = config('about-stack');
@endphp

@section('title', 'About ShiftTech | Founder-Led Software Studio')
@section('description', 'ShiftTech is a founder-led software studio in Cape Town and Harare. No account managers, no bait-and-switch seniority. You brief the person who ships your code.')
@section('body_class', 'pg--about')

@section('content')
<article class="sp sp--about">

    {{-- ============ header ============ --}}
    <header class="sp-ix__head">
        <p class="sp-k sp-up">About ShiftTech</p>
        <h1 class="sp-ix__title sp-lines">{!! $lines(['Most agencies sell you a team.', 'We just build the thing.']) !!}</h1>
        <p class="sp-ix__lead sp-up">A founder-led software studio in Cape Town and Harare. No account managers, no bait-and-switch seniority. You brief the person who ships your code.</p>
        <dl class="ab-stats">
            @foreach ($stats as $s)
                <div class="ab-stats__i sp-up" style="--i: {{ $loop->index }}"><dt>{{ $s['n'] }}</dt><dd>{{ $s['t'] }}</dd></div>
            @endforeach
        </dl>
    </header>

    {{-- ============ the founder ============ --}}
    <section class="sp-blk ab-fd" id="founder" aria-labelledby="ab-fd-h">
        <figure class="ab-fd__pic">
            <span class="ab-fd__frame sp-up"><img src="{{ asset('assets/images/team/prosper.webp') }}" alt="Prosper Tinarwo, founder of ShiftTech" width="900" height="900" loading="lazy" decoding="async"></span>
            <figcaption class="sp-up">Est. 2025 <i>·</i> Cape Town &amp; Harare</figcaption>
        </figure>
        <div class="ab-fd__txt">
            <p class="sp-k sp-up">The founder</p>
            <h2 class="sp-h ab-fd__h sp-lines" id="ab-fd-h">{!! $lines(['Why ShiftTech exists, and why it’s', 'still one name on the invoice.']) !!}</h2>
            <ul class="sp-tags sp-up" aria-label="Credentials">
                <li style="--i: 0">10+ years full-stack</li>
                <li style="--i: 1">Fintech · Health · Operations</li>
                <li style="--i: 2">Senior-led delivery</li>
            </ul>
            <div class="ab-fd__story">
                <p class="sp-up">I started ShiftTech after watching good ideas die in the gap between a great pitch and the developers who actually showed up to build it. Too many agencies sell senior expertise, then quietly hand the work to whoever's free that week.</p>
                <blockquote class="ab-fd__pull sp-up">“You should know exactly who's writing your code. At ShiftTech, that's still me, from the first call to the ticket you raise eight months after launch.”</blockquote>
                <p class="sp-up">That's the whole model: I scope it, I build it, I stay on it. When a project needs more hands, Tinashe and Charity join in. People I trust with my own reputation, not contractors pulled off a bench.</p>
                <p class="sp-up">It means we take on fewer clients than a typical agency. It also means the person accountable for your system is the person who actually understands it.</p>
            </div>
            <div class="ab-fd__sign sp-up">
                <p><b>Prosper Tinarwo</b><span>Founder &amp; Lead Engineer, ShiftTech</span></p>
                <a class="ln" href="https://www.linkedin.com/in/prosper-tinarwo-a540b0b0/" target="_blank" rel="noopener noreferrer" data-track="about_linkedin">LinkedIn ↗</a>
            </div>
        </div>
    </section>

    {{-- ============ what we believe ============ --}}
    <section class="sp-chk sp-blk" id="values">
        <div class="sp-chk__head">
            <p class="sp-k sp-up">What we believe</p>
            <h2 class="sp-h sp-lines">{!! $lines(['Five rules that don’t bend for anyone.']) !!}</h2>
        </div>
        <ol class="sp-chk__list">
            @foreach ($values as $v)
                <li class="sp-chk__item sp-up" style="--i: {{ $loop->index }}">
                    <span class="sp-chk__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="sp-chk__t">{{ $v['t'] }}</h3>
                    <p class="sp-chk__q">{{ $v['q'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ============ what we push back on ============ --}}
    <section class="sp-blk ab-pb" aria-labelledby="ab-pb-h">
        <p class="sp-k sp-up">What we push back on</p>
        <h2 class="sp-h sp-lines" id="ab-pb-h">{!! $lines(['Phrases that make us', 'pause the meeting.']) !!}</h2>
        <ul class="ab-pb__grid">
            @foreach ($pushBack as $e)
                <li class="ab-pb__card sp-up" style="--i: {{ $loop->index % 3 }}">
                    <p class="ab-pb__k">We hear</p>
                    <h3 class="ab-pb__q">{{ $e['q'] }}</h3>
                    <p class="ab-pb__k ab-pb__k--a">We say</p>
                    <p class="ab-pb__a">{{ $e['a'] }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- ============ proof ============ --}}
    <section class="sp-blk ab-proof" aria-labelledby="ab-proof-h">
        <a class="ab-proof__link" href="{{ url('/work/bsl-auction-services') }}" data-cursor="View" data-track="about_proof_bsl">
            <figure class="ab-proof__img sp-up"><img src="/redesign/v2/img/work/bsl-showcase-800.webp" srcset="/redesign/v2/img/work/bsl-showcase-800.webp 800w, /redesign/v2/img/work/bsl-showcase.webp 1600w" sizes="(max-width: 900px) 92vw, 55vw" alt="BSL Auction Services, built by ShiftTech" loading="lazy" decoding="async"></figure>
            <div class="ab-proof__txt">
                <p class="sp-k sp-up">Case study <i>·</i> BSL Auction Services</p>
                <h2 class="ab-proof__h sp-up" id="ab-proof-h">The auction platform that ended BSL’s paperwork problem.</h2>
                <blockquote class="ab-proof__q sp-up">“ShiftTech built our auction website and admin platform exactly to our needs. They understood our business and delivered a system that simplified operations and reduced manual work.”</blockquote>
                <p class="ab-proof__who sp-up">Conrad, Operations Manager, BSL Services</p>
                <span class="bl-go sp-up">View the project <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span></span>
            </div>
        </a>
    </section>

    {{-- ============ clients ============ --}}
    <section class="sp-blk ab-cl" aria-labelledby="ab-cl-h">
        <p class="sp-k sp-up">Who trusts us</p>
        <h2 class="sp-h sp-lines" id="ab-cl-h">{!! $lines(['Real budgets, real deadlines,', 'real stakes.']) !!}</h2>
        <ul class="ab-cl__grid" style="--n: {{ count($logos) }}">
            @foreach ($logos as $l)
                <li class="sp-up" style="--i: {{ $loop->index % 4 }}"><img src="{{ asset($l['src']) }}" alt="{{ $l['alt'] }}" loading="lazy" decoding="async"></li>
            @endforeach
        </ul>
    </section>

    {{-- ============ how a project runs ============ --}}
    <section class="sp-how sp-blk" id="process">
        <p class="sp-k sp-up">How a project runs</p>
        <h2 class="sp-h sp-lines">{!! $lines(['No 47-page proposals.', 'No “it’s in the backlog.”']) !!}</h2>
        <ol class="sp-how__list">
            @foreach ($engagement as $st)
                <li class="sp-how__step sp-up" style="--i: {{ $loop->index }}">
                    <span class="sp-how__n">{{ $st['n'] }}</span>
                    <h3>{{ $st['t'] }}</h3>
                    <p class="sp-how__d">{{ $st['d'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ============ the tools ============ --}}
    <section class="sp-blk ab-st" aria-labelledby="ab-st-h">
        <div class="ab-st__head">
            <p class="sp-k sp-up">What we build with</p>
            <h2 class="sp-h sp-lines" id="ab-st-h">{!! $lines(['The tools behind the work.']) !!}</h2>
        </div>
        <ul class="ab-st__grid">
            @foreach ($stack as $t)
                <li class="ab-st__i sp-up" style="--i: {{ $loop->index % 6 }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true" @if ($t['color']) fill="{{ $t['color'] }}" @endif>{!! $t['svg'] !!}</svg>
                    <span>{{ $t['name'] }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    @include('redesign.partials.ask', ['ask' => ['You brief the person', 'who builds it.'], 'track' => 'about'])

</article>
@endsection

@push('schema')
{{-- ProfilePage wrapping the Person, so /agency#founder resolves to a real entity: BlogPosting.author points at that @id --}}
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'ProfilePage',
    '@id' => url('/agency') . '#profilepage',
    'url' => url('/agency'),
    'name' => 'Prosper Tinarwo, Founder & Lead Engineer at ShiftTech',
    'mainEntity' => [
        '@type' => 'Person',
        '@id' => url('/agency') . '#founder',
        'name' => 'Prosper Tinarwo',
        'jobTitle' => 'Founder & Lead Engineer',
        'url' => url('/agency') . '#founder',
        'image' => asset('assets/images/team/prosper.jpg'),
        'description' => 'Founder and lead engineer at ShiftTech, a founder-led software studio. 10+ years full-stack, working across fintech, health and operations.',
        'knowsAbout' => ['Custom software development', 'Websites and web applications', 'AI visibility and search', 'AI integration and automation'],
        'worksFor' => ['@type' => 'Organization', 'name' => 'ShiftTech Global Solutions', 'url' => url('/')],
        'sameAs' => ['https://www.linkedin.com/in/prosper-tinarwo-a540b0b0/'],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
