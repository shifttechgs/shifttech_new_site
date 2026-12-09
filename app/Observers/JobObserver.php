<?php

namespace App\Observers;

use App\Models\Job;
use App\Models\Invoice;
use App\Models\ActivityLog;
use App\Services\NotificationService;

class JobObserver
{
    public function created(Job $job): void
    {
        ActivityLog::record('created', 'Job', $job->job_id,
            "Project {$job->job_id} created: {$job->job_title}");
    }

    public function updated(Job $job): void
    {
        if ($job->isDirty('job_status')) {
            $old = $job->getOriginal('job_status');
            $new = $job->job_status;

            ActivityLog::record('updated', 'Job', $job->job_id,
                "Project status: " . (Job::STATUSES[$old] ?? $old) . " → " . (Job::STATUSES[$new] ?? $new));

            if ($new === 'Completed') {
                NotificationService::success(
                    "Project launched ✅ {$job->job_id}",
                    "{$job->job_title} is live.",
                    '/luminii/projects/' . $job->job_id
                );

                // Auto-create a draft invoice if none exists, unless the project bills by milestone
                if (!Invoice::where('job_id', $job->job_id)->exists() && !$job->milestones()->where('amount', '>', 0)->exists()) {
                    Invoice::autoCreateFromJob($job);
                }
            } elseif ($new === 'Cancelled') {
                NotificationService::warning(
                    "Project cancelled: {$job->job_id}",
                    "{$job->job_title}",
                    '/luminii/projects/' . $job->job_id
                );
            }
        }
    }
}

