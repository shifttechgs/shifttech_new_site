{{--
    The questionnaire. Every screen is in the page; discovery.js shows one at a time, follows the
    `if` rules in config/discovery-questions.php and saves as the client types.
--}}
@extends('discovery.layout')
@php
    $a = $d->answers ?? [];
    $back = (bool) $a;
    $js = [
        'ref' => $d->reference, 'answers' => (object) $a, 'at' => $d->current_screen, 'sections' => $q->sections,
        'urls' => ['start' => route('discovery.start', [], false), 'save' => route('discovery.save', [], false), 'review' => route('discovery.review', [], false), 'submit' => route('discovery.submit', [], false)],
        'screens' => collect($q->screens)->map(fn ($s, $k) => ['key' => $k, 'section' => $s['section'], 'title' => $s['title'], 'if' => $s['if'] ?? [],
            'fields' => collect($s['fields'])->map(fn ($f) => collect($f)->only('type', 'if', 'q', 'q_by', 'only_from', 'required'))->all()])->values(),
    ];
@endphp
@section('title', 'Business discovery')
@section('body_class', 'night')
@section('body')
<a class="skip" href="#main">Skip to the questions</a>
<header class="top">
    <span class="top__logo"><img class="on-night" src="/assets/images/logo/shifttech-white.png" alt="ShiftTech" height="26"><img class="on-day" src="/assets/images/logo/shifttech.png" alt="" height="26"></span>
    <p class="top__save" id="save" role="status" aria-live="polite"></p>
    <div class="bar" id="bar" role="progressbar" aria-label="Progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" hidden><i></i></div>
</header>

<main id="main">
    <section class="hello" data-view="welcome">
        <div class="hello__in">
            <p class="k">Business discovery</p>
            @if ($back)
                <h1 class="big" tabindex="-1">Welcome back, {{ $d->firstName() }}.</h1>
                <p class="lead">Your answers are saved. Carry on where you stopped, or change anything as you go.</p>
            @else
                <h1 class="big" tabindex="-1">Let’s understand your business.</h1>
                <p class="lead lead--hi">Hi {{ $d->firstName() }}, let’s get to know {{ $d->company ?: 'your business' }}.</p>
                <p class="lead">Before we recommend anything, we’d like to understand how your business works, where you’re experiencing challenges and what you’re trying to achieve.</p>
                <p class="lead">Your answers will help us prepare for a more productive conversation and recommend a solution that makes sense for your business.</p>
            @endif
            <button class="btn btn--lime" type="button" id="start">{{ $back ? 'Carry on' : 'Let’s get started' }} <span aria-hidden="true">→</span></button>
            <ul class="facts"><li>Approximately 5–8 minutes</li><li>Your progress is saved automatically</li><li>No obligation</li></ul>
            <noscript><p class="lead">This page needs JavaScript. You can also reach us directly:</p>@include('discovery.ways')</noscript>
        </div>
    </section>

    <div class="ask" data-view="ask" hidden>
        <nav class="idx" aria-label="Sections"><ol>
            @foreach ($q->sections as $k => $l)<li data-sec="{{ $k }}">{{ $l }}</li>@endforeach
            <li data-sec="review">Check and send</li>
        </ol></nav>

        <form id="form" novalidate autocomplete="off">
            @foreach ($q->screens as $sk => $s)
                <section class="scr" data-screen="{{ $sk }}" hidden aria-labelledby="h-{{ $sk }}">
                    <p class="scr__sec">{{ $q->sections[$s['section']] }}</p>
                    <h2 class="scr__h" id="h-{{ $sk }}" tabindex="-1">{{ $s['title'] }}</h2>
                    @if (! empty($s['hint']))<p class="scr__hint">{{ $s['hint'] }}</p>@endif
                    @isset ($known[$sk])<blockquote class="scr__known">{{ $known[$sk] }}</blockquote>@endisset
                    @foreach ($s['fields'] as $k => $f) @include('discovery.field') @endforeach
                </section>
            @endforeach

            <section class="scr" data-screen="review" hidden aria-labelledby="h-review">
                <p class="scr__sec">Check and send</p>
                <h2 class="scr__h" id="h-review" tabindex="-1">Does this look right?</h2>
                <div id="review"></div>
                <div class="priv">
                    <p>We use your answers to prepare for our conversation and suggest a next step. Only our team can read them. Please don’t include passwords or your customers’ personal details. <a href="{{ url('/privacy') }}" target="_blank" rel="noopener noreferrer">Privacy notice</a></p>
                </div>
            </section>

            <p class="fail" id="fail" role="alert" hidden></p>
            <div class="nav">
                <button class="btn-back" type="button" id="back"><span aria-hidden="true">←</span> Previous</button>
                <button class="btn" type="submit" id="next"><span data-t>Continue</span> <span aria-hidden="true">→</span></button>
            </div>
            <p class="later">You can close this page at any time. Open the same link to carry on, until {{ $d->expires_at->tz('Africa/Johannesburg')->format('j F') }}.</p>
        </form>
    </div>

    <section class="hello" data-view="done" hidden><div class="hello__in">@include('discovery.done')</div></section>
</main>
<script type="application/json" id="dq">@json($js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>
<script src="/redesign/v2/discovery.js?v={{ substr(md5_file(public_path('redesign/v2/discovery.js')), 0, 10) }}" defer></script>
@endsection
