{{--
    The AI visibility report, in the order the leading free graders use (verdict, category scores,
    a short priority list, help offered straight after the problems, the detail last):
      1. report header: the site, how AI reads it (with a way to correct it), the score, its word,
         how many checks need work and how many the owner can fix alone, and what that costs them
      2. six area meters, each jumping to its checks
      3. what is costing you customers: the top fixes, tagged "You can do this" / "Needs a developer"
         then "through ChatGPT's eyes": what a machine actually reads on the homepage
      4. the main call to action: a fixed-price fix plan (creates a Lead), or talk it through
         then the fix kit (App\Services\AiVisibility\FixKit): the fixes written out, ready to
         paste, with "send to my developer" (email, WhatsApp) and "save as PDF"
      5. ask them yourself: the questions to put to the assistants
      6. all checks, folded by area
      7. a closing call to action
    Rendered by the server for /run (injected by aivis.js) and for a saved report, so both match.
    Everything that came from the scanned site or the visitor is escaped ({{ }}).
--}}
@php
    $cfg = config('ai-visibility-check');
    $r = $check->result;
    $diy = $cfg['diy'] ?? [];
    $service = $check->serviceWords();
    // quoted like a search, so it reads right whether the service is "plumber" or "plumbing services"
    $who = $service ? '“' . $service . ($check->area ? " in {$check->area}" : '') . '”' : 'a business like yours';
    [$word, $tone, $meaning] = match (true) {
        $check->score >= 80 => ['Strong', 'good', "Your site gives AI assistants most of what they need. Closing the last gaps makes you an easier pick when someone asks for {$who}."],
        $check->score >= 55 => ['Patchy', 'mid', "Assistants can read your site, but they are missing things they rely on. When someone asks for {$who}, each gap is a reason to name someone else."],
        default             => ['Weak', 'low', "When someone asks ChatGPT for {$who}, your site gives it very little to go on, so it is more likely to recommend a competitor."],
    };
    $open = collect($r['checks'])->filter(fn ($c) => $c['status'] !== 'pass');
    $needs = $open->count();
    $selfFix = $open->keys()->intersect($diy)->count();
    $top = array_slice($r['fixes'] ?? [], 0, 3);
    $mark = ['pass' => 'Good', 'warn' => 'Needs work', 'fail' => 'Missing'];
    $band = fn (int $s) => $s >= 80 ? 'good' : ($s >= 50 ? 'mid' : 'low');
    $unknown = array_keys(array_filter(['what you do' => $check->service, 'where you work' => $check->area, 'your business name' => $check->business_name], 'blank'));
    $prompts = $check->prompts();
    $host = parse_url($check->url, PHP_URL_HOST);
    $page = $r['page'] ?? [];
    $kit = \App\Services\AiVisibility\FixKit::for($check);
    $link = route('ai-visibility-check.show', $check);

    // "send to my developer": an email and a WhatsApp message with the link and what to fix first
    $firstFixes = collect($top)->map(fn ($k, $i) => ($i + 1) . '. ' . $cfg['checks'][$k]['label'] . ': ' . $r['checks'][$k]['detail'])->implode("\n");
    $mailBody = "Hi,\n\nI ran a free AI visibility check on {$host}. It scored {$check->score}/100. Could you look at the fixes in the report?"
        . "\n\nThe full report, with ready-to-paste code for each fix (see \"Fix kit\"):\n{$link}"
        . ($firstFixes ? "\n\nWhat to fix first:\n{$firstFixes}" : '') . "\n\nThanks";
    $mailto = 'mailto:?subject=' . rawurlencode("Website fixes for {$host} (AI visibility report)") . '&body=' . rawurlencode($mailBody);
    $whatsapp = 'https://wa.me/?text=' . rawurlencode("Could you look at these website fixes for {$host}? The report has ready-to-paste code for each one: {$link}");
@endphp

<div class="av-res" data-id="{{ $check->id }}" data-url="{{ $check->url }}" data-speed="{{ $check->speed ?? '' }}" data-psi-key="{{ $cfg['pagespeed_key'] }}">

    {{-- 1. the report header --}}
    <header class="av-rep">
        <div class="av-rep__bar">
            <p class="sp-k">AI visibility report · {{ $check->created_at->format('j M Y') }}</p>
            <div class="av-rep__tools">
                <a class="av-link" href="#av-kit">Send to my developer</a>
                <button class="av-link" type="button" data-print>Save as PDF</button>
                <button class="av-link" type="button" data-copy="{{ $link }}">Copy link</button>
                <a class="av-link" href="{{ route('ai-visibility-check') }}" data-again>Check another site</a>
            </div>
        </div>

        <div class="av-rep__grid">
            <div class="av-rep__site">
                <h1 class="av-rep__host">{{ $host }}</h1>

                <div class="av-id">
                    <p class="av-id__k">How AI reads your site</p>
                    <p class="av-id__line">
                        <b @class(['av-id__v', 'av-id__v--none' => blank($check->business_name)])>{{ $check->business_name ?: 'name unclear' }}</b>:
                        <b @class(['av-id__v', 'av-id__v--none' => blank($check->service)])>{{ $service ?: 'service unclear' }}</b>
                        in <b @class(['av-id__v', 'av-id__v--none' => blank($check->area)])>{{ $check->area ?: 'area unclear' }}</b>
                    </p>
                    @if ($unknown)
                        <p class="av-id__note">We could not tell {{ \Illuminate\Support\Arr::join($unknown, ', ', ' or ') }} from your homepage. If we can't, an AI assistant probably can't either.</p>
                    @endif
                    <details class="av-id__fix" @if ($unknown) open @endif>
                        <summary>{{ $unknown ? 'Tell us, and check again' : 'Not right? Change it' }}</summary>
                        <form class="av-redo" id="av-redo" novalidate data-url="{{ $check->url }}">
                            <div class="av-redo__fields">
                                <div class="field"><label for="av-x-service">What you do</label><input id="av-x-service" name="service" type="text" maxlength="100" value="{{ $check->service }}" placeholder="For example: plumber"></div>
                                <div class="field"><label for="av-x-area">Where you work</label><input id="av-x-area" name="area" type="text" maxlength="100" value="{{ $check->area }}" placeholder="For example: Milnerton, Cape Town"></div>
                                <div class="field"><label for="av-x-name">Business name</label><input id="av-x-name" name="name" type="text" maxlength="150" value="{{ $check->business_name }}"></div>
                            </div>
                            <button class="av-btn av-btn--small" type="submit">Check again with these</button>
                            <p class="av-redo__err" role="alert"></p>
                        </form>
                    </details>
                </div>
            </div>

            <div class="av-score av-score--{{ $tone }}">
                <p class="av-score__n">{{ $check->score }}<small>/100</small></p>
                <p class="av-score__w">{{ $word }}</p>
                <p class="av-score__count">
                    @if ($needs)
                        <b>{{ $needs }} of {{ count($r['checks']) }}</b> {{ $needs === 1 ? 'check needs' : 'checks need' }} work{{ $selfFix ? ',' : '' }}
                        @if ($selfFix) <b>{{ $selfFix }}</b> you can fix yourself @endif
                    @else
                        Every check passed
                    @endif
                </p>
            </div>
        </div>

        <p class="av-rep__meaning">{{ $meaning }}</p>

        @if ($check->speed !== null || $cfg['pagespeed_key'])
            <p class="av-speed" id="av-speed">Mobile speed (Google PageSpeed, not in the score): <b data-speed-out>@if ($check->speed !== null){{ $check->speed }}/100 @else measuring, this takes up to a minute… @endif</b></p>
        @endif
    </header>

    {{-- 2. the six areas at a glance --}}
    <nav class="av-meters" aria-label="Scores by area">
        @foreach ($cfg['areas'] as $akey => $area)
            @php $s = $r['areas'][$akey] ?? 0; @endphp
            <a class="av-meter av-meter--{{ $band($s) }}" href="#av-a-{{ $akey }}" style="--v: {{ $s }}%">
                <span class="av-meter__t">{{ $area['t'] }}</span>
                <span class="av-meter__n">{{ $s }}</span>
                <span class="av-meter__bar" aria-hidden="true"></span>
            </a>
        @endforeach
    </nav>

    {{-- 3. what is costing you customers --}}
    @if ($top)
        <section class="av-top" aria-labelledby="av-top-h">
            <div class="av-sec-head">
                <p class="sp-k">Fix these first</p>
                <h2 class="av-sec-h" id="av-top-h">What is costing you customers</h2>
            </div>
            <ol class="av-top__list">
                @foreach ($top as $key)
                    @php $def = $cfg['checks'][$key]; $self = in_array($key, $diy, true); @endphp
                    <li class="av-issue">
                        <div class="av-issue__head">
                            <h3>{{ $def['label'] }}</h3>
                            <span @class(['av-tag', 'av-tag--self' => $self, 'av-tag--dev' => ! $self])>{{ $self ? 'You can do this' : 'Needs a developer' }}</span>
                        </div>
                        <p class="av-issue__found">{{ $r['checks'][$key]['detail'] }}</p>
                        <p class="av-issue__why">{{ $def['why'] }}</p>
                        <p class="av-issue__fix"><b>How to fix it:</b> {{ $def['fix'] }}</p>
                    </li>
                @endforeach
            </ol>
            @if ($needs > count($top))
                <p class="av-top__more">{{ $needs - count($top) }} more {{ $needs - count($top) === 1 ? 'check needs' : 'checks need' }} work. <a class="ln" href="#av-all">See every check</a></p>
            @endif
        </section>
    @endif

    {{-- through ChatGPT's eyes: what a machine actually gets from the homepage --}}
    @if ($page)
        @php
            $bareImgs = $page['images_bare'] ?? 0;
            $thin = ($page['words'] ?? 0) < 150;
            $realTypes = array_values(array_diff($page['types'] ?? [], ['WebPage', 'WebSite', 'BreadcrumbList', 'ListItem', 'ImageObject', 'SearchAction', 'EntryPoint', 'ReadAction', 'PropertyValueSpecification', 'SiteNavigationElement']));
        @endphp
        <section class="av-eyes" aria-labelledby="av-eyes-h">
            <div class="av-sec-head">
                <p class="sp-k">Through ChatGPT's eyes</p>
                <h2 class="av-sec-h" id="av-eyes-h">What an assistant actually reads on your homepage</h2>
            </div>
            <p class="av-eyes__p">Assistants do not see your design, photos or layout. They read the words, headings and labels in your page's code. This is what they get from {{ $host }}.</p>
            <div class="av-eyes__grid">
                <dl class="av-eyes__facts">
                    <div @class(['av-fact', 'av-fact--bad' => $thin])><dt>Words of text</dt><dd>{{ number_format($page['words'] ?? 0) }}</dd>@if ($thin)<p>Very little to go on. Words inside images, sliders and videos do not count.</p>@endif</div>
                    <div @class(['av-fact', 'av-fact--bad' => $bareImgs > 0])><dt>Images</dt><dd>{{ $page['images'] ?? 0 }}@if ($bareImgs) <small>{{ $bareImgs }} with no description</small>@endif</dd>@if ($bareImgs)<p>An assistant cannot see what is in {{ $bareImgs === 1 ? 'it' : 'them' }}. A short description (alt text) on each fixes that.</p>@endif</div>
                    <div @class(['av-fact', 'av-fact--bad' => ! $realTypes])><dt>Labels for machines</dt><dd>{{ $realTypes ? implode(', ', array_slice($realTypes, 0, 4)) : 'None' }}</dd>@unless ($realTypes)<p>Nothing on the page states, in a form machines trust, who you are and where you work.</p>@endunless</div>
                    <div @class(['av-fact', 'av-fact--bad' => ! ($page['phone'] ?? null)])><dt>Phone number</dt><dd>{{ $page['phone'] ?? 'Not found' }}@if (($page['phone'] ?? null) && ! ($page['phone_link'] ?? false)) <small>not tappable</small>@endif</dd></div>
                    <div class="av-fact"><dt>Profiles linked</dt><dd>{{ count($page['profiles'] ?? []) ?: 'None' }}</dd></div>
                </dl>
                <div class="av-doc" role="figure" aria-label="The text an assistant reads">
                    <p class="av-doc__k">What it reads</p>
                    <p class="av-doc__row"><span>Title</span>{{ ($page['title'] ?? '') ?: '(no title)' }}</p>
                    <p class="av-doc__row"><span>Summary</span>{{ ($page['description'] ?? '') ?: '(no summary)' }}</p>
                    <div class="av-doc__outline">
                        <span class="av-doc__lbl">Headings</span>
                        @forelse ($page['outline'] ?? [] as $h)
                            <p class="av-doc__h av-doc__h--{{ $h['level'] }}"><i>H{{ $h['level'] }}</i>{{ $h['text'] }}</p>
                        @empty
                            <p class="av-doc__none">(no headings)</p>
                        @endforelse
                    </div>
                    <div class="av-doc__text">
                        <span class="av-doc__lbl">Text, from the top</span>
                        <p>{{ ($page['text'] ?? '') ?: '(no readable text)' }}</p>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 4. the main call to action, straight after the problems --}}
    <section class="av-plan" id="av-plan" aria-labelledby="av-plan-h">
        @if ($check->lead_id)
            <div class="av-plan__copy">
                <p class="sp-k">Fix plan requested</p>
                <h2 class="av-plan__h" id="av-plan-h">We have this one.</h2>
                <p class="av-plan__p">A fix plan for this report has been requested. We reply within one working day.</p>
            </div>
        @else
            <div class="av-plan__copy">
                <p class="sp-k">{{ $needs ? 'Rather not do it yourself?' : 'Want to go further?' }}</p>
                <h2 class="av-plan__h" id="av-plan-h">{{ $needs ? 'Have us fix '.($needs === 1 ? 'it' : 'these').' for you.' : 'Make sure AI actually names you.' }}</h2>
                <p class="av-plan__p">Send this report to us and get a free fix plan. We look at your site ourselves, not just the scan.</p>
                <ul class="av-plan__get">
                    <li>What we would fix, in what order</li>
                    <li>A fixed price, before any work starts</li>
                    <li>From the founder, within one working day</li>
                </ul>
                <p class="av-plan__alt">Rather talk it through? <a class="ln" href="{{ url('/contact') }}" data-track="aivis_cta_contact">Start a conversation</a> or read <a class="ln" href="{{ url('/services/ai-visibility') }}" data-track="aivis_cta_service">how we do AI visibility</a>.</p>
            </div>
            <form class="form pc__form av-plan__form" id="av-review" novalidate aria-labelledby="av-plan-h" data-action="{{ route('ai-visibility-check.review', $check) }}">
                <div class="field">
                    <label for="av-r-name">Name</label>
                    <input id="av-r-name" name="name" type="text" autocomplete="name" required maxlength="100">
                    <span class="field__err" id="av-r-e-name"></span>
                </div>
                <div class="field">
                    <label for="av-r-email">Email</label>
                    <input id="av-r-email" name="email" type="email" autocomplete="email" required maxlength="150">
                    <span class="field__err" id="av-r-e-email"></span>
                </div>
                <div class="field">
                    <label for="av-r-phone">Phone <small>(optional)</small></label>
                    <input id="av-r-phone" name="phone" type="tel" autocomplete="tel" maxlength="20">
                </div>
                <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <input type="hidden" name="form_start_time" value="">
                <button class="btn-submit" type="submit" data-track="aivis_cta_plan"><span class="btn-submit__label">Get my free fix plan</span></button>
                <p class="pc__privacy">No obligation. We only use your details to reply about this report. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
                <p class="form__status" role="status" aria-live="polite"></p>
            </form>
        @endif
    </section>

    {{-- the fix kit: the actual text and code, filled in, plus "send to my developer" --}}
    <section class="av-kit" id="av-kit" aria-labelledby="av-kit-h">
        <div class="av-kit__head">
            <div class="av-sec-head">
                <p class="sp-k">Fix kit</p>
                <h2 class="av-sec-h" id="av-kit-h">{{ $kit ? 'The fixes, written for you' : 'Nothing to paste' }}</h2>
            </div>
            <div class="av-send">
                <p class="av-send__k">Not the one who edits your site?</p>
                <div class="av-send__go">
                    <a class="av-btn av-btn--small" href="{{ $mailto }}" data-track="aivis_send_email">Email it to my developer</a>
                    <a class="av-chip" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" data-track="aivis_send_whatsapp">WhatsApp</a>
                    <button class="av-chip" type="button" data-print>Save as PDF</button>
                </div>
            </div>
        </div>
        @if ($kit)
            <p class="av-kit__p">Filled in with your details and ready to paste{{ ($page['platform'] ?? null) ? '. Your site is built with ' . $page['platform'] . ', so the steps say where to paste each one there.' : '.' }} Replace anything in [BRACKETS] first.</p>
            <ol class="av-kit__list">
                @foreach ($kit as $i => $item)
                    <li class="av-kit-item">
                        <div class="av-kit-item__head">
                            <h3>{{ $item['title'] }}</h3>
                            <button class="av-chip" type="button" data-copy-from="av-kit-{{ $item['key'] }}">Copy</button>
                        </div>
                        <p class="av-kit-item__fixes">Fixes: {{ collect($item['fixes'])->filter(fn ($k) => ($r['checks'][$k]['status'] ?? 'fail') !== 'pass')->map(fn ($k) => $cfg['checks'][$k]['label'])->implode(', ') }}</p>
                        <pre @class(['av-code', 'av-code--text' => $item['kind'] === 'text'])><code id="av-kit-{{ $item['key'] }}">{{ $item['content'] }}</code></pre>
                        <p class="av-kit-item__where"><b>Where:</b> {{ $item['where'] }}</p>
                        <p class="av-kit-item__note">{{ $item['note'] }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="av-kit__fine">Some fixes are not code: real reviews, a projects page, more text about what you do. Those are in "What is costing you customers" above and in every check below.</p>
        @else
            <p class="av-kit__p">Your site already has everything the kit covers. Any remaining fixes are about content, like reviews and text, and they are listed above.</p>
        @endif
    </section>

    {{-- 5. ask them yourself --}}
    <section class="av-ask" aria-labelledby="av-ask-h">
        <div class="av-sec-head">
            <p class="sp-k">Ask them yourself</p>
            <h2 class="av-sec-h" id="av-ask-h">See what the assistants say about you today.</h2>
        </div>
        <p class="av-ask__p">Ask the questions your customers ask. Copy one, or open it ready to send. Look for whether you are named, who is named instead, and which websites the answer cites.</p>
        @if (blank($check->service) || blank($check->area))
            <p class="av-ask__need">To get the questions your customers ask, tell us what you do and where, under “How AI reads your site” above.</p>
        @endif
        <ul class="av-prompts">
            @foreach ($prompts as $prompt)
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
        <p class="av-ask__fine">Gemini opens empty: the question is copied for you, so paste it in. Answers change from day to day, so ask again after you make changes.</p>
    </section>

    {{-- 6. every check, folded by area --}}
    <section class="av-all" id="av-all" aria-labelledby="av-all-h">
        <div class="av-sec-head">
            <p class="sp-k">The detail</p>
            <h2 class="av-sec-h" id="av-all-h">Every check, by area</h2>
        </div>
        @foreach ($cfg['areas'] as $akey => $area)
            @php
                $s = $r['areas'][$akey] ?? 0;
                $rows = collect($cfg['checks'])->filter(fn ($d) => $d['area'] === $akey);
                $bad = $rows->keys()->filter(fn ($k) => ($r['checks'][$k]['status'] ?? 'fail') !== 'pass')->count();
            @endphp
            <details class="av-area" id="av-a-{{ $akey }}" @if ($s < 50) open @endif>
                <summary class="av-area__head">
                    <span class="av-area__t">{{ $area['t'] }}</span>
                    <span class="av-area__q">{{ $area['q'] }}</span>
                    <span class="av-area__state">{{ $bad ? $bad.' need'.($bad === 1 ? 's' : '').' work' : 'All good' }}</span>
                    <span class="av-area__n av-area__n--{{ $band($s) }}">{{ $s }}</span>
                </summary>
                <ul class="av-checks">
                    @foreach ($rows as $ckey => $def)
                        @php $row = $r['checks'][$ckey] ?? ['status' => 'fail', 'detail' => '']; @endphp
                        <li class="av-check av-check--{{ $row['status'] }}">
                            <p class="av-check__top"><span class="av-check__mark">{{ $mark[$row['status']] }}</span> {{ $def['label'] }}</p>
                            <p class="av-check__detail">{{ $row['detail'] }}</p>
                            @if ($row['status'] !== 'pass')
                                <p class="av-check__fix">{{ $def['fix'] }} <span class="av-check__who">{{ in_array($ckey, $diy, true) ? 'You can do this.' : 'Needs a developer.' }}</span></p>
                            @endif
                            <p class="av-check__why">{{ $def['why'] }}</p>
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
            </details>
        @endforeach
        <p class="av-all__fine">The score measures how well your website sets up what AI assistants and Google rely on: whether they can read it, understand what you do and where, and find reasons to trust you. It is not a ranking, and no one can promise an assistant will name you.</p>
    </section>

    {{-- 7. the closing call to action --}}
    <section class="av-end">
        <h2 class="av-end__h">{{ $needs ? 'Fix it yourself, or have us do it.' : 'Your site is in good shape.' }}</h2>
        <p class="av-end__p">{{ $needs ? 'Everything you need to do it yourself is above. If you would rather hand it over, we will send a fixed-price plan.' : 'Ask the assistants the questions above. If they still name others, we can find out why.' }}</p>
        <div class="av-end__go">
            @unless ($check->lead_id)
                <a class="av-btn" href="#av-plan" data-track="aivis_cta_end">Get my free fix plan <span aria-hidden="true">→</span></a>
            @endunless
            <a class="av-link av-link--light" href="{{ route('ai-visibility-check') }}" data-again>Check again after your changes</a>
        </div>
    </section>
</div>
