<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasLines;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Mail\InvoiceMail;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Job;
use App\Models\RecurringInvoice;
use App\Services\NotificationService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class InvoiceController extends Controller
{
    use HasLines, HasPerPageSelector;

    private const TYPES = ['project' => 'Projects', 'hosting' => 'Hosting', 'consultation' => 'Consulting', 'domain' => 'Domains', 'maintenance' => 'Maintenance', 'recurring' => 'Recurring', 'other' => 'Other'];

    /** Every invoice, late ones first. Currencies are listed side by side, never added together. */
    public function index(Request $request)
    {
        $status = (string) $request->get('status');
        $status = $status === 'Overdue' ? 'late' : $status;
        $lateIds = Invoice::late()->pluck('id')->all();

        $query = Invoice::with('client');
        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_id', 'like', "%$search%")
                  ->orWhereHas('client', fn($c) => $c->where('firstname', 'like', "%$search%")
                      ->orWhere('lastname', 'like', "%$search%")
                      ->orWhere('company', 'like', "%$search%"));
            });
        }
        match ($status) {
            ''        => null,
            'late'    => $query->whereIn('id', $lateIds),
            'waiting' => $query->whereIn('status', Invoice::OWED)->whereNotIn('id', $lateIds),
            default   => $query->where('status', $status),
        };
        if ($type = $request->get('type')) {
            $query->where('invoice_type', $type);
        }

        // late (longest first), drafts to send, waiting (due soonest), then paid and cancelled, newest first
        if ($lateIds) {
            $query->orderByRaw('CASE WHEN id IN (' . implode(',', array_map('intval', $lateIds)) . ') THEN 0 ELSE 1 END');
        }
        $invoices = $query
            ->orderByRaw("CASE status WHEN 'Draft' THEN 0 WHEN 'Paid' THEN 2 WHEN 'Cancelled' THEN 3 ELSE 1 END")
            ->orderByRaw("CASE WHEN status IN ('Paid', 'Cancelled') THEN NULL ELSE COALESCE(due_date, '9999-12-31') END")
            ->orderByDesc('invoice_date')->orderByDesc('id')
            ->paginate($this->perPage($request))->withQueryString();

        $all = Invoice::with('client')->get();
        $late = $all->whereIn('id', $lateIds)->sortBy('due_date');
        $waiting = $all->whereIn('status', Invoice::OWED)->whereNotIn('id', $lateIds);
        $drafts = $all->where('status', 'Draft')->sortBy('invoice_date');
        $paid = $all->where('status', 'Paid');

        return view('crm.invoices.index', [
            'invoices' => $invoices,
            'status'   => $status,
            'types'    => self::TYPES,
            'counts'   => [
                '' => $all->count(), 'late' => $late->count(), 'waiting' => $waiting->count(), 'Draft' => $drafts->count(),
                'Paid' => $paid->count(), 'Cancelled' => $all->where('status', 'Cancelled')->count(),
            ],
            'sums'     => [
                'late' => Money::mixed($late, 'balance'), 'waiting' => Money::mixed($waiting, 'balance'), 'draft' => Money::mixed($drafts, 'total_amount'),
                'paid' => Money::mixed($paid->filter(fn ($i) => $i->paid_at && $i->paid_at->isCurrentYear()), 'total_amount'),
            ],
            'first'    => $late->first() ?? $drafts->first(),
            'work'     => $this->billedFor($all),
        ]);
    }

    /** What the last 12 months of sent invoices were for, in rand: the four biggest types, then the rest. */
    private function billedFor($invoices): array
    {
        $rows = $invoices->whereNotIn('status', ['Draft', 'Cancelled'])
            ->filter(fn ($i) => ($i->currency ?: 'ZAR') === 'ZAR' && $i->invoice_date && $i->invoice_date->gte(now()->subYear()))
            ->groupBy(fn ($i) => $i->invoice_type ?: 'project')
            ->map(fn ($r) => (float) $r->sum('total_amount'))->filter()->sortDesc();
        $top = $rows->take(4);
        $parts = $top->map(fn ($v, $k) => ['label' => self::TYPES[$k] ?? ucfirst($k), 'value' => $v, 'url' => route('crm.invoices.index', ['type' => $k])])->values()->all();
        if (($rest = $rows->sum() - $top->sum()) > 0) {
            $parts[] = ['label' => 'Everything else', 'value' => $rest];
        }

        return $parts;
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'job', 'salesPerson']);

        return view('crm.invoices.show', compact('invoice'));
    }

    public function create(Request $request)
    {
        $job = $request->get('job_id') ? Job::where('job_id', $request->get('job_id'))->first() : null;
        $clientId = $job?->client_id ?? $request->get('client_id');

        return view('crm.invoices.create', $this->formData($clientId) + ['clientId' => $clientId, 'jobId' => $job?->job_id]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id'        => 'required|exists:business_clients,client_id',
            'job_id'           => 'nullable|exists:crm_jobs,job_id',
            'send_immediately' => 'nullable|boolean',
            'is_recurring'     => 'nullable|boolean',
            'recur_frequency'  => 'nullable|in:Weekly,Monthly,Quarterly,Annually',
            'recur_start_date' => 'nullable|date',
            'recur_end_date'   => 'nullable|date|after:invoice_date',
        ] + $this->rules($request), $this->messages());

        // schedules have no currency of their own, so the next invoice would go out in rand
        if (! empty($data['is_recurring']) && ($data['currency'] ?? 'ZAR') !== 'ZAR') {
            throw \Illuminate\Validation\ValidationException::withMessages(['is_recurring' => 'Only rand invoices can repeat.']);
        }

        $sendNow = (bool) ($data['send_immediately'] ?? false);
        $email = $sendNow ? \App\Models\BusinessClient::where('client_id', $data['client_id'])->value('email') : null;

        $invoice = Invoice::create([
            'client_id'      => $data['client_id'],
            'job_id'         => $data['job_id'] ?? null,
            'invoice_type'   => $data['invoice_type'] ?? 'project',
            'created_by'     => auth()->id(),
            'total_tax'      => 0,
            'invoice_date'   => $data['invoice_date'],
            'due_date'       => $data['due_date'],
            'status'         => $data['status'],
            'currency'       => $data['currency'] ?? 'ZAR',
            'discount'       => $data['discount'] ?? 0,
            'deposit_paid'   => $data['deposit_paid'] ?? 0,
            'payment_method' => $data['payment_method'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
            'client_message' => $data['client_message'] ?? null,
        ]);
        $this->saveLines($invoice, $data['items'] ?? []);
        $invoice->settle($data['paid_at'] ?? null);

        if (! empty($data['is_recurring'])) {
            $this->repeat($invoice, $data);
        }

        ActivityLog::record('created', 'Invoice', $invoice->invoice_id, "Invoice {$invoice->invoice_id} created");
        NotificationService::info('New Invoice', "Invoice {$invoice->invoice_id} created for {$invoice->client->full_name}", route('crm.invoices.show', $invoice));

        $to = redirect()->route('crm.invoices.show', $invoice);
        if (! $sendNow) {
            return $to->with('success', $invoice->status === 'Draft' ? 'Draft saved. Nothing has been sent.' : 'Invoice saved. Nothing has been sent.');
        }
        if (! $email) {
            return $to->with('error', 'Invoice saved, not sent: this client has no email address.');
        }

        return $this->email($invoice)
            ? $to->with('success', "Invoice sent to {$email}.")
            : $to->with('error', 'Invoice saved, but the email didn’t go out. Try Send again in a few minutes.');
    }

    public function edit(Invoice $invoice)
    {
        $invoice->load(['client', 'items']);

        return view('crm.invoices.edit', $this->formData($invoice->client_id) + compact('invoice'));
    }

    public function update(Request $request, Invoice $invoice)
    {
        $data = $request->validate($this->rules($request), $this->messages());

        $invoice->update([
            'invoice_type'   => $data['invoice_type'] ?? $invoice->invoice_type,
            'invoice_date'   => $data['invoice_date'],
            'due_date'       => $data['due_date'],
            'status'         => $data['status'],
            'currency'       => $data['currency'] ?? $invoice->currency,
            'discount'       => $data['discount'] ?? 0,
            // left alone when the form doesn't send it, so a recorded payment is never wiped
            'deposit_paid'   => array_key_exists('deposit_paid', $data) ? ($data['deposit_paid'] ?? 0) : $invoice->deposit_paid,
            'payment_method' => $data['payment_method'] ?? $invoice->payment_method,
            'internal_notes' => $data['internal_notes'] ?? null,
            'client_message' => $data['client_message'] ?? null,
        ]);
        $this->saveLines($invoice, $data['items'] ?? []);
        $invoice->settle($data['paid_at'] ?? null);

        return redirect()->route('crm.invoices.show', $invoice)->with('success', 'Changes saved.');
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();

        return redirect()->route('crm.invoices.index')->with('success', 'Invoice deleted.');
    }

    public function send(Invoice $invoice)
    {
        $invoice->load(['client', 'items']);
        if (! $invoice->client?->email) {
            return back()->with('error', 'Not sent: this client has no email address.');
        }

        return $this->email($invoice)
            ? back()->with('success', "Invoice sent to {$invoice->client->email}.")
            : back()->with('error', 'The email didn’t go out. Nothing has changed; try again in a few minutes.');
    }

    public function recordPayment(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount'    => 'required|numeric|min:0.01',
            'method'    => 'required|string|max:50',
            'reference' => 'nullable|string|max:255',
            'paid_at'   => 'nullable|date',
        ]);
        $paid = round((float) $invoice->deposit_paid + $data['amount'], 2);

        $invoice->update([
            'deposit_paid'      => $paid,
            'status'            => 'PartiallyPaid',
            'payment_method'    => $data['method'],
            'payment_reference' => $data['reference'] ?? null,
        ]);
        $invoice->settle($data['paid_at'] ?? null, false);

        $sum = Money::show($data['amount'], $invoice->currency);
        ActivityLog::record('payment', 'Invoice', $invoice->invoice_id, "Payment of {$sum} recorded ({$data['method']})");
        if ($invoice->status === 'Paid') {
            NotificationService::success('Invoice Paid', "Invoice {$invoice->invoice_id} fully paid", route('crm.invoices.show', $invoice));
        }

        return back()->with('success', $invoice->status === 'Paid' ? "{$sum} recorded. This invoice is paid." : "{$sum} recorded. " . Money::show($invoice->balance, $invoice->currency) . ' to go.');
    }

    /** What the new and edit forms both need. */
    private function formData(?string $clientId): array
    {
        return [
            'clients'  => $this->clientList($clientId),
            'services' => $this->serviceList(),
            'types'    => self::TYPES,
            'jobs'     => Job::with('items', 'quote')->orderByDesc('created_at')->get(),
        ];
    }

    private function rules(Request $request): array
    {
        return [
            'invoice_type'   => 'nullable|string|max:50',
            'invoice_date'   => 'required|date',
            'due_date'       => 'required|date|after_or_equal:invoice_date',
            'status'         => 'required|in:Draft,Sent,PartiallyPaid,Paid,Overdue,Cancelled',
            'discount'       => 'nullable|numeric|min:0',
            'deposit_paid'   => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|max:50',
            'paid_at'        => 'nullable|date',
            'internal_notes' => 'nullable|string',
            'client_message' => 'nullable|string',
            'currency'       => 'nullable|in:ZAR,USD,EUR,GBP',
        ] + $this->lineRules($request);
    }

    private function messages(): array
    {
        return ['client_id.required' => 'Choose a client.', 'client_id.exists' => 'Choose a client from the list.', 'due_date.after_or_equal' => 'The due date can’t be before the invoice date.', 'recur_end_date.after' => 'The last date must be after the invoice date.'];
    }

    private function saveLines(Invoice $invoice, array $items): void
    {
        $invoice->items()->delete();
        foreach (array_values($items) as $i => $item) {
            InvoiceItem::create([
                'invoice_id'  => $invoice->invoice_id,
                'description' => $item['description'],
                'quantity'    => $item['quantity'],
                'unit_price'  => $item['unit_price'],
                'line_total'  => round($item['quantity'] * $item['unit_price'], 2),
                'sort_order'  => $i,
            ]);
        }
        $invoice->load('items');
    }

    /** Emails the invoice. A draft becomes Sent; a reminder leaves the status alone, so "part paid" is kept. */
    private function email(Invoice $invoice): bool
    {
        $invoice->loadMissing(['client', 'items']);
        try {
            Mail::to($invoice->client->email)->send(new InvoiceMail($invoice));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        if ($invoice->status === 'Draft') {
            $invoice->update(['status' => 'Sent']);
        }
        ActivityLog::record('sent', 'Invoice', $invoice->invoice_id, "Invoice {$invoice->invoice_id} emailed to {$invoice->client->email}");

        return true;
    }

    /** This invoice is the first of a schedule. The daily run (crm:recurring-invoices) makes and emails the next ones. */
    private function repeat(Invoice $invoice, array $data): void
    {
        $start = \Carbon\Carbon::parse($data['recur_start_date'] ?? $data['invoice_date']);
        $frequency = $data['recur_frequency'] ?? 'Monthly';

        $rec = RecurringInvoice::create([
            'client_id'          => $invoice->client_id,
            'job_id'             => $invoice->job_id,
            'frequency'          => $frequency,
            'total_amount'       => $invoice->total_amount,
            'deposit_paid'       => $invoice->deposit_paid,
            'payment_due'        => $invoice->balance,
            'status'             => 'Active',
            'client_message'     => $invoice->client_message,
            'internal_notes'     => $invoice->internal_notes,
            'created_by'         => auth()->id(),
            'start_date'         => $start->toDateString(),
            'end_date'           => $data['recur_end_date'] ?? null,
            'next_invoice_date'  => match ($frequency) {
                'Weekly'    => $start->copy()->addWeek(),
                'Quarterly' => $start->copy()->addMonths(3),
                'Annually'  => $start->copy()->addYear(),
                default     => $start->copy()->addMonth(),
            },
            'invoices_generated' => 1,
        ]);
        foreach ($invoice->items as $item) {
            $rec->items()->create($item->only('description', 'quantity', 'unit_price', 'line_total'));
        }
        $invoice->update(['recurring_invoice_id' => $rec->recurring_invoice_id]);
    }
}
