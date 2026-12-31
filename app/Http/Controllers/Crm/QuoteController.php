<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasLines;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Mail\QuoteMail;
use App\Models\ActivityLog;
use App\Models\BusinessService;
use App\Models\ClientRequest;
use App\Models\Job;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Services\NotificationService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class QuoteController extends Controller
{
    use HasLines, HasPerPageSelector;

    /** Every quote, the ones that need you first. */
    public function index(Request $request)
    {
        $status = (string) $request->get('status');
        $all = Quote::with('client')->withExists('job')->orderByDesc('quote_date')->orderByDesc('id')->get()->each(fn ($q) => $q->step = $this->step($q));
        $in = [
            ''         => fn ($q) => true,
            'start'    => fn ($q) => $q->step['key'] === 'start',
            'Sent'     => fn ($q) => $q->status === 'Sent',
            'Draft'    => fn ($q) => $q->status === 'Draft',
            'Accepted' => fn ($q) => $q->status === 'Accepted',
            'lost'     => fn ($q) => in_array($q->status, ['Declined', 'Expired'], true),
        ];
        $status = isset($in[$status]) ? $status : (in_array($status, ['Declined', 'Expired'], true) ? 'lost' : '');
        $find = mb_strtolower(trim((string) $request->get('q')));

        $list = $all->filter($in[$status])
            ->when($find !== '', fn ($c) => $c->filter(fn ($q) => str_contains(mb_strtolower("{$q->quote_id} {$q->job_title} {$q->client?->full_name} {$q->client?->company}"), $find)))
            ->sortBy(fn ($q) => $q->step['rank'])->values();

        return view('crm.quotes.index', [
            'quotes' => $this->pageOf($list, $request),
            'status' => $status,
            'counts' => array_map(fn ($f) => $all->filter($f)->count(), $in),
            'sums'   => [
                'sent'  => Money::mixed($all->where('status', 'Sent'), 'grand_total'),
                'draft' => Money::mixed($all->where('status', 'Draft'), 'grand_total'),
                'won'   => Money::mixed($all->where('status', 'Accepted')->filter(fn ($q) => ($q->accepted_at ?? $q->quote_date)?->isCurrentYear()), 'grand_total'),
            ],
            'first'  => $all->sortBy(fn ($q) => $q->step['rank'])->first(fn ($q) => $q->step['rank'] < 4),
        ]);
    }

    /** What to do next with a quote. */
    private function step(Quote $q): array
    {
        $today = \Illuminate\Support\Carbon::parse(now('Africa/Johannesburg')->toDateString());
        $day = fn ($n) => $n === 1 ? '1 day' : "$n days";
        $left = $q->expiry_date ? (int) $today->diffInDays(\Illuminate\Support\Carbon::parse($q->expiry_date->toDateString()), false) : null;
        $quiet = (int) $q->updated_at->diffInDays(now());
        [$key, $rank, $say, $note, $late] = match (true) {
            $q->status === 'Accepted' && ! $q->job_exists => ['start', 0, 'Start the project', 'Accepted', false],
            $q->status === 'Accepted'                     => ['done', 5, 'Accepted', 'Project started', false],
            $q->status === 'Declined'                     => ['done', 6, 'Declined', null, false],
            $q->status === 'Expired'                      => ['done', 6, 'Expired', null, false],
            $q->status === 'Draft' && (float) $q->grand_total <= 0 => ['draft', 3, 'Add prices, then send', 'Draft', false],
            $q->status === 'Draft' && $left !== null && $left < 0  => ['draft', 3, 'Change expiry date, then send', 'Draft', false],
            $q->status === 'Draft'                        => ['draft', 2, 'Send it', 'Draft', false],
            $left !== null && $left < 0                   => ['chase', 1, 'Ask if they still want it', 'Ran out ' . $day(-$left) . ' ago', true],
            $quiet > 5                                    => ['chase', 1, 'Ask for a decision', 'No answer for ' . $day($quiet), true],
            default                                       => ['wait', 4, 'Wait for their answer', $left === null ? null : 'Open for ' . $day($left), false],
        };

        return compact('key', 'rank', 'say', 'note', 'late');
    }

    public function show(Quote $quote)
    {
        $quote->load(['client', 'items', 'salesRep', 'job'])->loadExists('job');

        return view('crm.quotes.show', ['quote' => $quote, 'step' => $this->step($quote)]);
    }

    public function create(Request $request)
    {
        $clientId = $request->get('client_id');

        return view('crm.quotes.create', [
            'clients'   => $this->clientList($clientId),
            'services'  => $this->serviceList(),
            'clientId'  => $clientId,
            'requestId' => $request->get('request'),
            'requests'  => $clientId ? $this->openRequests($clientId) : collect(),
        ]);
    }

    // ── AJAX: fetch open requests for a client ──────────────────────────────
    public function clientRequests(Request $request)
    {
        return response()->json($this->openRequests((string) $request->get('client_id')));
    }

    private function openRequests(string $clientId)
    {
        return ClientRequest::with('service')->where('client_id', $clientId)->whereIn('status', ['New', 'InReview'])->orderByDesc('created_at')->get()
            ->map(fn ($r) => [
                'id'               => $r->id,
                'request_id'       => $r->request_id,
                'title'            => $r->title,
                'description'      => $r->description,
                'assessment_notes' => $r->assessment_notes,
                'priority'         => $r->priority,
                'service'          => $r->service ? [
                    'service_id'  => $r->service->service_id,
                    'name'        => $r->service->name,
                    'description' => $r->service->description,
                    'unit_price'  => (float) $r->service->unit_price,
                    'unit_type'   => $r->service->unit_type,
                ] : null,
            ])->values();
    }

    // ── AJAX: all active services catalogue ─────────────────────────────────
    public function services()
    {
        $services = BusinessService::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn($s) => [
                'service_id'  => $s->service_id,
                'name'        => $s->name,
                'description' => $s->description,
                'category'    => $s->category,
                'unit_price'  => (float) $s->unit_price,
                'unit_type'   => $s->unit_type,
            ]);
        return response()->json($services);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id'         => 'required|exists:business_clients,client_id',
            'source_request_id' => 'nullable|exists:client_requests,id',
            'send_immediately'  => 'nullable|boolean',
        ] + $this->rules($request), $this->messages());

        $sendNow = (bool) ($data['send_immediately'] ?? false);
        $from = ! empty($data['source_request_id']) ? ClientRequest::find($data['source_request_id']) : null;

        $quote = Quote::create([
            'client_id'     => $data['client_id'],
            'request_id'    => $from?->request_id,
            'user_id'       => auth()->id(),
            'discount_type' => 'Fixed',
            'sub_total'     => 0,
            'total_tax'     => 0,
            'grand_total'   => 0,
        ] + $this->fields($data));
        $this->saveLines($quote, $data['items'] ?? []);

        if ($from) {
            $from->update(['status' => 'Quoted']);
            ActivityLog::record('status_changed', 'ClientRequest', $from->id, "Auto-moved to Quoted: quote {$quote->quote_id} created");
        }
        ActivityLog::record('created', 'Quote', $quote->quote_id, "Quote {$quote->quote_id} created");
        NotificationService::info('New Quote Created', "Quote {$quote->quote_id} for {$quote->client->full_name}", route('crm.quotes.show', $quote));

        $to = redirect()->route('crm.quotes.show', $quote);
        if (! $sendNow) {
            return $to->with('success', 'Draft saved. Nothing has been sent.');
        }
        if (! $quote->client->email) {
            return $to->with('error', 'Quote saved, not sent: this client has no email address.');
        }

        return $this->email($quote)
            ? $to->with('success', "Quote sent to {$quote->client->email}.")
            : $to->with('error', 'Quote saved, but the email didn’t go out. Try Send again in a few minutes.');
    }

    public function edit(Quote $quote)
    {
        $quote->load(['client', 'items']);

        return view('crm.quotes.edit', ['quote' => $quote, 'clients' => collect(), 'services' => $this->serviceList(), 'requests' => collect()]);
    }

    public function update(Request $request, Quote $quote)
    {
        $data = $request->validate($this->rules($request), $this->messages());
        $quote->update($this->fields($data) + ['currency' => $data['currency'] ?? $quote->currency]);
        $this->saveLines($quote, $data['items'] ?? []);

        return redirect()->route('crm.quotes.show', $quote)->with('success', 'Changes saved.');
    }

    public function destroy(Quote $quote)
    {
        $quote->delete();

        return redirect()->route('crm.quotes.index')->with('success', 'Quote deleted.');
    }

    public function send(Quote $quote)
    {
        $quote->load(['client', 'items']);
        if (! $quote->client?->email) {
            return back()->with('error', 'Not sent: this client has no email address.');
        }

        return $this->email($quote)
            ? back()->with('success', "Quote sent to {$quote->client->email}.")
            : back()->with('error', 'The email didn’t go out. Nothing has changed; try again in a few minutes.');
    }

    private function rules(Request $request): array
    {
        return [
            'job_title'        => 'required|string|max:255',
            'status'           => 'nullable|in:Draft,Sent,Accepted,Declined,Expired',
            'quote_date'       => 'required|date',
            'expiry_date'      => 'nullable|date|after_or_equal:quote_date',
            'required_deposit' => 'nullable|numeric|min:0',
            'discount'         => 'nullable|numeric|min:0',
            'internal_notes'   => 'nullable|string',
            'client_notes'     => 'nullable|string',
            'currency'         => 'nullable|in:ZAR,USD,EUR,GBP',
        ] + $this->lineRules($request);
    }

    private function messages(): array
    {
        return ['client_id.required' => 'Choose a client.', 'client_id.exists' => 'Choose a client from the list.', 'job_title.required' => 'Say what the quote is for.', 'expiry_date.after_or_equal' => 'It can’t run out before the quote date.'];
    }

    private function fields(array $data): array
    {
        return [
            'job_title'        => $data['job_title'],
            'status'           => $data['status'] ?? 'Draft',
            'quote_date'       => $data['quote_date'],
            'expiry_date'      => $data['expiry_date'] ?? null,
            'required_deposit' => $data['required_deposit'] ?? 0,
            'discount'         => $data['discount'] ?? 0,
            'internal_notes'   => $data['internal_notes'] ?? null,
            'client_notes'     => $data['client_notes'] ?? null,
        ] + (isset($data['currency']) ? ['currency' => $data['currency']] : []);
    }

    private function saveLines(Quote $quote, array $items): void
    {
        $quote->items()->delete();
        foreach (array_values($items) as $i => $item) {
            QuoteItem::create([
                'quote_id'    => $quote->quote_id,
                'description' => $item['description'],
                'quantity'    => $item['quantity'],
                'unit_price'  => $item['unit_price'],
                'tax_rate'    => 0,
                'line_total'  => round($item['quantity'] * $item['unit_price'], 2),
                'sort_order'  => $i,
            ]);
        }
        $quote->refresh()->load(['items', 'client']);
        $quote->recalculateTotals();
    }

    /** Emails the quote. A draft or an expired one becomes Sent; an accepted one stays accepted. */
    private function email(Quote $quote): bool
    {
        try {
            Mail::to($quote->client->email)->send(new QuoteMail($quote));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        if (in_array($quote->status, ['Draft', 'Expired'], true)) {
            $quote->update(['status' => 'Sent']);
        }
        ActivityLog::record('sent', 'Quote', $quote->quote_id, "Quote {$quote->quote_id} emailed to {$quote->client->email}");

        return true;
    }

    public function convertToJob(Quote $quote)
    {
        $quote->load('items');

        $job = Job::create([
            'client_id'        => $quote->client_id,
            'quote_id'         => $quote->quote_id,
            'request_id'       => $quote->request_id,
            'user_id'          => auth()->id(),
            'job_title'        => $quote->job_title,
            'job_status'       => 'New',
            'scheduled_status' => 'Unscheduled',
            'assigned_status'  => 'Unassigned',
            'project_type'     => 'Build',
            'pricing_model'    => 'Fixed',
            'budget_amount'    => $quote->grand_total,
            'start_date'       => now('Africa/Johannesburg')->toDateString(),
            'project_lead_id'  => auth()->id(),
        ]);
        \App\Models\ProjectMember::firstOrCreate(['job_id' => $job->job_id, 'user_id' => auth()->id()], ['role' => 'Project lead']);

        foreach ($quote->items as $item) {
            $job->items()->create([
                'description' => $item->description,
                'quantity'    => $item->quantity,
                'unit_price'  => $item->unit_price,
                'tax_rate'    => $item->tax_rate ?? 0,
                'line_total'  => $item->line_total,
                'sort_order'  => $item->sort_order,
            ]);
        }

        ActivityLog::record('converted', 'Quote', $quote->quote_id, "Quote converted to project {$job->job_id}");

        return redirect()->route('crm.projects.show', [$job, 'tab' => 'milestones'])->with('success', 'Project created from the quote. Add its milestones next.');
    }
}





