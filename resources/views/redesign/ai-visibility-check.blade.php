{{--
    /ai-visibility-check: the free AI visibility check (phase 1 of docs/AI-VISIBILITY-CHECKER-PLAN.md).

    The intro (.av-intro) is two sections: the hero (the question, the address box, and the report's
    20-tick ring scanning through the checks, then following the real scan when one runs), and the
    six problems the check looks for, each with its share of the ring and the checks inside it. aivis.js posts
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

    @php
        $ticks = \App\Services\AiVisibility\Ring::ticks();
        $areasCfg = config('ai-visibility-check.areas');
        $checksCfg = config('ai-visibility-check.checks');
        // each area, as the problem it catches: why an assistant would name someone else
        $problems = [
            'technology' => 'Some sites block the AI crawlers without knowing it. If an assistant can\'t read you, it can\'t recommend you.',
            'relevance'  => 'A slogan in your title and main heading tells a machine nothing. It has to work out what you sell, and often guesses wrong.',
            'answers'    => 'Assistants quote pages that answer the question being asked. No answers on your page, nothing of yours to quote.',
            'proof'      => 'Assistants lean towards businesses others vouch for. Reviews they can\'t find on your site don\'t count.',
            'area'       => '"Near me" questions are answered with places. If your suburb isn\'t written on the page, you\'re not in the answer.',
            'clarity'    => 'When your name, details and profiles don\'t line up, an assistant isn\'t sure who you are, so it plays safe.',
        ];
    @endphp
    <div class="av-intro" @if ($check) hidden @endif>

        {{-- 1. the hero: the question, the address box, and the ring scanning --}}
        <header class="av-hero">
            <div class="av-hero__top">
                <p class="av-hero__k sp-up">Free AI visibility check</p>
                <h1 class="av-hero__t sp-lines">{!! $lines(['When customers ask AI,', 'can it find you?']) !!}</h1>
            </div>
            <div class="av-hero__copy">
                <p class="av-hero__lead sp-up">More people now ask ChatGPT, Gemini and Perplexity who to hire. Enter your web address and see your site the way they read it: what stops them recommending you, and how to fix it.</p>

                <form class="av-form sp-up" id="av-form" novalidate>
                    <label class="av-one__label" for="av-url">Your website address</label>
                    <div class="av-one__row">
                        <input id="av-url" name="url" type="text" inputmode="url" autocomplete="url" maxlength="200" placeholder="yourbusiness.co.za" required @unless ($check) autofocus @endunless>
                        <button class="av-go" type="submit" id="av-go" data-track="aivis_start">Check my site</button>
                    </div>
                    <span class="field__err" id="av-e-url"></span>
                    <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input type="hidden" name="form_start_time" value="">
                    <p class="pc__err" id="av-err" role="alert"></p>
                    <ol class="av-steps" id="av-working" role="status" aria-live="polite" aria-label="Checking your site"></ol>
                    <ul class="pc-facts av-facts">
                        <li>Free, no email needed</li>
                        <li>About 20 seconds</li>
                        <li>The fixes written out for you</li>
                    </ul>
                </form>
                <noscript><p class="pc-noscript">The check needs JavaScript. You can also <a href="{{ url('/contact') }}">ask us to look at your site</a>.</p></noscript>
            </div>

            {{-- the ring the report uses, scanning: each tick is one of the 20 checks. Decorative;
                 the steps list above carries the live status for screen readers. --}}
            <div class="av-demo sp-up" aria-hidden="true">
                <p class="av-demo__cap"><span class="av-demo__dot"></span><span class="av-demo__txt">Checking: {{ $ticks[0]['label'] }}</span></p>
                <div class="av-demo__ring">
                    <svg viewBox="0 0 220 220">
                        @foreach ($ticks as $t)
                            <path class="av-dt" d="{{ $t['d'] }}" data-label="{{ $t['label'] }}" data-area="{{ $t['area'] }}"></path>
                        @endforeach
                    </svg>
                    <p class="av-demo__mid"><b class="av-demo__n">0</b><span>of 20 checks</span></p>
                </div>
                <ul class="av-demo__areas">
                    @foreach ($areasCfg as $akey => $area)
                        <li data-area="{{ $akey }}">{{ $area['t'] }}</li>
                    @endforeach
                </ul>
            </div>
        </header>

        {{-- 2. the problems the check looks for, one row per area, with the checks inside it --}}
        <section class="av-probs" aria-labelledby="av-probs-h">
            <div class="av-probs__head">
                <h2 class="av-probs__h" id="av-probs-h">Six reasons an assistant names someone else</h2>
                <p class="av-probs__p">Assistants recommend the businesses they can read, understand and trust. The check looks for the six problems that get in the way, across 20 checks on your homepage.</p>
                <a class="av-btn av-probs__go" href="#av-url" data-focus-url data-track="aivis_start_lower">Check my site</a>
                <p class="av-probs__fine">We only read your public homepage and the files any search engine reads. Reports are kept for {{ config('ai-visibility-check.keep_days') }} days. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
            </div>
            <ul class="av-probs__list">
                @foreach ($areasCfg as $akey => $area)
                    <li class="av-prob">
                        <svg class="av-prob__ring" viewBox="0 0 220 220" aria-hidden="true">
                            @foreach ($ticks as $t)
                                <path @class(['av-pt', 'is-on' => $t['area'] === $akey]) d="{{ $t['d'] }}"></path>
                            @endforeach
                        </svg>
                        <div class="av-prob__body">
                            <h3 class="av-prob__t">{{ $area['t'] }} <span>{{ $area['q'] }}</span></h3>
                            <p class="av-prob__p">{{ $problems[$akey] ?? '' }}</p>
                        </div>
                        <ul class="av-prob__checks" aria-label="What we check for {{ strtolower($area['t']) }}">
                            @foreach ($checksCfg as $ckey => $def)
                                @if ($def['area'] === $akey)<li>{{ $def['label'] }}</li>@endif
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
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
