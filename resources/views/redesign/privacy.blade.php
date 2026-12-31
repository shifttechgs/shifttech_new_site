{{--
    /privacy: the POPIA privacy notice.

    Keep it in step with what the code actually does: if a form field, cookie or outside
    service is added or removed, update the matching section here and $updated.

    Layout: a line-mask title (work.js plays .pv-head on load, like the service heroes),
    "the short version" on a flat deep-green panel, then a sticky numbered index beside the
    sections on desktop (a swipeable chip strip on phones). The index lights the section
    being read (script at the bottom). Styles: public/redesign/v2/work.css (PRIVACY).
--}}
@extends('redesign.layout')
@php
    $updated = '30 December 2026';
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $sections = [
        'who'      => 'Who we are',
        'collect'  => 'What we collect',
        'cookies'  => 'Cookies',
        'sharing'  => 'Who we share it with',
        'keep'     => 'How long we keep it',
        'protect'  => 'How we protect it',
        'rights'   => 'Your rights',
        'changes'  => 'Changes',
    ];
    $num = fn (string $id) => str_pad((string) (array_search($id, array_keys($sections)) + 1), 2, '0', STR_PAD_LEFT);
    $arrow = '<span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>';
@endphp

@section('title', 'Privacy notice | ShiftTech')
@section('description', 'What personal information ShiftTech collects through this website, why, who it is shared with, and how to see, correct or delete it.')
@section('body_class', 'pg--privacy')

@section('content')
<article class="sp pv">

    {{-- ============ head ============ --}}
    <header class="pv-head">
        <p class="sp-hero__eb sp-up">Legal<i>/</i>POPIA</p>
        <h1 class="pv-head__title sp-lines">{!! $lines(['Privacy notice.', 'Plainly put.']) !!}</h1>
        <p class="pv-head__lead sp-up">What we collect when you use this website, why we collect it, and what you can ask us to do with it. Written to meet South Africa's Protection of Personal Information Act.</p>
        <p class="pv-head__meta sp-up"><span>Last updated {{ $updated }}</span><i>·</i><span>5 minute read</span></p>
    </header>

    {{-- ============ the short version ============ --}}
    <section class="pv-short sp-up" aria-labelledby="pv-short-h">
        <h2 class="sp-k" id="pv-short-h">The short version</h2>
        <ol class="pv-short__list">
            <li><b>We only use your details to reply.</b><span>And, if we work together, to deliver and bill the work.</span></li>
            <li><b>We never sell them.</b><span>Or share them for anyone else's marketing.</span></li>
            <li><b>Three cookies.</b><span>Two keep the site working. One counts visits, and only with your consent.</span></li>
            <li><b>Ask, and we delete it.</b><span>Or show you, or correct it. Free, within 30 days.</span></li>
        </ol>
    </section>

    <div class="pv-wrap">

        {{-- ============ index ============ --}}
        <nav class="pv-toc" aria-label="On this page">
            <p class="sp-k">On this page</p>
            <ol>
                @foreach ($sections as $id => $label)
                    <li><a href="#{{ $id }}" data-pv="{{ $id }}"><i>{{ $num($id) }}</i>{{ $label }}</a></li>
                @endforeach
            </ol>
        </nav>

        <div class="pv-body">

            <section class="pv-sec" id="who" aria-labelledby="who-h">
                <header class="pv-sec__h"><i>{{ $num('who') }}</i><h2 id="who-h">Who we are</h2></header>
                <p>This website is run by ShiftTech Global Solutions (Pty) Ltd ("ShiftTech", "we"), based in Milnerton, Western Cape, South Africa. We are the responsible party for the personal information described here.</p>
                <div class="pv-card">
                    <p class="sp-k">Information officer</p>
                    <p class="pv-card__name">Prosper Tinarwo, founder</p>
                    <p class="pv-card__links"><a class="ln" href="mailto:sales@shifttechgs.com">sales@shifttechgs.com</a><a class="ln" href="tel:+27814303023">+27 81 430 3023</a></p>
                </div>
            </section>

            <section class="pv-sec" id="collect" aria-labelledby="collect-h">
                <header class="pv-sec__h"><i>{{ $num('collect') }}</i><h2 id="collect-h">What we collect, and why</h2></header>
                <div class="pv-rows">
                    <div class="pv-row">
                        <h3>When you contact us</h3>
                        <div>
                            <p>The contact form and the free audit form ask for your name and email address. The contact form can also take your phone number, company, the services you are interested in, a budget range and a message. We also record the IP address the form was sent from.</p>
                            <p class="pv-why"><b>Why</b> To reply to you, prepare a quote if you ask for one, and keep a record of the conversation. The IP address is used only to block spam and abuse.</p>
                        </div>
                    </div>
                    <div class="pv-row">
                        <h3>When you take the potential check</h3>
                        <div>
                            <p>Your answers, the result, your name and email address, and your phone number and company if you give them.</p>
                            <p class="pv-why"><b>Why</b> To reply to you about your result.</p>
                        </div>
                    </div>
                    <div class="pv-row">
                        <h3>When you run the AI visibility check</h3>
                        <div>
                            <p>The website address, business name, service and area you enter, what our check read from that website's public homepage, the result, and your IP address. Your browser also asks Google PageSpeed Insights to measure the site's speed, so Google receives the website address. If you ask for a review, your name, email address and phone number if you give it.</p>
                            <p class="pv-why"><b>Why</b> To show you the result, let you come back to it with its link, and reply if you ask for a review. The IP address is used only to limit how many checks one connection can run. Results are deleted after {{ config('ai-visibility-check.keep_days') }} days unless you asked for a review.</p>
                        </div>
                    </div>
                    <div class="pv-row">
                        <h3>When you fill in our discovery questionnaire</h3>
                        <div>
                            <p>Your answers about your business, the problem you want to fix, your figures, budget and timing, and when you started and finished. You only see it if we send you a personal link. No analytics or outside services run on those pages.</p>
                            <p class="pv-why"><b>Why</b> To prepare for our conversation and suggest a next step. A person on our team always makes the recommendation. Questionnaires that are never finished are deleted {{ config('discovery.retention.unfinished_days') }} days after the link expires.</p>
                        </div>
                    </div>
                    <div class="pv-row">
                        <h3>When you become a client</h3>
                        <div>
                            <p>Your contact details, quotes, invoices, project notes and payment records. Online payments are handled by PayPal: your card or bank details go to PayPal directly and never reach us. We only receive confirmation that a payment was made.</p>
                            <p class="pv-why"><b>Why</b> To deliver the work, bill for it, and meet our tax and accounting obligations.</p>
                        </div>
                    </div>
                    <div class="pv-row">
                        <h3>When you browse the site</h3>
                        <div>
                            <p>Only if you accept statistics in the cookie popup, Google Analytics records the pages you view, how you arrived, your rough location (country and city) and the type of device and browser you use. It does not tell us who you are.</p>
                            <p class="pv-why"><b>Why</b> To count visits, see which pages are useful, and improve the site.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="pv-sec" id="cookies" aria-labelledby="cookies-h">
                <header class="pv-sec__h"><i>{{ $num('cookies') }}</i><h2 id="cookies-h">Cookies</h2></header>
                <p>Cookies are small files your browser stores for a website. This site sets three.</p>
                <table class="pv-tbl">
                    <thead><tr><th scope="col">Cookie</th><th scope="col">What it does</th><th scope="col">Lasts</th></tr></thead>
                    <tbody>
                        <tr>
                            <th scope="row"><code>shifttech-session</code><span class="pv-tag">Necessary</span></th>
                            <td>Keeps track of your visit, for example so a form you are filling in works across pages.</td>
                            <td>2 hours idle</td>
                        </tr>
                        <tr>
                            <th scope="row"><code>XSRF-TOKEN</code><span class="pv-tag">Necessary</span></th>
                            <td>Proves a form was sent from this website and not from another site pretending to be you.</td>
                            <td>2 hours</td>
                        </tr>
                        <tr>
                            <th scope="row"><code>_ga</code>, <code>_ga_*</code><span class="pv-tag pv-tag--an">Analytics</span></th>
                            <td>Set by Google Analytics to tell one visit from another.</td>
                            <td>Up to 2 years</td>
                        </tr>
                    </tbody>
                </table>
                <p>The two necessary cookies are always set, because the site and its forms cannot work without them. The Google Analytics cookies are only set if you choose <b>Accept all</b>, or turn on <b>Statistics</b> under <b>Settings</b>, in the cookie popup. Choose <b>Only necessary</b> and Google Analytics is never loaded. Your choice is remembered in your browser for 12 months, then we ask again.</p>
                <p><a class="ln ln--on" href="#cookies" data-consent-open>Change your cookie settings</a> at any time. Turning statistics off deletes the Google Analytics cookies. You can also block or delete cookies in your browser settings. Google also offers a <a class="ln ln--on" href="https://tools.google.com/dlpage/gaoptout" rel="noopener" target="_blank">browser add-on that opts you out of Google Analytics</a> on every site.</p>
            </section>

            <section class="pv-sec" id="sharing" aria-labelledby="sharing-h">
                <header class="pv-sec__h"><i>{{ $num('sharing') }}</i><h2 id="sharing-h">Who we share it with</h2></header>
                <p>We do not sell your information or share it for anyone else's marketing. We only pass it to the services we need to run the business.</p>
                <ul class="pv-share">
                    <li><b>Web hosting</b><span>Stores the website and its database.</span></li>
                    <li><b>Email</b><span>Carries the messages between us.</span></li>
                    <li><b>Google</b><span>Website analytics. May process data outside South Africa.</span></li>
                    <li><b>PayPal</b><span>Only if you pay an invoice online. May process data outside South Africa.</span></li>
                </ul>
                <p>Google and PayPal are bound by their own privacy terms and data protection agreements. We may also disclose information if the law requires it.</p>
            </section>

            <section class="pv-sec" id="keep" aria-labelledby="keep-h">
                <header class="pv-sec__h"><i>{{ $num('keep') }}</i><h2 id="keep-h">How long we keep it</h2></header>
                <p>We keep enquiries for as long as the conversation is active and for a reasonable time afterwards in case you come back to us. Client records, invoices and payment records are kept for as long as tax and company law requires. When we no longer need information, we delete it.</p>
            </section>

            <section class="pv-sec" id="protect" aria-labelledby="protect-h">
                <header class="pv-sec__h"><i>{{ $num('protect') }}</i><h2 id="protect-h">How we protect it</h2></header>
                <p>The site only runs over an encrypted connection (HTTPS). Our client records sit in a system only our team can sign in to, and forms are protected against automated spam and abuse. No system is perfectly secure, but if a breach ever affected your information we would tell you and the Information Regulator, as POPIA requires.</p>
            </section>

            <section class="pv-sec" id="rights" aria-labelledby="rights-h">
                <header class="pv-sec__h"><i>{{ $num('rights') }}</i><h2 id="rights-h">Your rights</h2></header>
                <p>Under POPIA you can ask us to:</p>
                <ul class="pv-rights">
                    <li><b>See it</b><span>Tell you what personal information we hold about you.</span></li>
                    <li><b>Correct it</b><span>Fix it if it is wrong or out of date.</span></li>
                    <li><b>Delete it</b><span>Where we have no legal reason to keep it.</span></li>
                    <li><b>Stop using it</b><span>For a particular purpose, such as follow-up emails.</span></li>
                </ul>
                <p>Email <a class="ln ln--on" href="mailto:sales@shifttechgs.com">sales@shifttechgs.com</a> with your request. We will reply within 30 days and there is no charge.</p>
                <p>If you are unhappy with how we have handled your information, you can complain to the <a class="ln ln--on" href="https://inforegulator.org.za" rel="noopener" target="_blank">Information Regulator of South Africa</a>. We would appreciate the chance to fix it first.</p>
            </section>

            <section class="pv-sec" id="changes" aria-labelledby="changes-h">
                <header class="pv-sec__h"><i>{{ $num('changes') }}</i><h2 id="changes-h">Changes to this notice</h2></header>
                <p>If we change how we use personal information, we will update this page and the date at the top.</p>
            </section>

        </div>
    </div>

    {{-- ============ closing ============ --}}
    <section class="sp-ask">
        <div class="sp-ask__in">
            <p class="sp-k sp-up">Your data</p>
            <h2 class="sp-ask__h sp-lines">{!! $lines(['Questions about', 'your details?']) !!}</h2>
            <p class="sp-ask__p sp-up">Ask what we hold, or ask us to delete it. One email is enough, and a person replies.</p>
            <div class="sp-ask__row sp-up">
                <a class="sp-ask__btn" href="mailto:sales@shifttechgs.com?subject=Privacy%20request" data-track="privacy_email"><span>email us</span>{!! $arrow !!}</a>
                <a class="ln sp-ask__ln" href="tel:+27814303023">+27 81 430 3023</a>
            </div>
        </div>
    </section>

</article>
@endsection

@push('scripts')
@include('redesign.partials.pv-toc')
@endpush
