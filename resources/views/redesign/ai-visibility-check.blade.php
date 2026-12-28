{{--
    /ai-visibility-check: the free AI visibility check (phase 1 of docs/AI-VISIBILITY-CHECKER-PLAN.md).
    A header, then a white card with four fields (site, name, service, area). aivis.js posts them to
    /ai-visibility-check/run, which scans the homepage and answers with the rendered result
    (partials/aivis-result) and its share link. /ai-visibility-check/{id} renders a saved result
    straight away, with the form hidden behind "Check another site".
    Styles: work.css (AI VISIBILITY CHECK, on top of POTENTIAL CHECK). Script: public/redesign/v2/aivis.js.
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $ver = fn ($f) => substr(md5_file(public_path("redesign/v2/$f")), 0, 10);
@endphp

@section('title', $check ? 'AI visibility check: ' . $check->business_name . ' | ShiftTech' : 'Free AI visibility check: will ChatGPT find your business? | ShiftTech')
@section('description', 'Free check of whether ChatGPT, Gemini, Perplexity and Google can read, understand and trust your website. Six scores, your first three fixes, and the questions to ask the assistants yourself.')
@section('body_class', 'pg--check pg--aivis')

@if ($check)
    @section('robots', 'noindex, nofollow')
@endif

@section('content')
<article class="sp sp--check">

    <header class="sp-ix__head pc-head">
        <p class="sp-k sp-up">Free AI visibility check</p>
        <h1 class="sp-ix__title sp-lines">{!! $lines(['When customers ask AI,', 'can it find you?']) !!}</h1>
        <p class="sp-ix__lead sp-up">We read your website the way ChatGPT, Gemini, Perplexity and Google do, and show you what helps them recommend you, what gets in the way, and what to fix first.</p>
        <div class="pc-head__row sp-up">
            <a class="pc-start" href="#aivis" data-track="aivis_start">Check my site <span aria-hidden="true">→</span></a>
            <ul class="pc-facts">
                <li>Free, about 20 seconds</li>
                <li>Six scores and your first three fixes</li>
                <li>No email needed</li>
            </ul>
        </div>
    </header>

    <section class="sp-blk pc av" id="aivis" aria-label="The AI visibility check">
        <noscript><p class="pc-noscript">The check needs JavaScript. You can also <a href="{{ url('/contact') }}">ask us to look at your site</a>.</p></noscript>

        <form class="pc__card av-form" id="av-form" novalidate @if ($check) hidden @endif>
            <p class="pc__count">Your business</p>
            <h2 class="pc__q">Four details, then we read your site.</h2>

            <div class="av-fields">
                <div class="field pc__field">
                    <label for="av-url">Website address</label>
                    <input id="av-url" name="url" type="text" inputmode="url" autocomplete="url" maxlength="200" placeholder="yourbusiness.co.za" required>
                    <span class="field__err" id="av-e-url"></span>
                </div>
                <div class="field pc__field">
                    <label for="av-name">Business name</label>
                    <input id="av-name" name="name" type="text" autocomplete="organization" maxlength="150" placeholder="As it appears on Google" required>
                    <span class="field__err" id="av-e-name"></span>
                </div>
                <div class="field pc__field">
                    <label for="av-service">What you do</label>
                    <input id="av-service" name="service" type="text" maxlength="100" placeholder="For example: plumber, accountant, dentist" required>
                    <span class="field__err" id="av-e-service"></span>
                </div>
                <div class="field pc__field">
                    <label for="av-area">Where you work</label>
                    <input id="av-area" name="area" type="text" maxlength="100" placeholder="For example: Milnerton, Cape Town" required>
                    <span class="field__err" id="av-e-area"></span>
                </div>
            </div>

            <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <input type="hidden" name="form_start_time" value="">

            <p class="pc__err" id="av-err" role="alert"></p>
            <div class="pc__nav av-nav">
                <p class="av-working" id="av-working" role="status" aria-live="polite"></p>
                <button class="pc__next" type="submit" id="av-go">Check my site <span aria-hidden="true">→</span></button>
            </div>
            <p class="av-note">We only read your public homepage and the files any search engine reads. Results are kept for {{ config('ai-visibility-check.keep_days') }} days. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
        </form>

        <div id="av-result" tabindex="-1">
            @if ($check)
                @include('redesign.partials.aivis-result', ['check' => $check])
            @endif
        </div>
    </section>

</article>
@endsection

@push('scripts')
<script src="/redesign/v2/aivis.js?v={{ $ver('aivis.js') }}" defer></script>
@endpush
