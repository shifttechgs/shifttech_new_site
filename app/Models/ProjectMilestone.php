<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A project milestone: a deliverable with a due date and what it bills when delivered. */
class ProjectMilestone extends Model
{
    public const STATUSES = ['Planned' => 'Planned', 'InProgress' => 'In progress', 'Done' => 'Delivered', 'SignedOff' => 'Signed off'];

    protected $fillable = [
        'job_id', 'title', 'description', 'due_date', 'amount', 'status',
        'signed_off_by', 'signed_off_at', 'invoice_id', 'sort_order',
    ];

    protected $casts = [
        'due_date'      => 'date',
        'signed_off_at' => 'datetime',
        'amount'        => 'decimal:2',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id', 'job_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'milestone_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function isDelivered(): bool
    {
        return in_array($this->status, ['Done', 'SignedOff'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
