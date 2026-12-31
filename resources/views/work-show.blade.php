{{--
    /work/{slug}: one case study, in the redesign. Sections as before: overview, the challenge,
    the solution, business value, the client's words, built with; then the next project (in the
    /work list's style) and the closing ask.
    Data: WorkController::show(). Styles: public/redesign/v2/work.css. Motion: work.js.
--}}
@extends('redesign.layout')

@php
    $p = $project;
    $quote = $p['testimonial'] ?? null;
    $results = array_filter($p['results'] ?? []);
    $tech = array_filter($p['technologies'] ?? []);
    $cover = $p['cover'] ? url('/redesign/v2/img/work/' . $p['cover'] . '.webp') : null;
@endphp

@section('title', $p['title'] . ' case study: ' . strtolower($p['service_label']) . ' | ShiftTech')
@section('description', $p['meta_description'] ?? $p['summary'])
@section('og_type', 'article')
@if ($cover)
    @section('og_image', $cover)
@endif
@section('body_class', 'pg--case')

@section('content')
<article class="cs" style="--c: {{ $p['color'] }}">

    <header class="cs__hero">
        <a class="cs__back ln" href="{{ url('/work') }}">← All work</a>
        <p class="cs__eb">Case study <span>·</span> {{ $p['service_label'] }}</p>
        <h1 class="cs__title">{{ $p['title'] }}</h1>
        <p class="cs__tag">{{ $p['tagline'] }}</p>

        <dl class="cs__facts">
            <div><dt>Client</dt><dd>{{ $p['client_name'] }}</dd></div>
            <div><dt>Industry</dt><dd>{{ $p['industry'] }}</dd></div>
            <div><dt>Service</dt><dd>{{ $p['service_label'] }}</dd></div>
            @if ($tech)
                <div><dt>Built with</dt><dd>{{ implode(' · ', $tech) }}</dd></div>
            @endif
        </dl>
    </header>

    @include('redesign.partials.cover', ['class' => 'cs__cover', 'sizes' => '(max-width: 900px) 94vw, 86vw', 'eager' => true])

    {{-- overview --}}
    <section class="cs__sec cs__sec--lead">
        <p class="cs__label">Overview</p>
        <div class="cs__body">
            @if (! empty($p['client_descriptor']))
                <p class="cs__lead">{{ $p['client_descriptor'] }}</p>
            @endif
            <p class="cs__text">{{ $p['summary'] }}</p>
        </div>
    </section>

    {{-- the challenge --}}
    <section class="cs__sec">
        <p class="cs__label"><b>01</b> The challenge</p>
        <div class="cs__body">
            <h2 class="cs__h">{{ $p['challenge_title'] ?? 'The challenge' }}</h2>
            @foreach ((array) ($p['challenge_body'] ?? [$p['challenge']]) as $para)
                <p class="cs__text">{{ $para }}</p>
            @endforeach
        </div>
    </section>

    {{-- the solution --}}
    <section class="cs__sec">
        <p class="cs__label"><b>02</b> The solution</p>
        <div class="cs__body">
            <h2 class="cs__h">{{ $p['solution_title'] ?? 'The solution' }}</h2>
            @if (! empty($p['solution_points']))
                <ol class="cs__points">
                    @foreach ($p['solution_points'] as $pt)
                        <li class="cs__point" style="--i: {{ $loop->index }}">
                            <span class="cs__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $pt['title'] }}</h3>
                            <p>{{ $pt['body'] }}</p>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="cs__text">{{ $p['approach'] }}</p>
            @endif
        </div>
    </section>

    {{-- screens from the project, when it has them: wide ones full width, phones three across (swipe on small screens) --}}
    @if (! empty($p['gallery']))
        <section class="cs__shots" aria-label="Screens from {{ $p['title'] }}">
            @foreach (collect($p['gallery'])->chunkWhile(fn ($g, $k, $c) => ($g['phone'] ?? false) === ($c->last()['phone'] ?? false)) as $row)
            @if ($row->first()['phone'] ?? false)<div class="cs__phones" tabindex="0" role="group" aria-label="Phone screens">@endif
            @foreach ($row as $g)
                @php $phone = $g['phone'] ?? false; $src = '/redesign/v2/img/work/' . $g['img']; $s = $phone ? 390 : 800; @endphp
                <figure class="cs__shot{{ $phone ? ' is-phone' : '' }}">
                    <img src="{{ $src }}-{{ $s }}.webp" srcset="{{ $src }}-{{ $s }}.webp {{ $s }}w, {{ $src }}.webp {{ $g['w'] }}w" sizes="{{ $phone ? '(max-width: 900px) 62vw, 340px' : '(max-width: 1200px) 92vw, 1100px' }}" width="{{ $g['w'] }}" height="{{ $g['h'] }}" alt="{{ $g['alt'] }}" loading="lazy" decoding="async">
                    <figcaption>{{ $g['caption'] }}</figcaption>
                </figure>
            @endforeach
            @if ($row->first()['phone'] ?? false)</div>@endif
            @endforeach
        </section>
    @endif

    {{-- business value --}}
    <section class="cs__sec">
        <p class="cs__label"><b>03</b> Business value</p>
        <div class="cs__body">
            <h2 class="cs__h">{{ $p['value_title'] ?? 'Business value' }}</h2>
            @if (! empty($p['value_intro']))
                <p class="cs__text">{{ $p['value_intro'] }}</p>
            @endif
            @if ($results)
                <ul class="cs__stats">
                    @foreach ($results as $r)
                        <li>{{ is_array($r) ? implode(' ', $r) : $r }}</li>
                    @endforeach
                </ul>
            @endif
            @if (! empty($p['value_points']))
                <ul class="cs__values">
                    @foreach ($p['value_points'] as $vp)
                        <li class="cs__value"><h3>{{ $vp['title'] }}</h3><p>{{ $vp['body'] }}</p></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if ($quote)
        <section class="cs__quote">
            <blockquote>
                <p>“{{ $quote['quote'] }}”</p>
                <footer><b>{{ $quote['author'] ?? '' }}</b>@if (! empty($quote['role'])) <span>{{ $quote['role'] }}</span>@endif</footer>
            </blockquote>
        </section>
    @endif

    @if ($tech)
        <section class="cs__sec cs__sec--tech">
            <p class="cs__label">Built with</p>
            <div class="cs__body">
                <ul class="cs__pills">
                    @foreach ($tech as $t)<li>{{ $t }}</li>@endforeach
                </ul>
            </div>
        </section>
    @endif
</article>

{{-- the next project, in the /work list's style --}}
<section class="cs-next" aria-label="Next project">
    <p class="cs-next__eb">Next project</p>
    @php $p = $next; @endphp
    <a class="wl__item" href="{{ url('/work/' . $p['slug']) }}" style="--c: {{ $p['color'] }}" data-cursor="View" data-track="work_next_{{ $p['slug'] }}">
        @include('redesign.partials.cover', ['class' => 'wl__img', 'sizes' => '(max-width: 900px) 92vw, 62vw'])
        <div class="wl__card">
            <p class="wl__kicker">{{ $p['service_label'] }} <span>/</span> {{ $p['industry'] }}</p>
            <h2 class="wl__title">{{ $p['title'] }}</h2>
            <p class="wl__line">{{ $p['tagline'] }}</p>
            <span class="wl__more">View project <svg viewBox="0 0 16 16" width="11" height="11" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
        </div>
    </a>
    <a class="cs-next__all ln" href="{{ url('/work') }}">See all {{ count(\App\Http\Controllers\WorkController::all()) }} projects</a>
</section>

@include('redesign.partials.work-cta')
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Work', 'item' => url('/work')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $project['title'], 'item' => url()->current()],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode(array_filter([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'Article',
    'headline' => $project['title'] . ': ' . $project['service_label'] . ' case study',
    'description' => $project['meta_description'] ?? $project['summary'],
    'image' => $cover ? (is_file(public_path('redesign/v2/img/og/' . pathinfo(parse_url($cover, PHP_URL_PATH) ?? '', PATHINFO_FILENAME) . '.jpg')) ? asset('redesign/v2/img/og/' . pathinfo(parse_url($cover, PHP_URL_PATH) ?? '', PATHINFO_FILENAME) . '.jpg') : $cover) : null,   // the 1200x630 JPG twin, when there is one
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => url()->current()],
    'about' => ($project['private_client'] ?? false) ? null : ['@type' => 'Organization', 'name' => $project['client_name']],
    'keywords' => $tech ? implode(', ', $tech) : null,
    'author' => ['@type' => 'Person', '@id' => url('/agency') . '#founder', 'name' => 'Prosper Tinarwo', 'url' => url('/agency') . '#founder'],
    'publisher' => ['@type' => 'Organization', 'name' => 'ShiftTech', 'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/images/logo/shifttech.png')]],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
