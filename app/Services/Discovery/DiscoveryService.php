<?php

namespace App\Services\Discovery;

use App\Jobs\BuildDiscoveryReport;
use App\Jobs\SendDiscoveryEmail;
use App\Jobs\SyncDiscoveryToCrm;
use App\Models\BusinessClient;
use App\Models\Discovery;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Everything that changes a discovery: inviting, answering, submitting, revoking. */
class DiscoveryService
{
    // ---------------------------------------------------------------- inviting

    /** From the contact form. Someone with an invitation still open does not get a second one. */
    public function inviteFromWebsite(Lead $lead): ?Discovery
    {
        if (! config('discovery.auto_invite') || ! $lead->email) return null;

        $open = Discovery::where('email', $lead->email)->whereIn('status', Discovery::OPEN)
            ->whereNull('revoked_at')->where('expires_at', '>', now())->first();
        if ($open) {
            $open->log('repeat_enquiry', null, $lead->lead_id);

            return null;
        }

        return $this->invite($this->create($lead, 'website'));
    }

    public function create(Lead|BusinessClient $who, string $channel, ?string $tenant = null): Discovery
    {
        $isLead = $who instanceof Lead;
        $d = new Discovery([
            'business_id' => $tenant ?? 'ST-001',
            'lead_id'     => $isLead ? $who->lead_id : null,
            'client_id'   => $isLead ? null : $who->client_id,
            'channel'     => $channel,
            'name'        => Str::limit($isLead ? $who->name : trim($who->full_name, ' -'), 150, ''),
            'email'       => $who->email ?: null,
            'company'     => $who->company ? Str::limit($who->company, 150, '') : null,
            'assigned_to' => $isLead ? $who->assigned_to : $who->user_id,
            'created_by'  => auth()->id(),
            'questionnaire_version' => config('discovery.questionnaire'),
        ]);
        $this->newToken($d);
        $d->save();
        $d->log('created');

        return $d;
    }

    private function newToken(Discovery $d): void
    {
        $token = Str::random(48);
        $d->fill(['token_hash' => self::hash($token), 'token_encrypted' => $token, 'expires_at' => now()->addDays(config('discovery.expires_days')), 'revoked_at' => null, 'invited_at' => null]);
    }

    public static function hash(string $token): string { return hash('sha256', $token); }

    public static function byToken(string $token): ?Discovery
    {
        return preg_match('/^[A-Za-z0-9]{48}$/', $token) ? Discovery::where('token_hash', self::hash($token))->first() : null;
    }

    /** Email the invitation (again). The status becomes Invited once the email has really gone. */
    public function invite(Discovery $d): Discovery
    {
        $this->email($d, 'invitation', ':' . ($d->messages()->where('kind', 'invitation')->count() + 1));

        return $d->refresh();
    }

    /** Staff shared the link themselves, for example on WhatsApp. */
    public function markShared(Discovery $d): void
    {
        $d->log('link_copied');
        $this->markInvited($d);
    }

    public function markInvited(Discovery $d): void
    {
        if ($d->invited_at) return;
        $d->invited_at = now();
        if ($d->status === 'NotSent') $d->status = 'Invited';
        $d->save();
        $d->log('discovery_invitation_sent');
        $this->sync($d);
    }

    public function revoke(Discovery $d): void
    {
        if ($d->completed_at || $d->revoked_at) return;
        $d->update(['revoked_at' => now(), 'status' => 'Revoked']);
        $d->log('revoked');
        $this->sync($d);
    }

    /** A new link and a new expiry; the old link stops working, the answers so far stay. */
    public function regenerate(Discovery $d): void
    {
        if ($d->completed_at) return;
        $this->newToken($d);
        $d->status = 'NotSent';
        $d->save();
        $d->log('link_regenerated');
        $this->sync($d);
    }

    public function expire(Discovery $d): void
    {
        $d->update(['status' => 'Expired']);
        $d->log('expired');
        $this->sync($d);
    }

    // ---------------------------------------------------------------- answering

    public function start(Discovery $d): void
    {
        if ($d->started_at) {
            $d->log('discovery_resumed');
            if (in_array($d->status, ['NotSent', 'Invited'], true)) $this->become($d, $d->answers ? 'InProgress' : 'Started');

            return;
        }
        $d->started_at = $d->last_activity_at = now();
        $d->log('discovery_started');
        $this->become($d, 'Started');
    }

    /**
     * Save one screen. Partial answers are kept as they are; $complete is the client pressing
     * Continue, which is when required questions count.
     *
     * @return array{errors: array, progress: int}
     */
    public function save(Discovery $d, string $screen, array $input, bool $complete): array
    {
        return DB::transaction(function () use ($d, $screen, $input, $complete) {
            $d = Discovery::lockForUpdate()->findOrFail($d->id);
            abort_unless($d->linkState() === 'open', 409);

            $q = $d->questionnaire();
            abort_unless(isset($q->screens[$screen]), 422);

            $a = $d->answers ?? [];
            foreach (array_keys($q->screens[$screen]['fields']) as $key) {
                if (! array_key_exists($key, $input)) continue;
                $v = $q->clean($key, $input[$key]);
                if ($v === null) unset($a[$key]); else $a[$key] = $v;
            }

            $relevant = $q->relevant($a);
            $errors = $complete ? $q->errors($relevant, $screen) : [];
            // Answers on hidden screens are kept in the draft, so changing your mind and back loses
            // nothing; relevant() leaves them out of everything that is used.
            $d->answers = $a;
            $d->progress = $q->progress($relevant);
            $d->current_screen = $screen;
            $d->last_activity_at = now();
            $d->started_at ??= now();
            $first = $d->status !== 'InProgress';
            $d->status = 'InProgress';
            $d->save();

            if ($complete && ! $errors) $d->log('discovery_step_completed', $screen);
            elseif ($first) $d->log('discovery_saved', $screen);
            if ($first) $this->sync($d);

            return ['errors' => $errors, 'progress' => $d->progress];
        });
    }

    /**
     * Final submission. Safe to call twice: the second call finds it completed and changes nothing.
     *
     * @return array{errors: array, screen: ?string}
     */
    public function submit(Discovery $d): array
    {
        $result = DB::transaction(function () use ($d) {
            $locked = Discovery::lockForUpdate()->findOrFail($d->id);
            if ($locked->completed_at) return ['errors' => [], 'screen' => null, 'done' => null];
            abort_unless($locked->linkState() === 'open', 409);

            $q = $locked->questionnaire();
            $a = $q->relevant($locked->answers ?? []);
            if ($errors = $q->errors($a)) {
                $screen = collect($q->visible($a))->search(fn ($s) => (bool) array_intersect_key($s['fields'], $errors));

                return ['errors' => $errors, 'screen' => $screen, 'done' => null];
            }

            $locked->fill([
                'answers' => $a, 'submission' => $q->transcript($a), 'progress' => 100, 'status' => 'Completed',
                'primary_area' => Questionnaire::focus($a), 'completed_at' => now(), 'last_activity_at' => now(),
            ])->save();
            $locked->log('discovery_completed');

            return ['errors' => [], 'screen' => null, 'done' => $locked];
        });

        if ($done = $result['done']) {
            $this->dispatch(new BuildDiscoveryReport($done->id));
            $this->sync($done);
            if ($done->email) $this->email($done, 'confirmation');
            $this->email($done, 'internal');
        }

        return ['errors' => $result['errors'], 'screen' => $result['screen']];
    }

    // ---------------------------------------------------------------- plumbing

    private function become(Discovery $d, string $status): void
    {
        $d->status = $status;
        $d->save();
        $this->sync($d);
    }

    public function sync(Discovery $d): void
    {
        Discovery::whereKey($d->id)->update(['crm_state' => 'pending', 'crm_error' => null]);
        $this->dispatch(new SyncDiscoveryToCrm($d->id));
    }

    /** Queue one email. The unique key makes a second identical request do nothing. */
    public function email(Discovery $d, string $kind, string $suffix = ''): void
    {
        $to = $kind === 'internal' ? (config('mail.contact_to') ?: config('mail.from.address')) : $d->email;
        if (! $to) return;
        $m = $d->messages()->getRelated()->newQuery()->firstOrCreate(
            ['dedupe_key' => "{$d->id}:{$kind}:" . substr($d->token_hash, 0, 8) . $suffix],
            ['discovery_id' => $d->id, 'kind' => $kind, 'to' => $to, 'status' => 'queued'],
        );
        if ($m->wasRecentlyCreated) $this->dispatch(new SendDiscoveryEmail($m->id));
    }

    /** Staff asked for a failed email to be tried again. */
    public function retryEmails(Discovery $d): void
    {
        foreach ($d->messages()->where('status', 'failed')->get() as $m) {
            $m->update(['status' => 'queued', 'error' => null]);
            $this->dispatch(new SendDiscoveryEmail($m->id));
        }
    }

    /** A problem in follow-up work must never lose the client's answers or fail their request. */
    public function dispatch(object $job): void
    {
        try {
            dispatch($job->onQueue(config('discovery.queue'))->afterCommit());
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
