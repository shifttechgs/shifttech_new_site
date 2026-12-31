<?php

namespace App\Jobs;

use App\Models\Discovery;
use App\Services\Discovery\ReportBuilder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class BuildDiscoveryReport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public array $backoff = [30, 120];

    public function __construct(public int $discoveryId, public ?int $userId = null) {}

    public function handle(ReportBuilder $builder): void
    {
        if ($d = Discovery::whereNotNull('completed_at')->find($this->discoveryId)) $builder->store($d, $this->userId);
    }
}
