<?php

namespace App\Observers;

use App\Models\Lead;
use App\Models\ActivityLog;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;

class ContactFormObserver
{
    /** A won lead that came through discovery counts in its funnel (docs/discovery). */
    public function updated(Lead $lead): void
    {
        if (! $lead->wasChanged('status') || $lead->status !== 'Converted') return;
        try {
            $d = $lead->discoveries()->whereNotNull('completed_at')->first();
            if ($d && ! $d->events()->where('name', 'deal_won')->exists()) $d->log('deal_won');
        } catch (\Throwable $e) {
            Log::error('Could not record a won discovery', ['lead_id' => $lead->lead_id, 'error' => $e->getMessage()]);
        }
    }

    public function created(Lead $lead): void
    {
        // Audit trail and CRM notifications are secondary to capturing the
        // lead. This runs inside Lead::create(), so an exception here would
        // surface to the caller as if the lead had failed to save.
        try {
            ActivityLog::record('created', 'Lead', $lead->lead_id,
                "New {$lead->source} lead from {$lead->name}" . ($lead->email ? " <{$lead->email}>" : ''));

            $services = $lead->services_interested;

            NotificationService::info(
                "New Lead: {$lead->name}",
                (Lead::sourceOptions()[$lead->source] ?? $lead->source)
                    . (is_array($services) && $services ? ' — ' . implode(', ', $services) : ''),
                '/useluminii/leads'
            );
        } catch (\Throwable $e) {
            Log::error('Lead created but post-save notification failed', [
                'lead_id' => $lead->lead_id,
                'error'   => $e->getMessage(),
            ]);
        }
    }
}
