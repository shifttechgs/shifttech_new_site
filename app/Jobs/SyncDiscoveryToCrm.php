<?php

namespace App\Jobs;

use App\Models\Discovery;
use App\Services\Discovery\CrmGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class SyncDiscoveryToCrm implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;
    public array $backoff = [60, 300, 900];

    public function __construct(public int $discoveryId) {}

    public function handle(CrmGateway $crm): void
    {
        $d = Discovery::with('lead')->find($this->discoveryId);
        if (! $d) return;
        $crm->sync($d);
        Discovery::whereKey($d->id)->update(['crm_state' => 'synced', 'crm_error' => null]);
    }

    public function failed(?\Throwable $e): void
    {
        Discovery::whereKey($this->discoveryId)->update(['crm_state' => 'failed', 'crm_error' => Str::limit(class_basename($e) . ': ' . $e?->getMessage(), 180)]);
    }
}
