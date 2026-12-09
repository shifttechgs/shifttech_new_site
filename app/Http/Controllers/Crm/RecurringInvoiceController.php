<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Crm\Concerns\HasPerPageSelector;
use App\Models\ActivityLog;
use App\Models\BusinessClient;
use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use Illuminate\Http\Request;

class RecurringInvoiceController extends Controller
{
    use HasPerPageSelector;

    public function index(Request $request)
    {
        $query = RecurringInvoice::with('client')->orderBy('created_at', 'desc');

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        $recurring = $query->paginate($this->perPage($request))->withQueryString();

        $stats = [
            'active'   => RecurringInvoice::where('status', 'Active')->count(),
            'paused'   => RecurringInvoice::where('status', 'Paused')->count(),
            'monthly'  => RecurringInvoice::where('status', 'Active')->where('frequency', 'Monthly')->sum('total_amount'),
        ];

        return view('crm.recurring.index', compact('recurring', 'stats'));
    }

    public function create()
    {
        $clients = BusinessClient::orderBy('firstname')->get();
        return view('crm.recurring.create', compact('clients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id'           => 'required|string',
            'frequency'           => 'required|in:Weekly,Monthly,Quarterly,Annually',
            'status'              => 'required|in:Active,Paused,Cancelled',
            'start_date'          => 'required|date',
            'end_date'            => 'nullable|date',
            'internal_notes'      => 'nullable|string',
            'client_message'      => 'nullable|string',
            'items'               => 'array',
            'items.*.description' => 'required|string',
            'items.*.quantity'    => 'required|numeric|min:0',
            'items.*.unit_price'  => 'required|numeric|min:0',
        ]);

        $subTotal = collect($data['items'] ?? [])->sum(fn($i) => $i['quantity'] * $i['unit_price']);

        $rec = RecurringInvoice::create([
            'client_id'       => $data['client_id'],
            'frequency'       => $data['frequency'],
            'status'          => $data['status'],
            'start_date'      => $data['start_date'],
            'end_date'        => $data['end_date'] ?? null,
            'next_invoice_date' => $data['start_date'],
            'total_amount'    => $subTotal,
            'internal_notes'  => $data['internal_notes'] ?? null,
            'client_message'  => $data['client_message'] ?? null,
        ]);

        $this->saveItems($rec, $data['items'] ?? []);

        ActivityLog::record('created', 'RecurringInvoice', $rec->recurring_invoice_id, "Recurring invoice created");

        return redirect()->route('crm.recurring.index')->with('success', 'Recurring invoice created.');
    }

    public function edit(RecurringInvoice $recurringInvoice)
    {
        $recurringInvoice->load('items', 'client');
        $clients = BusinessClient::orderBy('firstname')->get();
        return view('crm.recurring.edit', compact('recurringInvoice', 'clients'));
    }

    public function update(Request $request, RecurringInvoice $recurringInvoice)
    {
        $data = $request->validate([
            'frequency'           => 'required|in:Weekly,Monthly,Quarterly,Annually',
            'status'              => 'required|in:Active,Paused,Cancelled',
            'start_date'          => 'required|date',
            'end_date'            => 'nullable|date',
            'internal_notes'      => 'nullable|string',
            'client_message'      => 'nullable|string',
            'items'               => 'array',
            'items.*.description' => 'required|string',
            'items.*.quantity'    => 'required|numeric|min:0',
            'items.*.unit_price'  => 'required|numeric|min:0',
        ]);

        $subTotal = collect($data['items'] ?? [])->sum(fn($i) => $i['quantity'] * $i['unit_price']);

        $recurringInvoice->update([
            'frequency'       => $data['frequency'],
            'status'          => $data['status'],
            'start_date'      => $data['start_date'],
            'end_date'        => $data['end_date'] ?? null,
            'total_amount'    => $subTotal,
            'internal_notes'  => $data['internal_notes'] ?? null,
            'client_message'  => $data['client_message'] ?? null,
        ]);

        $this->saveItems($recurringInvoice, $data['items'] ?? []);

        return redirect()->route('crm.recurring.index')->with('success', 'Recurring invoice updated.');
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
        return view('crm.recurring.show', compact('recurringInvoice'));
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
