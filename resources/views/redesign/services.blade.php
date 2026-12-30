{{--
    /services: the overview. A header in the /work style, the before / after the click idea in
    one band, then the three services as large rows (a showcase on one side, the name, what it
    does, what's in it and the way in on the other), sides alternating, then the closing ask.
    Data: config/service-pages.php. Styles: work.css (SERVICES OVERVIEW, plus the service page
    pieces it shares). Motion: work.js (service block).
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $img = function (string $base) {
        $b = '/redesign/v2/img/' . $base;
        $small = collect(['-800', '-720'])->map(fn ($x) => $b . $x . '.webp')->first(fn ($f) => is_file(public_path(ltrim($f, '/')))) ?? $b . '.webp';
        $size = @getimagesize(public_path(ltrim($b . '.webp', '/')));
        return ['src' => $small, 'big' => $b . '.webp', 'ar' => $size ? round($size[0] / $size[1], 4) : null];
    };
    // the order on the page follows each service's number in config/service-pages.php: the
    // workshop first (before anything else), then before the click, then after it
    $order = collect($services)->sortBy('n')->keys()->all();
    $list = collect($order)->mapWithKeys(fn ($k) => [$k => $services[$k]])->filter();
@endphp

@section('title', 'Services: AI visibility, websites and custom software | ShiftTech')
@section('description', 'Four services from a founder-led studio in Cape Town: strategy workshops, AI visibility and SEO, websites that turn a visit into an enquiry, and custom software.')
@section('body_class', 'pg--services')

@section('content')
<article class="sp sp--index">

    {{-- ============ header ============ --}}
    <header class="sp-ix__head">
        <p class="sp-k sp-up">Services <span class="sp-ix__count">{{ str_pad(count($list), 2, '0', STR_PAD_LEFT) }}</span></p>
        <h1 class="sp-ix__title sp-lines">{!! $lines(['Found before the click.', 'Chosen, and run, after it.']) !!}</h1>
        <p class="sp-ix__lead sp-up">It starts with a strategy workshop that finds where you lose customers. Then we get your business found on Google and in AI answers, build the website that turns a visit into an enquiry, and the software that runs the work behind it.</p>
        <ol class="sp-ix__jump sp-up" aria-label="Jump to a service">
            @foreach ($list as $slug => $s)
                <li><a href="#{{ $slug }}"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $s['name'] }}</a></li>
            @endforeach
        </ol>
    </header>

    {{-- ============ before / after the click ============ --}}
    <section class="sp-ix__click sp-blk" aria-label="Before and after the click">
        <div class="sp-ix__side sp-up" style="--i: 0">
            <p class="sp-k">Before the click</p>
            <h2>Be found.</h2>
            <p>Customers search on Google and ask AI assistants. If you don’t show up there, the work goes to whoever does.</p>
            <a class="ln" href="#ai-visibility">AI visibility</a>
        </div>
        <span class="sp-ix__cursor sp-up" style="--i: 1" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="30" height="30"><path d="M5 3l14 7-6 2-2 6z" fill="currentColor"/></svg>
        </span>
        <div class="sp-ix__side sp-ix__side--after sp-up" style="--i: 2">
            <p class="sp-k">After the click</p>
            <h2>Win the work, then run it.</h2>
            <p>A site that turns the visit into an enquiry, a CRM that follows it up, and software that does the rest.</p>
            <span class="sp-ix__links"><a class="ln" href="#web-design">Websites</a> <a class="ln" href="#custom-software-development">Custom software</a></span>
        </div>
    </section>

    {{-- ============ the services, in their own order ============ --}}
    <div class="sp-ix__list">
        @foreach ($list as $slug => $s)
            @php $im = $img($s['hero']); @endphp
            <section class="sp-ix__row sp-blk" id="{{ $slug }}" aria-labelledby="sx-{{ $slug }}">
                <a class="sp-ix__shot sp-up" href="{{ url('/services/' . $slug) }}" data-cursor="Explore" tabindex="-1" aria-hidden="true" @if ($im['ar']) style="--ar: {{ $im['ar'] }}" @endif>
                    <img src="{{ $im['src'] }}" srcset="{{ $im['src'] }} 800w, {{ $im['big'] }} 1600w" sizes="(max-width: 900px) 92vw, 52vw" alt="{{ $s['name'] }} by ShiftTech" loading="lazy" decoding="async">
                </a>
                <div class="sp-ix__body">
                    <p class="sp-ix__eb sp-up"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>{{ $s['side'] }}</p>
                    <h2 class="sp-ix__name sp-lines" id="sx-{{ $slug }}">{!! $lines([$s['name']]) !!}</h2>
                    <p class="sp-ix__h sp-up">{{ implode(' ', $s['h1']) }}</p>
                    <p class="sp-ix__p sp-up">{{ $s['description'] }}</p>
                    <ul class="sp-can__list sp-ix__can">
                        @foreach (array_slice($s['tags'] ?? $s['can'], 0, 6) as $c)<li style="--i: {{ $loop->index }}">{{ $c }}</li>@endforeach
                    </ul>
                    <div class="sp-ix__row-ft sp-up">
                        <a class="wc__btn" href="{{ url('/services/' . $slug) }}" data-track="services_open_{{ $slug }}">
                            <span>explore {{ strtolower($s['name']) }}</span>
                            <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
                        </a>
                        <span class="sp-ix__price">{{ $s['price'] }}</span>
                    </div>
                </div>
            </section>
        @endforeach
    </div>

    {{-- ============ the closing question ============ --}}
    <section class="sp-ask">
        <div class="sp-ask__in">
            <p class="sp-k sp-up">Not sure where to start?</p>
            <h2 class="sp-ask__h sp-lines">{!! $lines(['Where are you losing customers?']) !!}</h2>
            <p class="sp-ask__p sp-up">Before the click, after it, or somewhere in the work behind it. Thirty minutes, free: we’ll tell you honestly where the biggest gain is, and what it would take.</p>
            <div class="sp-ask__row sp-up">
                <a class="sp-ask__btn" href="{{ url('/contact') }}" data-track="services_ask">
                    <span>tell us the problem</span>
                    <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
                </a>
                <a class="ln sp-ask__ln" href="{{ url('/work') }}" data-track="services_work">See the work</a>
            </div>
        </div>
    </section>
</article>
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'ItemList',
    'name' => 'ShiftTech services',
    'itemListElement' => $list->values()->map(fn ($s, $i) => [
        '@type' => 'ListItem', 'position' => $i + 1,
        'item' => ['@type' => 'Service', 'name' => $s['name'], 'description' => $s['description'], 'url' => url('/services/' . $list->keys()[$i]),
                   'provider' => ['@type' => 'ProfessionalService', 'name' => 'ShiftTech', 'url' => url('/')]],
    ])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
