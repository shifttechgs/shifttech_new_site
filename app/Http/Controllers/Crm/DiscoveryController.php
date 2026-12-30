<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Jobs\BuildDiscoveryReport;
use App\Models\ActivityLog;
use App\Models\BusinessClient;
use App\Models\Discovery;
use App\Models\DiscoveryEvent;
use App\Models\Lead;
use App\Models\Quote;
use App\Models\User;
use App\Services\Discovery\CrmGateway;
use App\Services\Discovery\DiscoveryService;
use App\Services\Discovery\ReportBuilder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Discovery for staff: invitations, answers, the report and the decision. Behind the `discovery` gate. */
class DiscoveryController extends Controller
{
    use HasPerPageSelector;

    /** the new-invitation channel => the lead source the CRM already has */
    private const SOURCE = ['whatsapp' => 'manual', 'linkedin' => 'social', 'referral' => 'referral', 'call' => 'call', 'email' => 'email', 'meeting' => 'manual'];

    public function __construct(private DiscoveryService $service) {}

    public function index(Request $request)
    {
        $mine = fn () => Discovery::visibleTo($request->user());
        $view = $request->get('status', 'active');
        $query = $mine()->with('assignee');

        match (true) {
            $view === 'active'  => $query->whereNotIn('status', ['Expired', 'Revoked'])->where(fn ($q) => $q->where('status', '!=', 'Reviewed')->orWhereNotNull('follow_up_at')->orWhere('outcome', 'qualified')),
            $view === 'pending' => $query->whereIn('status', Discovery::OPEN),
            $view === 'review'  => $query->whereIn('status', ['Completed', 'UnderReview']),
            isset(Discovery::STATUSES[$view]) => $query->where('status', $view),
            default             => null,
        };
        if ($s = trim((string) $request->get('q'))) {
            $query->where(fn ($q) => $q->where('reference', 'like', "%$s%")->orWhere('name', 'like', "%$s%")->orWhere('company', 'like', "%$s%")->orWhere('email', 'like', "%$s%"));
        }
        if (isset(Discovery::CHANNELS[$request->get('channel')])) $query->where('channel', $request->get('channel'));

        $list = $query->orderByRaw("CASE status WHEN 'Completed' THEN 0 WHEN 'UnderReview' THEN 1 WHEN 'Reviewed' THEN 2 WHEN 'InProgress' THEN 3 WHEN 'Started' THEN 4 WHEN 'NotSent' THEN 5 WHEN 'Invited' THEN 6 ELSE 7 END")
            ->orderBy('created_at')->paginate($this->perPage($request))->withQueryString();

        $invited = $mine()->whereNotNull('invited_at')->count();
        $done = $mine()->whereNotNull('completed_at')->get(['started_at', 'completed_at']);
        $minutes = $done->filter(fn ($d) => $d->started_at)->map(fn ($d) => $d->started_at->diffInMinutes($d->completed_at))->sort()->values();

        return view('crm.discovery.index', [
            'list' => $list, 'view' => $view,
            'stats' => [
                'invited'   => $invited,
                'pending'   => $mine()->whereIn('status', Discovery::OPEN)->count(),
                'completed' => $done->count(),
                'rate'      => $invited ? round(min($done->count(), $invited) / $invited * 100) : 0,
                'minutes'   => $minutes->isEmpty() ? null : (int) round($minutes[intdiv($minutes->count() - 1, 2)]),   // the middle one: a client who came back days later would distort an average
                'qualified' => $mine()->where('outcome', 'qualified')->count(),
                'review'    => $mine()->whereIn('status', ['Completed', 'UnderReview'])->count(),
            ],
            'funnel' => $this->funnel($request->user()),
        ]);
    }

    private function funnel(User $user): array
    {
        $ids = Discovery::visibleTo($user)->select('id');
        $n = DiscoveryEvent::whereIn('discovery_id', $ids)->selectRaw('name, count(distinct discovery_id) as n')->groupBy('name')->pluck('n', 'name');
        $steps = ['discovery_invitation_sent' => 'Invited', 'discovery_started' => 'Started', 'discovery_completed' => 'Completed', 'discovery_call_booked' => 'Call booked',
            'discovery_qualified' => 'Qualified', 'proposal_created' => 'Proposal', 'deal_won' => 'Won'];

        // where unfinished ones stopped
        $q = config('discovery-questions.' . config('discovery.questionnaire') . '.screens');
        $stopped = Discovery::visibleTo($user)->whereNull('completed_at')->whereNotNull('started_at')->selectRaw('current_screen, count(*) as n')->groupBy('current_screen')->orderByDesc('n')->limit(4)->get()
            ->mapWithKeys(fn ($r) => [$q[$r->current_screen]['title'] ?? 'Before the first answer' => $r->n]);

        // accepted quotes of clients that came through a discovery
        $won = ['channel' => [], 'pillar' => []];
        $seen = [];
        foreach (Discovery::visibleTo($user)->whereNotNull('completed_at')->with('lead.convertedClient')->latest('id')->get() as $d) {
            $client = $d->client_id ?: $d->lead?->convertedClient?->client_id;
            if (! $client || isset($seen[$client])) continue;
            $seen[$client] = true;
            $sum = (float) Quote::where('client_id', $client)->where('status', 'Accepted')->where('created_at', '>=', $d->completed_at)->sum('grand_total');
            if (! $sum) continue;
            $pillar = config('discovery-offers.offers.' . ($d->approved_offer ?: $d->offer) . '.pillar', 'other');
            $c = Discovery::CHANNELS[$d->channel] ?? $d->channel;
            $p = config("discovery-offers.pillars.$pillar");
            $won['channel'][$c] = ($won['channel'][$c] ?? 0) + $sum;
            $won['pillar'][$p] = ($won['pillar'][$p] ?? 0) + $sum;
        }

        return ['steps' => collect($steps)->map(fn ($l, $k) => ['label' => $l, 'n' => (int) ($n[$k] ?? 0)])->values()->all(), 'stopped' => $stopped, 'won' => $won];
    }

    public function create(Request $request)
    {
        return view('crm.discovery.create', [
            'lead'    => $request->get('lead') ? Lead::where('lead_id', $request->get('lead'))->first() : null,
            'clients' => BusinessClient::orderBy('company')->orderBy('firstname')->get()->mapWithKeys(fn ($c) => [$c->client_id => ($c->company ? "{$c->company} — " : '') . $c->full_name]),
            'channels' => collect(Discovery::CHANNELS)->except('website', 'client'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'who'       => 'required|in:lead,client,new',
            'lead_id'   => 'required_if:who,lead|nullable|exists:leads,lead_id',
            'client_id' => 'required_if:who,client|nullable|exists:business_clients,client_id',
            'name'      => 'required_if:who,new|nullable|string|max:150',
            'email'     => 'nullable|email|max:150',
            'phone'     => 'nullable|string|max:50',
            'company'   => 'nullable|string|max:150',
            'channel'   => ['required_if:who,new', 'nullable', Rule::in(array_keys(self::SOURCE))],
            'send'      => 'nullable|boolean',
        ]);

        [$who, $channel] = match ($data['who']) {
            'lead'   => [$l = Lead::where('lead_id', $data['lead_id'])->firstOrFail(), array_search($l->source, self::SOURCE, true) ?: 'email'],
            'client' => [BusinessClient::where('client_id', $data['client_id'])->firstOrFail(), 'client'],
            'new'    => [Lead::create(['source' => self::SOURCE[$data['channel']], 'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null,
                'company' => $data['company'] ?? null, 'status' => 'New', 'priority' => 'Normal']), $data['channel']],
        };
        if ($data['who'] === 'lead' && $who->source === 'website') $channel = 'website';

        $d = $this->service->create($who, $channel, Discovery::tenantOf($request->user()));
        if ($request->boolean('send') && $d->email) {
            $this->service->invite($d);

            return redirect()->route('crm.discovery.show', $d)->with('success', "Invitation queued for {$d->email}.");
        }

        return redirect()->route('crm.discovery.show', $d)->with('success', 'Link ready. Copy it below and send it to the client.');
    }

    public function show(Request $request, string $discovery)
    {
        $d = $this->find($request, $discovery)->load('lead', 'client', 'assignee', 'reviewer', 'report', 'messages', 'events.user');
        $q = $d->questionnaire();

        return view('crm.discovery.show', [
            'd'       => $d,
            'answers' => $d->submission ?? $q->transcript($q->relevant($d->answers ?? [])),
            'report'  => $request->get('v') ? $d->reports()->where('version', $request->get('v'))->firstOrFail() : $d->report,
            'versions'=> $d->reports()->pluck('version'),
            'staff'   => User::where('is_active', true)->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    /** The decision: who has it, what we suggest, when to follow up. Nothing here reaches the client. */
    public function update(Request $request, string $discovery)
    {
        $d = $this->find($request, $discovery);
        $data = $request->validate([
            'outcome'        => ['nullable', Rule::in(array_keys(Discovery::OUTCOMES))],
            'approved_offer' => ['nullable', Rule::in(array_keys(config('discovery-offers.offers')))],
            'assigned_to'    => 'nullable|exists:users,id',
            'follow_up_at'   => 'nullable|date',
            'notes'          => 'nullable|string|max:5000',
            'hourly_cost'    => 'nullable|numeric|min:0|max:100000',
        ]);
        if (! $d->completed_at) unset($data['outcome'], $data['approved_offer'], $data['hourly_cost']);

        [$was, $cost] = [$d->outcome, $d->hourly_cost];
        $d->fill($data);
        if ($d->completed_at) {
            $d->status = $d->outcome ? 'Reviewed' : 'UnderReview';
            if ($d->outcome && $d->outcome !== $was) $d->fill(['reviewed_by' => $request->user()->id, 'reviewed_at' => now()]);
        }
        $statusChanged = $d->isDirty('status');
        $d->save();

        if ($d->outcome !== $was) $d->log($d->outcome === 'qualified' ? 'discovery_qualified' : 'review_outcome', null, $d->outcome ? Discovery::OUTCOMES[$d->outcome] : 'Cleared');
        if ($d->completed_at && $d->hourly_cost !== $cost) $this->service->dispatch(new BuildDiscoveryReport($d->id, $request->user()->id));
        if ($statusChanged) $this->service->sync($d);
        if ($d->outcome === 'qualified' && $was !== 'qualified') {
            try {
                app(CrmGateway::class)->qualify($d);
            } catch (\Throwable $e) {
                report($e);

                return back()->with('error', 'Saved, but the lead could not be moved to Qualified. Change it on the lead page.');
            }
        }

        return back()->with('success', 'Saved.');
    }

    public function act(Request $request, string $discovery, string $action)
    {
        $d = $this->find($request, $discovery);
        $open = $d->linkState() === 'open';

        switch ($action) {
            case 'resend':
                if (! $open) return back()->with('error', 'This link no longer works. Make a new one first.');
                if (! $d->email) return back()->with('error', 'There is no email address. Copy the link instead.');
                $this->service->invite($d);

                return back()->with('success', "Invitation queued for {$d->email}.");
            case 'link':
                abort_unless($open, 409);
                $this->service->markShared($d);

                return response()->json(['link' => $d->link()])->header('Cache-Control', 'no-store');
            case 'revoke':
                $this->service->revoke($d);

                return back()->with('success', 'The link no longer works.');
            case 'regenerate':
                if ($d->completed_at) return back()->with('error', 'This discovery is already completed.');
                $this->service->regenerate($d);

                return back()->with('success', 'New link ready. The old one no longer works. Send it or copy it.');
            case 'report':
                if (! $d->completed_at) return back()->with('error', 'The client has not submitted yet.');
                app(ReportBuilder::class)->store($d, $request->user()->id);

                return back()->with('success', 'New report version made. Earlier ones are kept.');
            case 'sync':
                $this->service->sync($d);

                return back()->with('success', 'CRM update queued again.');
            case 'emails':
                $this->service->retryEmails($d);

                return back()->with('success', 'Failed emails queued again.');
            case 'booked':
                if (! $d->call_booked_at) {
                    $d->update(['call_booked_at' => now()]);
                    $d->log('discovery_call_booked');
                }

                return back()->with('success', 'Marked as booked.');
            case 'proposal':
                return $this->proposal($d);
        }
        abort(404);
    }

    /** Opens a new quote for this client. A person fills it in: no price or scope is copied over. */
    private function proposal(Discovery $d)
    {
        if ($d->outcome !== 'qualified') return back()->with('error', 'Mark it as qualified first.');

        $lead = $d->lead;
        $client = $d->client ?? $lead?->convertedClient;
        if (! $client && $lead) {
            // quotes need a client. The lead stays open: it is only won when it is converted.
            $parts = preg_split('/\s+/', trim($lead->name));
            $client = BusinessClient::create([
                'firstname' => $parts[0], 'lastname' => implode(' ', array_slice($parts, 1)) ?: '-', 'email' => $lead->email, 'phone_number' => $lead->phone, 'company' => $lead->company,
                'client_type' => 'Prospect', 'lead_source' => Lead::sourceOptions()[$lead->source] ?? 'Website', 'user_id' => auth()->id(),
            ]);
            $lead->update(['converted_client_id' => $client->getKey()]);
            ActivityLog::record('prospect', 'Lead', $lead->lead_id, "Client record {$client->client_id} made for a proposal");
        }
        if (! $client) return back()->with('error', 'The lead or client behind this discovery was removed.');
        $d->log('proposal_created');

        return redirect()->route('crm.quotes.create', ['client_id' => $client->client_id]);
    }

    private function find(Request $request, string $reference): Discovery
    {
        return Discovery::visibleTo($request->user())->where('reference', $reference)->firstOrFail();
    }
}
