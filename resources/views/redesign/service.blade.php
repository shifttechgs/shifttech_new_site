{{--
    /services/{slug}: one service, in the redesign. It answers the visitor's questions in
    order, one short section each (after the structure of eezyinn.de's solution pages):
    hero -> the answers (question / compare / levers / checklist / flow / statement blocks)
    -> what we can do -> maybe you need something else -> proof -> how we work -> FAQs
    -> the closing question -> the other services.
    Data: config/service-pages.php (ServicesController::show). Styles: work.css (SERVICE PAGES).
    Motion: work.js (service block): line-mask headings, staggered rises, a progress line that
    fills through the flow, words that light up through the statement, hero parallax.
--}}
@extends('redesign.layout')

@php
    $s = $service;
    $heroBase = '/redesign/v2/img/' . $s['hero'];
    $heroSmall = collect(['-800', '-720'])->map(fn ($x) => $heroBase . $x . '.webp')->first(fn ($f) => is_file(public_path(ltrim($f, '/')))) ?? $heroBase . '.webp';
    $heroSize = @getimagesize(public_path(ltrim($heroBase . '.webp', '/')));
    $all = \App\Http\Controllers\WorkController::all();
    $proof = collect($s['proof'])->map(fn ($slug) => $all[$slug] ?? null)->filter()->values();
    $steps = [
        ['n' => '01', 't' => 'Listen',  'h' => 'Find the real bottleneck.',     'd' => 'We sit with you and the people doing the work, and map where time, money and enquiries slip away.'],
        ['n' => '02', 't' => 'Plan',    'h' => 'Fix what pays back first.',     'd' => 'We rank the fixes by what they give back, and agree the first one worth building.'],
        ['n' => '03', 't' => 'Build',   'h' => 'Make the complex feel simple.', 'd' => 'Working software in short rounds you can see and use, not one big reveal at the end.'],
        ['n' => '04', 't' => 'Improve', 'h' => 'Keep making it better.',        'd' => 'After launch we learn from real use, measure what changed, and keep tuning as you grow.'],
    ];
    $others = collect(config('service-pages'))->except($slug)->sortBy('n');   // in the services' own order
    // a heading whose lines rise out of a mask, one after another
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    // a paragraph whose words light up as you scroll through it
    $words = fn (string $t) => collect(preg_split('/\s+/', trim($t)))->map(fn ($w, $i) => '<span style="--i: ' . $i . '">' . e($w) . '</span>')->implode(' ');
@endphp

@section('title', $s['title'])
@section('description', $s['description'])
@section('og_image', url($heroBase . '.webp'))
@section('body_class', 'pg--service')

@section('content')
<article class="sp">

    {{-- ============ hero ============ --}}
    <header class="sp-hero">
        <div class="sp-hero__in">
            <p class="sp-hero__eb sp-up"><a class="ln" href="{{ url('/services') }}">Services</a><i>/</i>{{ $s['n'] }}<i>·</i>{{ $s['side'] }}</p>
            <p class="sp-hero__name sp-up">{{ $s['name'] }}</p>
            <h1 class="sp-hero__title sp-lines">{!! $lines($s['h1']) !!}</h1>
            <p class="sp-hero__lead sp-up">{{ $s['lead'] }}</p>
            @if (! empty($s['tags']))
                <ul class="sp-tags sp-up" aria-label="Where we make you visible">@foreach ($s['tags'] as $t)<li style="--i: {{ $loop->index }}">{{ $t }}</li>@endforeach</ul>
            @endif
            <div class="sp-hero__row sp-up">
                <a class="wc__btn" href="{{ url('/contact') }}" data-track="service_cta_{{ $slug }}">
                    <span>tell us the problem</span>
                    <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
                </a>
                <p class="sp-hero__price">{{ $s['price'] }}</p>
            </div>
        </div>
        <figure class="sp-hero__shot" @if ($heroSize) style="--ar: {{ round($heroSize[0] / $heroSize[1], 4) }}" @endif>
            <img src="{{ $heroSmall }}" srcset="{{ $heroSmall }} 800w, {{ $heroBase }}.webp 1600w" sizes="(max-width: 900px) 94vw, 56vw" alt="{{ $s['hero_alt'] }}" fetchpriority="high" decoding="async">
        </figure>
    </header>

    {{-- ============ the answers ============ --}}
    @foreach ($s['answers'] as $b)
        {{-- 'tone' => 'dark' sets a block on the home page's dark, as its "How we work" --}}
        @if (($b['tone'] ?? null) === 'dark')<section class="sp-dkw" data-dock="dark">@endif
        @switch($b['type'])

            @case('question')
                <section class="sp-q sp-blk">
                    <h2 class="sp-q__h sp-lines">{!! $lines([$b['h']]) !!}</h2>
                    <p class="sp-q__p sp-up">{{ $b['p'] }}</p>
                </section>
                @break

            @case('compare')
                <section class="sp-cmp sp-blk">
                    <h2 class="sp-h sp-lines">{!! $lines([$b['h']]) !!}</h2>
                    <div class="sp-cmp__grid">
                        @foreach (['a', 'b'] as $side)
                            <div class="sp-cmp__col sp-cmp__col--{{ $side }} sp-up" style="--i: {{ $loop->index }}">
                                <p class="sp-k">{{ $b[$side]['k'] }}</p>
                                <p class="sp-cmp__flow">{{ $b[$side]['flow'] }}</p>
                                <p class="sp-cmp__p">{{ $b[$side]['p'] }}</p>
                                <span class="sp-cmp__viz" aria-hidden="true">
                                    @if ($side === 'a')
                                        @for ($r = 0; $r < 5; $r++)<i style="--i: {{ $r }}"></i>@endfor
                                    @else
                                        <b></b><i style="--i: 0"></i><i style="--i: 1"></i>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </section>
                @break

            @case('levers')
                <section class="sp-lev sp-blk">
                    <p class="sp-k sp-up">{{ $b['k'] }}</p>
                    <h2 class="sp-h sp-lines">{!! $lines([$b['h']]) !!}</h2>
                    <div class="sp-lev__grid">
                        @foreach ($b['items'] as $it)
                            <div class="sp-lev__card sp-up" style="--i: {{ $loop->index }}">
                                <span class="sp-lev__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <p class="sp-lev__k">{{ $it['k'] }}</p>
                                <h3 class="sp-lev__t">{{ $it['t'] }}</h3>
                                <p class="sp-lev__p">{{ $it['p'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
                @break

            @case('checklist')
                <section class="sp-chk sp-blk">
                    <div class="sp-chk__head">
                        <p class="sp-k sp-up">{{ $b['k'] }}</p>
                        <h2 class="sp-h sp-lines">{!! $lines([$b['h']]) !!}</h2>
                    </div>
                    <ol class="sp-chk__list">
                        @foreach ($b['items'] as $it)
                            <li class="sp-chk__item sp-up" style="--i: {{ $loop->index }}">
                                <span class="sp-chk__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <h3 class="sp-chk__t">{{ $it['t'] }}</h3>
                                <p class="sp-chk__q">{{ $it['q'] }}</p>
                            </li>
                        @endforeach
                    </ol>
                    @if (! empty($b['cta']))
                        <p class="sp-lk__cta sp-chk__cta sp-up"><span>{{ $b['cta']['p'] }}</span> <a class="pc-start" href="{{ url($b['cta']['href']) }}" data-track="{{ $b['cta']['track'] ?? 'service_check' }}">{{ $b['cta']['l'] }} <span aria-hidden="true">→</span></a></p>
                    @endif
                </section>
                @break

            @case('flow')
                <section class="sp-flow sp-blk" style="--n: {{ count($b['steps']) }}">
                    <div class="sp-flow__head">
                        <p class="sp-k sp-up">{{ $b['k'] }}</p>
                        <h2 class="sp-h sp-lines">{!! $lines([$b['h']]) !!}</h2>
                        @if (! empty($b['p']))<p class="sp-flow__p sp-up">{{ $b['p'] }}</p>@endif
                    </div>
                    @if (! empty($b['panel']))<div class="sp-lk__panel sp-flow__panel">@endif
                    <ol class="sp-flow__steps">
                        @foreach ($b['steps'] as $st)
                            <li style="--i: {{ $loop->index }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $st }}</li>
                        @endforeach
                    </ol>
                    @if (! empty($b['panel']))</div>@endif
                </section>
                @break

            @case('statement')
                <section class="sp-st" data-dock="dark">
                    <h2 class="sp-st__h">{{ $b['h'] }}</h2>
                    <p class="sp-st__p" style="--n: {{ count(preg_split('/\s+/', trim($b['p']))) }}">{!! $words($b['p']) !!}</p>
                </section>
                @break


            @case('deck')
                {{-- stacked panels that reveal as you scroll (after getfluent.co.za's "What we do"):
                     a centred heading, then one panel per step. A soft, out-of-focus backdrop in the
                     brand's tones fills the panel; a white card holds the words on one half, two small
                     cards float on the other, the sides swapping each step. The panels pin a little
                     below the dock and each slides up over the last; the covered one eases back
                     (work.js sets --depth). Phones: the card above a short backdrop band.
                     Reduced motion: a plain list. Styles: work.css, THE STACK. --}}
                @php $n = count($b['items']); @endphp
                <section class="sp-stack" style="--n: {{ $n }}" aria-labelledby="stack-h">
                    <div class="sp-stack__in">
                        <header class="sp-stack__head">
                            <p class="sp-k sp-up">{{ $b['k'] }}</p>
                            <h2 class="sp-h sp-lines" id="stack-h">{!! $lines((array) $b['h']) !!}</h2>
                            @if (! empty($b['note']))
                                <p class="sp-stack__note sp-up">
                                    @if (! empty($b['note_href']))<a href="{{ url($b['note_href']) }}">{{ $b['note'] }}&nbsp;<span aria-hidden="true">↗</span></a>@else{{ $b['note'] }}@endif
                                </p>
                            @endif
                        </header>
                        <ol class="sp-stack__list">
                            @foreach ($b['items'] as $it)
                                <li class="sp-sc sp-sc--v{{ $loop->index % 4 }}{{ $loop->even ? ' sp-sc--flip' : '' }}" style="--i: {{ $loop->index }}">
                                    <article class="sp-sc__panel">
                                        <div class="sp-sc__bg" aria-hidden="true"><i></i><i></i><i></i></div>
                                        <div class="sp-sc__card">
                                            <p class="sp-sc__tag"><span>{{ $loop->iteration }}</span>{{ $it['k'] }}</p>
                                            <h3 class="sp-sc__t">{{ $it['t'] }}</h3>
                                            <p class="sp-sc__p">{{ $it['p'] }}</p>
                                            @if (! empty($it['foot']))
                                                <p class="sp-sc__foot"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><circle cx="8" cy="8" r="7.25" fill="none" stroke="currentColor" stroke-width="1"/><path d="M5 8.2l2 2 4-4.4" fill="none" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ $it['foot'] }}</p>
                                            @endif
                                        </div>
                                        @if (! empty($it['cards']))
                                            <div class="sp-sc__float" aria-hidden="true">
                                                @foreach ($it['cards'] as $c)
                                                    <div class="sp-sc__mini">
                                                        <p class="sp-sc__mini-t">{{ $c['t'] }}@if (! empty($c['tag']))<em>{{ $c['tag'] }}</em>@endif</p>
                                                        <p class="sp-sc__mini-s">{{ $c['s'] }}</p>
                                                        @if (! empty($c['bar']))
                                                            <span class="sp-sc__bar">@for ($k = 1; $k <= $c['of']; $k++)<b class="{{ $k <= $c['bar'] ? 'is-on' : '' }}"></b>@endfor</span>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif
                                    </article>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>
                @break

            @case('leak')
                {{-- ShiftTech's own: the line from being found to being paid. Bars start level and
                     settle to their real height as a lime marker passes along the line with the
                     scroll; the biggest drop lights up as the lever (work.js sets --p and is-lit). --}}
                @php
                    $n = count($b['steps']);
                    $lever = collect($b['steps'])->search(fn ($st) => ! empty($st['lever']));
                    $stop = $lever === false ? 1 : round(($lever + 0.5) / $n, 4);   // where the marker comes to rest
                @endphp
                <section class="sp-lk sp-blk" style="--n: {{ $n }}; --stop: {{ $stop }}">
                    <div class="sp-flow__head">
                        <p class="sp-k sp-up">{{ $b['k'] }}</p>
                        <h2 class="sp-h sp-lines">{!! $lines((array) $b['h']) !!}</h2>
                        @if (! empty($b['p']))<p class="sp-flow__p sp-up">{{ $b['p'] }}</p>@endif
                    </div>
                    <div class="sp-lk__panel">
                    <ol class="sp-lk__cols" aria-label="From being found to being paid">
                        @foreach ($b['steps'] as $st)
                            <li class="{{ ! empty($st['lever']) ? 'is-lever' : '' }}" style="--i: {{ $loop->index }}; --v: {{ $st['v'] }}">
                                <span class="sp-lk__well" aria-hidden="true">
                                    <span class="sp-lk__bar"></span>
                                    @if (! empty($st['lever']))<span class="sp-lk__tag">Biggest lever</span>@endif
                                </span>
                                <span class="sp-lk__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <b class="sp-lk__t">{{ $st['t'] }}</b>
                                <span class="sp-lk__d">{{ $st['d'] }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if (! empty($b['note']))<p class="sp-lk__note">{{ $b['note'] }}</p>@endif
                    </div>
                    @if (! empty($b['cta']))
                        <p class="sp-lk__cta sp-up"><span>{{ $b['cta']['p'] }}</span> <a class="pc-start" href="{{ url($b['cta']['href']) }}" data-track="strategy_check">{{ $b['cta']['l'] }} <span aria-hidden="true">→</span></a></p>
                    @endif
                </section>
                @break

            @case('click')
                {{-- the workshops split around the click: find which side it is, go deep on that side,
                     then plan. A lime cursor marks the click; the rail draws out from it and the cards
                     rise outward from it, nearest first. On phones it becomes a divider between the
                     before and after workshops. --}}
                @php $dist = ['before' => 0, 'after' => 0, 'start' => 1, 'end' => 1]; @endphp
                <section class="sp-ckw" data-dock="dark"><div class="sp-ck sp-blk">
                    <div class="sp-stg__head">
                        <div>
                            <p class="sp-k sp-up">{{ $b['k'] }}</p>
                            <h2 class="sp-h sp-lines">{!! $lines((array) $b['h']) !!}</h2>
                        </div>
                        @if (! empty($b['p']))<p class="sp-stg__p sp-up">{{ $b['p'] }}</p>@endif
                    </div>
                    <div class="sp-ck__grid">
                        @foreach ($b['items'] as $it)
                            @if ($it['side'] === 'after')
                                <div class="sp-ck__click" aria-hidden="true">
                                    <span class="sp-ck__cur"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M5 3l14 7.5-6.2 1.6L10 18z" fill="currentColor"/></svg></span>
                                    <span class="sp-ck__cl">The click</span>
                                </div>
                            @endif
                            <div class="sp-ck__col sp-ck__col--{{ $it['side'] }}" style="--i: {{ $dist[$it['side']] ?? 0 }}">
                                <p class="sp-ck__label"><span aria-hidden="true"></span>{{ $it['label'] }}</p>
                                <article class="sp-wc">
                                    <span class="sp-wc__n">{{ $it['n'] }}</span>
                                    <h3 class="sp-wc__t">{{ $it['t'] }}</h3>
                                    <p class="sp-wc__q">{{ $it['q'] }}</p>
                                    <dl class="sp-wc__meta">
                                        <div><dt>Duration</dt><dd>{{ $it['duration'] }}</dd></div>
                                        <div><dt>Format</dt><dd>{{ $it['format'] }}</dd></div>
                                        <div class="sp-wc__who"><dt>Who joins</dt><dd>{{ $it['who'] }}</dd></div>
                                    </dl>
                                    <p class="sp-wc__d">{{ $it['d'] }}</p>
                                    <div class="sp-wc__res"><b>You leave with</b><p>{{ $it['result'] }}</p></div>
                                    <a class="bl-go sp-wc__go" href="{{ url('/contact') }}?topic=Strategy" data-track="workshop_{{ str($it['t'])->slug('_') }}">Request this workshop <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span></a>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div></section>
                @break

            @case('stages')
                {{-- the workshops as a staircase (after eezyinn.de's "Three stages"): one column per
                     stage, each stepping up from the last, a stage with two workshops spanning two
                     columns. The steps rise into place as the section scrolls in (work.js, --e). --}}
                @php $stages = collect($b['items'])->groupBy('stage'); @endphp
                <section class="sp-stg sp-blk">
                    <div class="sp-stg__head">
                        <div>
                            <p class="sp-k sp-up">{{ $b['k'] }}</p>
                            <h2 class="sp-h sp-lines">{!! $lines((array) $b['h']) !!}</h2>
                        </div>
                        @if (! empty($b['p']))<p class="sp-stg__p sp-up">{{ $b['p'] }}</p>@endif
                    </div>
                    <ol class="sp-stg__steps" style="--cols: {{ $stages->sum(fn ($g) => count($g)) }}">
                        @foreach ($stages as $label => $group)
                            <li class="sp-stg__step" style="--s: {{ $loop->index }}; --span: {{ count($group) }}">
                                <p class="sp-stg__label sp-up"><span aria-hidden="true"></span>{{ $label }}</p>
                                <div class="sp-stg__cards">
                                    @foreach ($group as $it)
                                        <article class="sp-wc sp-up" style="--i: {{ $loop->index }}">
                                            <span class="sp-wc__n">{{ $it['n'] }}</span>
                                            <h3 class="sp-wc__t">{{ $it['t'] }}</h3>
                                            <p class="sp-wc__q">{{ $it['q'] }}</p>
                                            <dl class="sp-wc__meta">
                                                <div><dt>Duration</dt><dd>{{ $it['duration'] }}</dd></div>
                                                <div><dt>Format</dt><dd>{{ $it['format'] }}</dd></div>
                                                <div class="sp-wc__who"><dt>Who joins</dt><dd>{{ $it['who'] }}</dd></div>
                                            </dl>
                                            <p class="sp-wc__d">{{ $it['d'] }}</p>
                                            <div class="sp-wc__res"><b>You leave with</b><p>{{ $it['result'] }}</p></div>
                                            <a class="bl-go sp-wc__go" href="{{ url('/contact') }}?topic=Strategy" data-track="workshop_{{ str($it['t'])->slug('_') }}">Request this workshop <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span></a>
                                        </article>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
                @break

        @endswitch
        @if (($b['tone'] ?? null) === 'dark')</section>@endif
    @endforeach

    {{-- ============ what we can do ============ --}}
    <section class="sp-can sp-blk">
        <div class="sp-can__head">
            <p class="sp-k sp-up">{{ $s['can_k'] }}</p>
            <h2 class="sp-h sp-lines">{!! $lines(['What we can actually do.']) !!}</h2>
            <p class="sp-can__note sp-up">{{ $s['can_note'] }}</p>
        </div>
        <ul class="sp-can__list">
            @foreach ($s['can'] as $c)<li style="--i: {{ $loop->index }}">{{ $c }}</li>@endforeach
        </ul>
    </section>

    {{-- ============ maybe you need something else ============ --}}
    <section class="sp-alt sp-blk">
        <p class="sp-k sp-up">Maybe you need something else</p>
        <div class="sp-alt__grid" style="--cols: {{ count($s['alts']) }}">
            @foreach ($s['alts'] as $a)
                <a class="sp-alt__card sp-up" style="--i: {{ $loop->index }}" href="{{ url($a['href']) }}" data-track="service_{{ $slug }}_alt_{{ $loop->index }}">
                    <h3>{{ $a['h'] }}</h3>
                    <p>{{ $a['p'] }}</p>
                    <span class="sp-alt__go">{{ $a['cta'] }} <svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg></span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============ proof ============ --}}
    @if ($proof->isNotEmpty())
        <section class="sp-proof sp-blk" aria-labelledby="sp-proof">
            <div class="sp-proof__head">
                <p class="sp-k sp-up">Selected work</p>
                <h2 class="sp-h sp-lines" id="sp-proof">{!! $lines(['Built for real businesses.']) !!}</h2>
                <a class="ln sp-up" href="{{ url('/work') }}">All work</a>
            </div>
            <ul class="sp-proof__grid">
                @foreach ($proof as $p)
                    <li class="wg__item" style="--c: {{ $p['color'] }}">
                        <a class="wg__link" href="{{ url('/work/' . $p['slug']) }}" data-cursor="View" data-track="service_{{ $slug }}_work_{{ $p['slug'] }}">
                            @include('redesign.partials.cover', ['class' => 'wg__img', 'sizes' => '(max-width: 900px) 92vw, 31vw'])
                            <div class="wg__cap">
                                <p class="wg__kicker">{{ $p['service_label'] }} <i>/</i> {{ $p['industry'] }}</p>
                                <h3 class="wg__title">{{ $p['title'] }}</h3>
                                <p class="wg__line">{{ $p['tagline'] }}</p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- ============ how we work ============ --}}
    <section class="sp-how sp-blk">
        <p class="sp-k sp-up">How we work</p>
        <h2 class="sp-h sp-lines">{!! $lines(['From bottleneck to result.']) !!}</h2>
        <ol class="sp-how__list">
            @foreach ($steps as $st)
                <li class="sp-how__step sp-up" style="--i: {{ $loop->index }}">
                    <span class="sp-how__n">{{ $st['n'] }}</span>
                    <h3>{{ $st['t'] }}</h3>
                    <p class="sp-how__h">{{ $st['h'] }}</p>
                    <p class="sp-how__d">{{ $st['d'] }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    {{-- ============ FAQs ============ --}}
    <section class="sp-faq sp-blk">
        <div class="sp-faq__head">
            <p class="sp-k sp-up">Questions</p>
            <h2 class="sp-h sp-lines">{!! $lines(['Before you get in touch.']) !!}</h2>
        </div>
        <div class="sp-faq__list">
            @foreach ($s['faqs'] as $f)
                <details class="sp-faq__item sp-up" style="--i: {{ $loop->index }}" @if ($loop->first) open @endif>
                    <summary><span>{{ $f['q'] }}</span><i aria-hidden="true"></i></summary>
                    <div class="sp-faq__a"><p>{{ $f['a'] }}</p></div>
                </details>
            @endforeach
        </div>
    </section>

    {{-- ============ the closing question ============ --}}
    <section class="sp-ask">
        <div class="sp-ask__in">
            <p class="sp-k sp-up">The first step</p>
            <h2 class="sp-ask__h sp-lines">{!! $lines([$s['ask']]) !!}</h2>
            <p class="sp-ask__p sp-up">Thirty minutes, free. Tell us where it’s stuck, and we’ll tell you honestly what would fix it, and what it would take.</p>
            <div class="sp-ask__row sp-up">
                <a class="sp-ask__btn" href="{{ url('/contact') }}" data-track="service_ask_{{ $slug }}">
                    <span>tell us the problem</span>
                    <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
                </a>
                <a class="ln sp-ask__ln" href="mailto:sales@shifttechgs.com" data-track="service_email_{{ $slug }}">sales@shifttechgs.com</a>
            </div>
        </div>
    </section>

    {{-- ============ the other services ============ --}}
    <nav class="sp-next" aria-label="Other services">
        <p class="sp-k">Other services</p>
        @foreach ($others as $oslug => $o)
            <a class="sp-next__row" href="{{ url('/services/' . $oslug) }}" data-track="service_next_{{ $oslug }}">
                <span class="sp-next__n">{{ $o['n'] }}</span>
                <span class="sp-next__name">{{ $o['name'] }}</span>
                <span class="sp-next__side">{{ $o['side'] }}</span>
                <svg viewBox="0 0 16 16" width="18" height="18" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>
            </a>
        @endforeach
    </nav>
</article>
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'Service',
    '@id' => url()->current() . '#service',
    'name' => $s['name'],
    'serviceType' => $s['name'],
    'description' => $s['description'],
    'url' => url()->current(),
    'image' => asset('redesign/v2/img/' . $s['hero'] . '.webp'),
    'provider' => ['@id' => rtrim(url('/'), '/') . '/#org'],   // the business in partials/org-schema
    'areaServed' => [['@type' => 'Country', 'name' => 'South Africa'], ['@type' => 'Country', 'name' => 'Zimbabwe']],
    // a price only where the page states one (websites: from R 12 000)
    ...(preg_match('/Rs?([d ]+)/u', $s['price'] ?? '', $pm) ? ['offers' => ['@type' => 'Offer', 'priceSpecification' => ['@type' => 'PriceSpecification', 'minPrice' => (int) str_replace(' ', '', $pm[1]), 'priceCurrency' => 'ZAR']]] : []),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'FAQPage',
    'mainEntity' => collect($s['faqs'])->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => url('/services')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $s['name'], 'item' => url()->current()],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
