{{--
    /work: every project, latest first. Two views: a two-column staggered grid (the default) and
    an index (one row per project, its cover following the cursor), with filters (all, websites,
    software) above both.
    Data: WorkController::all() (config/case-studies.php + WorkController::SHOWCASE).
    Styles: public/redesign/v2/work.css. Motion: public/redesign/v2/work.js.
--}}
@extends('redesign.layout')

@section('title', 'Our work: websites and custom software case studies | ShiftTech')
@section('description', 'Real projects for real businesses: websites that get found on Google and in AI answers, and the systems behind them that run the work. Latest first.')
@section('body_class', 'pg--work')

@section('content')
<header class="wh">
    <div class="wh__in">
        <p class="wh__eb">Our work</p>
        <h1 class="wh__title"><span>Websites that win the customer,</span> <span>and the software that runs the work behind them.</span></h1>
        <p class="wh__sub">{{ count($projects) }} projects, latest first. Every one of them live and in use.</p>
    </div>
</header>

@php
    // what each project is, for the filters: a website, software (a system that runs the work), or both
    $kinds = fn ($p) => array_values(array_filter([
        preg_match('/website|shop/i', $p['service_label']) ? 'web' : null,
        $p['service_label'] !== 'Website' ? 'soft' : null,
    ]));
    $count = ['all' => count($projects), 'web' => 0, 'soft' => 0];
    foreach ($projects as $p) foreach ($kinds($p) as $k) $count[$k]++;
@endphp

{{-- filters and the view switch (need JS: without it the grid simply shows every project) --}}
<div class="wt" role="toolbar" aria-label="Filter and view projects">
    <div class="wt__in">
        <div class="wt__filters" role="group" aria-label="Show">
            <button class="wt__f is-on" type="button" data-filter="all" aria-pressed="true">All <sup>{{ $count['all'] }}</sup></button>
            <button class="wt__f" type="button" data-filter="web" aria-pressed="false">Websites <sup>{{ $count['web'] }}</sup></button>
            <button class="wt__f" type="button" data-filter="soft" aria-pressed="false">Software <sup>{{ $count['soft'] }}</sup></button>
        </div>
        <div class="wt__views" role="group" aria-label="View">
            <button class="wt__v is-on" type="button" data-view="grid" aria-pressed="true">Grid</button>
            <button class="wt__v" type="button" data-view="index" aria-pressed="false">Index</button>
        </div>
    </div>
</div>

<section class="wk" data-view="grid" aria-label="Projects">
    {{-- GRID: two columns, the right one set lower; covers unmask as they arrive, the columns
         drift at slightly different speeds --}}
    <ul class="wg">
        @foreach ($projects as $p)
            <li class="wg__item{{ $loop->even ? ' is-right' : '' }}" data-kinds="{{ implode(' ', $kinds($p)) }}" style="--c: {{ $p['color'] }}">
                <a class="wg__link" href="{{ url('/work/' . $p['slug']) }}" data-cursor="View" data-track="work_{{ $p['slug'] }}">
                    @include('redesign.partials.cover', ['class' => 'wg__img', 'sizes' => '(max-width: 900px) 92vw, 44vw', 'eager' => $loop->index < 2])
                    <div class="wg__cap">
                        <p class="wg__kicker"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span> {{ $p['service_label'] }} <i>/</i> {{ $p['industry'] }}</p>
                        <h2 class="wg__title">{{ $p['title'] }}</h2>
                        <p class="wg__line">{{ $p['tagline'] }}</p>
                        <span class="wg__more">View project <svg viewBox="0 0 16 16" width="11" height="11" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>
                    </div>
                </a>
            </li>
        @endforeach
    </ul>

    {{-- INDEX: every project in one screen; hovering a row shows its cover at the cursor
         (a small thumbnail on each row on touch screens) --}}
    <ol class="wx">
        @foreach ($projects as $p)
            @php
                $base = $p['cover'] ? '/redesign/v2/img/work/' . $p['cover'] : null;
                $thumb = $base ? $base . (($p['small'] ?? false) ? (($p['mode'] ?? '') === 'scene' ? '-800' : '-720') : '') . '.webp' : null;
            @endphp
            <li class="wx__item" data-kinds="{{ implode(' ', $kinds($p)) }}">
                <a class="wx__row" href="{{ url('/work/' . $p['slug']) }}" data-img="{{ $thumb }}" data-c="{{ $p['color'] }}" data-track="work_index_{{ $p['slug'] }}">
                    <span class="wx__n">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    @if ($thumb)<img class="wx__thumb" src="{{ $thumb }}" alt="{{ $p['title'] }}: the project ShiftTech built" loading="lazy" decoding="async">@endif
                    <span class="wx__name">{{ $p['title'] }}</span>
                    <span class="wx__svc">{{ $p['service_label'] }}</span>
                    <span class="wx__ind">{{ $p['industry'] }}</span>
                    <svg class="wx__go" viewBox="0 0 16 16" width="14" height="14" aria-hidden="true"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.6"/></svg>
                </a>
            </li>
        @endforeach
    </ol>
    <div class="wx__pv" aria-hidden="true"><img alt="Preview of the selected project"></div>


    <p class="wk__none" hidden>No projects in this view yet.</p>
</section>

@include('redesign.partials.work-cta')
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'CollectionPage',
    'name' => 'Our work',
    'url' => url('/work'),
    'hasPart' => collect($projects)->values()->map(fn ($p) => [
        '@type' => 'CreativeWork',
        'name' => $p['title'],
        'url' => url('/work/' . $p['slug']),
        'description' => $p['meta_description'] ?? $p['summary'],
    ])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
