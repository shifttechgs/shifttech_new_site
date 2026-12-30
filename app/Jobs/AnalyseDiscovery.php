<?php

namespace App\Jobs;

use App\Models\DiscoveryReport;
use App\Services\Discovery\Ai\Analyst;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/** The optional written analysis. The report is already complete without it. */
class AnalyseDiscovery implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;
    public int $timeout = 200;
    public array $backoff = [120];

    public function __construct(public int $reportId) {}

    public function handle(Analyst $analyst): void
    {
        $r = DiscoveryReport::with('discovery.lead')->find($this->reportId);
        if (! $r || $r->ai_status !== 'pending') return;
        $r->update(['ai' => $analyst->analyse($r), 'ai_status' => 'done', 'ai_error' => null]);
    }

    public function failed(?\Throwable $e): void
    {
        DiscoveryReport::whereKey($this->reportId)->update(['ai_status' => 'failed', 'ai_error' => Str::limit($e?->getMessage() ?? 'Unknown error', 180)]);
    }
}
