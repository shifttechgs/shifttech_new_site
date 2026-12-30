<?php

/*
| The offers a discovery report can point to. Prices are the ones in the Client Offer Guide (2027),
| the only place in the code they are set. THIS REPOSITORY IS PUBLIC: never add hourly cost rates,
| margins or negotiation rules here; those stay in the internal playbook.
| price: [from, to] per currency; to = null means a flat fee, plus = true means "and up".
*/

return [
    'offers' => [
        'business_website'    => ['pillar' => 'visibility', 'name' => 'Business Website', 'zar' => [15000, null], 'eur' => [1500, null], 'time' => '10 working days', 'fits' => 'Up to 5 pages, enquiry forms, WhatsApp, search basics and analytics.'],
        'growth_website'      => ['pillar' => 'visibility', 'name' => 'Growth Website', 'zar' => [30000, null], 'eur' => [3000, null], 'time' => '10 working days', 'fits' => 'Up to 10 pages, content management, advanced SEO, conversion tracking and automatic replies.'],
        'ecommerce'           => ['pillar' => 'visibility', 'name' => 'E-commerce website', 'custom' => true, 'fits' => 'An online store. Quoted separately.'],
        'interactive_website' => ['pillar' => 'visibility', 'name' => 'Highly interactive website', 'custom' => true, 'fits' => 'Custom interaction beyond the packages. Quoted separately.'],
        'search_visibility'   => ['pillar' => 'visibility', 'name' => 'Search and AI visibility', 'custom' => true, 'fits' => 'Being found on Google and in AI answers. No one-off price in the guide.'],
        'workflow_automation' => ['pillar' => 'efficiency', 'name' => 'Workflow Automation', 'zar' => [15000, 40000], 'eur' => [1500, 4000], 'time' => '2 to 4 weeks', 'fits' => 'One repeatable process, up to three systems.'],
        'operations_system'   => ['pillar' => 'efficiency', 'name' => 'Operations System', 'zar' => [60000, 150000], 'eur' => [6000, 15000], 'time' => '6 to 12 weeks', 'fits' => 'Up to three linked tasks that need shared records and roles.'],
        'ai_workflow'         => ['pillar' => 'efficiency', 'name' => 'AI-enabled Workflow', 'zar' => [30000, 80000], 'eur' => [3000, 8000], 'plus' => true, 'time' => '4 to 8 weeks', 'fits' => 'One reading or sorting task that simple rules cannot handle.'],
        'product_mvp'         => ['pillar' => 'scale', 'name' => 'Product MVP', 'zar' => [100000, 250000], 'eur' => [10000, 25000], 'plus' => true, 'time' => '8 to 14 weeks', 'fits' => 'The core journey of a new product, once there is evidence of demand.'],
        'business_platform'   => ['pillar' => 'scale', 'name' => 'Business Platform', 'zar' => [150000, 300000], 'eur' => [15000, 30000], 'plus' => true, 'time' => 'In phases', 'fits' => 'Several teams sharing permissions, data and reporting.'],
        'cloud_devops'        => ['pillar' => 'scale', 'name' => 'Cloud & DevOps Foundation', 'zar' => [30000, 100000], 'eur' => [3000, 10000], 'plus' => true, 'time' => '3 to 6 weeks', 'fits' => 'One application with release, downtime or recovery problems.'],
        'care_plan'           => ['pillar' => 'recurring', 'name' => 'Care plan (monthly)', 'zar' => [1500, 3000], 'eur' => [150, 300], 'monthly' => true, 'fits' => 'Monitoring, updates and small edits.'],
        'growth_plan'         => ['pillar' => 'recurring', 'name' => 'Growth plan (monthly)', 'zar' => [5000, 12000], 'eur' => [500, 1200], 'monthly' => true, 'fits' => 'Monthly search, AI visibility and conversion work.'],
        'engineering_partner' => ['pillar' => 'recurring', 'name' => 'Engineering Partner (monthly)', 'zar' => [15000, 35000], 'eur' => [1500, 3500], 'plus' => true, 'monthly' => true, 'fits' => 'Reserved monthly time for features, integrations and releases.'],
        'paid_discovery'      => ['pillar' => 'other', 'name' => 'Paid technical discovery', 'zar' => [3500, 10000], 'eur' => [350, 1000], 'fits' => 'Unclear custom integrations, data migration or business rules.'],
        'existing_tools'      => ['pillar' => 'other', 'name' => 'Set up the tools they already have', 'fits' => 'A setting or feature in a tool they already pay for solves it.'],
        'process_change'      => ['pillar' => 'other', 'name' => 'Improve the process first', 'fits' => 'Clear ownership or steps solve it without new software.'],
        'further_discovery'   => ['pillar' => 'other', 'name' => 'More discovery needed', 'fits' => 'The problem or its impact is still unclear.'],
        'no_project'          => ['pillar' => 'other', 'name' => 'No project needed now', 'fits' => 'Nothing worth paying for at the moment.'],
        'nurture'             => ['pillar' => 'other', 'name' => 'Keep in touch', 'fits' => 'A real need, but not now.'],
    ],

    'pillars' => ['visibility' => 'Visibility', 'efficiency' => 'Efficiency', 'scale' => 'Scale', 'recurring' => 'Ongoing', 'other' => 'Other'],

    // Investment ranges the client can pick, lined up with the price points above. The guide has
    // no USD prices, so USD and other currencies ask for an amount instead of offering ranges.
    'budget_bands' => [
        'ZAR' => ['15000' => 'Up to R15 000', '30000' => 'R15 000 to R30 000', '60000' => 'R30 000 to R60 000', '150000' => 'R60 000 to R150 000', '300000' => 'R150 000 to R300 000', '300001' => 'More than R300 000'],
        'EUR' => ['1500' => 'Up to €1 500', '3000' => '€1 500 to €3 000', '6000' => '€3 000 to €6 000', '15000' => '€6 000 to €15 000', '30000' => '€15 000 to €30 000', '30001' => 'More than €30 000'],
    ],
];
