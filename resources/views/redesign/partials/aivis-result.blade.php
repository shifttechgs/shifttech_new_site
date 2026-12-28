{{--
    The result of an AI visibility check: the overall score and what it means, the first three
    fixes, the six areas with every check, "Ask them yourself" (the questions to put to the
    assistants, each with a copy button and a link that opens it), and the optional free review.
    Rendered by the server for /run (injected by aivis.js) and for a saved result, so both match.
    Everything that came from the scanned site or the visitor is escaped ({{ }}).
--}}
@php
    $cfg = config('ai-visibility-check');
    $r = $check->result;
    $verdict = match (true) {
        $check->score >= 80 => ['Strong', 'Your site gives AI assistants most of what they need. The gaps below are worth closing.'],
        $check->score >= 55 => ['Patchy', 'Assistants can read your site, but they are missing things that make a recommendation likely.'],
        default             => ['Weak', 'Assistants will struggle to understand and trust your site. The fixes below are where to start.'],
    };
    $mark = ['pass' => 'Good', 'warn' => 'Needs work', 'fail' => 'Missing'];
@endphp

<div class="av-res" data-id="{{ $check->id }}" data-url="{{ $check->url }}" data-speed="{{ $check->speed ?? '' }}" data-psi-key="{{ config('ai-visibility-check.pagespeed_key') }}">

    {{-- the score --}}
    <div class="pc__read av-score">
        <p class="pc__read-k">AI visibility check · {{ parse_url($check->url, PHP_URL_HOST) }} · {{ $check->created_at->format('j M Y') }}</p>
        <p class="pc__word av-score__n">{{ $check->score }}<small>/100</small></p>
        <h2 class="pc__read-h">{{ $verdict[0] }}. {{ $verdict[1] }}</h2>
        <p class="pc__read-p">The score measures how well your website sets up the conditions AI assistants and Google rely on: whether they can read it, understand what you do and where, and find reasons to trust you. It is not a ranking, and no one can promise an assistant will name you. To see what they say today, use “Ask them yourself” below.</p>

        @if ($check->speed !== null || config('ai-visibility-check.pagespeed_key'))
        <div class="pc__first av-speed" id="av-speed">
            <p class="pc__read-k">Mobile speed (Google PageSpeed, not in the score)</p>
            <p data-speed-out>@if ($check->speed !== null){{ $check->speed }}/100 @else Measuring… this takes up to a minute. @endif</p>
        </div>
        @endif

        <div class="av-share">
            <button class="pc__back pc__redo" type="button" data-copy="{{ route('ai-visibility-check.show', $check) }}">Copy the link to this result</button>
            <a class="pc__back pc__redo" href="{{ route('ai-visibility-check') }}#aivis" data-again>Check another site</a>
        </div>
    </div>

    {{-- the first three fixes --}}
    @if (! empty($r['fixes']))
        <div class="av-fixes">
            <p class="pc__count">Fix these first</p>
            <ol>
                @foreach (array_slice($r['fixes'], 0, 3) as $key)
                    <li>
                        <h3>{{ $cfg['checks'][$key]['label'] }}</h3>
                        <p class="av-fixes__found">{{ $r['checks'][$key]['detail'] }}</p>
                        <p>{{ $cfg['checks'][$key]['fix'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- the six areas --}}
    <div class="av-areas">
        @foreach ($cfg['areas'] as $akey => $area)
            @php $score = $r['areas'][$akey] ?? 0; @endphp
            <section class="av-area" aria-labelledby="av-a-{{ $akey }}">
                <div class="av-area__head">
                    <h3 id="av-a-{{ $akey }}">{{ $area['t'] }}</h3>
                    <p class="av-area__n av-area__n--{{ $score >= 80 ? 'good' : ($score >= 50 ? 'mid' : 'low') }}">{{ $score }}</p>
                </div>
                <p class="av-area__q">{{ $area['q'] }}</p>
                <ul class="av-checks">
                    @foreach ($cfg['checks'] as $ckey => $def)
                        @continue($def['area'] !== $akey)
                        @php $row = $r['checks'][$ckey] ?? ['status' => 'fail', 'detail' => '']; @endphp
                        <li class="av-check av-check--{{ $row['status'] }}">
                            <p class="av-check__top"><span class="av-check__mark">{{ $mark[$row['status']] }}</span> {{ $def['label'] }}</p>
                            <p class="av-check__detail">{{ $row['detail'] }}</p>
                            @if ($row['status'] !== 'pass')<p class="av-check__fix">{{ $def['fix'] }}</p>@endif
                            <details class="av-check__why"><summary>Why it matters</summary><p>{{ $def['why'] }}</p></details>
                        </li>
                    @endforeach
                </ul>
                @if ($akey === 'technology' && ! empty($r['crawlers']))
                    <p class="av-crawlers">
                        @foreach ($r['crawlers'] as $bot => $ok)
                            <span class="av-crawler av-crawler--{{ $ok ? 'ok' : 'no' }}" title="{{ $cfg['crawlers'][$bot] ?? $bot }}">{{ $bot }}</span>
                        @endforeach
                    </p>
                @endif
            </section>
        @endforeach
    </div>

    {{-- ask them yourself --}}
    <div class="av-ask">
        <p class="pc__count">Ask them yourself</p>
        <h2 class="av-ask__h">See what the assistants say about you today.</h2>
        <p class="av-ask__p">Put these questions to ChatGPT, Perplexity and Gemini, the way your customers would. Copy one, or open it ready to send. Answers change from day to day, so check again after you make the fixes above.</p>
        <ul class="av-prompts">
            @foreach ($check->prompts() as $prompt)
                <li class="av-prompt">
                    <p class="av-prompt__q">“{{ $prompt }}”</p>
                    <div class="av-prompt__go">
                        <button class="av-chip" type="button" data-copy="{{ $prompt }}">Copy</button>
                        @foreach ($cfg['assistants'] as $akey => $as)
                            <a class="av-chip" href="{{ str_replace(':q', rawurlencode($prompt), $as['url']) }}" target="_blank" rel="noopener noreferrer" @if (! str_contains($as['url'], ':q')) data-copy-first="{{ $prompt }}" @endif data-track="aivis_ask_{{ $akey }}">{{ $as['name'] }} <span aria-hidden="true">↗</span></a>
                        @endforeach
                    </div>
                </li>
            @endforeach
        </ul>
        <p class="av-ask__fine">Gemini opens empty: the question is copied for you, so paste it in. Look for whether you are named, who is named instead, and which websites the assistant cites.</p>
    </div>

    {{-- the optional free review --}}
    <div class="pc__review av-review">
        @if ($check->lead_id)
            <p class="pc__read-k">Review requested</p>
            <h2 class="pc__review-h">We have this one.</h2>
            <p class="pc__review-p">A review of this result has been requested. We reply within one working day.</p>
        @else
            <h2 class="pc__review-h" id="av-review-h">Want a second pair of eyes?</h2>
            <p class="pc__review-p">Free, from the founder. We look at this result and your site, and reply within one working day with what we would fix first and roughly what it involves. No sales call unless you want one.</p>
            <form class="form pc__form" id="av-review" novalidate aria-labelledby="av-review-h" data-action="{{ route('ai-visibility-check.review', $check) }}">
                <div class="field">
                    <label for="av-r-name">Name</label>
                    <input id="av-r-name" name="name" type="text" autocomplete="name" required maxlength="100">
                    <span class="field__err" id="av-r-e-name"></span>
                </div>
                <div class="form__row">
                    <div class="field">
                        <label for="av-r-email">Email</label>
                        <input id="av-r-email" name="email" type="email" autocomplete="email" required maxlength="150">
                        <span class="field__err" id="av-r-e-email"></span>
                    </div>
                    <div class="field">
                        <label for="av-r-phone">Phone <small>(optional)</small></label>
                        <input id="av-r-phone" name="phone" type="tel" autocomplete="tel" maxlength="20">
                    </div>
                </div>
                <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <input type="hidden" name="form_start_time" value="">
                <button class="btn-submit" type="submit"><span class="btn-submit__label">Review my result</span></button>
                <p class="pc__privacy">We only use your details to reply about this check. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
                <p class="form__status" role="status" aria-live="polite"></p>
            </form>
        @endif
    </div>
</div>
