<?php

namespace App\Console\Commands;

use App\Models\Discovery;
use App\Models\DiscoveryMessage;
use App\Services\Discovery\DiscoveryService;
use Illuminate\Console\Command;

/** Expires old invitations and queues the two reminders. Safe to run as often as you like. */
class DiscoveryTick extends Command
{
    protected $signature = 'discovery:tick';
    protected $description = 'Expire discovery invitations and queue reminders';

    public function handle(DiscoveryService $service): int
    {
        Discovery::whereIn('status', Discovery::OPEN)->where('expires_at', '<=', now())->each(fn ($d) => $service->expire($d));

        // a send that was cut off half way: it may have gone, so it is shown to staff, not repeated
        DiscoveryMessage::where('status', 'sending')->where('updated_at', '<', now()->subMinutes(15))
            ->update(['status' => 'failed', 'error' => 'Interrupted while sending. Check before sending again.']);

        [$first, $final] = [config('discovery.reminders.reminder_1'), config('discovery.reminders.reminder_2')];
        Discovery::whereIn('status', Discovery::OPEN)->whereNull('revoked_at')->whereNull('completed_at')->whereNotNull('email')
            ->where('expires_at', '>', now())->where('invited_at', '<=', now()->subHours($first))
            ->where(fn ($q) => $q->whereNull('last_activity_at')->orWhere('last_activity_at', '<', now()->subDay()))   // not while they are busy with it
            ->each(function (Discovery $d) use ($service, $final) {
                $sent = $d->messages()->where('kind', 'reminder_1')->where('created_at', '>=', $d->invited_at)->first();
                if (! $sent) $service->email($d, 'reminder_1');
                // after downtime both can be due at once: keep a day between them
                elseif ($d->invited_at->lte(now()->subHours($final)) && $sent->created_at->lte(now()->subDay())) $service->email($d, 'reminder_2');
            });

        return self::SUCCESS;
    }
}
