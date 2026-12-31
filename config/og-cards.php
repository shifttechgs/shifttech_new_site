<?php

/*
 * Link-preview cards: the picture WhatsApp, LinkedIn, Slack, iMessage and X show above a link.
 * One card per page, keyed by the page's path ("/" is "home", "/work/nexa-mining" is
 * "work-nexa-mining"). Each says what the page delivers, not what it is: the outcome as the
 * headline, then two short value lines. Blog posts get theirs from the post itself.
 *
 * Render them with:  node scripts/og-cards.mjs   (writes public/redesign/v2/img/og/cards/*.jpg)
 * The layouts pick a card up automatically when one exists for the page.
 *
 *   kicker  small line above the headline
 *   h       the outcome (keep under ~90 characters)
 *   points  two [label, text] value lines
 *   art     right-hand picture, a path under public/ (or 'dark' for the type-only panel)
 *   list    for art 'dark': lines set on the dark panel
 */

$before = ['Before the click', 'Found on Google and in AI answers'];

return [
    'home' => [
        'kicker' => 'Cape Town studio · Websites, software, AI visibility',
        'h' => 'We fix what’s holding your business back.',
        'points' => [$before, ['After the click', 'Websites that win the enquiry, software that runs the work']],
        'art' => 'redesign/v2/img/drum-poster.webp',
    ],
    'work' => [
        'kicker' => 'Our work · 10 projects',
        'h' => 'Websites that win the customer, and the software that runs the work behind them.',
        'points' => [['Visibility', 'Found on Google and in AI answers'], ['Efficiency', 'Enquiries, bookings and jobs run in one system']],
        'art' => 'collage',
        'collage' => ['work/nexa-showcase-800.webp', 'work/arlink28-showcase-800.webp', 'work/springkleaners-showcase-800.webp', 'work/bsl-showcase-800.webp'],
    ],
    'services' => [
        'kicker' => 'Services',
        'h' => 'Found before the click. Chosen, and run, after it.',
        'points' => [['Start here', 'A strategy workshop finds where you lose customers'], ['Then', 'We fix it, with one team from search to software']],
        'art' => 'dark',
        'list' => [['01', 'Strategy workshops'], ['02', 'AI visibility'], ['03', 'Websites and web apps'], ['04', 'Custom software']],
    ],
    'services-strategy-workshops' => [
        'kicker' => 'Strategy workshops · Before anything else',
        'h' => 'Find where you lose customers, before you fix anything.',
        'points' => [['You leave with', 'The problem, the priority, the fix and the next step'], ['Format', 'A 2 to 3 hour workshop, remote or on site']],
        'art' => 'redesign/v2/img/services/strategy-workshops.webp',
    ],
    'services-ai-visibility' => [
        'kicker' => 'AI visibility and SEO · Before the click',
        'h' => 'Your customers are already searching. Be the business they find.',
        'points' => [['Search', 'Ranked on Google and Bing'], ['AI answers', 'Named in ChatGPT, Perplexity and Gemini']],
        'art' => 'redesign/v2/img/services/ai-visibility.webp',
    ],
    'services-web-design' => [
        'kicker' => 'Websites and web apps · After the click',
        'h' => 'A website with one job: bring you the next customer.',
        'points' => [['Every enquiry', 'Lands in a CRM and gets followed up'], ['Price', 'From R 12 000 per website, CRM included']],
        'art' => 'redesign/v2/img/work/nexa-showcase-800.webp',
    ],
    'services-custom-software-development' => [
        'kicker' => 'Custom software · After the click',
        'h' => 'Software that follows the way your business works.',
        'points' => [['Efficiency', 'Quotes, jobs, approvals and invoices in one place'], ['Built to scale', 'Yours to own, built around your process']],
        'art' => 'redesign/v2/img/work/luminii-showcase-800.webp',
    ],
    'work-haveniq' => [
        'kicker' => 'Case study · HavenIQ · PropTech',
        'h' => 'A home you can walk through and cost before it is built.',
        'points' => [['The build', 'Costed by stage, from the drawings'], ['The house', 'Lights, weather and power, simulated']],
        'art' => 'redesign/v2/img/work/haveniq-showcase-800.webp',
    ],
    'work-nexa-mining' => [
        'kicker' => 'Case study · Nexa · Mining supply',
        'h' => 'Mine buyers in four countries now find Nexa, and ask for a quote on the spot.',
        'points' => [$before, ['After the click', 'Quote requests that arrive complete']],
        'art' => 'redesign/v2/img/work/nexa-showcase-800.webp',
    ],
    'work-arlink28' => [
        'kicker' => 'Case study · ARLink28 · Travel',
        'h' => 'Travellers now find ARLink28, and get a quote without picking up the phone.',
        'points' => [$before, ['After the click', 'Every quote request arrives complete']],
        'art' => 'redesign/v2/img/work/arlink28-showcase-800.webp',
    ],
    'work-springkleaners' => [
        'kicker' => 'Case study · SpringKleaners · Home services',
        'h' => 'From “how much?” to booked, without a phone call.',
        'points' => [$before, ['After the click', 'Instant quotes and suburb-based booking']],
        'art' => 'redesign/v2/img/work/springkleaners-showcase-800.webp',
    ],
    'work-luminii-saas-platform' => [
        'kicker' => 'Case study · useLuminii · SaaS',
        'h' => 'Five disconnected tools, replaced by one platform that runs enquiry to invoice.',
        'points' => [['Efficiency', 'Leads, quotes, jobs and invoices connected'], ['Built to scale', 'One multi-tenant platform for every business']],
        'art' => 'redesign/v2/img/work/luminii-showcase-800.webp',
    ],
    'work-bsl-auction-services' => [
        'kicker' => 'Case study · BSL Auction Services',
        'h' => 'Auctions ran on paper and phone calls. Now bidders nationwide register and bid online.',
        'points' => [$before, ['After the click', '“Simplified operations and reduced manual work”']],
        'art' => 'redesign/v2/img/work/bsl-showcase-800.webp',
    ],
    'work-baardy-micro-capital' => [
        'kicker' => 'Case study · Baardy Micro Capital · Finance',
        'h' => 'People find the loan they qualify for, and every enquiry is followed up.',
        'points' => [$before, ['After the click', 'Every enquiry tracked to an approved loan']],
        'art' => 'redesign/v2/img/work/baardy-showcase-800.webp',
    ],
    'work-kadoki-slime' => [
        'kicker' => 'Case study · Kadoki Slime · Retail',
        'h' => 'A hobby shop out front, and an admin that keeps up behind it.',
        'points' => [['Online shop', 'Customers browse and order online'], ['Efficiency', 'Orders and stock run from one admin']],
        'art' => 'redesign/v2/img/work/kadoki-showcase-800.webp',
    ],
    'work-vision-plus-wealth-management' => [
        'kicker' => 'Case study · Vision Plus Wealth · Finance',
        'h' => 'Loan applications that no longer run by hand.',
        'points' => [['Clients', 'Apply online, any time'], ['Efficiency', 'Applications tracked without paperwork']],
        'art' => 'redesign/v2/img/work/vision-plus-site.webp',
    ],
    'work-peekaboo-daycare' => [
        'kicker' => 'Case study · Peekaboo Daycare · Education',
        'h' => 'Found by parents in search, and run without paper.',
        'points' => [['Before the click', 'Found by parents searching for a daycare'], ['After the click', 'Admissions handled online, not on paper']],
        'art' => 'redesign/v2/img/work/peekaboo-showcase-800.webp',
    ],
    'blog' => [
        'kicker' => 'Insights',
        'h' => 'Knowledge that helps you decide.',
        'points' => [['Topics', 'What software costs, custom vs off-the-shelf, AI search'], ['From', 'Projects we have shipped, not theory']],
        'art' => 'dark',
        'list' => [['?', 'What will it cost?'], ['?', 'Custom or off-the-shelf?'], ['?', 'Will AI recommend us?']],
    ],
    'agency' => [
        'kicker' => 'About · Founder-led studio, Cape Town',
        'h' => 'Most agencies sell you a team. We just build the thing.',
        'points' => [['You talk to', 'The person who builds it'], ['Price', 'Fixed, agreed before we start']],
        'art' => 'assets/images/team/prosper.jpg',
    ],
    'contact' => [
        'kicker' => 'Contact · Cape Town studio',
        'h' => 'Thirty minutes. Then you’ll know.',
        'points' => [['A free call', 'With the person who will build it'], ['Reply', 'Within one working day']],
        'art' => 'dark',
        'list' => [['→', 'Tell us the problem'], ['→', 'Get an honest answer'], ['→', 'A fixed price if it fits']],
    ],
];
