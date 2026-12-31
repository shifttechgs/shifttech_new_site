<?php

/*
| Client discovery: the questionnaire a lead fills in before the first call (/discovery/{token}),
| and the internal report built from it (/luminii/discovery). See docs/discovery/.
| The questions are in config/discovery-questions.php, the offers in config/discovery-offers.php.
*/

return [

    // Send an invitation by itself when someone submits the contact form. Off until switched on in
    // .env, so a deploy never starts emailing clients on its own. Staff can always invite by hand.
    'auto_invite' => (bool) env('DISCOVERY_AUTO_INVITE', false),

    // the version new invitations use; older ones keep the version they started with
    'questionnaire' => 1,

    'expires_days' => (int) env('DISCOVERY_EXPIRES_DAYS', 14),

    // hours after the invitation email; both are skipped once completed, revoked or expired
    'reminders' => [
        'reminder_1' => (int) env('DISCOVERY_REMINDER_HOURS', 48),
        'reminder_2' => (int) env('DISCOVERY_FINAL_REMINDER_HOURS', 120),
    ],

    // where "Book a discovery call" goes; empty shows WhatsApp, phone and email instead
    'booking_url' => env('DISCOVERY_BOOKING_URL'),

    'contact' => ['whatsapp' => '27814303023', 'phone' => '+27 81 430 3023', 'email' => 'sales@shifttechgs.com'],

    // The queue its emails and reports run on. The scheduler drains it every minute, so no
    // permanent worker is needed, but cron must be running `php artisan schedule:run`.
    'queue' => 'discovery',

    // Days until deletion. Unfinished ones: after they expire. Completed ones: after submission;
    // null keeps them until someone decides (see DEPLOYMENT.md, POPIA).
    'retention' => [
        'unfinished_days' => (int) env('DISCOVERY_KEEP_UNFINISHED_DAYS', 90),
        'completed_days'  => env('DISCOVERY_KEEP_COMPLETED_DAYS'),
    ],

    // staff roles that may see answers and reports (users.role)
    'roles' => ['SuperAdmin', 'Admin', 'SalesRep'],

    // Optional written analysis. 'none' = off: the report still has its facts, sums and offer.
    // Turning it on sends the answers (without name, email, phone or company) to the provider.
    'ai' => [
        'provider' => env('DISCOVERY_AI_PROVIDER', 'none'),   // none | claude
        'timeout'  => 180,
        'claude'   => [
            'key'    => env('ANTHROPIC_API_KEY'),
            'model'  => env('DISCOVERY_AI_MODEL', 'claude-opus-5-6'),
            'effort' => 'medium',
        ],
    ],
];
