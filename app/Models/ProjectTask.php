<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A task on a project's board. */
class ProjectTask extends Model
{
    public const STATUSES = ['Backlog' => 'Backlog', 'Todo' => 'To do', 'InProgress' => 'In progress', 'Review' => 'Review', 'Done' => 'Done'];
    public const PRIORITIES = ['Urgent', 'High', 'Normal', 'Low'];

    protected $fillable = [
        'job_id', 'milestone_id', 'title', 'description', 'status', 'priority',
        'assignee_id', 'estimate_hours', 'due_date', 'completed_at', 'sort_order',
    ];

    protected $casts = [
        'due_date'       => 'date',
        'completed_at'   => 'datetime',
        'estimate_hours' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $t) {
            if ($t->isDirty('status')) {
                $t->completed_at = $t->status === 'Done' ? ($t->completed_at ?? now()) : null;
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id', 'job_id');
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(ProjectMilestone::class, 'milestone_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->status !== 'Done' && $this->due_date->lt(now('Africa/Johannesburg')->startOfDay());
    }
}
