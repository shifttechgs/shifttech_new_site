<?php

namespace App\Models;

use App\Services\Discovery\Questionnaire;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** One discovery invitation and the answers given to it. See docs/discovery/ARCHITECTURE.md. */
class Discovery extends Model
{
    public const CHANNELS = [
        'website' => 'Website form', 'whatsapp' => 'WhatsApp', 'linkedin' => 'LinkedIn', 'referral' => 'Referral',
        'call' => 'Phone call', 'email' => 'Email', 'meeting' => 'In person', 'client' => 'Existing client',
    ];

    public const STATUSES = [
        'NotSent' => 'Not sent', 'Invited' => 'Invited', 'Started' => 'Started', 'InProgress' => 'In progress', 'Completed' => 'Completed',
        'UnderReview' => 'Under review', 'Reviewed' => 'Reviewed', 'Expired' => 'Expired', 'Revoked' => 'Revoked',
    ];

    public const OUTCOMES = ['qualified' => 'Qualified', 'further' => 'Further discovery', 'nurture' => 'Keep in touch', 'no_fit' => 'No project'];

    /** still waiting for the client */
    public const OPEN = ['NotSent', 'Invited', 'Started', 'InProgress'];

    protected $guarded = ['id'];

    protected $hidden = ['token_hash', 'token_encrypted'];

    protected $casts = [
        'token_encrypted' => 'encrypted', 'answers' => 'array', 'submission' => 'array',
        'expires_at' => 'datetime', 'revoked_at' => 'datetime', 'invited_at' => 'datetime', 'started_at' => 'datetime',
        'last_activity_at' => 'datetime', 'completed_at' => 'datetime', 'reviewed_at' => 'datetime',
        'follow_up_at' => 'datetime', 'call_booked_at' => 'datetime', 'hourly_cost' => 'float',
    ];

    public function getRouteKeyName(): string { return 'reference'; }

    protected static function booted(): void
    {
        static::creating(function (self $d) {
            $d->reference ??= 'DSC-' . strtoupper(Str::random(8));
        });
    }

    public static function tenantOf(?User $user): string
    {
        return $user?->business_id ?: 'ST-001';
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder { return $q->where('business_id', self::tenantOf($user)); }

    public function lead() { return $this->belongsTo(Lead::class, 'lead_id', 'lead_id'); }
    public function client() { return $this->belongsTo(BusinessClient::class, 'client_id', 'client_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function reviewer() { return $this->belongsTo(User::class, 'reviewed_by'); }
    public function reports() { return $this->hasMany(DiscoveryReport::class)->orderByDesc('version'); }
    public function report() { return $this->hasOne(DiscoveryReport::class)->ofMany('version', 'max'); }
    public function messages() { return $this->hasMany(DiscoveryMessage::class)->orderByDesc('id'); }
    public function events() { return $this->hasMany(DiscoveryEvent::class)->orderByDesc('id'); }

    public function questionnaire(): Questionnaire { return new Questionnaire($this->questionnaire_version); }

    /** what the client's link leads to: revoked | completed | expired | open */
    public function linkState(): string
    {
        return match (true) {
            $this->revoked_at !== null            => 'revoked',
            $this->completed_at !== null          => 'completed',
            (bool) $this->expires_at?->isPast()   => 'expired',
            default                               => 'open',
        };
    }

    public function firstName(): string { return Str::of($this->name)->trim()->explode(' ')->first() ?: $this->name; }

    public function link(): string { return route('discovery.open', $this->token_encrypted); }

    public function log(string $name, ?string $screen = null, ?string $note = null): void
    {
        $this->events()->create(['name' => $name, 'screen' => $screen, 'user_id' => auth()->id(), 'note' => $note ? Str::limit($note, 180) : null, 'created_at' => now()]);
    }

    /** What to do next, for the dashboard: [label, tone] */
    public function nextAction(): array
    {
        $idle = $this->last_activity_at ?? $this->invited_at ?? $this->created_at;

        return match (true) {
            $this->crm_state === 'failed'                                            => ['Retry CRM update', 'danger'],
            (bool) $this->follow_up_at?->isPast() && $this->outcome !== 'no_fit'     => ['Follow up now', 'danger'],
            $this->status === 'Completed' && $this->completed_at?->lt(now()->subDay()) => ['Review overdue', 'danger'],
            $this->status === 'Completed'                                            => ['Review answers', 'primary'],
            $this->status === 'UnderReview'                                          => ['Finish review', 'primary'],
            $this->status === 'Reviewed' && $this->outcome === 'qualified'           => ['Start proposal', 'primary'],
            $this->status === 'Reviewed' && $this->outcome === 'further'             => ['Arrange a call', 'warning'],
            $this->status === 'NotSent'                                              => ['Send the link', 'info'],
            $this->status === 'Expired'                                              => ['Resend or call', 'info'],
            in_array($this->status, self::OPEN, true) && $idle?->lt(now()->subDays(5)) => ['Call instead', 'warning'],
            in_array($this->status, self::OPEN, true)                                => ['Waiting for client', 'gray'],
            default                                                                  => ['Done', 'gray'],
        };
    }
}
