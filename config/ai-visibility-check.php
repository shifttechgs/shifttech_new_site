<?php

/*
|--------------------------------------------------------------------------
| The free AI visibility check (/ai-visibility-check)
|--------------------------------------------------------------------------
|
| Phase 1 of docs/AI-VISIBILITY-CHECKER-PLAN.md: a scan of the visitor's homepage, robots.txt,
| sitemap.xml and llms.txt, scored in the six areas the AI visibility service page lists, plus
| "Ask them yourself": ready-made questions the visitor puts to ChatGPT, Perplexity and Gemini
| in their own account. No paid APIs. Mobile speed comes from Google PageSpeed Insights, called
| from the visitor's browser (free, no key), and is shown but not scored.
|
| Each check scores pass (1), needs work (0.5) or missing (0), times its weight. An area's score
| is its share of the points available; the overall score is the same across all checks. The
| 'why' is shown on every check, the 'fix' on every check that did not pass. Weights only rank
| the fixes and shape the score: the score describes the conditions for being named, never a
| ranking or a prediction (the service page promises nobody can guarantee a mention).
|
| Read by: App\Services\AiVisibility\SiteScanner (checks, crawlers), AiVisibilityCheckController,
| resources/views/redesign/ai-visibility-check*.blade.php.
*/

return [

    // the AI crawlers robots.txt is checked for (user-agent tokens, as each company publishes them)
    'crawlers' => [
        'GPTBot'          => 'OpenAI (ChatGPT training)',
        'OAI-SearchBot'   => 'ChatGPT search',
        'ChatGPT-User'    => 'ChatGPT browsing for a user',
        'ClaudeBot'       => 'Anthropic (Claude)',
        'PerplexityBot'   => 'Perplexity',
        'Google-Extended' => 'Google Gemini',
    ],

    'areas' => [
        'technology' => ['t' => 'Can AI get in', 'q' => 'Can search engines and assistants load, crawl and read your site?'],
        'relevance'  => ['t' => 'Says what you do', 'q' => 'Does your site say plainly what you sell?'],
        'answers'    => ['t' => 'Answers questions', 'q' => 'Does it answer the questions people ask before they decide?'],
        'proof'      => ['t' => 'Shows proof', 'q' => 'Is there evidence that others trust you?'],
        'area'       => ['t' => 'Says where you work', 'q' => 'Is it clear where you work?'],
        'clarity'    => ['t' => 'Says who you are', 'q' => 'Is it obvious who you are?'],
    ],

    // Each check's problem in plain words, for "Fix these first" at the top of the report, where
    // the reader may never have heard of structured data or crawlers.
    'plain' => [
        'https'             => 'Your site is not on a secure (https) address.',
        'indexable'         => 'Your homepage tells search engines not to list it.',
        'ai_crawlers'       => 'Your site blocks some AI assistants from reading it.',
        'sitemap'           => 'There is no list of your pages for search engines to follow.',
        'title_service'     => 'Your page name does not say what you do.',
        'h1_service'        => 'Your main heading does not say what you do.',
        'text_content'      => 'There is very little text on your homepage for an assistant to read.',
        'question_headings' => 'Your homepage does not answer the questions customers ask.',
        'faq_schema'        => 'Your questions and answers are not labelled so machines can pick them up.',
        'testimonials'      => 'There are no reviews or testimonials on your homepage.',
        'rating_schema'     => 'Your reviews are not labelled so machines can read them.',
        'work_links'        => 'There is no link to examples of your work.',
        'area_on_page'      => 'Your homepage does not say which suburb or town you work in.',
        'phone'             => 'There is no phone number an assistant can read.',
        'local_schema'      => 'Nothing labelled for machines says where you work.',
        'org_schema'        => 'Nothing labelled for machines says who your business is.',
        'name_on_page'      => 'Your business name is not clear on the page.',
        'meta_description'  => 'Your page has no short description for search results.',
        'same_as'           => 'Your site does not link to your Google, Facebook or other profiles.',
        'llms_txt'          => 'There is no short guide to your site for AI assistants (an llms.txt file).',
    ],

    // Checks the business owner can usually fix in their website builder without a developer.
    // The result tags each fix "You can do this" or "Needs a developer" from this list.
    'diy' => ['title_service', 'h1_service', 'text_content', 'question_headings', 'testimonials', 'work_links',
        'area_on_page', 'phone', 'name_on_page', 'meta_description'],

    'checks' => [

        // ---- technology ----
        'https' => ['area' => 'technology', 'weight' => 3, 'label' => 'Secure connection (HTTPS)',
            'why' => 'Search engines and assistants trust secure sites more, and browsers warn visitors away from insecure ones.',
            'fix' => 'Ask your host to switch on a free SSL certificate and send every http:// address to https://.'],
        'indexable' => ['area' => 'technology', 'weight' => 5, 'label' => 'Allowed in search results',
            'why' => 'A "noindex" instruction tells search engines to leave the page out entirely. Assistants that search the web will not find it either.',
            'fix' => 'Remove the noindex tag from your homepage. It is often left switched on after a site is built.'],
        'ai_crawlers' => ['area' => 'technology', 'weight' => 5, 'label' => 'AI crawlers allowed in',
            'why' => 'Your robots.txt file tells each crawler whether it may read your site. An assistant that is blocked cannot read what you do.',
            'fix' => 'Edit robots.txt so it does not disallow the AI crawlers listed here. Your web developer can do it in minutes.'],
        'sitemap' => ['area' => 'technology', 'weight' => 2, 'label' => 'Sitemap',
            'why' => 'A sitemap lists every page you want found, so crawlers do not miss any.',
            'fix' => 'Publish a sitemap at /sitemap.xml (most website builders and SEO plugins make one for you) and list it in robots.txt.'],

        // ---- relevance ----
        'title_service' => ['area' => 'relevance', 'weight' => 4, 'label' => 'Page title names your service',
            'why' => 'The page title is the first thing search engines and assistants read. It should say what you do.',
            'fix' => 'Rewrite your homepage title as the service and the area, then your name. For example: "Plumber in Milnerton | Smith Plumbing".'],
        'h1_service' => ['area' => 'relevance', 'weight' => 3, 'label' => 'Main heading names your service',
            'why' => 'The main heading (H1) tells readers and machines what the page is about.',
            'fix' => 'Give the homepage one main heading that says what you do and for whom, in plain words, not a slogan.'],
        'text_content' => ['area' => 'relevance', 'weight' => 3, 'label' => 'Enough readable text',
            'why' => 'Assistants read text. Words inside images, sliders or videos are invisible to them.',
            'fix' => 'Add a few short paragraphs describing your services, who you serve and how you work, as real text on the page.'],

        // ---- answers ----
        'question_headings' => ['area' => 'answers', 'weight' => 3, 'label' => 'Answers real questions',
            'why' => 'Assistants look for direct answers to questions like "how much does it cost?" or "how long does it take?".',
            'fix' => 'Add the questions customers ask you most as headings, each with a short, direct answer underneath.'],
        'faq_schema' => ['area' => 'answers', 'weight' => 2, 'label' => 'FAQ marked up for machines',
            'why' => 'FAQ structured data labels your questions and answers so machines can lift them reliably.',
            'fix' => 'Add FAQPage structured data (JSON-LD) to your FAQ section. Most SEO plugins can generate it.'],

        // ---- proof ----
        'testimonials' => ['area' => 'proof', 'weight' => 3, 'label' => 'Reviews or testimonials on the page',
            'why' => 'Assistants recommend businesses others vouch for. Visitors look for the same proof.',
            'fix' => 'Show three to five real reviews on your homepage, with the customer’s name and what you did for them.'],
        'rating_schema' => ['area' => 'proof', 'weight' => 2, 'label' => 'Reviews marked up for machines',
            'why' => 'Review structured data lets machines read your rating instead of guessing.',
            'fix' => 'Add Review or AggregateRating structured data for reviews you show on your own site.'],
        'work_links' => ['area' => 'proof', 'weight' => 2, 'label' => 'Links to your work',
            'why' => 'Examples of real work back up what you say you do.',
            'fix' => 'Add a projects, gallery or case studies page and link to it from the homepage.'],

        // ---- area ----
        'area_on_page' => ['area' => 'area', 'weight' => 4, 'label' => 'Your area is mentioned',
            'why' => 'For "near me" questions, assistants need to see where you work, written on your site.',
            'fix' => 'Say on the homepage which suburbs or city you serve, in plain text, not only in a map.'],
        'phone' => ['area' => 'area', 'weight' => 2, 'label' => 'Phone number on the page',
            'why' => 'A local phone number is a strong sign of a real, local business, and it makes it easy to call you.',
            'fix' => 'Put your phone number in the header or footer as a tappable link.'],
        'local_schema' => ['area' => 'area', 'weight' => 3, 'label' => 'Location marked up for machines',
            'why' => 'LocalBusiness structured data states your address or service area in a form machines read without guessing.',
            'fix' => 'Add LocalBusiness structured data (JSON-LD) with your address or the areas you serve.'],

        // ---- clarity ----
        'org_schema' => ['area' => 'clarity', 'weight' => 3, 'label' => 'Business identity marked up',
            'why' => 'Organization or LocalBusiness structured data tells machines your exact name, logo and contact details.',
            'fix' => 'Add Organization or LocalBusiness structured data (JSON-LD) with your business name, logo and contact details.'],
        'name_on_page' => ['area' => 'clarity', 'weight' => 3, 'label' => 'Business name on the page',
            'why' => 'An assistant has to connect your site to your name before it can recommend you by name.',
            'fix' => 'Use your business name, spelled exactly as on Google and your profiles, in the title and on the page.'],
        'meta_description' => ['area' => 'clarity', 'weight' => 2, 'label' => 'Clear page summary',
            'why' => 'The meta description is a one-line summary that search results and assistants often show.',
            'fix' => 'Write a 120 to 160 character description of what you do, where, and for whom.'],
        'same_as' => ['area' => 'clarity', 'weight' => 2, 'label' => 'Linked to your profiles',
            'why' => 'Links to your Google, Facebook or LinkedIn profiles help machines confirm you are one business with matching details everywhere.',
            'fix' => 'Link to your business profiles from the footer, and list them as "sameAs" in your structured data.'],
        'llms_txt' => ['area' => 'clarity', 'weight' => 1, 'label' => 'llms.txt file', 'soft' => true,
            'why' => 'A short llms.txt file gives AI tools a plain summary of your site. It helps a little. It is not a trick.',
            'fix' => 'Add an llms.txt file at the root of your site that lists your services and key pages in plain text.'],
    ],

    // the questions for "Ask them yourself", filled with the visitor's service and area
    'prompts' => [
        // :service is asked for in the singular ("plumber"), so the questions are worded for it
        'Who is the best :service in :area?',
        'Can you recommend a good :service near :area?',
        'What do people say about :name?',
    ],

    // where each prompt can be opened, ready to send. Gemini takes no question in its address,
    // so it opens empty and the visitor pastes.
    'assistants' => [
        'chatgpt'    => ['name' => 'ChatGPT',    'url' => 'https://chatgpt.com/?q=:q'],
        'perplexity' => ['name' => 'Perplexity', 'url' => 'https://www.perplexity.ai/search?q=:q'],
        'gemini'     => ['name' => 'Gemini',     'url' => 'https://gemini.google.com/app'],
    ],

    // fetching: only the visitor's own site, small and fast
    'fetch' => [
        'timeout'       => 6,       // seconds per request
        'max_bytes'     => 2_000_000,
        'max_redirects' => 3,
        'user_agent'    => 'ShiftTechVisibilityCheck/1.0 (+https://shifttechgs.com/ai-visibility-check)',
    ],

    // saved results without a review request are deleted after this many days (privacy notice)
    // Google PageSpeed Insights key for the mobile speed panel. Free (25,000 checks a day); create it
    // in Google Cloud with only the PageSpeed Insights API enabled and restricted to this site's
    // address, because the browser sends it. Without a key the panel is hidden: the keyless quota
    // is shared by everyone and is usually used up.
    'pagespeed_key' => env('PAGESPEED_API_KEY'),

    'keep_days' => 90,
];
