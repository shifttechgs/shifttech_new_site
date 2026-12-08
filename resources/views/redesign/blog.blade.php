{{--
    /blog: Insights in the redesign. A header in the services-overview style, the newest post as a
    large feature row, the rest as a three-column grid with topic filters, then the closing ask.
    Posts come from the database (App\Models\Post). Styles: work.css (INNER PAGES: BLOG).
    Motion: work.js (service block: .sp-lines / .sp-up, plus the blog filter).
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $featured = $posts->onFirstPage() ? $posts->first() : null;
    $rest = $featured ? $posts->getCollection()->slice(1)->values() : $posts->getCollection();
    $topics = $posts->getCollection()->pluck('category')->unique()->values();
@endphp

@section('title', 'Insights on websites, software and AI search | ShiftTech')
@section('description', "Practical answers from projects we've shipped: what software costs, custom vs off-the-shelf, fixed-price quotes, and where AI actually helps a business.")
@section('body_class', 'pg--blog')

@section('content')
<article class="sp sp--blog">

    <header class="sp-ix__head">
        <p class="sp-k sp-up">Insights <span class="sp-ix__count">{{ str_pad($posts->total(), 2, '0', STR_PAD_LEFT) }}</span></p>
        <h1 class="sp-ix__title sp-lines">{!! $lines(['Knowledge that', 'helps you decide.']) !!}</h1>
        <p class="sp-ix__lead sp-up">Notes from actually shipping software: the decisions behind real projects, where AI earns its place, and what to ask before you build anything.</p>
        @if ($topics->count() > 1)
            <div class="bl-filter sp-up" role="group" aria-label="Filter by topic">
                <button type="button" class="bl-filter__b" data-topic="all" aria-pressed="true">All <span>{{ $posts->count() }}</span></button>
                @foreach ($topics as $t)
                    <button type="button" class="bl-filter__b" data-topic="{{ \Illuminate\Support\Str::slug($t) }}" aria-pressed="false">{{ $t }} <span>{{ $posts->getCollection()->where('category', $t)->count() }}</span></button>
                @endforeach
            </div>
        @endif
    </header>

    @if ($posts->isEmpty())
        <section class="sp-blk bl-empty">
            <h2 class="sp-h sp-lines">{!! $lines(['Coming soon.']) !!}</h2>
            <p class="sp-up">We're writing up how we build: real project breakdowns and lessons from shipping. Nothing here yet, but it's on the way.</p>
        </section>
    @else
        @if ($featured)
            <section class="sp-blk bl-feat" data-topic="{{ \Illuminate\Support\Str::slug($featured->category) }}">
                <a class="bl-feat__link" href="{{ route('blog.show', $featured) }}" data-cursor="Read" data-track="blog_featured">
                    <div class="sp-up">@include('redesign.partials.post-art', ['post' => $featured, 'class' => 'bl-feat__img'])</div>
                    <div class="bl-feat__txt">
                        <p class="bl-meta sp-up"><span class="bl-meta__t">{{ $featured->category }}</span><i>·</i>{{ $featured->published_at->format('j M Y') }}<i>·</i>{{ $featured->reading_time }} min read</p>
                        <h2 class="bl-feat__title sp-up">{{ $featured->title }}</h2>
                        @if ($featured->excerpt)<p class="bl-feat__ex sp-up">{{ $featured->excerpt }}</p>@endif
                        <span class="bl-go sp-up">Read the article <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span></span>
                    </div>
                </a>
            </section>
        @endif

        <section class="sp-blk bl-list" aria-label="All articles">
            <ul class="bl-grid">
                @foreach ($rest as $post)
                    <li class="bl-card sp-up" style="--i: {{ $loop->index % 3 }}" data-topic="{{ \Illuminate\Support\Str::slug($post->category) }}">
                        <a href="{{ route('blog.show', $post) }}" data-cursor="Read" data-track="blog_card">
                            @include('redesign.partials.post-art', ['post' => $post, 'class' => 'bl-card__img'])
                            <p class="bl-meta"><span class="bl-meta__t">{{ $post->category }}</span><i>·</i>{{ $post->reading_time }} min read</p>
                            <h2 class="bl-card__title">{{ $post->title }}</h2>
                            @if ($post->excerpt)<p class="bl-card__ex">{{ \Illuminate\Support\Str::limit($post->excerpt, 150) }}</p>@endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($posts->hasPages())
                <nav class="bl-pages" aria-label="More articles">
                    @if (! $posts->onFirstPage())<a class="ln" href="{{ $posts->previousPageUrl() }}">← Newer articles</a>@else<span></span>@endif
                    <span class="bl-pages__n">Page {{ $posts->currentPage() }} of {{ $posts->lastPage() }}</span>
                    @if ($posts->hasMorePages())<a class="ln" href="{{ $posts->nextPageUrl() }}">Older articles →</a>@else<span></span>@endif
                </nav>
            @endif
        </section>
    @endif

    @include('redesign.partials.ask', ['ask' => 'Have a problem worth writing about?', 'track' => 'blog'])

</article>
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'Blog',
    '@id' => url('/blog') . '#blog',
    'url' => url('/blog'),
    'name' => 'ShiftTech Insights',
    'description' => 'Field notes on custom software, AI, websites and getting found, from a founder-led studio in Cape Town.',
    'publisher' => ['@type' => 'Organization', 'name' => 'ShiftTech', 'url' => url('/')],
    'blogPost' => $posts->getCollection()->map(fn ($p) => [
        '@type' => 'BlogPosting',
        'headline' => $p->title,
        'url' => route('blog.show', $p),
        'datePublished' => $p->published_at->toAtomString(),
    ])->values()->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Insights', 'item' => url('/blog')],
    ],
], JSON_UNESCAPED_SLASHES) !!}
</script>
@endpush
