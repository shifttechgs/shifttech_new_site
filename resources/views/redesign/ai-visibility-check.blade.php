{{--
    /ai-visibility-check: the free AI visibility check (phase 1 of docs/AI-VISIBILITY-CHECKER-PLAN.md).

    The intro (.av-intro) is two sections. The hero: a plain statement, the address box, and a worked
    example beside it (someone asks an assistant for a plumber, it names three, and next to that is
    what it read on a fourth plumber's homepage). Then the six gaps the check looks for, marked up
    on a made-up homepage, each numbered mark keyed to a note. The example businesses are made up,
    and the page says so. aivis.js posts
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

@section('title', $check ? 'AI visibility report: ' . $check->label() . ' | ShiftTech' : 'Free AI visibility check: will AI assistants find your business? | ShiftTech')
@section('description', 'Free check of whether ChatGPT, Gemini, Perplexity and Google can read, understand and trust your website. Enter your web address: a score, six areas, what to fix first and who can fix it.')
@section('body_class', 'pg--check pg--aivis')

@if ($check)
    @section('robots', 'noindex, nofollow')
@endif

@section('content')
<article class="sp sp--check av">

    @php
        $checksCfg = config('ai-visibility-check.checks');
        $areasCfg = config('ai-visibility-check.areas');
        // the six gaps, as they show on the made-up homepage in section 2 (keyed to its numbered marks)
        $gaps = [
            'technology' => 'Its robots.txt turns away GPTBot, so ChatGPT never reads the page at all.',
            'relevance'  => 'The tab says “Home | Welcome” and the heading is a slogan. Nothing says plumber.',
            'answers'    => 'No questions are answered, so there is nothing to quote when someone asks what a call-out costs.',
            'proof'      => 'The reviews are a screenshot. A machine sees a picture, not five stars.',
            'area'       => 'No suburb in the text, and the phone number is inside a photo.',
            'clarity'    => 'No address or linked profiles, so the name in the footer can\'t be matched to the business on a map.',
        ];
        $n = array_flip(array_keys($areasCfg));
    @endphp
    <div class="av-intro" @if ($check) hidden @endif>

        {{-- 1. the hero: a plain statement and the address box, beside a worked example --}}
        <header class="av-hero">
            <div class="av-hero__copy">
                <h1 class="av-hero__t sp-lines">{!! $lines(['Assistants name', 'the businesses', 'they can read.']) !!}</h1>
                <p class="av-hero__lead sp-up">Ask ChatGPT, Gemini or Perplexity for a plumber in your suburb and you get two or three names. Enter your web address to see your homepage the way they read it, what keeps you out of the answer, and the fixes, written out.</p>

                <form class="av-form sp-up" id="av-form" novalidate>
                    <label class="av-one__label" for="av-url">Your website address</label>
                    <div class="av-one__row">
                        <input id="av-url" name="url" type="text" inputmode="url" autocomplete="url" maxlength="200" placeholder="yourbusiness.co.za" required @unless ($check) autofocus @endunless>
                        <button class="av-go" type="submit" id="av-go" data-track="aivis_start"><span>Check my site</span><i class="av-go__ic" aria-hidden="true"></i></button>
                    </div>
                    <span class="field__err" id="av-e-url"></span>
                    <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <input type="hidden" name="form_start_time" value="">
                    <p class="pc__err" id="av-err" role="alert"></p>
                    <ol class="av-steps" id="av-working" role="status" aria-live="polite" aria-label="Checking your site"></ol>
                    <p class="av-facts">Free, and you don't need to give an email address.</p>
                </form>
                <noscript><p class="pc-noscript">The check needs JavaScript. You can also <a href="{{ url('/contact') }}">ask us to look at your site</a>.</p></noscript>
            </div>

            {{-- the worked example: plays in once, as one sequence (work.css), still for reduced motion --}}
            <figure class="av-ex" aria-labelledby="av-ex-cap">
                <div class="av-ex__ask">
                    <p class="av-ex__who">Someone asks</p>
                    <p class="av-ex__q">Who's a good plumber in Milnerton?</p>
                    <p class="av-ex__who">The assistant answers</p>
                    <ol class="av-ex__a">
                        <li><b>Kestrel Plumbing</b> does 24-hour call-outs in Milnerton and Table View.</li>
                        <li><b>Brightwater Plumbers</b> handles burst pipes and geysers, with good reviews.</li>
                        <li><b>Two Rivers Drains</b> unblocks drains across Milnerton.</li>
                    </ol>
                </div>
                <div class="av-ex__read">
                    <p class="av-ex__who">What it read on a fourth plumber's homepage, two streets away</p>
                    <dl class="av-ex__page">
                        <div class="av-ex__row" style="--n: 0"><dt>Title</dt><dd>Home | Welcome</dd><dd class="av-ex__note">Doesn't say plumber</dd></div>
                        <div class="av-ex__row" style="--n: 1"><dt>Heading</dt><dd>Quality you can trust</dd><dd class="av-ex__note">A slogan</dd></div>
                        <div class="av-ex__row" style="--n: 2"><dt>Text</dt><dd>Welcome to our website. We pride ourselves on honest work and happy customers.</dd><dd class="av-ex__note">No suburb</dd></div>
                        <div class="av-ex__row" style="--n: 3"><dt>Phone</dt><dd class="av-ex__none">inside a photo</dd><dd class="av-ex__note">Can't be read</dd></div>
                        <div class="av-ex__row" style="--n: 4"><dt>Reviews</dt><dd class="av-ex__none">none it can find</dd><dd class="av-ex__note">Nothing to go on</dd></div>
                    </dl>
                </div>
                <figcaption class="av-ex__cap" id="av-ex-cap">An example. The businesses are made up.</figcaption>
            </figure>
        </header>

        {{-- 2. the six gaps, marked up on a made-up homepage: each numbered mark has its note --}}
        <section class="av-probs" aria-labelledby="av-probs-h">
          <div class="av-probs__in">
            <div class="av-probs__head">
                <h2 class="av-probs__h" id="av-probs-h">Six places a homepage loses the recommendation</h2>
                <p class="av-probs__p">The check runs {{ count($checksCfg) }} tests on your homepage and the files beside it. Here they are on a made-up plumber's homepage, marked up the way we'd mark up yours.</p>
            </div>
            <div class="av-mark">
                <div class="av-sheet" aria-hidden="true">
                    <div class="av-sheet__bar">
                        <span class="av-sheet__tab">Home | Welcome <i class="av-pin" data-pin="relevance">{{ $n['relevance'] + 1 }}</i></span>
                        <span class="av-sheet__file">robots.txt &nbsp;Disallow: GPTBot <i class="av-pin" data-pin="technology">{{ $n['technology'] + 1 }}</i></span>
                    </div>
                    <div class="av-sheet__nav"><span class="av-sheet__logo">Harbour &amp; Co</span><span>Home</span><span>About</span><span>Services</span><span>Contact</span></div>
                    <div class="av-sheet__hero">
                        <p class="av-sheet__h">Quality you can trust</p>
                        <p class="av-sheet__p">Welcome to our website. We pride ourselves on honest work and happy customers. <i class="av-pin" data-pin="area">{{ $n['area'] + 1 }}</i></p>
                        <div class="av-sheet__photo"><span>photo with “Call 021 …” on it</span></div>
                    </div>
                    <div class="av-sheet__row">
                        <div class="av-sheet__reviews"><span>★★★★★</span><span>screenshot of reviews</span><i class="av-pin" data-pin="proof">{{ $n['proof'] + 1 }}</i></div>
                        <div class="av-sheet__faq"><span>no questions answered</span><i class="av-pin" data-pin="answers">{{ $n['answers'] + 1 }}</i></div>
                    </div>
                    <div class="av-sheet__foot">© Harbour &amp; Co <i class="av-pin" data-pin="clarity">{{ $n['clarity'] + 1 }}</i></div>
                </div>
                <ol class="av-marks">
                    @foreach ($areasCfg as $akey => $area)
                        <li class="av-markn" data-pin-for="{{ $akey }}" tabindex="0">
                            <h3 class="av-markn__t">{{ $area['t'] }}</h3>
                            <p class="av-markn__p">{{ $gaps[$akey] ?? '' }}</p>
                            <p class="av-markn__checks">We check: {{ collect($checksCfg)->filter(fn ($d) => $d['area'] === $akey)->pluck('label')->map(fn ($l) => preg_match('/^\p{Lu}\p{Ll}/u', $l) ? mb_strtolower(mb_substr($l, 0, 1)) . mb_substr($l, 1) : $l)->implode(', ') }}.</p>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div class="av-probs__end">
                <a class="av-go av-go--link" href="#av-url" data-focus-url data-track="aivis_start_lower"><span>Check my site</span><i class="av-go__ic" aria-hidden="true"></i></a>
                <p class="av-probs__fine">We only read your public homepage and the files any search engine reads. Reports are kept for {{ config('ai-visibility-check.keep_days') }} days. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
            </div>
          </div>
        </section>
    </div>

    <div id="av-result" tabindex="-1">
        @if ($check)
            @include('redesign.partials.aivis-result', ['check' => $check])
        @endif
    </div>

</article>
@endsection


@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'WebApplication',
    'name' => 'Free AI visibility check',
    'url' => url('/ai-visibility-check'),
    'description' => 'Shows a homepage the way ChatGPT, Gemini and Perplexity read it, runs 20 checks that decide whether AI assistants can name the business, and writes out the fixes with ready-to-paste code. No sign-up needed.',
    'applicationCategory' => 'BusinessApplication',
    'operatingSystem' => 'Any (runs in a web browser)',
    'isAccessibleForFree' => true,
    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'ZAR'],
    'featureList' => collect(config('ai-visibility-check.areas'))->map(fn ($a) => $a['q'])->values()->all(),
    'provider' => ['@type' => 'Organization', 'name' => 'ShiftTech', 'url' => url('/')],
    'inLanguage' => 'en-ZA',
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
@push('scripts')
<script src="/redesign/v2/aivis.js?v={{ $ver('aivis.js') }}" defer></script>
@endpush
