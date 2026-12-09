<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone on a project's team, with their role on it. */
class ProjectMember extends Model
{
    public const ROLES = ['Project lead', 'Developer', 'Designer', 'QA', 'DevOps', 'Strategist', 'Account manager'];

    protected $fillable = ['job_id', 'user_id', 'role', 'bill_rate'];

    protected $casts = ['bill_rate' => 'decimal:2'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id', 'job_id');
    }
}
