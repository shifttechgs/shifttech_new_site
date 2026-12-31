<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

// The privacy notice promises AI visibility check results are deleted after keep_days unless
// the visitor asked for a review (then the result lives on as part of the Lead).
Artisan::command('aivis:prune', function () {
    $days = (int) config('ai-visibility-check.keep_days');
    $n = \App\Models\AiVisibilityCheck::whereNull('lead_id')->where('created_at', '<', now()->subDays($days))->delete();
    $this->info("Deleted {$n} AI visibility check result(s) older than {$days} days.");
})->purpose('Delete saved AI visibility check results past their keep period');

\Illuminate\Support\Facades\Schedule::command('aivis:prune')->dailyAt('03:00');

// Client discovery (docs/discovery). The queue line sends its emails and builds its reports, so no
// permanent worker is needed; it stops as soon as the queue is empty.
\Illuminate\Support\Facades\Schedule::command('discovery:tick')->everyFiveMinutes()->withoutOverlapping(10);
\Illuminate\Support\Facades\Schedule::command('discovery:prune')->dailyAt('03:10');
\Illuminate\Support\Facades\Schedule::command('queue:work --queue=' . config('discovery.queue') . ' --stop-when-empty --max-time=240 --timeout=200')
    ->everyMinute()->withoutOverlapping(10)->runInBackground();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
