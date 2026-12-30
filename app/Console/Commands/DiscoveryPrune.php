<?php

namespace App\Console\Commands;

use App\Models\Discovery;
use Illuminate\Console\Command;

/** Deletes discoveries past their keep period (config discovery.retention), with everything attached. */
class DiscoveryPrune extends Command
{
    protected $signature = 'discovery:prune';
    protected $description = 'Delete discovery answers past their keep period';

    public function handle(): int
    {
        $n = Discovery::whereNull('completed_at')->where('expires_at', '<', now()->subDays(config('discovery.retention.unfinished_days')))->get()->each->delete()->count();
        if ($days = (int) config('discovery.retention.completed_days')) {
            $n += Discovery::where('completed_at', '<', now()->subDays($days))->get()->each->delete()->count();
        }
        $this->info("Deleted {$n} discovery record(s).");

        return self::SUCCESS;
    }
}
