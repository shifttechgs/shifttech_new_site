{{--
    /contact in the redesign: the header, then the form (the home page's contact form, with company
    and budget added) beside the ways to talk to the founder, a client's word and the offices, then
    the questions. The form posts to /contact/submit through redesign.js (#ct-form), so every
    enquiry lands in the CRM as a Lead, as before.
    Styles: work.css (INNER PAGES: CONTACT). Motion: work.js (service block).
--}}
@extends('redesign.layout')

@php
    $lines = fn (array $ls) => collect($ls)->map(fn ($l, $i) => '<span class="sp-ln"><span style="--i: ' . $i . '">' . e($l) . '</span></span>')->implode(' ');
    $wa = 'https://wa.me/27814303023?text=' . rawurlencode("Hi ShiftTech, I'd like to talk about a project.");
    $budgets = \App\Http\Controllers\ContactsController::budgetOptions();   // shared with the home page form and the lead email
    $faqs = [
        ['q' => 'How quickly can you start on my project?', 'a' => 'We typically begin discovery within 48 hours of signing. For MVPs we can have a working prototype in 1 to 2 weeks. Larger projects follow a phased approach with clear milestones, so you see progress from the first week.'],
        ['q' => "What's included in your pricing?", 'a' => 'Our quotes include design, development, testing, deployment, and 30 days of post-launch support. Transparent pricing, no hidden fees. You will know the full cost before we start.'],
        ['q' => 'Do you offer ongoing support and maintenance?', 'a' => 'We offer flexible maintenance from basic monitoring to full managed services. Most clients move onto a monthly retainer for continuous improvements, security updates and new features.'],
        ['q' => "What if I'm not sure what I need?", 'a' => 'Our discovery calls are free and designed to help you figure that out. Bring the problem, we will ask the right questions, map the solution and tell you honestly whether software is the answer.'],
    ];
@endphp

@section('title', 'Contact: book a free discovery call | ShiftTech')
@section('description', 'Tell us what you need. A free 30-minute call with the founder, a reply within one working day, no sales pressure. Cape Town and remote across South Africa.')
@section('body_class', 'pg--contact')

@section('content')
<article class="sp sp--contact">

    <header class="sp-ix__head">
        <p class="sp-k sp-up">Contact</p>
        <h1 class="sp-ix__title sp-lines">{!! $lines(['Thirty minutes.', 'Then you’ll know.']) !!}</h1>
        <p class="sp-ix__lead sp-up">Tell us what you're building, or what's slowing you down. We'll tell you honestly whether it's a fit and what it would take, with no obligation.</p>
    </header>

    <section class="sp-blk ctp" aria-label="Get in touch">
        <div class="ctp__card sp-up">
            <h2 class="ctp__title" id="ct-title">Tell us the problem</h2>
            <p class="ctp__sub">Replies within one working day. No sales team, no obligation.</p>
            <form class="form" id="ct-form" novalidate aria-labelledby="ct-title">
                {{-- pill choices (radio buttons), as on eezyinn.de/en/contact: one topic, one budget --}}
                <fieldset class="choice" id="f-service" aria-describedby="e-service">
                    <legend>What is it about?</legend>
                    <div class="choice__opts">
                        @foreach ([...$services, 'Not sure yet'] as $name)
                            <label class="choice__opt"><input type="radio" name="service" value="{{ $name }}" required @checked(request("topic") === $name)><span class="choice__box"><span class="choice__mark" aria-hidden="true"></span>{{ $name }}</span></label>
                        @endforeach
                    </div>
                    <span class="field__err" id="e-service"></span>
                </fieldset>
                <fieldset class="choice">
                    <legend>Budget <small>(optional)</small></legend>
                    <div class="choice__opts">
                        @foreach ($budgets as $val => $label)
                            <label class="choice__opt"><input type="radio" name="budget" value="{{ $val }}" @if ($val === '') checked @endif><span class="choice__box"><span class="choice__mark" aria-hidden="true"></span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="form__row">
                    <div class="field">
                        <label for="f-first">First name</label>
                        <input id="f-first" name="first" autocomplete="given-name" required maxlength="50" placeholder="Peter">
                        <span class="field__err" id="e-first"></span>
                    </div>
                    <div class="field">
                        <label for="f-last">Last name</label>
                        <input id="f-last" name="last" autocomplete="family-name" maxlength="50" placeholder="Harris">
                    </div>
                </div>
                <div class="form__row">
                    <div class="field">
                        <label for="f-email">Email</label>
                        <input id="f-email" name="email" type="email" autocomplete="email" required maxlength="150" placeholder="peter@company.com">
                        <span class="field__err" id="e-email"></span>
                    </div>
                    <div class="field">
                        <label for="f-phone">Phone <small>(optional)</small></label>
                        <input id="f-phone" name="phone" type="tel" autocomplete="tel" maxlength="20" placeholder="+27 81 234 5678">
                    </div>
                </div>
                <div class="form__row form__row--one">
                    <div class="field">
                        <label for="f-company">Company <small>(optional)</small></label>
                        <input id="f-company" name="company" autocomplete="organization" maxlength="100" placeholder="Your company">
                    </div>
                </div>
                <div class="field">
                    <label for="f-msg">The problem</label>
                    <textarea id="f-msg" name="message" rows="5" required maxlength="2000" placeholder="What's slowing you down, or what you want built. A few sentences is plenty."></textarea>
                    <span class="field__err" id="e-message"></span>
                </div>
                <input type="text" name="honeypot" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
                <input type="hidden" name="form_start_time" value="">
                <button class="btn-submit" type="submit"><span class="btn-submit__label">Send it</span></button>
                <p class="pc__privacy">We only use your details to reply to you. <a class="ln" href="{{ url('/privacy') }}">Privacy notice</a></p>
                <p class="form__status" role="status" aria-live="polite"></p>
            </form>
        </div>

        <aside class="ctp__side" aria-label="Other ways to reach us">
            <div class="ctp__talk sp-up">
                <p class="sp-k">Rather talk?</p>
                <div class="ctp__who">
                    <img src="{{ asset('assets/images/team/prosper.webp') }}" alt="Prosper Tinarwo" width="64" height="64" loading="lazy" decoding="async">
                    <p><b>20 minutes with Prosper</b><span>Founder &amp; Lead Engineer. You talk to the person who will build it.</span></p>
                </div>
                <ul class="ctp__ways">
                    <li><a href="{{ $wa }}" target="_blank" rel="noopener" data-track="contact_whatsapp"><span>WhatsApp</span><b>Message to book a time</b><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a></li>
                    <li><a href="tel:+27814303023" data-track="contact_call"><span>Call</span><b>+27 81 430 3023</b><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a></li>
                    <li><a href="mailto:sales@shifttechgs.com" data-track="contact_email"><span>Email</span><b>sales@shifttechgs.com</b><svg viewBox="0 0 14 14" aria-hidden="true"><path d="M3 11 11 3M5 3h6v6" fill="none" stroke="currentColor" stroke-width="1.3"/></svg></a></li>
                </ul>
                <p class="ctp__hours">Monday to Friday, 08:00 to 17:00 SAST</p>
            </div>

            {{-- for anyone not sure what to ask for: the free potential check --}}
            <a class="ctp__check sp-up" href="{{ url('/potential-check') }}" data-track="contact_check">
                <p class="sp-k">Not sure what you need?</p>
                <p class="ctp__check-h">Take the free potential check</p>
                <p class="ctp__check-p">Seven questions, about two minutes. See where you’re losing customers before you ask us anything.</p>
                <span class="ctp__check-go">Start the check <span aria-hidden="true">→</span></span>
            </a>

            <figure class="ctp__quote sp-up">
                <blockquote>“For twenty years we ran on paper and phone calls, with almost no way for parents to find us online. ShiftTech built us a website that actually gets found and an admissions dashboard that replaced the paperwork. Our team can finally keep up.”</blockquote>
                <figcaption><img src="{{ asset('assets/images/logo/clients/peekaboo_daycare.png') }}" alt="Peekaboo Daycare logo" width="36" height="36" loading="lazy"> Peekaboo Daycare</figcaption>
            </figure>

            <div class="ctp__offices sp-up">
                <p class="sp-k">Offices</p>
                <p><b>Cape Town, South Africa</b><span>Head office, Western Cape</span></p>
                <p><b>Harare, Zimbabwe</b><span>Regional office</span></p>
            </div>
        </aside>
    </section>

    <section class="sp-faq sp-blk" id="faq">
        <div class="sp-faq__head">
            <p class="sp-k sp-up">Questions</p>
            <h2 class="sp-h sp-lines">{!! $lines(['Before you send it.']) !!}</h2>
        </div>
        <div class="sp-faq__list">
            @foreach ($faqs as $f)
                <details class="sp-faq__item sp-up" style="--i: {{ $loop->index }}" @if ($loop->first) open @endif>
                    <summary><span>{{ $f['q'] }}</span><i aria-hidden="true"></i></summary>
                    <div class="sp-faq__a"><p>{{ $f['a'] }}</p></div>
                </details>
            @endforeach
        </div>
    </section>

    <div class="ctp__end" aria-hidden="true"></div>
</article>
@endsection

@push('schema')
<script type="application/ld+json">
{!! json_encode([
    '@' . 'context' => 'https://schema.org',   // split: Blade 11 treats @ context as a directive
    '@type' => 'FAQPage',
    'mainEntity' => collect($faqs)->map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]])->all(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush
