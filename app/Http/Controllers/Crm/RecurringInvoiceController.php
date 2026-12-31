<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasLines;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\ActivityLog;
use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use Illuminate\Http\Request;

class RecurringInvoiceController extends Controller
{
    use HasLines, HasPerPageSelector;

    /** Every schedule, the ones with a problem first. */
    public function index(Request $request)
    {
        $status = (string) $request->get('status');
        $all = RecurringInvoice::with('client')->orderBy('next_invoice_date')->get()->each(fn ($r) => $r->step = $this->step($r));
        $state = fn ($r) => $r->status === 'Active' && ! $r->step['live'] ? 'Completed' : $r->status;
        $find = mb_strtolower(trim((string) $request->get('q')));
        $list = $all->when($status !== '', fn ($c) => $c->filter(fn ($r) => $state($r) === $status))
            ->when($find !== '', fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower("{$r->recurring_invoice_id} {$r->client?->full_name} {$r->client?->company}"), $find)))
            ->sortBy(fn ($r) => $r->step['rank'])->values();
        $live = $all->filter(fn ($r) => $r->step['live']);

        return view('crm.recurring.index', [
            'recurring' => $this->pageOf($list, $request),
            'status'    => $status,
            'counts'    => ['' => $all->count()] + $all->countBy($state)->all(),
            'monthly'   => $live->sum(fn ($r) => $r->monthlyValue()),
            'live'      => $live->count(),
            'problems'  => $all->filter(fn ($r) => $r->step['late'])->sortBy(fn ($r) => $r->step['rank'])->values(),
            'next'      => $live->filter(fn ($r) => ! $r->step['late'])->sortBy('next_invoice_date')->first(),
            'byClient'  => $live->groupBy('client_id')->map(fn ($g) => ['client' => $g->first()->client, 'value' => $g->sum(fn ($r) => $r->monthlyValue())])->filter(fn ($p) => $p['value'] > 0)->sortByDesc('value')->values(),
        ]);
    }

    private function step(RecurringInvoice $r): array
    {
        $today = now('Africa/Johannesburg')->toDateString();
        $next = $r->next_invoice_date;
        $ended = $r->end_date && $r->end_date->toDateString() < $today;
        $live = $r->status === 'Active' && ! $ended;
        [$say, $note, $late, $rank] = match (true) {
            $ended && $r->status === 'Active' => ['Finished', 'Ended ' . $r->end_date->format('j M Y'), false, 4],
            $r->status === 'Paused'           => ['Paused', 'Nothing goes out', false, 3],
            $r->status !== 'Active'           => [$r->status, null, false, 5],
            (float) $r->total_amount <= 0     => ['Set an amount', 'It would go out as R 0', true, 0],
            $next && $next->toDateString() < $today => ['Send the missed invoice', 'Was due ' . $next->format('j M Y'), true, 1],
            default                           => ['Goes out by itself', $next ? 'Next ' . $next->format('j M Y') : 'Next run', false, 2],
        };

        return compact('say', 'note', 'late', 'rank', 'live');
    }

    public function create(Request $request)
    {
        return view('crm.recurring.create', ['clients' => $this->clientList($request->get('client_id')), 'services' => $this->serviceList(), 'clientId' => $request->get('client_id')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['client_id' => 'required|exists:business_clients,client_id'] + $this->rules($request), $this->messages());
        $rec = RecurringInvoice::create($this->fields($data) + [
            'client_id'         => $data['client_id'],
            'next_invoice_date' => $data['start_date'],
        ]);
        $this->saveItems($rec, $data['items'] ?? []);
        ActivityLog::record('created', 'RecurringInvoice', $rec->recurring_invoice_id, 'Recurring invoice created');

        return redirect()->route('crm.recurring.show', $rec)->with('success', 'Recurring invoice saved.');
    }

    public function edit(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->load('items', 'client');

        return view('crm.recurring.edit', ['recurringInvoice' => $recurringInvoice, 'clients' => collect(), 'services' => $this->serviceList()]);
    }

    public function update(Request $request, RecurringInvoice $recurringInvoice)
    {
        $data = $request->validate($this->rules($request) + ['next_invoice_date' => 'nullable|date'], $this->messages());
        $recurringInvoice->update($this->fields($data) + ['next_invoice_date' => $data['next_invoice_date'] ?? $recurringInvoice->next_invoice_date]);
        $this->saveItems($recurringInvoice, $data['items'] ?? []);

        return redirect()->route('crm.recurring.show', $recurringInvoice)->with('success', 'Changes saved.');
    }

    private function rules(Request $request): array
    {
        return [
            'frequency'      => 'required|in:Weekly,Monthly,Quarterly,Annually',
            'status'         => 'required|in:Active,Paused,Cancelled',
            'start_date'     => 'required|date',
            'end_date'       => 'nullable|date|after_or_equal:start_date',
            'internal_notes' => 'nullable|string',
            'client_message' => 'nullable|string',
        ] + $this->lineRules($request);
    }

    private function messages(): array
    {
        return ['client_id.required' => 'Choose a client.', 'client_id.exists' => 'Choose a client from the list.', 'end_date.after_or_equal' => 'It can’t end before it starts.'];
    }

    private function fields(array $data): array
    {
        return [
            'frequency'      => $data['frequency'],
            'status'         => $data['status'],
            'start_date'     => $data['start_date'],
            'end_date'       => $data['end_date'] ?? null,
            'total_amount'   => round(collect($data['items'] ?? [])->sum(fn ($i) => round($i['quantity'] * $i['unit_price'], 2)), 2),
            'internal_notes' => $data['internal_notes'] ?? null,
            'client_message' => $data['client_message'] ?? null,
        ];
    }

    public function destroy(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->delete();
        return redirect()->route('crm.recurring.index')->with('success', 'Recurring invoice deleted.');
    }

    /** Generate invoice now: makes the invoice and opens it, to download or send from there. */
    public function generate(RecurringInvoice $recurringInvoice)
    {
        if ($recurringInvoice->items()->doesntExist()) {
            return back()->with('error', 'Add at least one line item before generating an invoice.');
        }

        $invoice = $recurringInvoice->generateInvoice();
        ActivityLog::record('created', 'Invoice', $invoice->invoice_id, "Invoice {$invoice->invoice_id} generated from recurring {$recurringInvoice->recurring_invoice_id}");

        return redirect()->route('crm.invoices.show', $invoice)
            ->with('success', "Invoice {$invoice->invoice_id} created. Download it or send it below.");
    }

    public function show(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->load(['client', 'items']);
        $made = \App\Models\Invoice::where('recurring_invoice_id', $recurringInvoice->recurring_invoice_id)->orderByDesc('invoice_date')->limit(6)->get();

        return view('crm.recurring.show', ['recurringInvoice' => $recurringInvoice, 'step' => $this->step($recurringInvoice), 'made' => $made]);
    }

    /**
     * Replaces the schedule's line items. Items hang off the record's numeric id (the
     * recurring_invoice_items foreign key), and the line total column is line_total.
     */
    private function saveItems(RecurringInvoice $rec, array $items): void
    {
        $rec->items()->delete();
        foreach ($items as $item) {
            $rec->items()->create([
                'description' => $item['description'],
                'quantity'    => $item['quantity'],
                'unit_price'  => $item['unit_price'],
                'line_total'  => round($item['quantity'] * $item['unit_price'], 2),
            ]);
        }
    }
}
