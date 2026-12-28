{{--
    /ai-visibility-check: the free AI visibility check (phase 1 of docs/AI-VISIBILITY-CHECKER-PLAN.md).

    The intro (.av-intro) is the header with the address box in it, as the leading free graders do
    (one field, results in seconds), then a strip of the six areas the check looks at. aivis.js posts
    the address to /ai-visibility-check/run, which scans the homepage and answers with the rendered
    report (partials/aivis-result) and its share link; the intro is then hidden. A saved report
    (/ai-visibility-check/{id}) renders straight away with the intro hidden; "Check another site"
    brings it back.
    Styles: work.css (AI VISIBILITY CHECK, on top of POTENTIAL CHECK). Script: public/redesign/v2/aivis.js.
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $ver = fn ($f) => substr(md5_file(public_path("redesign/v2/$f")), 0, 10);
@endphp

@section('title', $check ? 'AI visibility report: ' . $check->label() . ' | ShiftTech' : 'Free AI visibility check: will ChatGPT find your business? | ShiftTech')
@section('description', 'Free check of whether ChatGPT, Gemini, Perplexity and Google can read, understand and trust your website. Enter your web address: a score, six areas, what to fix first and who can fix it.')
@section('body_class', 'pg--check pg--aivis')

@if ($check)
    @section('robots', 'noindex, nofollow')
@endif

@section('content')
<article class="sp sp--check av">

    <div class="av-intro" @if ($check) hidden @endif>
        <header class="sp-ix__head pc-head av-head">
            <p class="sp-k sp-up">Free AI visibility check</p>
            <h1 class="sp-ix__title sp-lines">{!! $lines(['When customers ask AI,', 'can it find you?']) !!}</h1>
            <p class="sp-ix__lead sp-up">Enter your web address. We read your site the way ChatGPT, Gemini, Perplexity and Google do, and show you what stops them recommending you, and who can fix it.</p>

            <form class="av-form sp-up" id="av-form" novalidate>
                <div class="av-one">
                    <label class="av-one__label" for="av-url">Your website address</label>
                    <div class="av-one__row">
                        <input id="av-url" name="url" type="text" inputmode="url" autocomplete="url" maxlength="200" placeholder="yourbusiness.co.za" required @unless ($check) autofocus @endunless>
                        <button class="av-go" type="submit" id="av-go" data-track="aivis_start">Check my site <span aria-hidden="true">→</span></button>
                    </div>
                    <span class="field__err" id="av-e-url"></span>
                </div>
                <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <input type="hidden" name="form_start_time" value="">
                <p class="pc__err" id="av-err" role="alert"></p>
                <p class="av-working" id="av-working" role="status" aria-live="polite"></p>
                <ul class="pc-facts av-facts">
                    <li>Free, no email needed</li>
                    <li>About 20 seconds</li>
                    <li>A score, your top fixes, and who can do them</li>
                </ul>
            </form>
            <noscript><p class="pc-noscript">The check needs JavaScript. You can also <a href="{{ url('/contact') }}">ask us to look at your site</a>.</p></noscript>
        </header>

        {{-- what the check looks at: the six areas from the AI visibility service page --}}
        <section class="sp-blk av-what" aria-labelledby="av-what-h">
            <h2 class="av-what__h" id="av-what-h">What the check looks at</h2>
            <ol class="av-what__list">
                @foreach (config('ai-visibility-check.areas') as $area)
                    <li><b>{{ $area['t'] }}</b><span>{{ $area['q'] }}</span></li>
                @endforeach
            </ol>
            <p class="av-what__fine">We only read your public homepage and the files any search engine reads. Reports are kept for {{ config('ai-visibility-check.keep_days') }} days. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
        </section>
    </div>

    <div id="av-result" tabindex="-1">
        @if ($check)
            @include('redesign.partials.aivis-result', ['check' => $check])
        @endif
    </div>

</article>
@endsection

@push('scripts')
<script src="/redesign/v2/aivis.js?v={{ $ver('aivis.js') }}" defer></script>
@endpush
