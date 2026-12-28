{{--
    /potential-check: the free potential check. A header, then the check: one question at a time
    with a progress line, the route picked by the first answer (config/potential-check.php), and
    at the end a first read (the lever, what stood out in their own answers, the first step)
    beside a short form to have it reviewed for free. Every step is in the page; check.js shows
    one at a time, routes, scores, and posts the review request to /potential-check/submit, which
    saves a Lead and emails sales. Without JavaScript the questions show as a list, with a note.
    Styles: work.css (POTENTIAL CHECK). Script: public/redesign/v2/check.js.
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $steps = $check['steps'];
    $total = count($check['routes']['visibility']);
    $ver = fn ($f) => substr(md5_file(public_path("redesign/v2/$f")), 0, 10);
    // what check.js needs: the routes, each step without its words (scores, notes, types), the results with full links
    $pcData = [
        'routes'  => $check['routes'],
        'steps'   => collect($steps)->map(function ($s) {
            $s = collect($s)->except(['q', 'hint', 'placeholder'])->all();
            if (isset($s['opts'])) $s['opts'] = collect($s['opts'])->map(fn ($o) => collect($o)->except('l')->all())->all();
            return $s;
        })->all(),
        'results' => collect($check['results'])->map(fn ($r) => array_merge($r, ['link' => url($r['link'])]))->all(),
    ];
@endphp

@section('title', 'Free potential check: where are customers slipping away? | ShiftTech')
@section('description', 'Seven short questions, about two minutes. See whether your biggest lever is being found, turning visitors into enquiries, or the work after the sale. Free, no obligation.')
@section('body_class', 'pg--check')

@section('content')
<article class="sp sp--check">

    <header class="sp-ix__head pc-head">
        <p class="sp-k sp-up">Free potential check</p>
        <h1 class="sp-ix__title sp-lines">{!! $lines(['Where are customers', 'slipping away?']) !!}</h1>
        <p class="sp-ix__lead sp-up">Seven short questions. You’ll see whether your biggest lever is being found, turning visitors into enquiries, or the work after the sale, before you spend a cent on fixing the wrong one.</p>
        <div class="pc-head__row sp-up">
            <a class="pc-start" href="#check" data-track="potential_check_start">Start the check <span aria-hidden="true">→</span></a>
            <ul class="pc-facts">
                <li>Seven questions, about two minutes</li>
                <li>A first read straight away</li>
                <li>A free review of your site, if you like</li>
            </ul>
        </div>
    </header>

    <section class="sp-blk pc" id="check" aria-label="The potential check">
        <noscript><p class="pc-noscript">The check needs JavaScript to move between questions. You can also <a href="{{ url('/contact') }}">tell us the problem directly</a>.</p></noscript>

        <form class="pc__card" id="pc-form" novalidate data-total="{{ $total }}">
            <div class="pc__progress" aria-hidden="true"><span class="pc__fill"></span></div>

            @foreach ($steps as $key => $step)
                <section class="pc__step" data-step="{{ $key }}" tabindex="-1" aria-labelledby="pc-q-{{ $key }}" @if (! $loop->first) hidden @endif>
                    <p class="pc__count"><span class="pc__n">Question 1</span><span class="pc__of"> of {{ $total }}</span></p>
                    <h2 class="pc__q" id="pc-q-{{ $key }}">{{ $step['q'] }}@if (! empty($step['optional'])) <small>(optional)</small>@endif</h2>

                    @if (in_array($step['type'], ['radio', 'checkbox'], true))
                        <fieldset class="pc__opts" aria-labelledby="pc-q-{{ $key }}">
                            @foreach ($step['opts'] as $val => $opt)
                                <label class="pc__opt">
                                    <input type="{{ $step['type'] }}" name="{{ $key }}" value="{{ $val }}">
                                    <span class="pc__box"><span class="pc__mark pc__mark--{{ $step['type'] }}" aria-hidden="true"></span>{{ $opt['l'] }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @elseif ($step['type'] === 'text')
                        <div class="field pc__field">
                            <label class="sr-only" for="pc-{{ $key }}">{{ $step['q'] }}</label>
                            <textarea id="pc-{{ $key }}" name="{{ $key }}" rows="4" maxlength="1000" placeholder="{{ $step['placeholder'] ?? '' }}"></textarea>
                        </div>
                    @else
                        <div class="field pc__field">
                            <label class="sr-only" for="pc-{{ $key }}">{{ $step['q'] }}</label>
                            <input id="pc-{{ $key }}" name="{{ $key }}" type="text" inputmode="url" autocomplete="url" maxlength="200" placeholder="{{ $step['placeholder'] ?? '' }}">
                        </div>
                    @endif
                    @if (! empty($step['hint']))<p class="pc__hint">{{ $step['hint'] }}</p>@endif
                    <p class="pc__err" role="alert"></p>

                    <div class="pc__nav">
                        <button class="pc__back" type="button" data-back @if ($loop->first) hidden @endif><span aria-hidden="true">←</span> Back</button>
                        <button class="pc__next" type="button" data-next>Next <span aria-hidden="true">→</span></button>
                    </div>
                </section>
            @endforeach
        </form>

        {{-- the first read: filled in by check.js from the result and the notes of the answers picked --}}
        <div class="pc__result" id="pc-result" hidden tabindex="-1" aria-labelledby="pc-word">
            <div class="pc__read">
                <p class="pc__read-k">Your first read · <span data-r="side"></span></p>
                <p class="pc__word" id="pc-word" data-r="word"></p>
                <h2 class="pc__read-h" data-r="h"></h2>
                <p class="pc__read-p" data-r="p"></p>
                <div class="pc__noticed" data-r="notes-wrap">
                    <p class="pc__read-k">What stood out in your answers</p>
                    <ul data-r="notes"></ul>
                </div>
                <div class="pc__first">
                    <p class="pc__read-k">Where we’d start</p>
                    <p data-r="first"></p>
                </div>
                <a class="pc__more" data-r="link" href="#"><span data-r="link_l"></span> <span aria-hidden="true">↗</span></a>
                <p class="pc__fine">A first read from your answers, not a diagnosis. A look at your business will tell us more.</p>
                <button class="pc__back pc__redo" type="button" data-redo><span aria-hidden="true">←</span> Change my answers</button>
            </div>

            <div class="pc__review">
                <h2 class="pc__review-h" id="pc-review-h">Have your potential reviewed</h2>
                <p class="pc__review-p">Free, from the founder. We look at your answers, and your site if you gave it, and reply within one working day with what we’d fix first. No sales call unless you want one.</p>
                <form class="form pc__form" id="pc-contact" novalidate aria-labelledby="pc-review-h">
                    <div class="field">
                        <label for="pc-name">Name</label>
                        <input id="pc-name" name="name" type="text" autocomplete="name" required maxlength="100">
                        <span class="field__err" id="pc-e-name"></span>
                    </div>
                    <div class="field">
                        <label for="pc-company">Company <small>(optional)</small></label>
                        <input id="pc-company" name="company" type="text" autocomplete="organization" maxlength="100">
                    </div>
                    <div class="form__row">
                        <div class="field">
                            <label for="pc-email">Email</label>
                            <input id="pc-email" name="email" type="email" autocomplete="email" required maxlength="150">
                            <span class="field__err" id="pc-e-email"></span>
                        </div>
                        <div class="field">
                            <label for="pc-phone">Phone <small>(optional)</small></label>
                            <input id="pc-phone" name="phone" type="tel" autocomplete="tel" maxlength="20">
                        </div>
                    </div>
                    <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input type="hidden" name="form_start_time" value="">
                    <button class="btn-submit" type="submit"><span class="btn-submit__label">Review my potential</span></button>
                    <p class="pc__privacy">We only use your details to reply about this check. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
                    <p class="form__status" role="status" aria-live="polite"></p>
                </form>
            </div>
        </div>
    </section>

</article>

{{-- the questions, routes and results for check.js (labels stay in the markup above) --}}
<script type="application/json" id="pc-data">{!! json_encode($pcData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection


@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'WebApplication',
    'name' => 'Free potential check',
    'url' => url('/potential-check'),
    'description' => 'Seven short questions that show whether a business is losing customers at being found, turning visitors into enquiries, or the work after the sale, with a first step to fix it.',
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem' => 'Any (runs in a web browser)',
    'isAccessibleForFree' => true,
    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'ZAR'],
    'featureList' => ['Seven questions, about two minutes', 'A first read straight away', 'An optional free review of the website'],
    'provider' => ['@type' => 'Organization', 'name' => 'ShiftTech', 'url' => url('/')],
    'inLanguage' => 'en-ZA',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
@push('scripts')
<script src="/redesign/v2/check.js?v={{ $ver('check.js') }}" defer></script>
@endpush
