<?php

/*
| The discovery questionnaire, by version. To change questions once clients have answered a version,
| copy it to a new number and set discovery.questionnaire: answers keep the version they came from.
|
| screen:   section, title (the question on screen), hint, if (when it shows), fields
| field:    type  text | textarea | choice | multi | number | money | date
|           q     its label (left out when the screen title already asks it)
|           q_by  a different wording per answer: ['other_field' => ['answer' => 'wording']]
|           required, options, max, unit, period, if
| if:       every line must hold. ['field', 'in', [...]] | ['field', 'has', [...]] | ['field', 'filled'].
|           'focus' is worked out: the area that matters most (or the only one picked).
| number:   { basis: exact | estimate | unknown, value }. Unknown is never stored as 0.
|
| Rules for wording: ask about things that happened, not opinions or what-ifs. Never name a service.
*/

$enquiry = ['focus', 'in', ['found', 'convert', 'followup']];
$efficiency = ['focus', 'in', ['admin', 'operations', 'connect']];
$scale = ['focus', 'in', ['demand', 'performance']];

return [1 => [
    'sections' => [
        'business' => 'Your business',
        'trigger'  => 'What happened',
        'impact'   => 'Where it hurts',
        'progress' => 'What better looks like',
        'practical'=> 'Practical details',
    ],

    'screens' => [
        // ---------- 1. the business
        'about' => ['section' => 'business', 'title' => 'Tell us a little about your business.', 'fields' => [
            'business_does' => ['type' => 'textarea', 'q' => 'What does your business do?', 'required' => true, 'max' => 1000],
            'business_type' => ['type' => 'choice', 'q' => 'Which is closest?', 'required' => true, 'options' => [
                'services' => 'We provide a service', 'products' => 'We sell products', 'professional' => 'We’re a professional practice', 'startup' => 'We’re just starting out',
            ]],
            'customers' => ['type' => 'text', 'q' => 'Who are your typical customers?', 'max' => 300],
        ]],
        'channels' => ['section' => 'business', 'title' => 'How do customers usually find you?', 'hint' => 'Pick all that apply.', 'fields' => [
            'find_you' => ['type' => 'multi', 'required' => true, 'options' => [
                'google' => 'Google Search', 'maps' => 'Google Maps', 'ai' => 'AI assistants', 'social' => 'Social media', 'referrals' => 'Referrals', 'ads' => 'Paid advertising',
                'location' => 'Physical location', 'existing' => 'Existing relationships', 'other' => 'Other', 'unsure' => 'Not sure',
            ]],
        ]],
        'journey' => ['section' => 'business', 'title' => 'Walk us through how it works today.', 'hint' => 'A few lines is plenty. Rough is fine.', 'fields' => [
            'journey' => ['type' => 'textarea', 'max' => 2000, 'q' => 'Take a recent customer: what happened from their first contact to the job being done and paid for?', 'q_by' => ['business_type' => [
                'products'     => 'Take a recent order: what happened from the customer finding the product to it being delivered and paid for?',
                'professional' => 'Take a recent client: what happened from their first call or email to the work being finished and the invoice paid?',
                'startup'      => 'What have you done so far, from the idea to where you are today?',
            ]]],
        ]],

        // ---------- 2. what happened
        'recent' => ['section' => 'trigger', 'title' => 'What prompted you to reach out?', 'fields' => [
            'trigger' => ['type' => 'textarea', 'q' => 'What happened recently that made you want to change something?', 'required' => true, 'max' => 2000],
        ]],
        'last_time' => ['section' => 'trigger', 'title' => 'Tell us about the last time it happened.', 'fields' => [
            'last_time' => ['type' => 'textarea', 'q' => 'What happened, and how did you or your team handle it?', 'max' => 2000],
            'last_result' => ['type' => 'textarea', 'q' => 'What was the result?', 'max' => 1000],
        ]],
        'tried' => ['section' => 'trigger', 'title' => 'Have you already tried to fix it?', 'fields' => [
            'tried' => ['type' => 'choice', 'required' => true, 'options' => ['yes' => 'Yes', 'no' => 'Not yet']],
            'tried_what' => ['type' => 'textarea', 'q' => 'What did you try, and what did it cost in time or money?', 'max' => 1000, 'if' => [['tried', 'in', ['yes']]]],
            'tried_result' => ['type' => 'textarea', 'q' => 'What worked, and what didn’t?', 'max' => 1000, 'if' => [['tried', 'in', ['yes']]]],
        ]],

        // ---------- 3. where it hurts
        'areas' => ['section' => 'impact', 'title' => 'Where is this affecting your business most?', 'hint' => 'Pick all that apply.', 'fields' => [
            'areas' => ['type' => 'multi', 'required' => true, 'options' => $areas = [
                'found' => 'Getting found by potential customers', 'convert' => 'Turning enquiries into paying customers', 'followup' => 'Following up with customers',
                'admin' => 'Managing repetitive administrative work', 'operations' => 'Managing staff and daily operations', 'connect' => 'Connecting different systems',
                'demand' => 'Handling increasing demand', 'performance' => 'Website or application performance', 'product' => 'Launching a new digital product',
                'other' => 'Other', 'unsure' => 'I’m not sure',
            ]],
        ]],
        'primary' => ['section' => 'impact', 'title' => 'Which one costs you the most right now?', 'if' => [['areas', 'many']], 'fields' => [
            'primary_area' => ['type' => 'choice', 'required' => true, 'options' => $areas, 'only_from' => 'areas'],
        ]],

        // visibility
        'website' => ['section' => 'impact', 'title' => 'Do you have a website?', 'if' => [['focus', 'in', ['found', 'convert']]], 'fields' => [
            'has_website' => ['type' => 'choice', 'required' => true, 'options' => ['yes' => 'Yes', 'no' => 'No']],
            'website_url' => ['type' => 'text', 'q' => 'What’s the address?', 'max' => 200, 'if' => [['has_website', 'in', ['yes']]]],
            'hard_to_find' => ['type' => 'textarea', 'q' => 'When did a customer last struggle to find or contact you? What happened?', 'max' => 1000],
        ]],
        'enquiries' => ['section' => 'impact', 'title' => 'Think about last month’s enquiries.', 'hint' => 'An estimate is fine, and so is “I’m not sure”.', 'if' => [$enquiry], 'fields' => [
            'enquiries' => ['type' => 'number', 'q' => 'How many enquiries did you get?', 'unit' => 'enquiries', 'period' => 'last month', 'required' => true],
            'enquiries_won' => ['type' => 'number', 'q' => 'How many of those became paying customers?', 'unit' => 'customers', 'period' => 'last month'],
            'enquiries_missed' => ['type' => 'number', 'q' => 'How many genuine enquiries never got a reply?', 'unit' => 'enquiries', 'period' => 'last month'],
        ]],
        'tracking' => ['section' => 'impact', 'title' => 'How do you keep track of enquiries?', 'if' => [$enquiry], 'fields' => [
            'enquiries_from' => ['type' => 'text', 'q' => 'Where did most of last month’s enquiries come from?', 'max' => 200],
            'enquiries_tracked' => ['type' => 'choice', 'q' => 'Where are they written down?', 'options' => ['crm' => 'In a CRM or booking system', 'sheet' => 'In a spreadsheet', 'inbox' => 'In our inbox or WhatsApp', 'paper' => 'On paper', 'none' => 'Nowhere, really']],
            'sale_value' => ['type' => 'number', 'q' => 'Roughly what is a typical sale or job worth, in rand?', 'unit' => 'ZAR', 'money' => true, 'period' => 'per sale'],
        ]],
        'replying' => ['section' => 'impact', 'title' => 'How quickly do enquiries get an answer?', 'if' => [['focus', 'in', ['convert', 'followup']]], 'fields' => [
            'response_time' => ['type' => 'choice', 'q' => 'How long did the last few take?', 'options' => ['hour' => 'Within an hour', 'day' => 'The same day', 'days' => 'One to three days', 'longer' => 'Longer than that', 'unsure' => 'I’m not sure']],
            'missed_followup' => ['type' => 'textarea', 'q' => 'When was a follow-up last missed? What happened?', 'max' => 1000],
        ]],

        // efficiency
        'task' => ['section' => 'impact', 'title' => 'Which task takes the most time each week?', 'if' => [$efficiency], 'fields' => [
            'task' => ['type' => 'textarea', 'required' => true, 'max' => 1000],
            'task_tools' => ['type' => 'text', 'q' => 'Which tools do you use for it?', 'max' => 300],
        ]],
        'task_time' => ['section' => 'impact', 'title' => 'How much time does it take?', 'hint' => 'An estimate is fine, and so is “I’m not sure”.', 'if' => [$efficiency], 'fields' => [
            'task_people' => ['type' => 'number', 'q' => 'How many people do it?', 'unit' => 'people'],
            'task_times' => ['type' => 'number', 'q' => 'How many times a week does each of them do it?', 'unit' => 'times', 'period' => 'a week', 'decimal' => true],
            'task_minutes' => ['type' => 'number', 'q' => 'How many minutes does it take each time?', 'unit' => 'minutes'],
        ]],
        'double_entry' => ['section' => 'impact', 'title' => 'Does the same information get typed in more than once?', 'if' => [$efficiency], 'fields' => [
            'double_entry' => ['type' => 'choice', 'required' => true, 'options' => ['no' => 'No, just once', 'two' => 'Yes, in two places', 'more' => 'Yes, in three or more places', 'unsure' => 'I’m not sure']],
            'double_entry_where' => ['type' => 'text', 'q' => 'Where?', 'max' => 300, 'if' => [['double_entry', 'in', ['two', 'more']]]],
            'task_missed' => ['type' => 'textarea', 'q' => 'When did something last slip through? What happened?', 'max' => 1000],
        ]],

        // scale
        'busy' => ['section' => 'impact', 'title' => 'Think about your busiest recent period.', 'if' => [$scale], 'fields' => [
            'busy_when' => ['type' => 'text', 'q' => 'When was it, and what were people trying to do?', 'required' => true, 'max' => 500],
            'volume_unit' => ['type' => 'text', 'q' => 'What do you count? For example orders, visitors or bookings.', 'max' => 60],
            'volume_normal' => ['type' => 'number', 'q' => 'How many in a normal week?', 'unit' => '', 'period' => 'a week'],
            'volume_busy' => ['type' => 'number', 'q' => 'How many in that busy week?', 'unit' => '', 'period' => 'a week'],
        ]],
        'struggle' => ['section' => 'impact', 'title' => 'What struggled first?', 'if' => [$scale], 'fields' => [
            'struggled' => ['type' => 'choice', 'required' => true, 'options' => ['system' => 'The website, app or servers', 'admin' => 'Enquiries, orders or paperwork', 'team' => 'The team doing the work', 'stock' => 'Stock or suppliers', 'unsure' => 'I’m not sure']],
            'struggle_result' => ['type' => 'textarea', 'q' => 'What delays, errors or downtime did it cause?', 'max' => 1000],
            'struggle_block' => ['type' => 'textarea', 'q' => 'What stopped you from handling more?', 'max' => 1000],
        ]],

        // new product
        'product' => ['section' => 'impact', 'title' => 'Tell us about the product.', 'if' => [['focus', 'in', ['product']]], 'fields' => [
            'product_problem' => ['type' => 'textarea', 'q' => 'What problem does it solve, and for whom?', 'required' => true, 'max' => 1000],
            'product_today' => ['type' => 'textarea', 'q' => 'How do those people deal with it today?', 'max' => 1000],
            'product_task' => ['type' => 'text', 'q' => 'What is the one thing a user must be able to do?', 'max' => 300],
        ]],
        'demand' => ['section' => 'impact', 'title' => 'What have potential customers told you?', 'if' => [['focus', 'in', ['product']]], 'fields' => [
            'product_talked' => ['type' => 'choice', 'q' => 'When did you last speak to one?', 'required' => true, 'options' => ['month' => 'In the last month', 'quarter' => 'One to three months ago', 'older' => 'Longer ago', 'never' => 'Not yet']],
            'product_heard' => ['type' => 'textarea', 'q' => 'What did they say or show you?', 'max' => 1000, 'if' => [['product_talked', 'in', ['month', 'quarter', 'older']]]],
            'product_commit' => ['type' => 'choice', 'q' => 'Has anyone committed something to it?', 'required' => true, 'options' => ['money' => 'Yes, money or a signed order', 'time' => 'Yes, time or resources', 'no' => 'Not yet']],
            'product_built' => ['type' => 'textarea', 'q' => 'What have you built or tested so far?', 'max' => 1000],
        ]],

        // other or unsure
        'own_words' => ['section' => 'impact', 'title' => 'Tell us in your own words.', 'if' => [['focus', 'in', ['other', 'unsure']]], 'fields' => [
            'own_words' => ['type' => 'textarea', 'q' => 'What took up more time, money or energy than it should have in the last month?', 'required' => true, 'max' => 2000],
        ]],

        // ---------- 4. progress
        'first_fix' => ['section' => 'progress', 'title' => 'What would meaningful progress look like?', 'fields' => [
            'first_fix' => ['type' => 'textarea', 'q' => 'If one part could be better first, which would it be?', 'required' => true, 'max' => 1000],
            'why_now' => ['type' => 'textarea', 'q' => 'Why is it important now?', 'max' => 1000],
        ]],
        'measure' => ['section' => 'progress', 'title' => 'How would you know it worked?', 'fields' => [
            'measure_now' => ['type' => 'text', 'q' => 'How do you measure it today, and what is the figure now?', 'max' => 300],
            'measure_target' => ['type' => 'text', 'q' => 'What result would make this worth it?', 'max' => 300],
            'measure_when' => ['type' => 'choice', 'q' => 'When should we look back and check?', 'options' => ['30' => 'After 30 days', '90' => 'After 90 days', '180' => 'After six months', 'unsure' => 'I’m not sure']],
        ]],
        'deadline' => ['section' => 'progress', 'title' => 'Is there a date you need this by?', 'fields' => [
            'has_deadline' => ['type' => 'choice', 'required' => true, 'options' => ['yes' => 'Yes', 'soon' => 'No fixed date, but soon', 'no' => 'No rush']],
            'deadline' => ['type' => 'date', 'q' => 'Which date?', 'required' => true, 'if' => [['has_deadline', 'in', ['yes']]]],
            'deadline_why' => ['type' => 'text', 'q' => 'What decides that date?', 'max' => 300, 'if' => [['has_deadline', 'in', ['yes']]]],
        ]],

        // ---------- 5. practical
        'budget' => ['section' => 'practical', 'title' => 'Is there a budget for this?', 'hint' => 'It helps us suggest something that fits. No budget yet is fine.', 'fields' => [
            'budget_state' => ['type' => 'choice', 'required' => true, 'options' => ['approved' => 'Yes, approved', 'pending' => 'Yes, awaiting approval', 'exploring' => 'We are exploring costs', 'none' => 'No budget allocated yet', 'discuss' => 'Prefer to discuss']],
            'budget_range' => ['type' => 'money', 'q' => 'What are you thinking of investing?', 'if' => [['budget_state', 'in', ['approved', 'pending', 'exploring']]]],
            'budget_kind' => ['type' => 'choice', 'q' => 'Is that once-off or monthly?', 'options' => ['once' => 'Once-off', 'monthly' => 'Ongoing, monthly', 'both' => 'Both', 'unsure' => 'I’m not sure'], 'if' => [['budget_state', 'in', ['approved', 'pending', 'exploring']]]],
        ]],
        'decision' => ['section' => 'practical', 'title' => 'Who decides?', 'fields' => [
            'approver' => ['type' => 'choice', 'q' => 'Who approves a project like this?', 'required' => true, 'options' => ['me' => 'I do', 'me_plus' => 'I do, with someone else', 'other' => 'Someone else', 'unsure' => 'I’m not sure']],
            'approval_how' => ['type' => 'text', 'q' => 'How did the last approval like this work?', 'max' => 500, 'if' => [['approver', 'in', ['me_plus', 'other', 'unsure']]]],
            'anything_else' => ['type' => 'textarea', 'q' => 'Anything else we should know before we talk?', 'hint' => 'Please don’t include passwords or your customers’ personal details.', 'max' => 2000],
        ]],
    ],
]];
