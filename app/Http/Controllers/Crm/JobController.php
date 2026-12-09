<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Job;

/**
 * What is left of the old Jobs screens: invoicing a project's whole scope (its line items).
 * Projects themselves are handled by ProjectController.
 */
class JobController extends Controller
{
    public function createInvoice(Job $job)
    {
        // Return existing invoice if already created (e.g. by observer)
        if ($existing = Invoice::where('job_id', $job->job_id)->first()) {
            return redirect()->route('crm.invoices.edit', $existing)->with('info', 'An invoice already exists for this project.');
        }

        $job->load('items', 'client', 'quote');

        // Apply deposit from quote if one was received
        $depositPaid = 0;
        if ($job->quote && $job->quote->deposit_received && $job->quote->required_deposit > 0) {
            $depositPaid = $job->quote->required_deposit;
        }

        $invoice = Invoice::create([
            'client_id'      => $job->client_id,
            'job_id'         => $job->job_id,
            'invoice_type'   => 'project',
            'created_by'     => auth()->id(),
            'invoice_date'   => now(),
            'due_date'       => Invoice::dueDateFrom(),
            'status'         => 'Draft',
            'sub_total'      => 0,
            'total_tax'      => 0,
            'total_amount'   => 0,
            'discount'       => 0,
            'deposit_paid'   => $depositPaid,
            'balance'        => 0,
            'payment_method' => 'EFT',
        ]);

        foreach ($job->items as $i => $item) {
            InvoiceItem::create([
                'invoice_id'  => $invoice->invoice_id,
                'description' => $item->description,
                'quantity'    => $item->quantity,
                'unit_price'  => $item->unit_price,
                'line_total'  => $item->line_total,
                'sort_order'  => $i,
            ]);
        }

        $invoice->refresh()->load('items');
        $invoice->recalculateTotals();

        ActivityLog::record('created', 'Invoice', $invoice->invoice_id, "Invoice created from project {$job->job_id}");

        return redirect()->route('crm.invoices.edit', $invoice)->with('success', 'Invoice created from the project scope.');
    }
}

