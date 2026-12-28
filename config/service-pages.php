<?php

/*
 * The service pages in the redesign (/services/{slug}): the three services on the home page.
 * Template: resources/views/redesign/service.blade.php. Styles: work.css (SERVICE PAGES).
 * Motion: work.js (service block).
 *
 * Each page answers the visitor's questions in order, one short section each (after the
 * structure of eezyinn.de's solution pages, in our own words): the problem as a question,
 * how we approach it, the questions a customer asks on the way to an enquiry, what we can
 * do, honest alternatives, proof, how we work, FAQs, and a last question back to them.
 *
 * Block types in `answers`:
 *   question  - a question as the headline, a plain answer under it
 *   flow      - the order we work in, as steps that light up as you scroll
 *   checklist - the questions a customer (or a system) asks, as numbered cards
 *   compare   - two columns side by side (before / now)
 *   statement - one sentence, large
 * FAQs for websites and custom software keep the answers from the previous service pages.
 */
return [

    'web-design' => [
        'name' => 'Websites and web apps',
        'n' => '03',
        'side' => 'After the click',
        'title' => 'Websites and web apps that bring enquiries | ShiftTech',
        'description' => 'Fast websites that turn a visit into an enquiry, found on Google and in AI answers, with a CRM included so every enquiry gets followed up. From R 12 000.',
        'h1' => ['Your website has one job:', 'bring you the next customer.'],
        'lead' => 'A website should turn visitors into enquiries, not just look good. So we don’t start with the design. We start with what it has to do for your business, and every site comes with a CRM, so each enquiry lands somewhere and gets followed up.',
        'price' => 'From R 12 000 per website, CRM included',
        'hero' => 'work/nexa-showcase', 'hero_alt' => 'The Nexa website on a laptop',
        'answers' => [
            ['type' => 'question', 'h' => 'Do visitors get it in five seconds?',
             'p' => 'If someone can’t see what you do, for whom and what to do next before they scroll, they leave. Most of them never come back.'],
            ['type' => 'flow', 'panel' => true, 'k' => 'How we build', 'h' => 'The job first. The colours last.',
             'p' => 'Every site is built in this order, so the design serves the goal instead of the other way round.',
             'steps' => ['Goal', 'Customer', 'Message', 'Structure', 'Copy', 'Design', 'Build', 'Speed']],
            ['type' => 'checklist', 'tone' => 'dark', 'k' => 'The path to an enquiry', 'h' => 'From first look to first message.',
             'items' => [
                 ['t' => 'First look', 'q' => 'Is it clear within seconds what you do, and for whom?'],
                 ['t' => 'Finding the way', 'q' => 'Can people reach the right page without hunting for it?'],
                 ['t' => 'Trust', 'q' => 'Is there proof: reviews, real work, a real business behind it?'],
                 ['t' => 'Price', 'q' => 'Can they get a price or a quote without a phone call?'],
                 ['t' => 'Next step', 'q' => 'Is the next step obvious, and easy to take?'],
                 ['t' => 'Phone', 'q' => 'Does all of it work on a phone, on a weak signal?'],
                 ['t' => 'After', 'q' => 'Does the enquiry land in a CRM and get followed up?'],
             ]],
            ['type' => 'flow', 'panel' => true, 'k' => 'How a site comes together', 'h' => 'From a blank page to a live site.',
             'p' => 'You see it take shape at every stage, and sign off before the next one starts.',
             'steps' => ['Blank page', 'Wireframe', 'Copy', 'Design', 'Motion', 'Every screen', 'Live']],
            ['type' => 'statement', 'h' => 'Pretty isn’t the job.',
             'p' => 'A site that looks good and brings no enquiries has failed. We judge ours by the messages they bring in, and every one of those lands in your CRM.'],
        ],
        'can_k' => 'Hands-on work',
        'can' => ['Service and area pages', 'Copywriting', 'Wireframes', 'Design', 'Development', 'Instant quotes and booking', 'Structured data and technical SEO', 'Speed on mobile', 'Analytics', 'CRM set-up (useLuminii)', 'Hosting and care'],
        'can_note' => 'What goes in is decided by what your business needs, not by a package.',
        'alts' => [
            ['h' => 'Do you need a whole new site?', 'p' => 'Not always. Sometimes fixing what isn’t converting does more than a rebuild.', 'cta' => 'Ask us honestly', 'href' => '/#contact'],
            ['h' => 'A good site nobody finds?', 'p' => 'Then the biggest gain is before the click.', 'cta' => 'AI visibility', 'href' => '/services/ai-visibility'],
            ['h' => 'Running the work on spreadsheets?', 'p' => 'The site brings the enquiry. A system behind it does the rest.', 'cta' => 'Custom software', 'href' => '/services/custom-software-development'],
        ],
        'proof' => ['nexa-mining', 'springkleaners', 'arlink28'],
        'ask' => 'Where are you losing customers?',
        'faqs' => [
            ['q' => 'What does a website cost?', 'a' => 'From R 12 000 per website. That includes the CRM package matched to your business. Larger sites and web apps are priced after a free discovery call, once we know what they need to do.'],
            ['q' => 'What does “CRM included” mean?', 'a' => 'Every site comes with useLuminii, our own platform, set up for your type of business. Enquiries from the site land there, so you can quote, follow up and see what happened to each one, instead of losing them in an inbox.'],
            ['q' => 'Will people find it on Google and in AI answers?', 'a' => 'We build for it from the start: a page for each service and area, written for what people actually search, with structured data so search engines and AI assistants can read what you do. No one can promise a ranking, but a site built this way gives you the best chance.'],
            ['q' => 'Who actually does the work?', 'a' => 'A senior designer owns it end to end. This is a founder-led studio, so the person who scopes the work is the person who does it. Nothing gets sold by one person and quietly handed to a junior once the contract is signed.'],
            ['q' => 'Can you improve the site we already have?', 'a' => 'Yes. We can come in partway and fix what is not converting rather than insisting on a rebuild that serves us more than it serves you.'],
        ],
    ],

    'custom-software-development' => [
        'name' => 'Custom software',
        'n' => '04',
        'side' => 'After the click',
        'title' => 'Custom software, CRMs and automation | ShiftTech',
        'description' => 'B2B systems, CRMs and the automations that connect them, built around how your business actually runs. Founder-led, full ownership of the code and data, no lock-in.',
        'h1' => ['Your business has a way it works.', 'Your software should follow it.'],
        'lead' => 'B2B systems, CRMs and the automations that connect them, built around how your business actually runs, from the first working version to the one your whole team runs on.',
        'price' => 'Priced after a free discovery call',
        'hero' => 'work/luminii-showcase', 'hero_alt' => 'useLuminii, our own platform, on a laptop',
        'answers' => [
            ['type' => 'question', 'h' => 'How many spreadsheets are holding your business together?',
             'p' => 'Off-the-shelf tools fit the average business, so yours bends to fit them: a spreadsheet to bridge one gap, a WhatsApp group for another, a step only one person knows.'],
            ['type' => 'checklist', 'tone' => 'dark', 'k' => 'Signs it’s time', 'h' => 'Six questions worth asking.',
             'items' => [
                 ['t' => 'Retyping', 'q' => 'Is the same information typed into more than one place?'],
                 ['t' => 'Chasing', 'q' => 'Does someone chase updates by phone or WhatsApp?'],
                 ['t' => 'Visibility', 'q' => 'Can you see where every job, order or application stands, right now?'],
                 ['t' => 'One person', 'q' => 'Does a process stop when one person is away?'],
                 ['t' => 'Errors', 'q' => 'Do mistakes come from copying between tools?'],
                 ['t' => 'Growth', 'q' => 'Would twice the work need twice the people?'],
             ]],
            ['type' => 'flow', 'panel' => true, 'k' => 'How we build', 'h' => 'We map the work before we write the code.',
             'p' => 'We sit with the people who do the work, and build the system around what they actually do.',
             'steps' => ['People', 'Process', 'Data', 'Rules', 'Screens', 'Automation', 'Integrations', 'Reports']],
            ['type' => 'statement', 'h' => 'You own it.',
             'p' => 'The source code, the data and the documentation are yours from day one. No licence fees, no seat limits, nothing holding your data hostage.'],
        ],
        'can_k' => 'What we build',
        'can' => ['B2B systems', 'CRMs', 'Workflow automation', 'Admin dashboards', 'Client portals', 'Accounting and payment integrations', 'Messaging and notifications', 'Moving data off spreadsheets', 'Role-based access', 'Reporting', 'Documentation and handover'],
        'can_note' => 'One broken process at a time, or a full platform from day one: whichever your business needs.',
        'alts' => [
            ['h' => 'Need customers before systems?', 'p' => 'Start with the website that brings the enquiries in.', 'cta' => 'Websites and web apps', 'href' => '/services/web-design'],
            ['h' => 'Want AI assistants to name you?', 'p' => 'Being found comes before the click.', 'cta' => 'AI visibility', 'href' => '/services/ai-visibility'],
            ['h' => 'Not sure what to build first?', 'p' => 'Tell us what your team works around. We’ll say what pays back first.', 'cta' => 'Talk it through', 'href' => '/#contact'],
        ],
        'proof' => ['luminii-saas-platform', 'bsl-auction-services', 'baardy-micro-capital'],
        'ask' => 'What is your team working around right now?',
        'faqs' => [
            ['q' => 'How long does a custom system take to build?', 'a' => 'We typically begin discovery within 48 hours of signing. If what you need is closer to an MVP, we can have a working prototype in 1 to 2 weeks. A full multi-module system that replaces several spreadsheets and manual processes usually takes a few months. We give you a realistic timeline after the discovery workshop, not before we understand what you actually need.'],
            ['q' => 'How does pricing work?', 'a' => 'It depends on how well-defined the project is. A clearly scoped build gets a fixed price. A larger or evolving system runs time-and-materials, so you’re not paying for padding on work that isn’t scoped yet. We agree on which model applies before any work starts.'],
            ['q' => 'Will I own the code and the data?', 'a' => 'Yes, completely. You get full ownership of the source code, the database, and the documentation. There’s no licence fee, no seat limit, and nothing holding your data hostage. If you ever want to take the system to another team, you can.'],
            ['q' => 'Do you replace our whole system, or just parts of it?', 'a' => 'Whichever makes sense for your business. Some clients replace one broken process at a time and keep everything else running. Others need a full platform from day one. We design for what you actually need, not what’s easiest for us to build.'],
            ['q' => 'Who will I actually be working with?', 'a' => 'The person building your system, directly. We’re founder-led, so there’s no account manager sitting between you and the engineer doing the work. If something needs to change, you say it once.'],
        ],
    ],

    'ai-visibility' => [
        'name' => 'AI visibility',
        'n' => '02',
        'side' => 'Before the click',
        'title' => 'AI visibility and SEO: found on Google, named by AI | ShiftTech',
        'description' => 'Be found on Google, and named when customers ask ChatGPT, Gemini or Perplexity. SEO gets you found; AI visibility gets you understood and recommended.',
        'h1' => ['Your customers are already searching.', 'Are they finding you?'],
        'lead' => 'They look for what you offer on Google, and more and more in AI assistants like ChatGPT and Gemini. We make sure they come across you in both: in the results, and in the answer.',
        'price' => 'Priced after a free discovery call',
        'hero' => 'services/ai-visibility', 'hero_alt' => 'An AI answer naming a business, above greyed-out competitors',
        'answers' => [
            ['type' => 'question', 'h' => 'Demand isn’t enough.',
             'p' => 'A good offer and real demand won’t bring enquiries if you don’t show up where people look. The work goes to whoever is visible, not always to whoever is best.'],
            ['type' => 'compare', 'h' => 'Search isn’t only Google any more.',
             'a' => ['k' => 'Search engines', 'flow' => 'A query → a list of results', 'p' => 'People compare, click around, and choose.'],
             'b' => ['k' => 'AI assistants', 'flow' => 'A question → one answer', 'p' => 'It names a few businesses as sources or recommendations, and many people go no further.']],
            ['type' => 'deck', 'k' => 'Two levers', 'h' => ['Found on Google.', 'Named by AI.'],
             'items' => [
                 ['k' => 'SEO', 't' => 'Be found.', 'p' => 'Speed, structure and content built so your pages show up for the searches that match what you sell, in your area and beyond.'],
                 ['k' => 'AI visibility', 't' => 'Be understood, and named.', 'p' => 'Your business, services and proof set out so plainly that AI assistants can place you. No one can promise a mention; we put the conditions for one in place.'],
             ]],
            ['type' => 'checklist', 'tone' => 'dark', 'k' => 'What visibility depends on', 'h' => 'Six things we check first.',
             'items' => [
                 ['t' => 'Technology', 'q' => 'Can search engines and assistants load, crawl and read your site cleanly?'],
                 ['t' => 'Relevance', 'q' => 'Do your pages match what your customers really search for?'],
                 ['t' => 'Answers', 'q' => 'Does your content answer the questions people ask before they decide?'],
                 ['t' => 'Proof', 'q' => 'Which reviews, mentions and listings vouch for you?'],
                 ['t' => 'Area', 'q' => 'Are you found where you actually serve customers?'],
                 ['t' => 'Clarity', 'q' => 'Is it obvious who you are, what you offer and for whom?'],
             ],
             'cta' => ['p' => 'See how your own homepage does on these. 20 checks, free, no email needed.', 'l' => 'Run the free AI visibility check', 'href' => '/ai-visibility-check', 'track' => 'aivis_from_service']],
            ['type' => 'flow', 'panel' => true, 'k' => 'A ranking isn’t a result', 'h' => 'We think all the way to the customer.',
             'p' => 'A first-page spot is worth nothing if nobody clicks, or if the site doesn’t convince them once they do. So we work on every step.',
             'steps' => ['Search', 'Ranking', 'Click', 'Website', 'Enquiry', 'Customer']],
            ['type' => 'statement', 'h' => 'There’s no trick.',
             'p' => 'No single file or prompt gets you into AI answers. Clear information, real proof and the same details across the web do.'],
        ],
        'tags' => ['Google', 'Google AI', 'ChatGPT', 'Perplexity', 'Gemini', 'Bing Copilot', 'Claude'],
        'can_k' => 'What we can do',
        'can' => ['Search and market analysis', 'Keyword and intent research', 'Competitor check', 'Technical SEO', 'Site structure', 'On-page work', 'Content that answers questions', 'Local SEO and Google Business Profile', 'Structured data', 'What AI assistants say about you', 'Monitoring'],
        'can_note' => 'What makes sense is decided by where you stand today, not by a package.',
        'alts' => [
            ['h' => 'Not sure where you stand?', 'p' => 'Our free check reads your site the way AI assistants do, and lists what to fix first.', 'cta' => 'Free AI visibility check', 'href' => '/ai-visibility-check'],
            ['h' => 'SEO or AI visibility?', 'p' => 'Usually both, in the right order: SEO lays the foundation, AI visibility builds on it.', 'cta' => 'Ask which comes first', 'href' => '/#contact'],
            ['h' => 'Found, but nobody gets in touch?', 'p' => 'Then the biggest gain is after the click.', 'cta' => 'Websites and web apps', 'href' => '/services/web-design'],
        ],
        'proof' => ['nexa-mining', 'springkleaners', 'baardy-micro-capital'],
        'ask' => 'How much demand are you leaving on the table?',
        'faqs' => [
            ['q' => 'What is AI visibility?', 'a' => 'It is how likely an AI assistant, like ChatGPT, Gemini, Perplexity or Google’s AI answers, is to name your business when someone asks for what you do. It depends on whether the assistant can find, read and trust clear information about you.'],
            ['q' => 'Is this different from SEO?', 'a' => 'It builds on it. Good SEO still matters, because assistants draw on the same web. AI visibility adds pages that answer questions directly, structured data and consistent details across the web, so an assistant can quote you with confidence.'],
            ['q' => 'Do you do local SEO?', 'a' => 'Yes. For a business that serves an area, local search matters most: Google Search, Google Maps and your Business Profile. We make sure your details there are complete, consistent and convincing.'],
            ['q' => 'Can you guarantee ChatGPT will recommend us?', 'a' => 'No one honestly can: the assistants decide for themselves. What we can do is give them clear, trustworthy information about you, and show you what they say about you before and after.'],
            ['q' => 'Do we need a new website for this?', 'a' => 'Not always. Often we can improve the site you have. If it cannot be read well by search engines and assistants, we will tell you, and what it would take.'],
        ],
    ],
    // Remixed from the structure of eezyinn.de/en/strategy-workshops, in our own words: the measure
    // comes too early -> where the journey breaks -> the biggest lever -> what you leave with -> the
    // three stages -> strategy isn't the end result.
    'strategy-workshops' => [
        'name' => 'Strategy workshops',
        'n' => '01',
        'side' => 'Before anything else',
        'title' => 'Strategy workshops: find where you lose customers | ShiftTech',
        'description' => 'Before a new website, SEO or software: a workshop that finds where you lose customers today, and the one change worth making first. Remote or on site.',
        'h1' => ['Find the leak', 'before you fix anything.'],
        'lead' => 'A new website, SEO, ads, a system: everyone arrives with a fix in mind. We start one step earlier, with where exactly you lose customers today, so the money goes where it comes back.',
        'price' => 'Starts with a 2 to 3 hour workshop, remote or on site',
        'hero' => 'services/strategy-workshops', 'hero_alt' => 'Customers thinning out from offer to customer, with the biggest drop, at enquiry, marked as the biggest lever',
        'tags' => ['New website', 'SEO', 'AI visibility', 'Ads', 'Content', 'Conversion', 'Online shop', 'Custom software'],
        'answers' => [
            ['type' => 'question', 'h' => 'Most briefs start with the answer.',
             'p' => '“We need a new website.” “We need SEO.” Maybe. But a fix chosen before the problem is found is a guess with a budget. We find the leak first.'],
            // the leak: customers thinning out from being found to being paid; a lime marker follows
            // the scroll along the line, each bar settles to its real height as it passes, and the
            // biggest drop lights up as the lever (work.js sets --p; the rest is CSS)
            ['type' => 'leak', 'k' => 'The leak', 'h' => 'Where do your customers drop off?',
             'p' => 'Every business loses people somewhere between being found and being paid. We trace the line and find the biggest drop, because that is where the money is.',
             'steps' => [
                 ['t' => 'Offer', 'd' => 'What you sell, and to whom', 'v' => 1],
                 ['t' => 'Found', 'd' => 'Search, maps, AI answers', 'v' => .84],
                 ['t' => 'Visit', 'd' => 'They land on your site', 'v' => .7],
                 ['t' => 'Enquiry', 'd' => 'They ask, book or buy', 'v' => .24, 'lever' => true],
                 ['t' => 'Customer', 'd' => 'They pay, and come back', 'v' => .18],
             ],
             'note' => 'An illustration of the shape we look for, not a statistic.',
             'cta' => ['p' => 'Where is yours? Seven questions, about two minutes.', 'l' => 'Take the free potential check', 'href' => '/potential-check']],
            ['type' => 'statement', 'h' => 'One lever, not a list.',
             'p' => 'A forty-point audit looks thorough and changes little. We rank what we find by what it is worth, and you start with the one change that moves the most.'],
            // the deck deals a real project, not generic labels
            ['type' => 'deck', 'k' => 'What you leave with', 'h' => ['Problem. Priority.', 'Fix. Next step.'],
             'note' => 'Dealt from a real project: SpringKleaners, a Cape Town cleaning service.', 'note_href' => '/work/springkleaners',
             'items' => [
                 // foot: the line at the card's foot; cards: the two small cards on the backdrop (t title, s line under it, tag)
                 ['k' => 'Problem', 't' => 'Visitors couldn’t see a price.', 'p' => 'Everyone wanted to know what a clean costs and whether their suburb was covered. The site answered neither, so most left instead of phoning.',
                  'foot' => 'Two questions the site never answered.',
                  'cards' => [['t' => 'Price on the page', 's' => 'What does a clean cost?', 'tag' => 'Missing'], ['t' => 'Suburb check', 's' => 'Do you cover my area?', 'tag' => 'Missing']]],
                 ['k' => 'Priority', 't' => 'Price first, then coverage.', 'p' => 'Answering the cost on the page keeps the most visitors. Coverage next, so nobody books their way into a dead end.',
                  'foot' => 'Ranked by what each change keeps.',
                  'cards' => [['t' => 'Show the price', 's' => 'Keeps the most visitors', 'tag' => 'First'], ['t' => 'Check the suburb', 's' => 'No dead-end bookings', 'tag' => 'Next']]],
                 ['k' => 'Fix', 't' => 'A quote that runs into a booking.', 'p' => 'A price from the details of the job, a suburb check, and the quote and the booking as one flow, built for the phone.',
                  'foot' => 'Built for the phone first.',
                  'cards' => [['t' => 'Instant quote', 's' => 'Step 1 of 4', 'bar' => 1, 'of' => 4], ['t' => 'Booking', 's' => 'Same flow as the quote', 'tag' => 'On the page']]],
                 ['k' => 'Next step', 't' => 'One flow, not a redesign.', 'p' => 'Ship the quote flow first. The booking that needed a phone call now completes on the page.',
                  'foot' => 'One change shipped before anything else.',
                  'cards' => [['t' => 'Quote flow', 's' => 'Price and booking', 'tag' => 'Ship first'], ['t' => 'Full redesign', 's' => 'Only if it pays', 'tag' => 'Later']]],
             ]],
            // the workshops, split around the click: find which side it is, go deep on that side, then plan
            ['type' => 'click', 'k' => 'The workshops', 'h' => ['Before the click,', 'or after it.'],
             'p' => 'Every bottleneck sits on one side of the click. We start by finding which side, and only go deeper where it pays.',
             'items' => [
                 ['side' => 'start', 'label' => 'Start · which side?', 'n' => '01', 't' => 'Potential workshop', 'q' => 'Where are people dropping off?',
                  'duration' => '2 to 3 hours', 'format' => 'Remote or on site', 'who' => 'The owner, sales or marketing',
                  'd' => 'We study your site, your search presence and whatever numbers you have before we meet. Together we walk the line from being found to being paid, and mark where it breaks.',
                  'result' => 'The leak, named, and the three biggest levers, in order.'],
                 ['side' => 'before', 'label' => 'Before the click', 'n' => '02', 't' => 'Visibility workshop', 'q' => 'When people can’t find you.',
                  'duration' => 'Half a day', 'format' => 'Remote or on site', 'who' => 'The owner, marketing',
                  'd' => 'What do your customers type, and who shows up instead of you? What do ChatGPT and Google’s AI say about you? Which pages are missing, or fighting each other for the same search?',
                  'result' => 'A ranked list of pages and topics, with next steps for SEO and AI visibility.'],
                 ['side' => 'after', 'label' => 'After the click', 'n' => '03', 't' => 'Conversion workshop', 'q' => 'When people find you, and leave.',
                  'duration' => 'Half a day', 'format' => 'Remote or on site', 'who' => 'The owner, sales, marketing',
                  'd' => 'We go through your key page, your shop or your quote flow the way a customer would. Is the offer clear? Is there a reason to trust you? Is the next step obvious, and easy?',
                  'result' => 'Ranked improvements, and a straight answer: tune it, rework it, or start again.'],
                 ['side' => 'end', 'label' => 'Then · before anything is built', 'n' => '04', 't' => 'Strategy day', 'q' => 'When something new is about to be built.',
                  'duration' => 'A full day', 'format' => 'On site', 'who' => 'The owner and everyone who decides on it',
                  'd' => 'Goal, customer, message, structure and content, and for software the workflow it has to run, worked out step by step before anyone opens a design tool.',
                  'result' => 'A brief solid enough to build from: structure, key messages and priorities, for us or for anyone else.'],
             ]],
            ['type' => 'statement', 'h' => 'The plan is yours.',
             'p' => 'Build it with us, hand it to your own team, or give it to another specialist. The workshop pays off either way, because the work starts in the right place.'],
        ],
        'can_k' => 'What a workshop can cover',
        'can' => ['Journey mapping', 'Website review', 'Search and AI visibility check', 'Competitor check', 'Analytics review', 'Quote and booking flows', 'Shop checkout', 'Messaging and offer', 'Page structure', 'Workflow mapping for software', 'Priorities and a roadmap', 'A brief you can build from'],
        'can_note' => 'We prepare with what you already have: your site, your numbers, your enquiries.',
        'alts' => [
            ['h' => 'Already know it’s visibility?', 'p' => 'If nobody finds you, the biggest gain is before the click.', 'cta' => 'AI visibility', 'href' => '/services/ai-visibility'],
            ['h' => 'Already know it’s the website?', 'p' => 'Then let’s build the page that turns a visit into an enquiry.', 'cta' => 'Websites and web apps', 'href' => '/services/web-design'],
            ['h' => 'Losing hours to manual work?', 'p' => 'A system behind the site that runs the work for you.', 'cta' => 'Custom software', 'href' => '/services/custom-software-development'],
        ],
        'proof' => ['springkleaners', 'peekaboo-daycare', 'bsl-auction-services'],
        'ask' => 'Not sure yet where to start?',
        'faqs' => [
            ['q' => 'Which workshop should we start with?', 'a' => 'Almost always the potential workshop: two to three hours to find where you lose customers. It tells you whether you need a deep dive, and which one. Many businesses need nothing more before they act.'],
            ['q' => 'Do we have to hire you to build what comes out of it?', 'a' => 'No. You leave with the bottleneck, the priorities and the next step, written so your own team or another specialist can act on them. If you want us to build it, we can.'],
            ['q' => 'Remote or in person?', 'a' => 'The potential workshop and the deep dives work well remotely. The strategy day is best on site; we are in Cape Town and Harare and can travel.'],
            ['q' => 'What do you need from us beforehand?', 'a' => 'Access to your website and, if you have them, your analytics, enquiry numbers and a sense of what has been tried. We do the preparation; you bring the people who know the business.'],
            ['q' => 'What does a workshop cost?', 'a' => 'It depends on the stage and how much preparation it needs. You get a fixed price before we book a date, so there is no surprise invoice.'],
        ],
    ],
];
