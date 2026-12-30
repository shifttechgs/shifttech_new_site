<?php

namespace App\Services\Discovery;

use App\Models\ActivityLog;
use App\Models\Discovery;
use App\Services\NotificationService;

class LuminiiCrm implements CrmGateway
{
    public function sync(Discovery $discovery): void
    {
        $lead = $discovery->lead;
        if (! $lead || $lead->discovery_status === $discovery->status) return;

        // an older invitation must not overwrite the status of a newer one
        if (Discovery::where('lead_id', $lead->lead_id)->where('id', '>', $discovery->id)->exists()) return;

        $lead->discovery_status = $discovery->status;
        $lead->save();

        ActivityLog::record('discovery', 'Lead', $lead->lead_id, "Discovery {$discovery->reference}: " . strtolower(Discovery::STATUSES[$discovery->status]));

        if ($discovery->status === 'Completed') {
            NotificationService::success("Discovery completed: {$lead->name}", $discovery->company ?: $discovery->reference, route('crm.discovery.show', $discovery, false));
        }
    }

    public function qualify(Discovery $discovery): void
    {
        $lead = $discovery->lead;
        if (! $lead || ! in_array($lead->status, ['New', 'Contacted'], true)) return;

        $was = $lead->status;
        $lead->update(['status' => 'Qualified', 'contacted_at' => $lead->contacted_at ?? now()]);
        ActivityLog::record('status', 'Lead', $lead->lead_id, "Lead {$lead->name}: {$was} → Qualified");
    }
}
