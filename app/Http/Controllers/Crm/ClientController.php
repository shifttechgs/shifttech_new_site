<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\ActivityLog;
use App\Models\BusinessClient;
use App\Models\Invoice;
use App\Models\RecurringInvoice;
use App\Models\User;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    use HasPerPageSelector;

    private const OWED = ['Sent', 'PartiallyPaid', 'Overdue'];
    private const QUIET_DAYS = 180;

    /** Every client, those who need something first. Amounts in rand; other currencies are listed, never added in. */
    public function index(Request $request)
    {
        $facts = $this->facts();
        $late = array_keys(array_filter($facts, fn ($f) => $f['late']));
        $owing = array_keys(array_filter($facts, fn ($f) => $f['owes']));
        $recurring = array_keys(array_filter($facts, fn ($f) => $f['monthly'] !== null));

        $query = BusinessClient::query();
        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('firstname', 'like', "%$search%")
                  ->orWhere('lastname', 'like', "%$search%")
                  ->orWhere('company', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%")
                  ->orWhere('phone_number', 'like', "%$search%")
                  ->orWhere('client_id', 'like', "%$search%");
            });
        }
        $type = (string) $request->get('type');
        match ($type) {
            ''          => null,
            'owing'     => $query->whereIn('client_id', $owing),
            'recurring' => $query->whereIn('client_id', $recurring),
            default     => $query->where('client_type', $type),
        };
        if ($source = $request->get('source')) {
            $query->where('lead_source', $source);
        }

        // late payers, then Lead -> Prospect -> Client, then the longest standing (CLAUDE.md, Next Action: Clients)
        if ($late) {
            $query->orderByRaw('CASE WHEN client_id IN (' . implode(',', array_fill(0, count($late), '?')) . ') THEN 0 ELSE 1 END', $late);
        }
        $clients = $query
            ->orderByRaw("CASE client_type WHEN 'Lead' THEN 0 WHEN 'Prospect' THEN 1 WHEN 'Client' THEN 2 ELSE 3 END")
            ->orderBy('created_at')
            ->paginate($this->perPage($request))->withQueryString();

        $everyone = BusinessClient::orderBy('created_at')->get();
        $only = $everyone->where('client_type', 'Client');
        $owed = Invoice::whereIn('status', self::OWED)->whereIn('client_id', $everyone->pluck('client_id'))->get();
        $quiet = $only->filter(fn ($c) => $this->isQuiet($c, $facts))->sortBy(fn ($c) => $facts[$c->client_id]['last'] ?? $c->created_at);

        return view('crm.clients.index', [
            'clients' => $clients,
            'facts'   => $facts,
            'steps'   => $clients->getCollection()->mapWithKeys(fn ($c) => [$c->id => $this->nextStep($c, $facts)])->all(),
            'type'    => $type,
            'counts'  => [
                '' => $everyone->count(), 'Client' => $only->count(),
                'Lead' => $everyone->where('client_type', 'Lead')->count(), 'Inactive' => $everyone->where('client_type', 'Inactive')->count(),
                'owing' => $everyone->whereIn('client_id', $owing)->count(), 'recurring' => $everyone->whereIn('client_id', $recurring)->count(),
            ],
            'owed'    => $this->mixed($owed),
            'lateSum' => $this->mixed($owed->filter(fn ($i) => $this->isLate($i))),
            'monthly' => array_sum(array_column(array_intersect_key($facts, $everyone->pluck('client_id', 'client_id')->all()), 'monthly')),
            'chase'   => $late ? $everyone->whereIn('client_id', $late)->sortBy(fn ($c) => $facts[$c->client_id]['late'])->first() : null,
            'quiet'   => $quiet,
            'income'  => $this->income($everyone),
        ]);
    }

    /** By client_id: oldest late due date, what they owe, recurring value a month (null: none), last invoice, drafts. */
    private function facts(?string $only = null): array
    {
        $facts = [];
        $blank = ['late' => null, 'owes' => null, 'monthly' => null, 'last' => null, 'drafts' => 0];
        foreach (Invoice::where('status', '!=', 'Cancelled')->when($only, fn ($q) => $q->where('client_id', $only))->get()->groupBy('client_id') as $id => $rows) {
            $owed = $rows->whereIn('status', self::OWED)->filter(fn ($i) => (float) $i->balance > 0);
            $facts[$id] = [
                'late'   => $owed->filter(fn ($i) => $this->isLate($i))->min('due_date'),
                'owes'   => $owed->isNotEmpty() ? $this->mixed($owed) : null,
                'last'   => $rows->where('status', '!=', 'Draft')->max('invoice_date'),
                'drafts' => $rows->where('status', 'Draft')->count(),
            ] + $blank;
        }
        foreach (RecurringInvoice::where('status', 'Active')->when($only, fn ($q) => $q->where('client_id', $only))->notEnded()->get()->groupBy('client_id') as $id => $rows) {
            $facts[$id] = ['monthly' => $rows->sum(fn ($r) => $r->monthlyValue())] + ($facts[$id] ?? $blank);
        }

        return $facts;
    }

    /** [what to do next, is it urgent, is there nothing to do] */
    private function nextStep(BusinessClient $c, array $facts): array
    {
        $f = $facts[$c->client_id] ?? null;

        return match (true) {
            (bool) ($f['late'] ?? null)      => ['Ask for payment', true, false],
            $c->client_type === 'Lead' && ! ($f['last'] ?? null) => $c->created_at->diffInDays(now()) > 5 ? ['Contact overdue', true, false] : ['Make first contact', false, false],
            $c->client_type === 'Prospect'   => ['See if it’s a good fit', false, false],
            $c->client_type === 'Inactive'   => ['Get back in touch', false, false],
            ($f['drafts'] ?? 0) > 0          => [$f['drafts'] === 1 ? 'Send draft invoice' : 'Send draft invoices', false, false],
            $this->isQuiet($c, $facts)       => ['Check in', false, false],
            default                          => ['Nothing needed', false, true],
        };
    }

    /** A client with nothing recurring and no invoice for six months. */
    private function isQuiet(BusinessClient $c, array $facts): bool
    {
        $f = $facts[$c->client_id] ?? null;

        return $c->client_type === 'Client' && ($f['monthly'] ?? null) === null
            && ($f['last'] ?? $c->created_at)->lt(now()->subDays(self::QUIET_DAYS));
    }

    /** What each client paid in the last 12 months, in rand: the top four, then everyone else. */
    private function income($clients): array
    {
        $by = $clients->keyBy('client_id');
        $rows = Invoice::where('status', 'Paid')->where('paid_at', '>=', now()->subYear())->get()
            ->filter(fn ($i) => in_array($i->currency ?: 'ZAR', ['ZAR'], true))
            ->groupBy(fn ($i) => $by->has($i->client_id) ? $i->client_id : '')
            ->map(fn ($r) => (float) $r->sum('total_amount'))->filter()->sortDesc();
        $top = $rows->except('')->take(4);
        $parts = $top->map(fn ($v, $id) => ['label' => $by[$id]->company ?: $by[$id]->full_name, 'value' => $v, 'url' => route('crm.clients.show', $by[$id])])->values()->all();
        if (($rest = $rows->sum() - $top->sum()) > 0) {
            $parts[] = ['label' => 'Everyone else', 'value' => $rest];
        }

        return $parts;
    }

    private function isLate(Invoice $i): bool
    {
        return $i->isLate();
    }

    /** "R 12 000", or "R 12 000 and USD 400". */
    private function mixed($invoices): string
    {
        return $invoices->groupBy(fn ($i) => $i->currency ?: 'ZAR')->sortKeysDesc()
            ->map(fn ($r, $code) => ($code === 'ZAR' ? 'R' : $code) . "\u{00A0}" . number_format((float) $r->sum('balance'), 0, '.', "\u{00A0}"))->implode(' and ');
    }

    public function show(BusinessClient $client)
    {
        $client->load(['quotes', 'jobs', 'invoices', 'assignedRep']);
        $facts = $this->facts($client->client_id);
        $f = $facts[$client->client_id] ?? null;
        $invoices = $client->invoices->where('status', '!=', 'Cancelled');
        $late = $invoices->filter(fn ($i) => in_array($i->status, self::OWED, true) && (float) $i->balance > 0 && $this->isLate($i))->sortBy('due_date');

        // the circle adds up one currency: rand when there is any, otherwise the one they are billed in
        $by = $invoices->groupBy(fn ($i) => $i->currency ?: 'ZAR');
        $currency = $by->has('ZAR') ? 'ZAR' : ($by->keys()->first() ?? 'ZAR');
        $sums = ['paid' => 0.0, 'waiting' => 0.0, 'late' => 0.0, 'draft' => 0.0];
        foreach ($by[$currency] ?? [] as $i) {
            $total = (float) $i->total_amount;
            $open = (float) $i->balance;
            match (true) {
                $i->status === 'Paid'  => $sums['paid'] += $total,
                $i->status === 'Draft' => $sums['draft'] += $total,
                default                => [$sums['paid'] += max(0, $total - $open), $sums[$this->isLate($i) ? 'late' : 'waiting'] += $open],
            };
        }

        $step = $this->nextStep($client, $facts)[0];
        $since = ($f['last'] ?? null) ? 'No invoice since ' . $f['last']->format('F Y') . '.' : 'Never invoiced.';
        $says = match ($step) {
            'Ask for payment'       => $this->mixed($late) . ' is late, due ' . ($late->first()?->due_date?->format('j F') ?? 'already') . '.',
            'Contact overdue'       => 'Their first contact is overdue.',
            'Make first contact'    => 'Make first contact.',
            'See if it’s a good fit' => 'See if it’s a good fit.',
            'Get back in touch'     => 'Inactive. Worth getting back in touch?',
            'Send draft invoice'    => 'Their draft invoice hasn’t been sent.',
            'Send draft invoices'   => "{$f['drafts']} draft invoices haven’t been sent.",
            'Check in'              => $since . ' Time to check in.',
            default                 => 'Nothing needed right now.',
        };

        return view('crm.clients.show', [
            'client'    => $client,
            'says'      => $says,
            'f'         => $f,
            'act'       => $late->first() ?? ($step === 'Send draft invoice' || $step === 'Send draft invoices' ? $invoices->firstWhere('status', 'Draft') : null),
            'lateIds'   => $late->pluck('id')->all(),
            'sums'      => $sums,
            'currency'  => $currency,
            'others'    => $by->keys()->reject(fn ($k) => $k === $currency)->values()->all(),
            'recurring' => RecurringInvoice::where('client_id', $client->client_id)->whereIn('status', ['Active', 'Paused'])->notEnded()->get(),
        ]);
    }

    public function create()
    {
        $reps = User::where('is_active', true)->orderBy('name')->get();
        return view('crm.clients.create', compact('reps'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'firstname'              => 'required|string|max:100',
            'lastname'               => 'required|string|max:100',
            'email'                  => 'nullable|email|max:255',
            'phone_number'           => 'nullable|string|max:30',
            'company'                => 'nullable|string|max:200',
            'client_type'            => 'required|in:Lead,Prospect,Client,Inactive',
            'lead_source'            => 'nullable|string|max:100',
            'communication_preference' => 'nullable|string|max:50',
            'street'                 => 'nullable|string|max:200',
            'city'                   => 'nullable|string|max:100',
            'province'               => 'nullable|string|max:100',
            'postal_code'            => 'nullable|string|max:20',
            'country'                => 'nullable|string|max:100',
            'notes'                  => 'nullable|string',
            'user_id'                => 'nullable|exists:users,id',
        ]);

        $client = BusinessClient::create($data);

        ActivityLog::record('created', 'BusinessClient', $client->id, "Client {$client->full_name} created");

        return redirect()->route('crm.clients.show', $client)
            ->with('success', "Client {$client->full_name} created successfully.");
    }

    public function edit(BusinessClient $client)
    {
        $reps = User::where('is_active', true)->orderBy('name')->get();
        return view('crm.clients.edit', compact('client', 'reps'));
    }

    public function update(Request $request, BusinessClient $client)
    {
        $data = $request->validate([
            'firstname'              => 'required|string|max:100',
            'lastname'               => 'required|string|max:100',
            'email'                  => 'nullable|email|max:255',
            'phone_number'           => 'nullable|string|max:30',
            'company'                => 'nullable|string|max:200',
            'client_type'            => 'required|in:Lead,Prospect,Client,Inactive',
            'lead_source'            => 'nullable|string|max:100',
            'communication_preference' => 'nullable|string|max:50',
            'street'                 => 'nullable|string|max:200',
            'city'                   => 'nullable|string|max:100',
            'province'               => 'nullable|string|max:100',
            'postal_code'            => 'nullable|string|max:20',
            'country'                => 'nullable|string|max:100',
            'notes'                  => 'nullable|string',
            'user_id'                => 'nullable|exists:users,id',
        ]);

        $client->update($data);

        return redirect()->route('crm.clients.show', $client)
            ->with('success', 'Client updated successfully.');
    }

    public function destroy(BusinessClient $client)
    {
        $name = $client->full_name;
        $client->delete();

        return redirect()->route('crm.clients.index')
            ->with('success', "$name has been removed.");
    }
}
