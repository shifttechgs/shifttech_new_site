{{--
    /legal: company details (the disclosures in section 43 of the ECT Act) and the terms
    for using the website and for working with ShiftTech.

    The registration and VAT numbers come from CRM > Business Settings (business_setup), so
    they appear here as soon as they are filled in there; a row with no value is left out.
    The location is deliberately "Cape Town, South Africa" only (founder's decision,
    2026-12-11): no street address on the site.

    Specific numbers (deposits, quote validity, payment days, support periods) live in each
    quote, not here: the CRM sets them per quote, so the terms point to the quote rather than
    promise a figure. Update $updated whenever the terms change.

    Layout and styles are the privacy page's (pv-*, work.css PRIVACY); index script:
    redesign/partials/pv-toc.
--}}
@extends('redesign.layout')
@php
    $updated = '11 December 2026';
    $biz = \App\Models\BusinessSetup::query()->first();
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $sections = [
        'company'  => 'Company details',
        'website'  => 'Using this website',
        'work'     => 'Working with us',
        'payment'  => 'Payment',
        'own'      => 'Who owns the work',
        'liability'=> 'Liability',
        'law'      => 'Law and disputes',
        'changes'  => 'Changes',
    ];
    $num = fn (string $id) => str_pad((string) (array_search($id, array_keys($sections)) + 1), 2, '0', STR_PAD_LEFT);
    $details = array_filter([
        'Registered name'     => 'ShiftTech Global Solutions (Pty) Ltd',
        'Trading as'          => 'ShiftTech',
        'Legal form'          => 'Private company, registered in South Africa',
        'Registration number' => $biz?->registration_number,
        'VAT number'          => $biz?->vat_number,
        'Founder'             => 'Prosper Tinarwo',
        'Location'            => 'Cape Town, South Africa',
    ]);
    $arrow = '<span class="wc__arrow" aria-hidden="true"><svg viewBox="0 0 16 16" width="12" height="12"><path d="M4 12 12 4M5.5 4H12v6.5" fill="none" stroke="currentColor" stroke-width="1.8"/></svg></span>';
@endphp

@section('title', 'Legal: company details and terms | ShiftTech')
@section('description', 'ShiftTech Global Solutions company details, and the terms for using this website and for working with us: quotes, payment, ownership and liability.')
@section('body_class', 'pg--privacy')

@section('content')
<article class="sp pv">

    {{-- ============ head ============ --}}
    <header class="pv-head">
        <p class="sp-hero__eb sp-up">Legal<i>/</i>Terms</p>
        <h1 class="pv-head__title sp-lines">{!! $lines(['The fine print.', 'In plain words.']) !!}</h1>
        <p class="pv-head__lead sp-up">Who we are as a company, the rules for using this website, and what you can expect when we work together. If anything here is unclear, ask us before you sign.</p>
        <p class="pv-head__meta sp-up"><span>Last updated {{ $updated }}</span><i>·</i><span>6 minute read</span></p>
    </header>

    {{-- ============ the short version ============ --}}
    <section class="pv-short sp-up" aria-labelledby="pv-short-h">
        <h2 class="sp-k" id="pv-short-h">The short version</h2>
        <ol class="pv-short__list">
            <li><b>Your quote is the deal.</b><span>Price, scope, deposit and dates are in the quote you accept. Where it differs from this page, the quote wins.</span></li>
            <li><b>Pay in full, and it's yours.</b><span>What we build for you belongs to you once it is paid for.</span></li>
            <li><b>Changes are quoted first.</b><span>Nothing extra lands on an invoice without your yes.</span></li>
            <li><b>South African law.</b><span>And your rights under the Consumer Protection Act stay yours.</span></li>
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

            <section class="pv-sec" id="company" aria-labelledby="company-h">
                <header class="pv-sec__h"><i>{{ $num('company') }}</i><h2 id="company-h">Company details</h2></header>
                <p>This website and the services on it are provided by:</p>
                <dl class="pv-share pv-dl">
                    @foreach ($details as $label => $value)
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endforeach
                    <div><dt>Email</dt><dd><a class="ln ln--on" href="mailto:sales@shifttechgs.com">sales@shifttechgs.com</a></dd></div>
                    <div><dt>Phone</dt><dd><a class="ln ln--on" href="tel:+27814303023">+27 81 430 3023</a></dd></div>
                    <div><dt>Website</dt><dd>shifttechgs.com</dd></div>
                </dl>
                <p>We accept legal notices by email at the address above.</p>
            </section>

            <section class="pv-sec" id="website" aria-labelledby="website-h">
                <header class="pv-sec__h"><i>{{ $num('website') }}</i><h2 id="website-h">Using this website</h2></header>
                <div class="pv-rows">
                    <div class="pv-row">
                        <h3>Our content</h3>
                        <div><p>The text, design, images and code on this site belong to ShiftTech unless we say otherwise. You are welcome to read, share links to and quote short parts of it with credit. Please do not copy whole pages or present our work as yours.</p></div>
                    </div>
                    <div class="pv-row">
                        <h3>Accuracy</h3>
                        <div><p>We write our articles and guides carefully, but they are general information, not advice for your situation. Prices and timelines on the site are a guide. The figures that bind us are the ones in your quote.</p></div>
                    </div>
                    <div class="pv-row">
                        <h3>Other websites</h3>
                        <div><p>We link to other sites where they are useful. We do not control them and are not responsible for what they contain.</p></div>
                    </div>
                    <div class="pv-row">
                        <h3>Fair use</h3>
                        <div><p>Please do not try to break into the site, overload it, send spam through its forms or scrape it in bulk. We may block access to anyone who does.</p></div>
                    </div>
                </div>
            </section>

            <section class="pv-sec" id="work" aria-labelledby="work-h">
                <header class="pv-sec__h"><i>{{ $num('work') }}</i><h2 id="work-h">Working with us</h2></header>
                <div class="pv-rows">
                    <div class="pv-row">
                        <h3>Quotes</h3>
                        <div><p>Every project starts with a written quote setting out the scope, price, any deposit and the timeline. A quote is valid until the date shown on it. When you accept it, online or in writing, the quote and these terms together form our agreement. If the two differ, the quote wins.</p></div>
                    </div>
                    <div class="pv-row">
                        <h3>Changes to scope</h3>
                        <div><p>If you want something that is not in the quote, we will tell you what it costs and how it affects the timeline before we do it. Nothing extra is billed without your agreement.</p></div>
                    </div>
                    <div class="pv-row">
                        <h3>What we need from you</h3>
                        <div><p>Most projects depend on your content, feedback, access to accounts and decisions. Timelines assume these arrive when agreed. If they are late, the timeline moves by at least the same amount.</p></div>
                    </div>
                    <div class="pv-row">
                        <h3>Ending a project early</h3>
                        <div><p>Either of us can end a project by written notice. You pay for the work done up to that point, and we hand over everything completed and paid for. Any deposit covers work already started and planning time reserved for you, unless your quote says otherwise.</p></div>
                    </div>
                </div>
            </section>

            <section class="pv-sec" id="payment" aria-labelledby="payment-h">
                <header class="pv-sec__h"><i>{{ $num('payment') }}</i><h2 id="payment-h">Payment</h2></header>
                <p>Prices are in South African rand unless your quote says otherwise. If a quote asks for a deposit, work starts once the deposit is received. Invoices are due by the date shown on them, and you can pay by bank transfer or online through PayPal.</p>
                <p>If an invoice is overdue we will remind you first. If it stays unpaid, we may pause work, and hosting or support we provide, until it is settled. Ongoing services such as hosting or retainers are billed on the schedule in your quote and can be cancelled with the notice it states.</p>
            </section>

            <section class="pv-sec" id="own" aria-labelledby="own-h">
                <header class="pv-sec__h"><i>{{ $num('own') }}</i><h2 id="own-h">Who owns the work</h2></header>
                <ul class="pv-rights">
                    <li><b>Yours</b><span>The designs, content and code we create for you, once paid in full. Your own material, always.</span></li>
                    <li><b>Ours</b><span>Our general tools, code libraries, methods and know-how. You get a permanent licence to use any of it that is part of your project.</span></li>
                    <li><b>Third parties'</b><span>Open source code, fonts, stock images and services stay under their own licences, which we tell you about.</span></li>
                    <li><b>Our portfolio</b><span>We may show the finished work and name you as a client. Ask us not to, and we won't.</span></li>
                </ul>
                <p>Until a project is paid in full, we keep ownership of the work and you use it under a temporary licence.</p>
            </section>

            <section class="pv-sec" id="liability" aria-labelledby="liability-h">
                <header class="pv-sec__h"><i>{{ $num('liability') }}</i><h2 id="liability-h">Liability</h2></header>
                <p>We do our work with care and skill, and we fix defects in what we built that you report within the support period stated in your quote.</p>
                <p>Beyond that, our total liability for any project is limited to the amount you paid us for that project. We are not liable for indirect losses such as lost profits, lost data or business interruption, or for problems caused by third-party services, hosting we do not manage, or changes made by others after handover.</p>
                <p>The website itself is provided as it is, and we are not liable for losses from using it or from relying on its general information.</p>
                <p>Nothing in these terms limits liability that the law does not allow us to limit, or your rights under the Consumer Protection Act where it applies to you.</p>
            </section>

            <section class="pv-sec" id="law" aria-labelledby="law-h">
                <header class="pv-sec__h"><i>{{ $num('law') }}</i><h2 id="law-h">Law and disputes</h2></header>
                <p>These terms are governed by the law of South Africa. If something goes wrong, talk to us first: most problems are solved with one conversation. If we cannot resolve it together, the dispute goes to the courts of South Africa with jurisdiction in the Western Cape.</p>
                <p>How we handle personal information is covered separately in our <a class="ln ln--on" href="{{ url('/privacy') }}">privacy notice</a>.</p>
            </section>

            <section class="pv-sec" id="changes" aria-labelledby="changes-h">
                <header class="pv-sec__h"><i>{{ $num('changes') }}</i><h2 id="changes-h">Changes to these terms</h2></header>
                <p>We may update these terms and will change the date at the top when we do. A project already under way stays on the terms that applied when you accepted its quote.</p>
            </section>

        </div>
    </div>

    {{-- ============ closing ============ --}}
    <section class="sp-ask">
        <div class="sp-ask__in">
            <p class="sp-k sp-up">Before you sign</p>
            <h2 class="sp-ask__h sp-lines">{!! $lines(['Something here', 'not sit right?']) !!}</h2>
            <p class="sp-ask__p sp-up">Ask. We would rather talk it through before a project than argue about it after.</p>
            <div class="sp-ask__row sp-up">
                <a class="sp-ask__btn" href="mailto:sales@shifttechgs.com?subject=Question%20about%20your%20terms" data-track="legal_email"><span>email us</span>{!! $arrow !!}</a>
                <a class="ln sp-ask__ln" href="tel:+27814303023">+27 81 430 3023</a>
            </div>
        </div>
    </section>

</article>
@endsection

@push('scripts')
@include('redesign.partials.pv-toc')
@endpush
