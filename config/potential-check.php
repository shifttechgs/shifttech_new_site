<?php

/*
|--------------------------------------------------------------------------
| The free potential check (/potential-check)
|--------------------------------------------------------------------------
|
| A few short questions that show a business where it is losing customers, so it
| understands what it actually needs before it buys anything. The mechanics follow
| eezyinn.de/en/potential-check (one question at a time, a route chosen by the first
| answer, a first read at the end, an optional free review); the questions, the
| third route (the work after the sale) and every word are ShiftTech's own.
|
| Routes: the first question picks one. Each route asks three questions of its own,
| then the three shared ones, so every visitor answers seven.
|
| Scoring: each option may add points to v (visibility: being found), c (conversion:
| turning visitors into enquiries) or o (operations: the work after the sale). The
| highest score is the result; a weak or tied score becomes "strategy" (start with a
| workshop). An option's 'note' is shown on the result when it was picked: what we
| noticed in their own answers, in plain words.
|
| Read by: PotentialCheckController (page + submit), resources/views/redesign/
| potential-check.blade.php, public/redesign/v2/check.js (routing and scoring, from
| the JSON the page embeds).
*/

return [

    'routes' => [
        'visibility' => ['situation', 'v_search', 'v_ai', 'v_sources', 'have', 'bother', 'website'],
        'conversion' => ['situation', 'c_action', 'c_rate', 'c_price', 'have', 'bother', 'website'],
        'operations' => ['situation', 'o_where', 'o_hours', 'o_tried', 'have', 'bother', 'website'],
        // "a bit of everything" and "not sure": one question from each route, then the shared ones
        'mixed'      => ['situation', 'v_search', 'c_rate', 'o_hours', 'have', 'bother', 'website'],
    ],

    'steps' => [

        // ---- the start: picks the route ----
        'situation' => ['q' => 'What sounds most like you right now?', 'type' => 'radio', 'opts' => [
            'visibility' => ['l' => 'People can’t find us online.', 'route' => 'visibility', 'v' => 3],
            'conversion' => ['l' => 'People find us, but too few get in touch or buy.', 'route' => 'conversion', 'c' => 3],
            'operations' => ['l' => 'Enquiries come in, but handling them eats our week.', 'route' => 'operations', 'o' => 3],
            'mixed'      => ['l' => 'A bit of all of that.', 'route' => 'mixed', 'v' => 1, 'c' => 1, 'o' => 1],
            'unsure'     => ['l' => 'Honestly, I’m not sure.', 'route' => 'mixed'],
        ]],

        // ---- before the click: being found ----
        'v_search' => ['q' => 'When someone searches for what you do, in your area, do you show up?', 'type' => 'radio', 'opts' => [
            'yes'       => ['l' => 'Yes, on the first page.'],
            'sometimes' => ['l' => 'Sometimes, for some searches.', 'v' => 1],
            'no'        => ['l' => 'No, others show up instead.', 'v' => 2, 'note' => 'Others show up where you should. The searches your customers type are the first thing to map.'],
            'unknown'   => ['l' => 'I’ve never checked.', 'v' => 1, 'note' => 'You haven’t checked where you show up. That takes minutes, and it’s where we’d start.'],
        ]],
        'v_ai' => ['q' => 'And when someone asks ChatGPT or Google’s AI for a recommendation?', 'type' => 'radio', 'opts' => [
            'yes'     => ['l' => 'They mention us.'],
            'no'      => ['l' => 'Not that I know of.', 'v' => 1, 'note' => 'AI answers don’t seem to name you yet. More and more buyers ask them first.'],
            'unknown' => ['l' => 'I’ve never checked.', 'v' => 1, 'note' => 'You haven’t seen what AI answers say about you. It’s worth knowing before a competitor does.'],
        ]],
        'v_sources' => ['q' => 'Where do new customers come from today?', 'type' => 'checkbox', 'hint' => 'Pick as many as apply.', 'opts' => [
            'search'    => ['l' => 'Google search'],
            'ads'       => ['l' => 'Paid ads'],
            'social'    => ['l' => 'Social media'],
            'referrals' => ['l' => 'Word of mouth', 'note_alone' => 'New customers come mostly by word of mouth. Good work travels, but it can’t be switched on when you need more.'],
            'listings'  => ['l' => 'Directories and listings'],
            'unknown'   => ['l' => 'Not sure', 'v' => 1, 'note' => 'You’re not sure where new customers come from. Knowing that shows which channel to grow.'],
        ], 'v_without' => ['search' => 1]],   // no Google search among them: a point for visibility

        // ---- after the click: turning visitors into enquiries ----
        'c_action' => ['q' => 'What should a visitor do on your website?', 'type' => 'radio', 'opts' => [
            'enquire' => ['l' => 'Send an enquiry'],
            'quote'   => ['l' => 'Get a quote'],
            'book'    => ['l' => 'Book a time'],
            'call'    => ['l' => 'Call or WhatsApp us'],
            'buy'     => ['l' => 'Buy online'],
            'unsure'  => ['l' => 'Not sure', 'c' => 2, 'note' => 'There’s no single thing a visitor should do. A site with one clear next step converts better than one with five.'],
        ]],
        'c_rate' => ['q' => 'Of the people who visit, how many actually do it?', 'type' => 'radio', 'opts' => [
            'plenty'  => ['l' => 'Plenty. We’re happy with it.'],
            'fewer'   => ['l' => 'Fewer than we’d like.', 'c' => 1],
            'few'     => ['l' => 'Almost nobody.', 'c' => 2, 'note' => 'Almost nobody takes the next step. That usually comes down to a few fixable things on the page.'],
            'unknown' => ['l' => 'We don’t measure it.', 'c' => 1, 'note' => 'You don’t measure enquiries yet. Without that number, any change is a guess.'],
        ]],
        'c_price' => ['q' => 'Can visitors see what it costs before they ask?', 'type' => 'radio', 'opts' => [
            'yes'  => ['l' => 'Yes, prices are on the site.'],
            'from' => ['l' => 'Roughly, a “from” price.'],
            'no'   => ['l' => 'No, they have to ask.', 'c' => 1, 'note' => 'Visitors can’t see a price. Many leave to compare rather than ask, even a rough range keeps them.'],
        ]],

        // ---- after the sale: the work an enquiry creates ----
        'o_where' => ['q' => 'Where does the work live today?', 'type' => 'checkbox', 'hint' => 'Pick as many as apply.', 'opts' => [
            'sheets'  => ['l' => 'Spreadsheets'],
            'paper'   => ['l' => 'Paper and notebooks'],
            'chats'   => ['l' => 'WhatsApp and email'],
            'tool'    => ['l' => 'An off-the-shelf tool'],
            'outgrew' => ['l' => 'A system we’ve outgrown', 'o' => 2, 'note' => 'You’ve outgrown the system you have. That’s the point where the workarounds start to cost more than a fix.'],
        ], 'o_many' => ['of' => ['sheets', 'paper', 'chats'], 'min' => 2, 'o' => 1,
            'note' => 'The work is spread across several places. Every hand-over between them is a chance to drop something.']],
        'o_hours' => ['q' => 'How much of your week goes on admin a system could do?', 'type' => 'radio', 'opts' => [
            'few'     => ['l' => 'A few hours.'],
            'day'     => ['l' => 'About a day.', 'o' => 1],
            'more'    => ['l' => 'More than a day.', 'o' => 2, 'note' => 'More than a day a week goes on admin. Over a year that’s months of someone’s time.'],
            'unknown' => ['l' => 'Hard to say.', 'o' => 1],
        ]],
        'o_tried' => ['q' => 'Have you tried an off-the-shelf tool for it?', 'type' => 'radio', 'opts' => [
            'nofit'  => ['l' => 'Yes, but it didn’t fit how we work.', 'o' => 1, 'note' => 'An off-the-shelf tool didn’t fit how you work. That’s when something built around your process pays.'],
            'mostly' => ['l' => 'Yes, and it mostly works.'],
            'no'     => ['l' => 'No, not yet.'],
        ]],

        // ---- shared: every route ends here ----
        'have' => ['q' => 'What do you have today?', 'type' => 'radio', 'opts' => [
            'site'    => ['l' => 'A website'],
            'shop'    => ['l' => 'An online shop'],
            'both'    => ['l' => 'Both'],
            'system'  => ['l' => 'An internal system'],
            'nothing' => ['l' => 'Nothing yet', 'note' => 'You don’t have a site yet, so you can build it right the first time.'],
        ]],
        'bother' => ['q' => 'What bothers you most right now?', 'type' => 'text', 'optional' => true,
            'hint' => 'A sentence or two is enough.', 'placeholder' => 'e.g. We get calls, but never from the people we want.'],
        'website' => ['q' => 'Which website should we look at?', 'type' => 'url', 'optional' => true,
            'hint' => 'If you have one. We’ll look before we reply.', 'placeholder' => 'yourcompany.co.za'],
    ],

    // the first read, per result: kicker, the big word, a line, what it means, the first step, where to read more
    'results' => [
        'visibility' => [
            'word' => 'Visibility', 'side' => 'Before the click', 'service' => 'Visibility',
            'h' => 'Your answers point to being found.',
            'p' => 'The biggest lever is probably before anyone reaches your site: making sure the people looking for what you do find you, in search and, more and more, in AI answers.',
            'first' => 'Map the searches your customers type, and see who shows up instead of you.',
            'link' => '/services/ai-visibility', 'link_l' => 'More on visibility',
        ],
        'conversion' => [
            'word' => 'Conversion', 'side' => 'After the click', 'service' => 'Conversion',
            'h' => 'Your answers point to the website itself.',
            'p' => 'People reach you, but too few take the next step. The biggest lever is probably on the page: what a visitor sees, what they can’t find, and how easy it is to ask or buy.',
            'first' => 'Walk the page as a visitor would, and find where they stop.',
            'link' => '/services/web-design', 'link_l' => 'More on websites that convert',
        ],
        'operations' => [
            'word' => 'Operations', 'side' => 'After the sale', 'service' => 'Custom software',
            'h' => 'Your answers point to the work behind the scenes.',
            'p' => 'Winning work isn’t the problem, handling it is. The biggest lever is probably the admin between an enquiry and an invoice: the copying, chasing and re-typing a system could do.',
            'first' => 'Map one job from enquiry to invoice, and mark every manual step.',
            'link' => '/services/custom-software-development', 'link_l' => 'More on custom software',
        ],
        'strategy' => [
            'word' => 'Start here', 'side' => 'Find the lever first', 'service' => 'Strategy',
            'h' => 'Your answers point in more than one direction.',
            'p' => 'That’s common, and it’s exactly why it pays to find the one lever before spending on anything. A short workshop names where you lose the most, and what to fix first.',
            'first' => 'A two-hour potential workshop: the leak, named, and the three biggest levers, in order.',
            'link' => '/services/strategy-workshops', 'link_l' => 'More on strategy workshops',
        ],
    ],
];
