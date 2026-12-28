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

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
