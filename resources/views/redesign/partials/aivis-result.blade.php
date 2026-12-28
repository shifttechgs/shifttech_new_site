{{--
    The AI visibility report: a header, then a tabbed workspace, so the visitor reads one thing at
    a time instead of scrolling through everything.
      header: the site, how AI reads it (correctable), the verdict, and the read-out: a ring of
        20 ticks, one per check, grouped by area and coloured by result, around the score; plus
        the six areas, each opening its checks
      tabs: Fix first (the top fixes) | What AI reads (through an assistant's eyes) | Fix kit (the
        fixes written out, App\Services\AiVisibility\FixKit, with send to my developer) |
        All checks (one area at a time) | Ask AI yourself
      beside the tabs (sticky on wide screens): the fix-plan call to action, which creates a Lead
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
        $check->score >= 80 => ['In good shape', 'good', "Your site gives AI assistants most of what they need. Closing the last gaps makes you an easier pick when someone asks for {$who}."],
        $check->score >= 55 => ['Some gaps', 'mid', "Assistants can read your site, but they are missing things they rely on. When someone asks for {$who}, each gap is a reason to name someone else."],
        default             => ['Needs work', 'low', "When someone asks an AI assistant for {$who}, your site gives it very little to go on, so it is more likely to recommend a competitor."],
    };
    $open = collect($r['checks'])->filter(fn ($c) => $c['status'] !== 'pass');
    $needs = $open->count();
    $selfFix = $open->keys()->intersect($diy)->count();
    $top = array_slice($r['fixes'] ?? [], 0, 3);
    $mark = ['pass' => 'Good', 'warn' => 'Partly there', 'fail' => 'Missing'];
    $band = fn (int $s) => $s >= 80 ? 'good' : ($s >= 50 ? 'mid' : 'low');
    $unknown = array_keys(array_filter(['what you do' => $check->service, 'where you work' => $check->area, 'your business name' => $check->business_name], 'blank'));
    $prompts = $check->prompts();
    $host = preg_replace('/^www\./i', '', (string) parse_url($check->url, PHP_URL_HOST));
    $page = $r['page'] ?? [];
    $kit = \App\Services\AiVisibility\FixKit::for($check);
    $link = route('ai-visibility-check.show', $check);

    // "send to my developer": an email and a WhatsApp message with the link and what to fix first
    $firstFixes = collect($top)->map(fn ($k, $i) => ($i + 1) . '. ' . $cfg['checks'][$k]['label'] . ': ' . $r['checks'][$k]['detail'])->implode("\n");
    $mailBody = "Hi,\n\nI ran a free AI visibility check on {$host}. It scored {$check->score}/100. Could you look at the fixes in the report?"
        . "\n\nThe full report, with ready-to-paste code for each fix (see \"Fix kit\"):\n{$link}"
        . ($firstFixes ? "\n\nWhat to fix first:\n{$firstFixes}" : '') . "\n\nThanks";
    $mailto = 'mailto:?subject=' . rawurlencode("Website fixes for {$host} (AI visibility report)") . '&body=' . rawurlencode($mailBody);
    // the read-out ring (App\Services\AiVisibility\Ring), each tick coloured by its check's result
    $ring = array_map(fn ($t) => $t + ['status' => $r['checks'][$t['key']]['status'] ?? 'fail'], \App\Services\AiVisibility\Ring::ticks());
    $worstArea = collect($r['areas'] ?? [])->sort()->keys()->first() ?? array_key_first($cfg['areas']);
    $whatsapp = 'https://wa.me/?text=' . rawurlencode("Could you look at these website fixes for {$host}? The report has ready-to-paste code for each one: {$link}");
@endphp

<div class="av-res" data-id="{{ $check->id }}" data-url="{{ $check->url }}" data-speed="{{ $check->speed ?? '' }}" data-psi-key="{{ $cfg['pagespeed_key'] }}">

    {{-- the header: who we think you are, the verdict, and the read-out --}}
    <header class="av-rep">
        <div class="av-rep__site">
            <p class="av-rep__date sp-k">AI visibility report, {{ $check->created_at->format('j M Y') }}</p>
            <h1 class="av-rep__host" style="--len: {{ max(8, mb_strlen($host)) }}">{{ $host }}</h1>

            <div class="av-id">
                <p class="av-id__k sp-k">How AI reads your site</p>
                <p class="av-id__line">
                    <b @class(['av-id__v', 'av-id__v--none' => blank($check->business_name)])>{{ $check->business_name ?: 'name unclear' }}</b>,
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

            <p class="av-rep__meaning">{{ $meaning }}</p>

            @if ($check->speed !== null || $cfg['pagespeed_key'])
                <p class="av-speed" id="av-speed">Mobile speed (Google PageSpeed, not in the score): <b data-speed-out>@if ($check->speed !== null){{ $check->speed }}/100 @else measuring, this takes up to a minute… @endif</b></p>
            @endif

            <span class="av-rep__fill" aria-hidden="true"></span>
            <div class="av-rep__tools">
                <button class="av-tool av-tool--main" type="button" data-tab-go="kit"><span>Send to my developer</span><i class="av-go__ic" aria-hidden="true"></i></button>
                <button class="av-tool" type="button" data-copy="{{ $link }}">Copy link</button>
                <button class="av-tool" type="button" data-print>Save as PDF</button>
                <a class="av-tool" href="{{ route('ai-visibility-check') }}" data-again>Check another site</a>
            </div>
        </div>

        <div class="av-read av-read--{{ $tone }}">
            <figure class="av-ring" aria-label="Score {{ $check->score }} out of 100, {{ $word }}. {{ $needs }} of {{ count($r['checks']) }} checks need work.">
                <svg viewBox="0 0 220 220" aria-hidden="true">
                    @foreach ($ring as $t)
                        <path class="av-tick av-tick--{{ $t['status'] }}" d="{{ $t['d'] }}" pathLength="1" style="--i: {{ $t['i'] }}" data-label="{{ $t['label'] }}" data-status="{{ $t['status'] }}" data-mark="{{ $mark[$t['status']] }}" data-area="{{ $t['area'] }}"></path>
                    @endforeach
                </svg>
                <figcaption class="av-ring__mid">
                    <span class="av-ring__n" data-count="{{ $check->score }}">{{ $check->score }}</span>
                    <span class="av-ring__w">{{ $word }}</span>
                    {{-- what a hovered mark, colour or area is (aivis.js) --}}
                    <span class="av-ring__tip" aria-hidden="true"></span>
                </figcaption>
            </figure>
            <p class="av-read__count">
                @if ($needs)
                    <b>{{ $needs }} of {{ count($r['checks']) }}</b> {{ $needs === 1 ? 'check needs' : 'checks need' }} work{{ $selfFix ? ',' : '.' }}
                    @if ($selfFix) <b>{{ $selfFix }}</b> you can fix yourself. @endif
                @else
                    Every check passed.
                @endif
            </p>
            <ul class="av-areas" aria-label="Scores by area">
                @foreach ($cfg['areas'] as $akey => $area)
                    @php $s = $r['areas'][$akey] ?? 0; @endphp
                    <li>
                        <button class="av-ar av-ar--{{ $band($s) }}" type="button" data-area-go="{{ $akey }}" style="--v: {{ $s }}%">
                            <span class="av-ar__t">{{ $area['t'] }}</span>
                            <span class="av-ar__bar" aria-hidden="true"><i></i></span>
                            <span class="av-ar__n">{{ $s }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            {{-- hints: what the score, its word and the marks mean, and that the areas open their checks --}}
            <div class="av-read__hint">
                <p>Your score is out of 100.
                    <span @class(['is-on' => $tone === 'good'])>80 and up is in good shape</span>,
                    <span @class(['is-on' => $tone === 'mid'])>55 to 79 has some gaps</span>,
                    <span @class(['is-on' => $tone === 'low'])>under 55 needs work</span>.</p>
                <p>Each mark around it is one of the {{ count($r['checks']) }} checks: <b class="av-hint--pass" data-peek="pass">green</b> passed, <b class="av-hint--warn" data-peek="warn">amber</b> is partly there, <b class="av-hint--fail" data-peek="fail">red</b> is missing. Point at a mark or a colour to see what it is, and tap an area to see its checks.</p>
            </div>
        </div>
    </header>

    {{-- the workspace: one tab at a time, with the fix plan beside it --}}
    @php
        $tabs = array_filter([
            'fix'    => $top ? ['Fix first', count($top)] : null,
            'reads'  => $page ? ['What AI reads', null] : null,
            'kit'    => ['Fix kit', count($kit) ?: null],
            'checks' => ['All checks', $needs ?: null],
            'ask'    => ['Ask AI yourself', null],
        ]);
        $first = array_key_first($tabs);
    @endphp
    <div class="av-work">
        <div class="av-main">
            <div class="av-tabs" role="tablist" aria-label="Report sections">
                @foreach ($tabs as $tkey => [$tlabel, $tn])
                    <button class="av-tab" role="tab" type="button" id="av-t-{{ $tkey }}" aria-controls="av-p-{{ $tkey }}" aria-selected="{{ $tkey === $first ? 'true' : 'false' }}" tabindex="{{ $tkey === $first ? '0' : '-1' }}" data-tab="{{ $tkey }}">
                        {{ $tlabel }}@if ($tn)<span class="av-tab__n">{{ $tn }}</span>@endif
                    </button>
                @endforeach
                <span class="av-tabs__ink" aria-hidden="true"></span>
            </div>

            @if ($top)
                <section class="av-panel" role="tabpanel" id="av-p-fix" aria-labelledby="av-t-fix" tabindex="0" @if ($first !== 'fix') hidden @endif>
                    <h2 class="av-panel__h">What is costing you customers</h2>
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
                    <p class="av-panel__next">
                        @if ($kit)<button class="av-link" type="button" data-tab-go="kit">Get the code for these fixes</button>@endif
                        @if ($needs > count($top))<button class="av-link" type="button" data-tab-go="checks">{{ $needs - count($top) }} more {{ $needs - count($top) === 1 ? 'check needs' : 'checks need' }} work</button>@endif
                    </p>
                </section>
            @endif

            @if ($page)
                @php
                    $bareImgs = $page['images_bare'] ?? 0;
                    $thin = ($page['words'] ?? 0) < 150;
                    $realTypes = array_values(array_diff($page['types'] ?? [], ['WebPage', 'WebSite', 'BreadcrumbList', 'ListItem', 'ImageObject', 'SearchAction', 'EntryPoint', 'ReadAction', 'PropertyValueSpecification', 'SiteNavigationElement']));
                @endphp
                <section class="av-panel" role="tabpanel" id="av-p-reads" aria-labelledby="av-t-reads" tabindex="0" @if ($first !== 'reads') hidden @endif>
                    <h2 class="av-panel__h">What an assistant reads on your homepage</h2>
                    <p class="av-panel__p">Assistants don't see your design, photos or layout. They read the words, headings and labels in your page's code. This is what they get from {{ $host }}.</p>
                    <div class="av-eyes__grid">
                        <dl class="av-eyes__facts">
                            <div @class(['av-fact', 'av-fact--bad' => $thin])><dt>Words of text</dt><dd>{{ number_format($page['words'] ?? 0) }}</dd>@if ($thin)<p>Very little to go on. Words inside images, sliders and videos do not count.</p>@endif</div>
                            <div @class(['av-fact', 'av-fact--bad' => $bareImgs > 0])><dt>Images</dt><dd>{{ $page['images'] ?? 0 }}@if ($bareImgs) <small>{{ $bareImgs }} with no description</small>@endif</dd>@if ($bareImgs)<p>An assistant cannot see what is in {{ $bareImgs === 1 ? 'it' : 'them' }}. A short description (alt text) on each fixes that.</p>@endif</div>
                            <div @class(['av-fact', 'av-fact--bad' => ! $realTypes])><dt>Labels for machines</dt><dd>{{ $realTypes ? implode(', ', array_slice($realTypes, 0, 4)) : 'None' }}</dd>@unless ($realTypes)<p>Nothing on the page states, in a form machines trust, who you are and where you work.</p>@endunless</div>
                            <div @class(['av-fact', 'av-fact--bad' => ! ($page['phone'] ?? null)])><dt>Phone number</dt><dd>{{ $page['phone'] ?? 'Not found' }}@if (($page['phone'] ?? null) && ! ($page['phone_link'] ?? false)) <small>not tappable</small>@endif</dd></div>
                            <div class="av-fact"><dt>Profiles linked</dt><dd>{{ count($page['profiles'] ?? []) ?: 'None' }}</dd></div>
                        </dl>
                        <div class="av-doc" role="figure" aria-label="The text an assistant reads">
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

            <section class="av-panel" role="tabpanel" id="av-p-kit" aria-labelledby="av-t-kit" tabindex="0" @if ($first !== 'kit') hidden @endif>
                <h2 class="av-panel__h">{{ $kit ? 'The fixes, written for you' : 'Nothing to paste' }}</h2>
                <div class="av-send">
                    <p class="av-send__k">Not the one who edits your site? Send them this report.</p>
                    <div class="av-send__go">
                        <a class="av-btn av-btn--small" href="{{ $mailto }}" data-track="aivis_send_email">Email it to my developer</a>
                        <a class="av-chip" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" data-track="aivis_send_whatsapp">Send on WhatsApp</a>
                        <button class="av-chip" type="button" data-print>Save as PDF</button>
                    </div>
                </div>
                @if ($kit)
                    <p class="av-panel__p">Filled in with your details and ready to paste{{ ($page['platform'] ?? null) ? '. Your site is built with ' . $page['platform'] . ', so the steps say where to paste each one there.' : '.' }} Replace anything in [BRACKETS] first.</p>
                    <div class="av-kit__list">
                        @foreach ($kit as $i => $item)
                            <details class="av-kit-item" name="av-kit" @if ($i === 0) open @endif>
                                <summary class="av-kit-item__head">
                                    <span class="av-kit-item__t">{{ $item['title'] }}</span>
                                    <span class="av-kit-item__fixes">{{ collect($item['fixes'])->filter(fn ($k) => ($r['checks'][$k]['status'] ?? 'fail') !== 'pass')->map(fn ($k) => $cfg['checks'][$k]['label'])->implode(', ') }}</span>
                                </summary>
                                <div class="av-kit-item__body">
                                    <div class="av-code-wrap">
                                        <pre @class(['av-code', 'av-code--text' => $item['kind'] === 'text'])><code id="av-kit-{{ $item['key'] }}">{{ $item['content'] }}</code></pre>
                                        <button class="av-copy" type="button" data-copy-from="av-kit-{{ $item['key'] }}">Copy</button>
                                    </div>
                                    <p class="av-kit-item__where"><b>Where:</b> {{ $item['where'] }}</p>
                                    <p class="av-kit-item__note">{{ $item['note'] }}</p>
                                </div>
                            </details>
                        @endforeach
                    </div>
                    <p class="av-panel__fine">Some fixes aren't code: real reviews, a projects page, more text about what you do. Those are under Fix first and All checks.</p>
                @else
                    <p class="av-panel__p">Your site already has everything the kit covers. Any remaining fixes are about content, like reviews and text.</p>
                @endif
            </section>

            <section class="av-panel" role="tabpanel" id="av-p-checks" aria-labelledby="av-t-checks" tabindex="0" @if ($first !== 'checks') hidden @endif>
                <h2 class="av-panel__h">Every check, one area at a time</h2>
                <div class="av-filter" role="group" aria-label="Choose an area">
                    @foreach ($cfg['areas'] as $akey => $area)
                        @php $s = $r['areas'][$akey] ?? 0; @endphp
                        <button class="av-filter__b av-filter__b--{{ $band($s) }}" type="button" data-area="{{ $akey }}" aria-pressed="{{ $akey === $worstArea ? 'true' : 'false' }}">{{ $area['t'] }} <span>{{ $s }}</span></button>
                    @endforeach
                </div>
                @foreach ($cfg['areas'] as $akey => $area)
                    @php $rows = collect($cfg['checks'])->filter(fn ($d) => $d['area'] === $akey); @endphp
                    <div class="av-area" id="av-a-{{ $akey }}" data-area-panel="{{ $akey }}" @if ($akey !== $worstArea) hidden @endif>
                        <p class="av-area__q">{{ $area['q'] }}</p>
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
                            <p class="av-crawlers" aria-label="AI crawlers, allowed or blocked">
                                @foreach ($r['crawlers'] as $bot => $ok)
                                    <span class="av-crawler av-crawler--{{ $ok ? 'ok' : 'no' }}" title="{{ $cfg['crawlers'][$bot] ?? $bot }}">{{ $bot }} {{ $ok ? 'allowed' : 'blocked' }}</span>
                                @endforeach
                            </p>
                        @endif
                    </div>
                @endforeach
                <p class="av-panel__fine">The score measures how well your website sets up what AI assistants and Google rely on: whether they can read it, understand what you do and where, and find reasons to trust you. It is not a ranking, and no one can promise an assistant will name you.</p>
            </section>

            <section class="av-panel" role="tabpanel" id="av-p-ask" aria-labelledby="av-t-ask" tabindex="0" @if ($first !== 'ask') hidden @endif>
                <h2 class="av-panel__h">See what the assistants say about you today</h2>
                <p class="av-panel__p">Ask the questions your customers ask. Look for whether you're named, who is named instead, and which websites the answer cites.</p>
                @if (blank($check->service) || blank($check->area))
                    <p class="av-ask__need">To get the questions your customers ask, tell us what you do and where, under "How AI reads your site".</p>
                @endif
                <ul class="av-prompts">
                    @foreach ($prompts as $prompt)
                        <li class="av-prompt">
                            <p class="av-prompt__q">“{{ $prompt }}”</p>
                            <div class="av-prompt__go">
                                <button class="av-chip" type="button" data-copy="{{ $prompt }}">Copy</button>
                                @foreach ($cfg['assistants'] as $akey => $as)
                                    <a class="av-chip" href="{{ str_replace(':q', rawurlencode($prompt), $as['url']) }}" target="_blank" rel="noopener noreferrer" @if (! str_contains($as['url'], ':q')) data-copy-first="{{ $prompt }}" @endif data-track="aivis_ask_{{ $akey }}">Ask {{ $as['name'] }}</a>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
                <p class="av-panel__fine">Gemini opens empty: the question is copied for you, so paste it in. Answers change from day to day, so ask again after you make changes.</p>
            </section>
        </div>

        <aside class="av-plan" id="av-plan" aria-labelledby="av-plan-h">
            @if ($check->lead_id)
                <h2 class="av-plan__h" id="av-plan-h">We have this one.</h2>
                <p class="av-plan__p">A fix plan for this report has been requested. We reply within one working day.</p>
            @else
                <h2 class="av-plan__h" id="av-plan-h">{{ $needs ? 'Rather have us fix '.($needs === 1 ? 'it' : 'these').'?' : 'Make sure AI names you.' }}</h2>
                <p class="av-plan__p">Send us this report for a free fix plan: what we'd fix, in what order, and a fixed price. From the founder, within one working day.</p>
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
                <p class="av-plan__alt">Rather talk first? <a class="ln" href="{{ url('/contact') }}" data-track="aivis_cta_contact">Start a conversation</a> or read <a class="ln" href="{{ url('/services/ai-visibility') }}" data-track="aivis_cta_service">how we do AI visibility</a>.</p>
            @endif
        </aside>
    </div>
</div>
