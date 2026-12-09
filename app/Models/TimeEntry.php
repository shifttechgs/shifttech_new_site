<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Time someone logged on a project. A running timer is an entry with running_since set. */
class TimeEntry extends Model
{
    protected $fillable = ['user_id', 'job_id', 'task_id', 'work_date', 'minutes', 'billable', 'note', 'running_since', 'invoice_id'];

    protected $casts = [
        'work_date'     => 'date',
        'running_since' => 'datetime',
        'billable'      => 'boolean',
        'minutes'       => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id', 'job_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(ProjectTask::class, 'task_id');
    }

    /** Minutes including a running timer's time so far. */
    public function totalMinutes(): int
    {
        return $this->minutes + ($this->running_since ? (int) $this->running_since->diffInMinutes(now(), true) : 0);
    }

    public function hours(): float
    {
        return round($this->totalMinutes() / 60, 2);
    }

    /** "1h 30m" style. */
    public static function fmt(int|float $minutes): string
    {
        $minutes = (int) round($minutes);
        $h = intdiv($minutes, 60); $m = $minutes % 60;
        return $h && $m ? "{$h}h {$m}m" : ($h ? "{$h}h" : "{$m}m");
    }

    /** Accepts "1.5", "1:30", "90m", "1h 30m", "2h" and returns minutes (null if it can't read it). */
    public static function parseDuration(?string $in): ?int
    {
        $s = strtolower(trim((string) $in));
        if ($s === '') return null;
        if (preg_match('/^(\d+):(\d{1,2})$/', $s, $m)) return (int) $m[1] * 60 + (int) $m[2];
        if (preg_match('/^(?:(\d+(?:[.,]\d+)?)\s*h)?\s*(?:(\d+)\s*m(?:in)?)?$/', $s, $m) && ($m[1] ?? '') . ($m[2] ?? '') !== '') {
            return (int) round((float) str_replace(',', '.', $m[1] ?? 0) * 60) + (int) ($m[2] ?? 0);
        }
        if (is_numeric(str_replace(',', '.', $s))) return (int) round((float) str_replace(',', '.', $s) * 60);
        return null;
    }

    /** The rate this person bills on this project: the project's member rate, else their own. */
    public function billRate(): float
    {
        $member = ProjectMember::where('job_id', $this->job_id)->where('user_id', $this->user_id)->first();
        return (float) ($member?->bill_rate ?? $this->user?->bill_rate ?? 0);
    }
}
