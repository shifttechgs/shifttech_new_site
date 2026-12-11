{{--
    Privacy notice, required by POPIA because the site collects personal
    information (contact forms, the potential check, client quotes and invoices)
    and runs Google Analytics. Keep it in step with what the code actually does:
    if a form field, cookie or outside service is added or removed, update the
    matching section here and the "Last updated" date.
    Reuses the blog post reading styles (bp__*) so it needs no CSS of its own.
--}}
@extends('redesign.layout')

@section('title', 'Privacy notice | ShiftTech')
@section('description', 'What personal information ShiftTech collects through this website, why, who it is shared with, and how to see, correct or delete it.')
@section('body_class', 'pg--post')

@section('content')
<article class="sp sp--post">

    <header class="bp__head">
        <p class="sp-k sp-up">Legal</p>
        <h1 class="bp__title sp-up">Privacy notice</h1>
        <p class="bp__lead sp-up">What we collect when you use this website, why we collect it, and what you can ask us to do with it. Written to meet South Africa's Protection of Personal Information Act (POPIA).</p>
        <p class="bp__meta sp-up">Last updated 11 December 2026</p>
    </header>

    <div class="bp__body">

        <h2>Who we are</h2>
        <p>This website is run by ShiftTech Global Solutions (Pty) Ltd ("ShiftTech", "we"), based in Milnerton, Western Cape, South Africa. We are the responsible party for the personal information described here.</p>
        <p>Our information officer is Prosper Tinarwo, the founder. For anything in this notice, email <a href="mailto:sales@shifttechgs.com">sales@shifttechgs.com</a> or call <a href="tel:+27814303023">+27 81 430 3023</a>.</p>

        <h2>What we collect, and why</h2>
        <h3>When you contact us</h3>
        <p>The contact form and the free audit form ask for your name and email address. The contact form can also take your phone number, company, the services you are interested in, a budget range and a message. We also record the IP address the form was sent from.</p>
        <p>We use this to reply to you, to prepare a quote if you ask for one, and to keep a record of the conversation. The IP address is used only to block spam and abuse.</p>

        <h3>When you take the potential check</h3>
        <p>We store your answers, the result, your name and email address, and your phone number and company if you give them. We use these to reply to you about your result.</p>

        <h3>When you become a client</h3>
        <p>If we work together we keep your contact details, quotes, invoices, project notes and payment records. We need these to deliver the work, bill for it and meet our tax and accounting obligations.</p>
        <p>Online payments are handled by PayPal. Your card or bank details go to PayPal directly and never reach us. We only receive confirmation that a payment was made.</p>

        <h3>When you browse the site</h3>
        <p>We use Google Analytics to count visits and see which pages are useful. It records things like the pages you view, how you arrived, your rough location (country and city) and the type of device and browser you use. It does not tell us who you are. We use it only to improve the site.</p>

        <h2>Cookies</h2>
        <p>Cookies are small files your browser stores for a website. This site uses these:</p>
        <ul>
            <li><strong>shifttech-session</strong> keeps track of your visit, for example so a form you are filling in works across pages. It expires after two hours of inactivity. Strictly necessary.</li>
            <li><strong>XSRF-TOKEN</strong> proves that a form was sent from this website and not from another site pretending to be you. It expires after two hours. Strictly necessary.</li>
            <li><strong>_ga</strong> and <strong>_ga_*</strong> are set by Google Analytics to tell one visit from another. They last up to two years.</li>
        </ul>
        <p>You can block or delete cookies in your browser settings. The site will still work if you block the Google Analytics cookies. Google also offers a <a href="https://tools.google.com/dlpage/gaoptout" rel="noopener" target="_blank">browser add-on that opts you out of Google Analytics</a> on every site.</p>

        <h2>Who we share it with</h2>
        <p>We do not sell your information or share it for anyone else's marketing. We only pass it to the services we need to run the business:</p>
        <ul>
            <li>our web hosting provider, which stores the website and its database;</li>
            <li>our email provider, which carries the messages between us;</li>
            <li>Google, for website analytics;</li>
            <li>PayPal, if you pay an invoice online.</li>
        </ul>
        <p>Google and PayPal may process information on servers outside South Africa. They are bound by their own privacy terms and data protection agreements.</p>
        <p>We may also disclose information if the law requires it.</p>

        <h2>How long we keep it</h2>
        <p>We keep enquiries for as long as the conversation is active and for a reasonable time afterwards in case you come back to us. Client records, invoices and payment records are kept for as long as tax and company law requires. When we no longer need information, we delete it.</p>

        <h2>How we protect it</h2>
        <p>The site only runs over an encrypted connection (HTTPS). Our client records sit in a system that only our team can sign in to, and forms are protected against automated spam and abuse. No system is perfectly secure, but if a breach ever affected your information we would tell you and the Information Regulator, as POPIA requires.</p>

        <h2>Your rights</h2>
        <p>Under POPIA you can ask us to:</p>
        <ul>
            <li>tell you what personal information we hold about you;</li>
            <li>correct it if it is wrong or out of date;</li>
            <li>delete it, where we have no legal reason to keep it;</li>
            <li>stop using it for a particular purpose, such as follow-up emails.</li>
        </ul>
        <p>Email <a href="mailto:sales@shifttechgs.com">sales@shifttechgs.com</a> with your request. We will reply within 30 days and there is no charge.</p>
        <p>If you are unhappy with how we have handled your information, you can complain to the <a href="https://inforegulator.org.za" rel="noopener" target="_blank">Information Regulator of South Africa</a>. We would appreciate the chance to fix it first.</p>

        <h2>Changes to this notice</h2>
        <p>If we change how we use personal information, we will update this page and the date at the top.</p>

    </div>
</article>
@endsection
