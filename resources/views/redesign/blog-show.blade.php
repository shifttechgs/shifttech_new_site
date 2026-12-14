{{--
    /blog/{post}: one article in the redesign. A reading-progress line, the header (topic, title,
    author, date, reading time), the cover, the body (stored HTML, styled by .bp__body), the FAQ
    (the service pages' accordion), the next read, then the closing ask.
    Styles: work.css (INNER PAGES: ARTICLE). Motion: work.js (service block, plus the progress line).
--}}
@extends('redesign.layout')

@php
    $faqs = $post->valid_faqs;
    // the next read: the related post in the same topic, else the newest other post
    $next = $related ?: \App\Models\Post::published()->where('id', '!=', $post->id)->first();
@endphp

{{-- meta_title, when a post sets one, is the complete title tag --}}
@section('title', $post->meta_title ?: (mb_strlen($post->title) > 50 ? $post->title : $post->title . ' | ShiftTech'))
@section('description', $post->meta_description ?: $post->excerpt)
@section('og_type', 'article')
@section('og_image', $post->cover_url)
@section('body_class', 'pg--post')

@section('content')
<div class="bp__progress" aria-hidden="true"><span></span></div>

<article class="sp sp--post">

    <header class="bp__head">
        <p class="sp-k sp-up"><a class="ln" href="{{ url('/blog') }}">Insights</a><i class="bp__sep">/</i><span class="bp__topic">{{ $post->category }}</span></p>
        <h1 class="bp__title sp-up">{{ $post->title }}</h1>
        @if ($post->excerpt)<p class="bp__lead sp-up">{{ $post->excerpt }}</p>@endif
        <div class="bp__meta sp-up">
            <a class="bp__author" href="{{ url('/agency') }}#founder">
                <img src="{{ asset('assets/images/team/prosper.webp') }}" alt="Photo of {{ $post->author_name }}" width="40" height="40" loading="eager" decoding="async">
                <span><b>{{ $post->author_name }}</b><small>Founder &amp; Lead Engineer</small></span>
            </a>
            <span class="bp__facts">
                <time datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->format('j M Y') }}</time>
                <i>·</i>{{ $post->reading_time }} min read
            </span>
        </div>
    </header>

    <div class="sp-up">@include('redesign.partials.post-art', ['post' => $post, 'class' => 'bp__cover'])</div>

    <div class="bp__body">
        {!! $post->body !!}
    </div>

    @if ($faqs)
        {{-- question-shaped headings with short, self-contained answers: the block AI engines lift when citing the page --}}
        <section class="sp-faq sp-blk" aria-labelledby="bp-faq">
            <div class="sp-faq__head">
                <p class="sp-k sp-up">Questions</p>
                <h2 class="sp-h sp-up" id="bp-faq">Frequently asked.</h2>
            </div>
            <div class="sp-faq__list">
                @foreach ($faqs as $f)
                    <details class="sp-faq__item sp-up" style="--i: {{ $loop->index }}" open>
                        <summary><span>{{ $f['question'] }}</span><i aria-hidden="true"></i></summary>
                        <div class="sp-faq__a"><p>{{ $f['answer'] }}</p></div>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    @if ($next)
        <nav class="sp-blk bp__next" aria-label="Next article">
            <a class="bp__next-link" href="{{ route('blog.show', $next) }}" data-cursor="Read" data-track="post_next">
                <span class="sp-k">Read next <i>·</i> {{ $next->category }}</span>
                <span class="bp__next-title">{{ $next->title }}</span>
                <span class="bl-go">{{ $next->reading_time }} min read <span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span></span>
            </a>
        </nav>
    @endif

    @include('redesign.partials.ask', ['ask' => 'Want something like this built for your business?', 'track' => 'post'])

</article>
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Insights', 'item' => url('/blog')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => url()->current()],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'BlogPosting',
    'headline' => $post->title,
    'description' => $post->meta_description ?: $post->excerpt,
    'image' => (is_file(public_path('redesign/v2/img/og/' . pathinfo(parse_url($post->cover_url, PHP_URL_PATH) ?? '', PATHINFO_FILENAME) . '.jpg')) ? asset('redesign/v2/img/og/' . pathinfo(parse_url($post->cover_url, PHP_URL_PATH) ?? '', PATHINFO_FILENAME) . '.jpg') : $post->cover_url),   // the 1200x630 JPG twin, when there is one
    'datePublished' => $post->published_at->toAtomString(),
    'dateModified' => $post->updated_at->toAtomString(),
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => url()->current()],
    'author' => ['@type' => 'Person', '@id' => url('/agency') . '#founder', 'name' => $post->author_name, 'url' => url('/agency') . '#founder'],
    'publisher' => ['@type' => 'Organization', 'name' => 'ShiftTech', 'logo' => ['@type' => 'ImageObject', 'url' => asset('assets/images/logo/shifttech.png')]],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@if ($faqs)
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'FAQPage',
    'mainEntity' => collect($faqs)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['question'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']]])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endif
@endpush
