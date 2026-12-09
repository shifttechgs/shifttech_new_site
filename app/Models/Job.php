<?php

namespace App\Models;

use App\Models\ActivityLog;
use App\Services\NotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Job extends Model
{
    use SoftDeletes;

    protected $table = 'crm_jobs';

    public function getRouteKeyName(): string
    {
        return 'job_id';
    }
    protected $fillable = [
        'job_id', 'business_id', 'user_id', 'client_id', 'quote_id', 'request_id',
        'job_title', 'instructions', 'job_notes', 'job_status',
        'scheduled_status', 'assigned_status', 'team_member_assigned_id',
        'job_conversion_type', 'job_converted_by', 'invoicing_reminder',
        'schedule_later', 'job_date_time',
        'project_type', 'pricing_model', 'budget_amount', 'budget_hours', 'start_date', 'target_date',
        'launched_at', 'project_lead_id', 'repo_url', 'staging_url', 'live_url',
    ];

    protected $casts = [
        'job_date_time' => 'datetime',
        'start_date'    => 'date',
        'target_date'   => 'date',
        'launched_at'   => 'datetime',
        'budget_amount' => 'decimal:2',
        'budget_hours'  => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->job_id)) {
                $model->job_id = 'PRJ-' . strtoupper(substr(uniqid(), -6));
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(BusinessClient::class, 'client_id', 'client_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class, 'quote_id', 'quote_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'team_member_assigned_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function clientRequest(): BelongsTo
    {
        return $this->belongsTo(\App\Models\ClientRequest::class, 'request_id', 'request_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(JobItem::class, 'job_id', 'job_id')->orderBy('sort_order');
    }

    public function scheduledJob(): HasOne
    {
        return $this->hasOne(ScheduledJob::class, 'job_id', 'job_id');
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class, 'job_id', 'job_id');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(JobStatusLog::class, 'job_id', 'job_id')->orderBy('created_at');
    }

        // ── Project (Agency OS phase 1) ────────────────────────────────────────

    /** Status values stored in job_status, with the project wording shown on screen. */
    public const STATUSES = [
        'New'        => 'Planned',
        'Scheduled'  => 'Starting',
        'InProgress' => 'In build',
        'UAT'        => 'UAT',
        'OnHold'     => 'On hold',
        'Completed'  => 'Launched',
        'Cancelled'  => 'Cancelled',
    ];
    public const OPEN_STATUSES = ['New', 'Scheduled', 'InProgress', 'UAT', 'OnHold'];
    public const TYPES = ['Build', 'Discovery', 'Retainer', 'Support', 'Internal'];
    public const PRICING = [
        'Fixed'    => 'Fixed price',
        'TandM'    => 'Time & materials',
        'Capped'   => 'T&M with a cap',
        'Retainer' => 'Retainer',
    ];

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'job_id', 'job_id')->orderBy('sort_order')->orderBy('due_date');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(ProjectTask::class, 'job_id', 'job_id')->orderBy('sort_order')->orderBy('id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class, 'job_id', 'job_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'job_id', 'job_id');
    }

    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class, 'job_id', 'job_id');
    }

    /**
     * Hours and money: logged vs budget, cost, burn, forecast and margin.
     * Revenue: fixed and capped use the budget, T&M uses billable hours × rate, retainers use what was invoiced.
     */
    public function budgetStats(): array
    {
        $entries = $this->relationLoaded('timeEntries') ? $this->timeEntries : $this->timeEntries()->with('user')->get();
        $entries->loadMissing('user');
        $rates = ProjectMember::where('job_id', $this->job_id)->pluck('bill_rate', 'user_id');
        $minutes = $billMin = 0; $cost = $value = $unbilled = 0.0;
        foreach ($entries as $e) {
            $m = $e->totalMinutes(); $h = $m / 60;
            $minutes += $m;
            $cost += $h * (float) ($e->user->cost_rate ?? 0);
            if ($e->billable) {
                $billMin += $m;
                $rate = (float) ($rates[$e->user_id] ?? $e->user->bill_rate ?? 0);
                $value += $h * $rate;
                if (! $e->invoice_id && ! $e->running_since) $unbilled += $h * $rate;
            }
        }
        $hours = $minutes / 60;
        $invoiced = (float) $this->invoices()->where('status', '!=', 'Cancelled')->sum('total_amount');
        $revenue = match ($this->pricing_model) {
            'TandM'    => $value,
            'Capped'   => min($value, (float) ($this->budget_amount ?: $value)),
            'Retainer' => $invoiced,
            default    => (float) ($this->budget_amount ?: $invoiced),
        };
        $progress = $this->progress();
        return [
            'hours'          => round($hours, 2),
            'billable_hours' => round($billMin / 60, 2),
            'budget_hours'   => $this->budget_hours ? (float) $this->budget_hours : null,
            'burn'           => $this->budget_hours ? (int) round($hours / (float) $this->budget_hours * 100) : null,
            'eac_hours'      => $progress > 0 && $hours > 0 ? round($hours / ($progress / 100), 1) : null,
            'cost'           => round($cost, 2),
            'value'          => round($value, 2),
            'unbilled'       => round($unbilled, 2),
            'revenue'        => round($revenue, 2),
            'margin'         => $revenue > 0 && $cost > 0 ? (int) round(($revenue - $cost) / $revenue * 100) : null,
            'effective_rate' => $hours > 0 && $revenue > 0 ? round($revenue / $hours) : null,
            'progress'       => $progress,
        ];
    }
    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_lead_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->job_status] ?? (string) $this->job_status;
    }

    public function isOpen(): bool
    {
        return in_array($this->job_status, self::OPEN_STATUSES, true);
    }

    /** Share of the work done: tasks done ÷ all tasks, or milestones done when there are no tasks. */
    public function progress(): int
    {
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();
        if ($tasks->count()) {
            return (int) round($tasks->where('status', 'Done')->count() / $tasks->count() * 100);
        }
        $ms = $this->relationLoaded('milestones') ? $this->milestones : $this->milestones()->get();
        if ($ms->count()) {
            return (int) round($ms->whereIn('status', ['Done', 'SignedOff'])->count() / $ms->count() * 100);
        }
        return $this->job_status === 'Completed' ? 100 : 0;
    }

    /**
     * Health, worked out (never typed): schedule, open money and budget.
     * Returns ['tone' => green|amber|red|gray, 'label' => ..., 'reasons' => [...]].
     */
    public function health(): array
    {
        if (! $this->isOpen()) {
            return ['tone' => 'gray', 'label' => $this->status_label, 'reasons' => []];
        }

        $today = now('Africa/Johannesburg')->startOfDay();
        $ms = $this->relationLoaded('milestones') ? $this->milestones : $this->milestones()->get();
        $tasks = $this->relationLoaded('tasks') ? $this->tasks : $this->tasks()->get();
        $red = []; $amber = [];

        $late = $ms->filter(fn ($m) => $m->due_date && $m->due_date->lt($today) && ! $m->isDelivered());
        foreach ($late as $m) {
            $days = (int) abs($m->due_date->diffInDays($today));
            $why = "Milestone “{$m->title}” is {$days} " . ($days === 1 ? 'day' : 'days') . ' late';
            if ($days > 7) $red[] = $why; else $amber[] = $why;
        }

        if ($this->target_date) {
            $target = \Illuminate\Support\Carbon::parse($this->target_date);
            if ($target->lt($today)) {
                $red[] = 'Past the target launch (' . $target->format('d M') . ')';
            } elseif ((int) $today->diffInDays($target) <= 7 && $this->progress() < 80) {
                $amber[] = 'Launch in ' . (int) $today->diffInDays($target) . ' days, ' . $this->progress() . '% done';
            }
        }

        $lateTasks = $tasks->filter(fn ($t) => $t->due_date && $t->due_date->lt($today) && $t->status !== 'Done')->count();
        if ($lateTasks >= 3) $red[] = "{$lateTasks} tasks overdue";
        elseif ($lateTasks) $amber[] = "{$lateTasks} " . ($lateTasks === 1 ? 'task' : 'tasks') . ' overdue';

        $toInvoice = $ms->filter(fn ($m) => $m->isDelivered() && $m->amount > 0 && ! $m->invoice_id)->sum('amount');
        if ($toInvoice > 0) $amber[] = 'R ' . number_format($toInvoice, 0, '.', ' ') . ' delivered, not invoiced';

        if ($this->budget_hours) {
            $hrs = $this->timeEntries()->get()->sum(fn ($e) => $e->totalMinutes()) / 60;
            $burn = (int) round($hrs / (float) $this->budget_hours * 100);
            if ($burn > 100) $red[] = "Over the hours budget ({$burn}% used)";
            elseif ($burn >= 50 && $burn - $this->progress() > 20) $amber[] = "{$burn}% of hours used, " . $this->progress() . '% done';
            elseif ($this->progress() >= 20 && $hrs > 0 && ($eac = $hrs / ($this->progress() / 100)) > (float) $this->budget_hours * 1.1) {
                $amber[] = 'Heading for ' . round($eac) . 'h against a ' . (float) $this->budget_hours . 'h budget';
            }
        }
        if ($this->job_status === 'OnHold') $amber[] = 'On hold';

        if ($red) return ['tone' => 'red', 'label' => 'Off track', 'reasons' => array_merge($red, $amber)];
        if ($amber) return ['tone' => 'amber', 'label' => 'At risk', 'reasons' => $amber];
        return ['tone' => 'green', 'label' => 'On track', 'reasons' => []];
    }

    /**
     * Transition job status, log the change, optionally notify the client by email.
     */
    public function transitionStatus(string $toStatus, ?string $note = null, bool $notifyClient = false): void
    {
        $fromStatus = $this->job_status;

        $this->update(['job_status' => $toStatus]);

        JobStatusLog::create([
            'job_id'          => $this->job_id,
            'from_status'     => $fromStatus,
            'to_status'       => $toStatus,
            'note'            => $note,
            'client_notified' => $notifyClient,
            'changed_by'      => auth()->id(),
        ]);

        $clientName = optional($this->client)->company
            ?: trim(optional($this->client)->firstname . ' ' . optional($this->client)->lastname);

        ActivityLog::record('updated', 'Job', $this->job_id,
            "Job status changed: {$fromStatus} → {$toStatus}" . ($note ? " — {$note}" : ''));

        if ($notifyClient && $this->client?->email) {
            match($toStatus) {
                'Scheduled'  => \Illuminate\Support\Facades\Mail::to($this->client->email)
                                    ->send(new \App\Mail\JobScheduledMail($this)),
                'Completed'  => \Illuminate\Support\Facades\Mail::to($this->client->email)
                                    ->send(new \App\Mail\JobCompletedMail($this)),
                default      => null,
            };
        }

        $link = '/luminii/projects/' . $this->job_id;
        match($toStatus) {
            'Scheduled'  => NotificationService::info("Job Scheduled — {$clientName}", "{$this->job_id} · {$this->job_date_time?->format('d M Y H:i')}", $link),
            'InProgress' => NotificationService::info("Job Started — {$clientName}", "{$this->job_id} is now in progress.", $link),
            'Completed'  => NotificationService::success("Job Completed — {$clientName}", "{$this->job_id} · Ready to invoice.", $link),
            'Cancelled'  => NotificationService::warning("Job Cancelled — {$clientName}", "{$this->job_id} has been cancelled.", $link),
            default      => null,
        };
    }
}




