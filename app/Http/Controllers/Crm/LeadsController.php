<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\ActivityLog;
use App\Models\BusinessClient;
use App\Models\BusinessService;
use App\Models\Lead;
use Illuminate\Http\Request;

/**
 * Leads: every prospect, from the website (contact form, pop-up, potential check) or added by
 * hand (call, referral, email, social). One model, App\Models\Lead (see CLAUDE.md). This page used
 * to read the old contact_form_submissions table, so website leads never showed here.
 */
class LeadsController extends Controller
{
    use HasPerPageSelector;

    /** The funnel, in order. Converted and Closed are done. */
    public const FUNNEL = ['New', 'Contacted', 'Qualified', 'Proposal Sent', 'Converted', 'Closed'];

    public function index(Request $request)
    {
        $query = Lead::query();

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('phone', 'like', "%$search%")
                  ->orWhere('company', 'like', "%$search%")
                  ->orWhere('lead_id', 'like', "%$search%");
            });
        }
        $status = $request->get('status');
        if ($status === 'open' || $status === null) {
            // the default view: everything still being worked
            $query->whereNotIn('status', ['Converted', 'Closed']);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($source = $request->get('source')) {
            $query->where('source', $source);
        }

        // most urgent first: Urgent -> High -> Normal -> Low, then the oldest (most at risk)
        $leads = $query
            ->orderByRaw("CASE priority WHEN 'Urgent' THEN 0 WHEN 'High' THEN 1 WHEN 'Normal' THEN 2 WHEN 'Low' THEN 3 ELSE 4 END")
            ->orderBy('created_at', 'asc')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $counts = Lead::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $stats = [
            'open'      => Lead::whereNotIn('status', ['Converted', 'Closed'])->count(),
            'new'       => (int) ($counts['New'] ?? 0),
            'overdue'   => Lead::where('status', 'New')->where('created_at', '<', now()->subDays(2))->count(),
            'this_month'=> Lead::where('created_at', '>=', now()->startOfMonth())->count(),
            'converted' => (int) ($counts['Converted'] ?? 0),
            'rate'      => ($t = Lead::count()) ? round(($counts['Converted'] ?? 0) / $t * 100) : 0,
        ];

        // the card at the top: how long new leads have waited, and the one to start with
        $open = Lead::whereNotIn('status', ['Converted', 'Closed'])
            ->orderByRaw("CASE status WHEN 'New' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE priority WHEN 'Urgent' THEN 0 WHEN 'High' THEN 1 WHEN 'Normal' THEN 2 WHEN 'Low' THEN 3 ELSE 4 END")
            ->orderBy('created_at')->first();
        $oldest = Lead::where('status', 'New')->min('created_at');

        return view('crm.leads.index', [
            'first'   => $open,
            'waited'  => $oldest ? (int) \Illuminate\Support\Carbon::parse($oldest)->diffInDays(now()) : null,
            'leads'   => $leads,
            'stats'   => $stats,
            'counts'  => $counts,
            'funnel'  => self::FUNNEL,
            'sources' => Lead::sourceOptions(),
            'status'  => $status ?? 'open',
        ]);
    }

    public function create()
    {
        return view('crm.leads.create', [
            'sources'  => Lead::sourceOptions(),
            'services' => BusinessService::orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'                  => 'required|string|max:255',
            'email'                 => 'nullable|email|max:255',
            'phone'                 => 'nullable|string|max:50',
            'company'               => 'nullable|string|max:255',
            'source'                => 'required|in:' . implode(',', array_keys(Lead::sourceOptions())),
            'priority'              => 'required|in:Urgent,High,Normal,Low',
            'services_interested'   => 'nullable|array',
            'services_interested.*' => 'string|max:100',
            'message'               => 'nullable|string|max:5000',
        ]);

        $lead = Lead::create($data + ['status' => 'New']);
        ActivityLog::record('created', 'Lead', $lead->lead_id, "Lead added: {$lead->name}");

        return redirect()->route('crm.leads.show', $lead)->with('success', 'Lead added.');
    }

    public function show(Lead $lead)
    {
        $lead->load('convertedClient', 'assignedTo');

        $history = ActivityLog::with('user')
            ->where('entity_type', 'Lead')->where('entity_id', $lead->lead_id)
            ->latest()->limit(12)->get();

        return view('crm.leads.show', [
            'lead'    => $lead,
            'history' => $history,
            'funnel'  => self::FUNNEL,
            'sources' => Lead::sourceOptions(),
        ]);
    }

    /** Status, priority and notes, from the lead page. */
    public function update(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'status'      => 'required|in:' . implode(',', self::FUNNEL),
            'priority'    => 'required|in:Urgent,High,Normal,Low',
            'admin_notes' => 'nullable|string|max:5000',
        ]);

        $was = $lead->status;
        if ($data['status'] === 'Contacted' && ! $lead->contacted_at) {
            $data['contacted_at'] = now();
        }
        $lead->update($data);

        if ($was !== $lead->status) {
            ActivityLog::record('status', 'Lead', $lead->lead_id, "Lead {$lead->name}: {$was} → {$lead->status}");
        }

        return back()->with('success', 'Lead updated.');
    }

    public function convert(Lead $lead)
    {
        [$client, $created] = self::convertToClient($lead);

        return redirect()->route('crm.clients.show', $client)
            ->with('success', $created ? 'Lead converted to client.' : 'This lead is already a client.');
    }

    /**
     * Makes the lead a client (once) and marks it Converted. Used by the lead page and the
     * pipeline board. Returns [client, whether it was created now].
     */
    public static function convertToClient(Lead $lead): array
    {
        if ($lead->converted_client_id && $lead->convertedClient) {
            if ($lead->status !== 'Converted') $lead->update(['status' => 'Converted']);
            return [$lead->convertedClient, false];
        }

        $parts = preg_split('/\s+/', trim($lead->name));
        $client = BusinessClient::create([
            'firstname'    => $parts[0] ?? $lead->name,
            'lastname'     => implode(' ', array_slice($parts, 1)) ?: '-',
            'email'        => $lead->email,
            'phone_number' => $lead->phone,
            'company'      => $lead->company,
            'client_type'  => 'Client',
            'lead_source'  => Lead::sourceOptions()[$lead->source] ?? 'Website',
            'notes'        => $lead->message,
            'user_id'      => auth()->id(),
        ]);

        $lead->update(['status' => 'Converted', 'converted_client_id' => $client->getKey()]);
        ActivityLog::record('converted', 'Lead', $lead->lead_id, "Lead {$lead->name} converted to client {$client->client_id}");

        return [$client, true];
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();   // soft delete
        ActivityLog::record('deleted', 'Lead', $lead->lead_id, "Lead removed: {$lead->name}");

        return redirect()->route('crm.leads.index')->with('success', 'Lead removed.');
    }

    /** The next action as the end of a sentence: "Start with Ann: call today." */
    public static function nextInWords(Lead $lead): string
    {
        $label = self::nextAction($lead)[0];

        return [
            'Overdue outreach'  => 'their first reply is overdue',
            'Awaiting decision' => 'they are deciding on your proposal',
            'Chase decision'    => 'ask for their decision',
            'Send proposal'     => 'send the proposal',
            'Qualify lead'      => 'check it’s a good fit',
            'Done'              => $lead->status === 'Converted' ? 'they’re a client now' : 'this lead is closed',
        ][$label] ?? lcfirst($label);
    }

    /** What to do next, from status and age (CLAUDE.md, Next Action — Leads). [label, tone] */
    public static function nextAction(Lead $lead): array
    {
        $days = (int) $lead->created_at->diffInDays(now());
        return match (true) {
            in_array($lead->status, ['Converted', 'Closed'])                                  => ['Done', 'gray'],
            $lead->status === 'New' && $lead->priority === 'Urgent'                           => ['Call immediately', 'danger'],
            $lead->status === 'New' && $lead->priority === 'High'                             => ['Call today', 'warning'],
            $lead->status === 'New' && $days > 2                                              => ['Overdue outreach', 'danger'],
            $lead->status === 'New'                                                           => ['Reach out', 'info'],
            $lead->status === 'Contacted' && $days > 3                                        => ['Follow up now', 'danger'],
            $lead->status === 'Contacted'                                                     => ['Qualify lead', 'primary'],
            $lead->status === 'Qualified'                                                     => ['Send proposal', 'primary'],
            $lead->status === 'Proposal Sent' && $lead->updated_at->diffInDays(now()) > 5     => ['Chase decision', 'danger'],
            $lead->status === 'Proposal Sent'                                                 => ['Awaiting decision', 'warning'],
            default                                                                           => ['—', 'gray'],
        };
    }
}
